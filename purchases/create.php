<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Record Supplier Purchase Bill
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
        $bill_number = trim($_POST['bill_number'] ?? '');
        $purchase_date = $_POST['purchase_date'] ?? date('Y-m-d');
        $due_date = $_POST['due_date'] ?? date('Y-m-d', strtotime('+30 days'));
        $payment_mode = $_POST['payment_mode'] ?? 'Bank Transfer';
        $notes = trim($_POST['notes'] ?? '');
        $discount_amount = (float)($_POST['discount_amount'] ?? 0);

        // Fetch supplier
        $stmtParty = $pdo->prepare("SELECT * FROM parties WHERE id = ? AND company_id = ?");
        $stmtParty->execute([$party_id, $company_id]);
        $supplier = $stmtParty->fetch();

        if (!$supplier || empty($bill_number)) {
            $error = 'Please select a valid supplier and enter bill number.';
        } else {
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

            $company_state = strtolower(trim($company['state'] ?? 'karnataka'));
            $supplier_state = strtolower(trim($supplier['state'] ?? 'karnataka'));
            $is_interstate = ($company_state !== $supplier_state && !empty($supplier_state));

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
                        $cgst = 0; $sgst = 0; $igst = $tax_val;
                    } else {
                        $cgst = $tax_val / 2; $sgst = $tax_val / 2; $igst = 0;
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
                $error = 'Please enter at least one item in the bill.';
            } else {
                $total_tax = $cgst_total + $sgst_total + $igst_total;
                $grand_total = max(0, ($subtotal + $total_tax) - $discount_amount);
                $status = 'unpaid';

                try {
                    $pdo->beginTransaction();

                    // 1. Insert Purchase Bill
                    $stmtPur = $pdo->prepare("
                        INSERT INTO purchases (company_id, party_id, bill_number, purchase_date, due_date, subtotal, discount_amount, tax_amount, cgst_amount, sgst_amount, igst_amount, total_amount, paid_amount, balance_due, status, payment_mode, notes, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, NOW())
                    ");
                    $stmtPur->execute([$company_id, $party_id, $bill_number, $purchase_date, $due_date, $subtotal, $discount_amount, $total_tax, $cgst_total, $sgst_total, $igst_total, $grand_total, $grand_total, $status, $payment_mode, $notes]);
                    $purchase_id = $pdo->lastInsertId();

                    // 2. Insert items and add to stock
                    $stmtItem = $pdo->prepare("
                        INSERT INTO purchase_items (purchase_id, product_id, item_description, hsn_code, quantity, unit_price, tax_rate, cgst_amount, sgst_amount, igst_amount, total, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");

                    foreach ($items as $item) {
                        $stmtItem->execute([$purchase_id, $item['product_id'], $item['desc'], $item['hsn'], $item['qty'], $item['price'], $item['tax_rate'], $item['cgst'], $item['sgst'], $item['igst'], $item['total']]);

                        // Increase inventory stock
                        if ($item['product_id']) {
                            record_stock_transaction($pdo, $company_id, $item['product_id'], 'in', $item['qty'], $item['price'], 'purchase', $purchase_id, $purchase_date, "Purchase Bill {$bill_number}");
                        }
                    }

                    // 3. Post Automatic Accounting Purchase Voucher
                    $vch_number = generate_voucher_number($pdo, $company_id, 'purchase');
                    
                    // Identify Purchase Ledger
                    $stmtPL = $pdo->prepare("SELECT id FROM ledgers WHERE company_id = ? AND code = 'LED-PURCHASE' LIMIT 1");
                    $stmtPL->execute([$company_id]);
                    $purchase_ledger_id = $stmtPL->fetchColumn() ?: 8;

                    $supplier_ledger_id = $supplier['ledger_id'] ?: 8;

                    $j_items = [
                        ['ledger_id' => $purchase_ledger_id, 'debit' => $subtotal, 'credit' => 0.00, 'desc' => "Purchase {$bill_number}"],
                    ];
                    if ($total_tax > 0) {
                        $stmtTaxL = $pdo->prepare("SELECT id FROM ledgers WHERE company_id = ? AND code = 'LED-CGST-IN' LIMIT 1");
                        $stmtTaxL->execute([$company_id]);
                        $tax_in_ledger = $stmtTaxL->fetchColumn() ?: 5;
                        $j_items[] = ['ledger_id' => $tax_in_ledger, 'debit' => $total_tax, 'credit' => 0.00, 'desc' => "Input Tax Credit (ITC)"];
                    }
                    $j_items[] = ['ledger_id' => $supplier_ledger_id, 'debit' => 0.00, 'credit' => $grand_total, 'desc' => "Supplier Bill {$bill_number}"];

                    record_journal_entry($pdo, $company_id, 'purchase', $vch_number, $purchase_date, $bill_number, "Purchase Bill {$bill_number} from {$supplier['name']}", $j_items);

                    $pdo->commit();

                    set_flash('success', "Purchase bill {$bill_number} recorded and stock updated!");
                    header("Location: " . BASE_URL . "purchases/view.php?id={$purchase_id}");
                    exit;

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Error recording purchase bill: ' . $e->getMessage();
                }
            }
        }
    }
}

// Fetch Suppliers
$stmtSupp = $pdo->prepare("SELECT id, name, company_name, state, gstin FROM parties WHERE company_id = ? AND party_type IN ('supplier', 'both') AND status = 'active' ORDER BY name ASC");
$stmtSupp->execute([$company_id]);
$suppliers = $stmtSupp->fetchAll();

// Fetch Products
$stmtProd = $pdo->prepare("SELECT id, name, sku, hsn_code, purchase_price, tax_rate, unit FROM products WHERE company_id = ? AND status = 'active' ORDER BY name ASC");
$stmtProd->execute([$company_id]);
$products = $stmtProd->fetchAll();

