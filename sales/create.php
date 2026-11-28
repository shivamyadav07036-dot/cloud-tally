<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Dynamic GST Sales Invoice Builder
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $party_id = (int)($_POST['party_id'] ?? 0);
        $invoice_number = trim($_POST['invoice_number'] ?? '');
        $invoice_date = $_POST['invoice_date'] ?? date('Y-m-d');
        $due_date = $_POST['due_date'] ?? date('Y-m-d', strtotime('+15 days'));
        $payment_mode = $_POST['payment_mode'] ?? 'Bank Transfer';
        $notes = trim($_POST['notes'] ?? '');
        $terms = trim($_POST['terms'] ?? $company['terms']);

        $discount_amount = (float)($_POST['discount_amount'] ?? 0.00);

        // Fetch customer to check state for CGST+SGST vs IGST
        $stmtParty = $pdo->prepare("SELECT * FROM parties WHERE id = ? AND company_id = ?");
        $stmtParty->execute([$party_id, $company_id]);
        $customer = $stmtParty->fetch();

        if (!$customer || empty($invoice_number)) {
            $error = 'Please select a valid customer and verify invoice number.';
        } else {
            // Line items arrays
            $product_ids = $_POST['product_id'] ?? [];
            $descriptions = $_POST['item_desc'] ?? [];
            $hsn_codes = $_POST['hsn_code'] ?? [];
            $quantities = $_POST['qty'] ?? [];
            $unit_prices = $_POST['unit_price'] ?? [];
            $tax_rates = $_POST['tax_rate'] ?? [];

            $subtotal = 0;
            $cgst_total = 0;
            $sgst_total = 0;
            $igst_total = 0;
            $items = [];

            // Check if intra-state or inter-state
            $company_state = strtolower(trim($company['state'] ?? 'karnataka'));
            $customer_state = strtolower(trim($customer['state'] ?? 'karnataka'));
            $is_interstate = ($company_state !== $customer_state && !empty($customer_state));

            for ($i = 0; $i < count($descriptions); $i++) {
                $desc = trim($descriptions[$i] ?? '');
                $qty = (float)($quantities[$i] ?? 0);
                $price = (float)($unit_prices[$i] ?? 0);
                $tax_rate = (float)($tax_rates[$i] ?? 0);
                $prod_id = !empty($product_ids[$i]) ? (int)$product_ids[$i] : null;
                $hsn = trim($hsn_codes[$i] ?? '');

                if (!empty($desc) && $qty > 0 && $price >= 0) {
                    $line_subtotal = $qty * $price;
                    $tax_val = ($line_subtotal * $tax_rate) / 100;

                    if ($is_interstate) {
                        $cgst = 0;
                        $sgst = 0;
                        $igst = $tax_val;
                    } else {
                        $cgst = $tax_val / 2;
                        $sgst = $tax_val / 2;
                        $igst = 0;
                    }

                    $line_total = $line_subtotal + $tax_val;

                    $subtotal += $line_subtotal;
                    $cgst_total += $cgst;
                    $sgst_total += $sgst;
                    $igst_total += $igst;

                    $items[] = [
                        'product_id' => $prod_id,
                        'desc' => $desc,
                        'hsn' => $hsn,
                        'qty' => $qty,
                        'price' => $price,
                        'tax_rate' => $tax_rate,
                        'cgst' => $cgst,
                        'sgst' => $sgst,
                        'igst' => $igst,
                        'total' => $line_total
                    ];
                }
            }

            if (empty($items)) {
                $error = 'Please add at least one product or service line item.';
            } else {
                $total_tax = $cgst_total + $sgst_total + $igst_total;
                $grand_total = max(0, ($subtotal + $total_tax) - $discount_amount);
                $status = 'unpaid';

                try {
                    $pdo->beginTransaction();

                    // 1. Insert Invoice
                    $stmtInv = $pdo->prepare("
                        INSERT INTO invoices (company_id, party_id, invoice_number, invoice_date, due_date, subtotal, discount_amount, tax_rate, cgst_amount, sgst_amount, igst_amount, tax_amount, total_amount, paid_amount, balance_due, status, payment_mode, notes, terms, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 18.00, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmtInv->execute([$company_id, $party_id, $invoice_number, $invoice_date, $due_date, $subtotal, $discount_amount, $cgst_total, $sgst_total, $igst_total, $total_tax, $grand_total, $grand_total, $status, $payment_mode, $notes, $terms]);
                    $invoice_id = $pdo->lastInsertId();

                    // 2. Insert Invoice Items and adjust stock
                    $stmtItem = $pdo->prepare("
                        INSERT INTO invoice_items (invoice_id, product_id, item_description, hsn_code, quantity, unit_price, discount_percent, tax_rate, cgst_amount, sgst_amount, igst_amount, total, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, ?, NOW())
                    ");

                    foreach ($items as $item) {
                        $stmtItem->execute([$invoice_id, $item['product_id'], $item['desc'], $item['hsn'], $item['qty'], $item['price'], $item['tax_rate'], $item['cgst'], $item['sgst'], $item['igst'], $item['total']]);

                        // Stock movement for physical products
                        if ($item['product_id']) {
                            record_stock_transaction($pdo, $company_id, $item['product_id'], 'out', $item['qty'], $item['price'], 'invoice', $invoice_id, $invoice_date, "Sales Invoice {$invoice_number}");
                        }
                    }

                    // 3. Post Automatic Accounting Sales Voucher
                    $vch_number = generate_voucher_number($pdo, $company_id, 'sales');
                    
                    // Identify Sales Ledger and Debtors/Tax Ledgers
                    $stmtL = $pdo->prepare("SELECT id FROM ledgers WHERE company_id = ? AND code = 'LED-SALES' LIMIT 1");
                    $stmtL->execute([$company_id]);
                    $sales_ledger_id = $stmtL->fetchColumn() ?: 7;

                    $stmtD = $pdo->prepare("SELECT ledger_id FROM parties WHERE id = ?");
                    $stmtD->execute([$party_id]);
                    $party_ledger_id = $stmtD->fetchColumn() ?: 1;

                    // Journal items: Dr Party/Debtor for Grand Total, Cr Sales for Subtotal, Cr Tax for Total Tax
                    $j_items = [
                        ['ledger_id' => $party_ledger_id, 'debit' => $grand_total, 'credit' => 0.00, 'desc' => "Invoice {$invoice_number}"],
                        ['ledger_id' => $sales_ledger_id, 'debit' => 0.00, 'credit' => $subtotal, 'desc' => "Sales Revenue"],
                    ];
                    if ($total_tax > 0) {
                        $stmtTaxL = $pdo->prepare("SELECT id FROM ledgers WHERE company_id = ? AND code = 'LED-CGST-OUT' LIMIT 1");
                        $stmtTaxL->execute([$company_id]);
                        $tax_ledger_id = $stmtTaxL->fetchColumn() ?: 3;
                        $j_items[] = ['ledger_id' => $tax_ledger_id, 'debit' => 0.00, 'credit' => $total_tax, 'desc' => "Output GST on Invoice"];
                    }

                    record_journal_entry($pdo, $company_id, 'sales', $vch_number, $invoice_date, $invoice_number, "Sales Invoice {$invoice_number} to {$customer['name']}", $j_items);

                    $pdo->commit();

                    set_flash('success', "Invoice {$invoice_number} successfully generated and posted to books!");
                    header("Location: " . BASE_URL . "sales/view.php?id={$invoice_id}");
                    exit;

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Error creating invoice: ' . $e->getMessage();
                }
            }
        }
    }
}

// Fetch Customers
$stmtCust = $pdo->prepare("SELECT id, name, company_name, state, gstin FROM parties WHERE company_id = ? AND party_type IN ('customer', 'both') AND status = 'active' ORDER BY name ASC");
$stmtCust->execute([$company_id]);
$customers = $stmtCust->fetchAll();

// Fetch Products for quick select
$stmtProd = $pdo->prepare("SELECT id, name, sku, hsn_code, sale_price, tax_rate, current_stock, unit FROM products WHERE company_id = ? AND status = 'active' ORDER BY name ASC");
$stmtProd->execute([$company_id]);
$products = $stmtProd->fetchAll();

$next_invoice_number = generate_invoice_number($pdo, $company_id, $company['invoice_prefix'] ?? 'INV');
$page_title = 'Create Sales Invoice';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> | <?= APP_NAME ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/responsive.css">
</head>
<body>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="dashboard-main">
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <div class="dashboard-content">
            <div class="page-header">
                <div class="page-title-box">
                    <h1>New Sales Tax Invoice</h1>
                    <p>Issue GST-compliant sales invoice for <?= e($company['name']) ?></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>sales/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Invoices List
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="invoiceForm">
                <?= csrf_field() ?>

                <!-- Invoice Header Card -->
                <div class="dashboard-card mb-4">
                    <div class="dashboard-card-header">
                        <div class="dashboard-card-title">
                            <i class="fa-solid fa-user-check"></i> Customer &amp; Invoice Metadata
                        </div>
                    </div>
                    <div class="dashboard-card-body">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">Bill To Customer *</label>
                                <select name="party_id" id="partySelect" class="form-select" required>
                                    <option value="">-- Choose Customer --</option>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?= $c['id'] ?>" data-state="<?= e($c['state']) ?>" data-gstin="<?= e($c['gstin']) ?>">
                                            <?= e($c['name']) ?> <?= $c['company_name'] ? '(' . e($c['company_name']) . ')' : '' ?> &bull; <?= e($c['state']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="partyTaxNote" class="form-text text-muted mt-1">Select a customer to compute local or inter-state GST.</div>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Invoice Number *</label>
                                <input type="text" name="invoice_number" class="form-control" value="<?= e($next_invoice_number) ?>" required>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Invoice Date *</label>
                                <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Payment Due Date *</label>
                                <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Line Items Card -->
                <div class="dashboard-card mb-4">
                    <div class="dashboard-card-header d-flex justify-content-between align-items-center">
                        <div class="dashboard-card-title">
                            <i class="fa-solid fa-list-check"></i> Line Items (Products &amp; Services)
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addInvoiceItemBtn">
                            <i class="fa-solid fa-plus"></i> Add Line Item
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom invoice-items-table">
                            <thead>
                                <tr>
                                    <th style="width: 32%;">Product / Service Description</th>
                                    <th style="width: 12%;">HSN/SAC</th>
                                    <th style="width: 10%;">Qty</th>
                                    <th style="width: 14%;">Rate (<?= $sym ?>)</th>
                                    <th style="width: 14%;">GST Rate</th>
                                    <th style="width: 14%; text-align: right;">Amount (<?= $sym ?>)</th>
                                    <th style="width: 4%;"></th>
                                </tr>
                            </thead>
                            <tbody id="invoiceItemsBody">
                                <tr class="invoice-item-row">
                                    <td>
                                        <div class="mb-1">
                                            <select class="form-select form-select-sm product-selector">
                                                <option value="">-- Choose Product (Auto-Fill) --</option>
                                                <?php foreach ($products as $p): ?>
                                                    <option value="<?= $p['id'] ?>"
                                                        data-desc="<?= e($p['name']) ?>"
                                                        data-hsn="<?= e($p['hsn_code']) ?>"
                                                        data-price="<?= $p['sale_price'] ?>"
                                                        data-tax="<?= $p['tax_rate'] ?>">
                                                        <?= e($p['name']) ?> (<?= format_currency($p['sale_price'], $sym) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <input type="hidden" name="product_id[]" class="item-prod-id" value="">
                                        <input type="text" name="item_desc[]" class="form-control item-desc" placeholder="Product or service description" required>
                                    </td>
                                    <td>
                                        <input type="text" name="hsn_code[]" class="form-control item-hsn" placeholder="HSN/SAC" value="998311">
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="qty[]" class="form-control item-qty" value="1" min="0.1" required>
                                    </td>
                                    <td>
                                        <input type="number" step="any" name="unit_price[]" class="form-control item-price" value="0.00" min="0" required>
                                    </td>
                                    <td>
                                        <select name="tax_rate[]" class="form-select item-tax">
                                            <option value="0">0% (Nil)</option>
                                            <option value="5">5% GST</option>
                                            <option value="12">12% GST</option>
                                            <option value="18" selected>18% GST</option>
                                            <option value="28">28% GST</option>
                                        </select>
                                    </td>
                                    <td style="text-align: right;">
                                        <input type="text" class="form-control item-total text-end" value="0.00" readonly style="background:#F8FAFC; font-weight:700;">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-item">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Summary & Calculation Box -->
                    <div class="row justify-content-end p-4">
                        <div class="col-md-5">
                            <div class="invoice-summary-box">
                                <div class="summary-row">
                                    <span>Taxable Subtotal:</span>
                                    <span><?= $sym ?> <span id="inv_subtotal_display">0.00</span></span>
                                </div>
                                <div class="summary-row">
                                    <span>Total GST Tax:</span>
                                    <span><?= $sym ?> <span id="inv_tax_display">0.00</span></span>
                                </div>
                                <div class="summary-row align-items-center">
                                    <span>Special Discount:</span>
                                    <div style="width: 140px;">
                                        <input type="number" step="0.01" name="discount_amount" id="inv_discount" class="form-control form-control-sm text-end" value="0.00">
                                    </div>
                                </div>
                                <div class="summary-row total-row">
                                    <span>Total Invoice Amount:</span>
                                    <span><?= $sym ?> <span id="inv_total_display">0.00</span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Terms, Bank Details & Notes Card -->
                <div class="dashboard-card mb-4">
                    <div class="dashboard-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Payment Terms &amp; Instructions</label>
                                <textarea name="terms" class="form-control" rows="3"><?= e($company['terms']) ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Customer Notes / Narration</label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Thank you for choosing Cloud-Tally..."></textarea>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                            <a href="<?= BASE_URL ?>sales/index.php" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa-solid fa-check-circle"></i> Save &amp; Generate Invoice
                            </button>
                        </div>
                    </div>
                </div>
            </form>

        </div> <!-- Close .dashboard-content -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Product Quick Selector
    document.getElementById('invoiceItemsBody').addEventListener('change', function(e) {
        if (e.target.matches('.product-selector')) {
            const opt = e.target.selectedOptions[0];
            const row = e.target.closest('.invoice-item-row');
            if (opt && opt.value) {
                row.querySelector('.item-prod-id').value = opt.value;
                row.querySelector('.item-desc').value = opt.getAttribute('data-desc') || '';
                row.querySelector('.item-hsn').value = opt.getAttribute('data-hsn') || '998311';
                row.querySelector('.item-price').value = opt.getAttribute('data-price') || '0.00';
                row.querySelector('.item-tax').value = opt.getAttribute('data-tax') || '18';
                
                // Trigger calculation
                row.querySelector('.item-price').dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    });

    // Customer State Detection Note
    const partySelect = document.getElementById('partySelect');
    const partyTaxNote = document.getElementById('partyTaxNote');
    const companyState = <?= json_encode($company['state'] ?? 'Karnataka') ?>;

    if (partySelect && partyTaxNote) {
        partySelect.addEventListener('change', function() {
            const opt = this.selectedOptions[0];
            const custState = opt ? opt.getAttribute('data-state') : '';
            if (custState) {
                if (custState.toLowerCase().trim() === companyState.toLowerCase().trim()) {
                    partyTaxNote.innerHTML = `<span class="text-success"><i class="fa-solid fa-circle-check"></i> Intra-State Sale (Same State: ${custState}) &bull; CGST + SGST will apply.</span>`;
                } else {
                    partyTaxNote.innerHTML = `<span class="text-primary"><i class="fa-solid fa-truck-fast"></i> Inter-State Sale (From ${companyState} to ${custState}) &bull; IGST will apply.</span>`;
                }
            } else {
                partyTaxNote.textContent = 'Select a customer to compute local or inter-state GST.';
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
