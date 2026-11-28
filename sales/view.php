<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Printable Tax Invoice View
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$invoice_id = (int)($_GET['id'] ?? 0);
if ($invoice_id <= 0) {
    set_flash('danger', 'Invalid invoice identifier specified.');
    header('Location: ' . BASE_URL . 'sales/index.php');
    exit;
}

// Fetch invoice and party
$stmt = $pdo->prepare("
    SELECT i.*, p.name as customer_name, p.company_name as customer_company,
           p.gstin as customer_gstin, p.pan as customer_pan, p.address as customer_address,
           p.city as customer_city, p.state as customer_state, p.pincode as customer_pincode,
           p.phone as customer_phone, p.email as customer_email
    FROM invoices i
    JOIN parties p ON i.party_id = p.id
    WHERE i.id = ? AND i.company_id = ?
    LIMIT 1
");
$stmt->execute([$invoice_id, $company_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    set_flash('danger', 'Invoice not found or access denied.');
    header('Location: ' . BASE_URL . 'sales/index.php');
    exit;
}

// Fetch invoice line items
$stmtItems = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC");
$stmtItems->execute([$invoice_id]);
$items = $stmtItems->fetchAll();

// Fetch payments recorded against this invoice
$stmtPay = $pdo->prepare("
    SELECT p.*, b.bank_name, b.account_number
    FROM payments p
    LEFT JOIN bank_accounts b ON p.bank_account_id = b.id
    WHERE p.invoice_id = ?
    ORDER BY p.payment_date DESC, p.id DESC
");
$stmtPay->execute([$invoice_id]);
$payments = $stmtPay->fetchAll();

$page_title = 'Tax Invoice ' . $invoice['invoice_number'];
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
            <?php display_flash(); ?>

            <!-- Action Toolbar (Hidden on Print) -->
            <div class="page-header btn-print-hide">
                <div class="page-title-box">
                    <h1>Tax Invoice Preview</h1>
                    <p>Standard GST compliant commercial invoice representation</p>
                </div>
                <div class="page-actions">
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="fa-solid fa-print"></i> Print / Save as PDF
                    </button>
                    <?php if ($invoice['balance_due'] > 0): ?>
                        <a href="<?= BASE_URL ?>sales/payment.php?invoice_id=<?= $invoice['id'] ?>" class="btn btn-success btn-sm">
                            <i class="fa-solid fa-money-bill-wave"></i> Record Payment
                        </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>sales/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> All Invoices
                    </a>
                </div>
            </div>

            <!-- Commercial Invoice Sheet -->
            <div class="invoice-view-wrapper">
                <!-- Header: Company & Invoice Tag -->
                <div class="invoice-top-header">
                    <div class="invoice-logo-group">
                        <h2><i class="fa-solid fa-calculator" style="color: #2563EB;"></i> <?= e($company['legal_name'] ?: $company['name']) ?></h2>
                        <p>
                            <?= e($company['address']) ?><br>
                            <?= e($company['city'] . ', ' . $company['state'] . ' - ' . $company['pincode']) ?><br>
                            <strong>GSTIN:</strong> <?= e($company['gstin'] ?: 'Unregistered') ?> &bull; <strong>PAN:</strong> <?= e($company['pan'] ?: 'N/A') ?><br>
                            <strong>Phone:</strong> <?= e($company['phone']) ?> &bull; <strong>Email:</strong> <?= e($company['email']) ?>
                        </p>
                    </div>

                    <div class="invoice-meta-group">
                        <span class="badge bg-primary text-uppercase mb-2 px-3 py-1" style="font-size: 12px; letter-spacing: 0.5px;">TAX INVOICE</span>
                        <div class="invoice-number-tag"><?= e($invoice['invoice_number']) ?></div>
                        <div style="font-size: 13.5px; color: #64748B;">
                            <div><strong>Invoice Date:</strong> <?= format_date($invoice['invoice_date']) ?></div>
                            <div><strong>Due Date:</strong> <?= format_date($invoice['due_date']) ?></div>
                            <div class="mt-2"><strong>Status:</strong> <?= get_badge($invoice['status']) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Bill To and Place of Supply -->
                <div class="invoice-bill-grid">
                    <div class="bill-block">
                        <h4>Billed To (Customer Details):</h4>
                        <div class="name"><?= e($invoice['customer_company'] ?: $invoice['customer_name']) ?></div>
                        <p>
                            <?php if ($invoice['customer_company']): ?>
                                <strong>Attn:</strong> <?= e($invoice['customer_name']) ?><br>
                            <?php endif; ?>
                            <?= e($invoice['customer_address'] ?: 'Commercial Address on File') ?><br>
                            <?= e(($invoice['customer_city'] ? $invoice['customer_city'] . ', ' : '') . $invoice['customer_state'] . ($invoice['customer_pincode'] ? ' - ' . $invoice['customer_pincode'] : '')) ?><br>
                            <strong>GSTIN:</strong> <?= e($invoice['customer_gstin'] ?: 'Unregistered / Consumer') ?><br>
                            <strong>Contact:</strong> <?= e($invoice['customer_phone'] ?: $invoice['customer_email']) ?>
                        </p>
                    </div>

                    <div class="bill-block text-md-end">
                        <h4>Place of Supply:</h4>
                        <div class="name" style="font-size: 14.5px;"><?= e($invoice['customer_state']) ?></div>
                        <p>
                            <strong>Supply Nature:</strong> <?= ($invoice['igst_amount'] > 0) ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' ?><br>
                            <strong>Payment Mode:</strong> <?= e($invoice['payment_mode']) ?><br>
                            <strong>Reverse Charge:</strong> No
                        </p>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="table-responsive mb-4">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th style="width: 5%;">#</th>
                                <th style="width: 40%;">Item &amp; Service Description</th>
                                <th style="width: 12%;">HSN/SAC</th>
                                <th style="width: 8%; text-align: center;">Qty</th>
                                <th style="width: 15%; text-align: right;">Unit Price</th>
                                <th style="width: 8%; text-align: center;">GST</th>
                                <th style="width: 12%; text-align: right;">Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $sr = 1; foreach ($items as $item): ?>
                                <tr>
                                    <td><?= $sr++ ?></td>
                                    <td>
                                        <strong><?= e($item['item_description']) ?></strong>
                                    </td>
                                    <td><code><?= e($item['hsn_code'] ?: '998311') ?></code></td>
                                    <td style="text-align: center;"><?= (float)$item['quantity'] ?></td>
                                    <td style="text-align: right;"><?= format_currency($item['unit_price'], $sym) ?></td>
                                    <td style="text-align: center;"><?= (float)$item['tax_rate'] ?>%</td>
                                    <td style="text-align: right; font-weight: 700;">
                                        <?= format_currency($item['total'], $sym) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Calculations & Summary -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="invoice-bank-card">
                            <strong><i class="fa-solid fa-building-columns text-primary me-2"></i> Remittance &amp; Bank Details:</strong>
                            <div class="mt-2" style="line-height: 1.6;">
                                <div><strong>Bank Name:</strong> <?= e($company['bank_name'] ?: 'HDFC Bank Ltd') ?></div>
                                <div><strong>Account Name:</strong> <?= e($company['legal_name'] ?: $company['name']) ?></div>
                                <div><strong>Account Number:</strong> <?= e($company['bank_account_no'] ?: '50200088129381') ?></div>
                                <div><strong>IFSC Code:</strong> <?= e($company['bank_ifsc'] ?: 'HDFC0004123') ?> &bull; <strong>Branch:</strong> <?= e($company['bank_branch'] ?: 'Corporate Branch') ?></div>
                            </div>
                        </div>

                        <?php if ($invoice['notes']): ?>
                            <div class="mt-3 p-3 bg-light rounded border" style="font-size: 13px;">
                                <strong>Remarks:</strong> <?= e($invoice['notes']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <div class="invoice-summary-box">
                            <div class="summary-row">
                                <span>Taxable Subtotal:</span>
                                <span><?= format_currency($invoice['subtotal'], $sym) ?></span>
                            </div>

                            <?php if ($invoice['discount_amount'] > 0): ?>
                                <div class="summary-row text-danger">
                                    <span>Discount Applied:</span>
                                    <span>- <?= format_currency($invoice['discount_amount'], $sym) ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($invoice['cgst_amount'] > 0): ?>
                                <div class="summary-row">
                                    <span>Central GST (CGST 9%):</span>
                                    <span><?= format_currency($invoice['cgst_amount'], $sym) ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($invoice['sgst_amount'] > 0): ?>
                                <div class="summary-row">
                                    <span>State GST (SGST 9%):</span>
                                    <span><?= format_currency($invoice['sgst_amount'], $sym) ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($invoice['igst_amount'] > 0): ?>
                                <div class="summary-row">
                                    <span>Integrated GST (IGST 18%):</span>
                                    <span><?= format_currency($invoice['igst_amount'], $sym) ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="summary-row total-row">
                                <span>Grand Total Amount:</span>
                                <span><?= format_currency($invoice['total_amount'], $sym) ?></span>
                            </div>

                            <div class="summary-row mt-2 pt-2 border-top">
                                <span class="text-success font-weight-bold">Amount Paid to Date:</span>
                                <span class="text-success font-weight-bold"><?= format_currency($invoice['paid_amount'], $sym) ?></span>
                            </div>

                            <div class="summary-row">
                                <span class="text-danger font-weight-bold">Balance Outstanding:</span>
                                <span class="text-danger font-weight-bold" style="font-size: 16px;"><?= format_currency($invoice['balance_due'], $sym) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Terms & Signatures -->
                <div class="row mt-4 pt-4 border-top">
                    <div class="col-8" style="font-size: 12.5px; color: #64748B;">
                        <strong>Terms &amp; Conditions:</strong><br>
                        <?= nl2br(e($invoice['terms'])) ?>
                    </div>
                    <div class="col-4 text-end">
                        <div style="font-size: 12px; color: #64748B; margin-bottom: 50px;">For <?= e($company['name']) ?></div>
                        <div style="border-top: 1px dashed #CBD5E1; display: inline-block; padding-top: 4px; font-weight: 700; font-size: 13px;">
                            Authorized Signatory
                        </div>
                    </div>
                </div>

                <!-- Payments History Table If Any -->
                <?php if (!empty($payments)): ?>
                    <div class="mt-5 btn-print-hide">
                        <h5 class="mb-3 font-weight-bold" style="font-size: 15px;"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i> Payment Receipt Receipts History</h5>
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Receipt Date</th>
                                    <th>Mode</th>
                                    <th>Reference / UTR</th>
                                    <th>Account Credited</th>
                                    <th style="text-align: right;">Amount Paid</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $p): ?>
                                    <tr>
                                        <td><?= format_date($p['payment_date']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= e($p['payment_mode']) ?></span></td>
                                        <td><code><?= e($p['reference_number'] ?: 'N/A') ?></code></td>
                                        <td><?= e($p['bank_name'] ?: 'Cash Register') ?></td>
                                        <td style="text-align: right; font-weight: 700; color: #10B981;">
                                            <?= format_currency($p['amount'], $sym) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