$next_bill_number = generate_bill_number($pdo, $company_id, $company['purchase_prefix'] ?? 'BILL');
$page_title = 'Record Purchase Bill';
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
                    <h1>Record Inward Purchase Bill</h1>
                    <p>Enter vendor supply bill, calculate Input Tax Credit and adjust inventory</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>purchases/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> All Bills
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="purchaseForm">
                <?= csrf_field() ?>

                <div class="dashboard-card mb-4">
                    <div class="dashboard-card-header">
                        <div class="dashboard-card-title">
                            <i class="fa-solid fa-truck"></i> Vendor &amp; Invoice Metadata
                        </div>
                    </div>
                    <div class="dashboard-card-body">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">Vendor / Supplier *</label>
                                <select name="party_id" class="form-select" required>
                                    <option value="">-- Choose Supplier --</option>
                                    <?php foreach ($suppliers as $s): ?>
                                        <option value="<?= $s['id'] ?>">
                                            <?= e($s['name']) ?> <?= $s['company_name'] ? '(' . e($s['company_name']) . ')' : '' ?> &bull; <?= e($s['state']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Vendor Bill # *</label>
                                <input type="text" name="bill_number" class="form-control" value="<?= e($next_bill_number) ?>" required>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Bill Date *</label>
                                <input type="date" name="purchase_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Payment Due Date *</label>
                                <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Purchase Line Items -->
                <div class="dashboard-card mb-4">
                    <div class="dashboard-card-header d-flex justify-content-between align-items-center">
                        <div class="dashboard-card-title">
                            <i class="fa-solid fa-boxes-stacked"></i> Purchased Products &amp; Supplies
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addInvoiceItemBtn">
                            <i class="fa-solid fa-plus"></i> Add Item Line
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom invoice-items-table">
                            <thead>
                                <tr>
                                    <th style="width: 32%;">Item Description</th>
                                    <th style="width: 12%;">HSN/SAC</th>
                                    <th style="width: 10%;">Qty</th>
                                    <th style="width: 14%;">Purchase Cost (<?= $sym ?>)</th>
                                    <th style="width: 14%;">GST %</th>
                                    <th style="width: 14%; text-align: right;">Total (<?= $sym ?>)</th>
                                    <th style="width: 4%;"></th>
                                </tr>
                            </thead>
                            <tbody id="invoiceItemsBody">
                                <tr class="invoice-item-row">
                                    <td>
                                        <div class="mb-1">
                                            <select class="form-select form-select-sm product-selector">
                                                <option value="">-- Choose Existing Product (Auto-Fill) --</option>
                                                <?php foreach ($products as $p): ?>
                                                    <option value="<?= $p['id'] ?>"
                                                        data-desc="<?= e($p['name']) ?>"
                                                        data-hsn="<?= e($p['hsn_code']) ?>"
                                                        data-price="<?= $p['purchase_price'] ?>"
                                                        data-tax="<?= $p['tax_rate'] ?>">
                                                        <?= e($p['name']) ?> (Cost: <?= format_currency($p['purchase_price'], $sym) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <input type="hidden" name="product_id[]" class="item-prod-id" value="">
                                        <input type="text" name="item_desc[]" class="form-control item-desc" placeholder="Product name or expense item" required>
                                    </td>
                                    <td>
                                        <input type="text" name="hsn_code[]" class="form-control item-hsn" placeholder="HSN/SAC" value="847150">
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

                    <!-- Summary Box -->
                    <div class="row justify-content-end p-4">
                        <div class="col-md-5">
                            <div class="invoice-summary-box">
                                <div class="summary-row">
                                    <span>Taxable Subtotal:</span>
                                    <span><?= $sym ?> <span id="inv_subtotal_display">0.00</span></span>
                                </div>
                                <div class="summary-row">
                                    <span>Input Tax Credit (ITC):</span>
                                    <span><?= $sym ?> <span id="inv_tax_display">0.00</span></span>
                                </div>
                                <div class="summary-row align-items-center">
                                    <span>Supplier Discount:</span>
                                    <div style="width: 140px;">
                                        <input type="number" step="0.01" name="discount_amount" id="inv_discount" class="form-control form-control-sm text-end" value="0.00">
                                    </div>
                                </div>
                                <div class="summary-row total-row">
                                    <span>Total Payable:</span>
                                    <span><?= $sym ?> <span id="inv_total_display">0.00</span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes & Submit -->
                <div class="dashboard-card mb-4">
                    <div class="dashboard-card-body">
                        <div class="mb-3">
                            <label class="form-label">Internal Purchase Notes / PO Reference</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Purchase order ref, receiving warehouse, delivery note..."></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2 border-top pt-3">
                            <a href="<?= BASE_URL ?>purchases/index.php" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-warning btn-lg font-weight-bold">
                                <i class="fa-solid fa-check"></i> Post Bill &amp; Update Inventory
                            </button>
                        </div>
                    </div>
                </div>
            </form>

        </div> <!-- Close .dashboard-content -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('invoiceItemsBody').addEventListener('change', function(e) {
        if (e.target.matches('.product-selector')) {
            const opt = e.target.selectedOptions[0];
            const row = e.target.closest('.invoice-item-row');
            if (opt && opt.value) {
                row.querySelector('.item-prod-id').value = opt.value;
                row.querySelector('.item-desc').value = opt.getAttribute('data-desc') || '';
                row.querySelector('.item-hsn').value = opt.getAttribute('data-hsn') || '847150';
                row.querySelector('.item-price').value = opt.getAttribute('data-price') || '0.00';
                row.querySelector('.item-tax').value = opt.getAttribute('data-tax') || '18';
                row.querySelector('.item-price').dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
