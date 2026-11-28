<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Purchase Bill View & Voucher
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$purchase_id = (int)($_GET['id'] ?? 0);
if ($purchase_id <= 0) {
    header('Location: ' . BASE_URL . 'purchases/index.php');
    exit;
}

// Fetch purchase
$stmt = $pdo->prepare("
    SELECT pu.*, pa.name as supplier_name, pa.company_name as supplier_company,
           pa.gstin as supplier_gstin, pa.address as supplier_address, pa.city as supplier_city,
           pa.state as supplier_state, pa.phone as supplier_phone, pa.email as supplier_email
    FROM purchases pu
    JOIN parties pa ON pu.party_id = pa.id
    WHERE pu.id = ? AND pu.company_id = ?
    LIMIT 1
");
$stmt->execute([$purchase_id, $company_id]);
$purchase = $stmt->fetch();

if (!$purchase) {
    set_flash('danger', 'Purchase bill not found.');
    header('Location: ' . BASE_URL . 'purchases/index.php');
    exit;
}

// Fetch items
$stmtItems = $pdo->prepare("SELECT * FROM purchase_items WHERE purchase_id = ? ORDER BY id ASC");
$stmtItems->execute([$purchase_id]);
$items = $stmtItems->fetchAll();

// Fetch payments
$stmtPay = $pdo->prepare("
    SELECT p.*, b.bank_name
    FROM payments p
    LEFT JOIN bank_accounts b ON p.bank_account_id = b.id
    WHERE p.purchase_id = ?
    ORDER BY p.payment_date DESC
");
$stmtPay->execute([$purchase_id]);
$payments = $stmtPay->fetchAll();

$page_title = 'Purchase Bill ' . $purchase['bill_number'];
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

            <div class="page-header btn-print-hide">
                <div class="page-title-box">
                    <h1>Purchase Bill Voucher</h1>
                    <p>Inward procurement voucher &amp; input tax credit breakdown</p>
                </div>
                <div class="page-actions">
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="fa-solid fa-print"></i> Print Voucher
                    </button>
                    <?php if ($purchase['balance_due'] > 0): ?>
                        <a href="<?= BASE_URL ?>purchases/payment.php?purchase_id=<?= $purchase['id'] ?>" class="btn btn-danger btn-sm">
                            <i class="fa-solid fa-money-bill-wave"></i> Disburse Payment
                        </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>purchases/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> All Bills
                    </a>
                </div>
            </div>

            <!-- Bill Voucher Sheet -->
            <div class="invoice-view-wrapper">
                <div class="invoice-top-header">
                    <div class="invoice-logo-group">
                        <span class="badge bg-warning text-dark text-uppercase mb-2 px-3 py-1" style="font-size: 11px; letter-spacing: 0.5px;">PURCHASE BILL VOUCHER</span>
                        <h2><?= e($purchase['supplier_company'] ?: $purchase['supplier_name']) ?></h2>
                        <p>
                            <?= e($purchase['supplier_address'] ?: 'Supplier address on record') ?><br>
                            <?= e($purchase['supplier_city'] ? $purchase['supplier_city'] . ', ' : '') ?><?= e($purchase['supplier_state']) ?><br>
                            <strong>GSTIN:</strong> <?= e($purchase['supplier_gstin'] ?: 'Unregistered') ?> &bull; <strong>Contact:</strong> <?= e($purchase['supplier_phone']) ?>
                        </p>
                    </div>

                    <div class="invoice-meta-group">
                        <div class="invoice-number-tag" style="color: #D97706;"><?= e($purchase['bill_number']) ?></div>
                        <div style="font-size: 13.5px; color: #64748B;">
                            <div><strong>Bill Date:</strong> <?= format_date($purchase['purchase_date']) ?></div>
                            <div><strong>Due Date:</strong> <?= format_date($purchase['due_date']) ?></div>
                            <div class="mt-2"><strong>Status:</strong> <?= get_badge($purchase['status']) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Recipient Info (Our Company) -->
                <div class="invoice-bill-grid">
                    <div class="bill-block">
                        <h4>Received By (Buyer):</h4>
                        <div class="name"><?= e($company['legal_name'] ?: $company['name']) ?></div>
                        <p>
                            <?= e($company['address']) ?><br>
                            <?= e($company['city'] . ', ' . $company['state']) ?><br>
                            <strong>GSTIN:</strong> <?= e($company['gstin']) ?>
                        </p>
                    </div>
                    <div class="bill-block text-md-end">
                        <h4>Input Tax Credit (ITC):</h4>
                        <div class="name text-success" style="font-size: 14.5px;">Eligible for 100% ITC</div>
                        <p>
                            <strong>Payment Mode:</strong> <?= e($purchase['payment_mode']) ?><br>
                            <strong>Warehouse Receiving:</strong> Completed
                        </p>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="table-responsive mb-4">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th style="width: 5%;">#</th>
                                <th style="width: 45%;">Item / Description</th>
                                <th style="width: 15%;">HSN/SAC</th>
                                <th style="width: 10%; text-align: center;">Qty</th>
                                <th style="width: 15%; text-align: right;">Unit Cost</th>
                                <th style="width: 10%; text-align: right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $sr = 1; foreach ($items as $item): ?>
                                <tr>
                                    <td><?= $sr++ ?></td>
                                    <td><strong><?= e($item['item_description']) ?></strong></td>
                                    <td><code><?= e($item['hsn_code'] ?: '847150') ?></code></td>
                                    <td style="text-align: center;"><?= (float)$item['quantity'] ?></td>
                                    <td style="text-align: right;"><?= format_currency($item['unit_price'], $sym) ?></td>
                                    <td style="text-align: right; font-weight: 700;"><?= format_currency($item['total'], $sym) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Summary Row -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <?php if ($purchase['notes']): ?>
                            <div class="p-3 bg-light rounded border" style="font-size: 13px;">
                                <strong>Remarks:</strong> <?= e($purchase['notes']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <div class="invoice-summary-box">
                            <div class="summary-row">
                                <span>Subtotal Cost:</span>
                                <span><?= format_currency($purchase['subtotal'], $sym) ?></span>
                            </div>
                            <div class="summary-row text-success">
                                <span>Total Input GST (ITC):</span>
                                <span>+ <?= format_currency($purchase['tax_amount'], $sym) ?></span>
                            </div>
                            <div class="summary-row total-row">
                                <span>Total Bill Amount:</span>
                                <span><?= format_currency($purchase['total_amount'], $sym) ?></span>
                            </div>
                            <div class="summary-row mt-2 pt-2 border-top text-success">
                                <span>Amount Disbursed:</span>
                                <span><?= format_currency($purchase['paid_amount'], $sym) ?></span>
                            </div>
                            <div class="summary-row text-danger font-weight-bold" style="font-size: 16px;">
                                <span>Balance Payable:</span>
                                <span><?= format_currency($purchase['balance_due'], $sym) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payments Made If Any -->
                <?php if (!empty($payments)): ?>
                    <div class="mt-5 btn-print-hide">
                        <h5 class="mb-3 font-weight-bold" style="font-size: 15px;"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Payment Disbursements to Vendor</h5>
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Mode</th>
                                    <th>Reference #</th>
                                    <th>Disbursed From</th>
                                    <th style="text-align: right;">Amount Paid</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $pay): ?>
                                    <tr>
                                        <td><?= format_date($pay['payment_date']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= e($pay['payment_mode']) ?></span></td>
                                        <td><code><?= e($pay['reference_number'] ?: 'N/A') ?></code></td>
                                        <td><?= e($pay['bank_name'] ?: 'Cash Register') ?></td>
                                        <td style="text-align: right; font-weight: 700; color: #EF4444;">
                                            <?= format_currency($pay['amount'], $sym) ?>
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
