<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Party Profile & Financial Statement View
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$party_id = (int)($_GET['id'] ?? 0);
if ($party_id <= 0) {
    set_flash('danger', 'Invalid party identifier specified.');
    header('Location: ' . BASE_URL . 'customers/index.php');
    exit;
}

// Fetch party details
$stmt = $pdo->prepare("SELECT * FROM parties WHERE id = ? AND company_id = ? LIMIT 1");
$stmt->execute([$party_id, $company_id]);
$party = $stmt->fetch();

if (!$party) {
    set_flash('danger', 'Party record not found or access denied.');
    header('Location: ' . BASE_URL . 'customers/index.php');
    exit;
}

// Fetch customer sales invoices
$stmtInv = $pdo->prepare("SELECT * FROM invoices WHERE party_id = ? AND company_id = ? ORDER BY invoice_date DESC");
$stmtInv->execute([$party_id, $company_id]);
$invoices = $stmtInv->fetchAll();

// Fetch supplier purchase bills
$stmtPur = $pdo->prepare("SELECT * FROM purchases WHERE party_id = ? AND company_id = ? ORDER BY purchase_date DESC");
$stmtPur->execute([$party_id, $company_id]);
$purchases = $stmtPur->fetchAll();

// Fetch payments log
$stmtPay = $pdo->prepare("SELECT * FROM payments WHERE party_id = ? AND company_id = ? ORDER BY payment_date DESC");
$stmtPay->execute([$party_id, $company_id]);
$payments = $stmtPay->fetchAll();

// Calculate total sales, purchases, balance
$total_invoiced = array_sum(array_column($invoices, 'total_amount'));
$total_inv_balance = array_sum(array_column($invoices, 'balance_due'));
$total_purchased = array_sum(array_column($purchases, 'total_amount'));
$total_pur_balance = array_sum(array_column($purchases, 'balance_due'));

$page_title = $party['name'] . ' – Statement';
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

            <div class="page-header">
                <div class="page-title-box">
                    <h1><?= e($party['company_name'] ?: $party['name']) ?></h1>
                    <p><?= get_badge($party['party_type']) ?> &bull; GSTIN: <strong><?= e($party['gstin'] ?: 'Unregistered') ?></strong></p>
                </div>
                <div class="page-actions">
                    <?php if (in_array($party['party_type'], ['customer', 'both'])): ?>
                        <a href="<?= BASE_URL ?>sales/create.php" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-file-invoice"></i> Issue Invoice
                        </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>customers/edit.php?id=<?= $party['id'] ?>" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-pen"></i> Edit Profile
                    </a>
                    <a href="<?= BASE_URL ?>customers/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> All Parties
                    </a>
                </div>
            </div>

            <!-- Profile Summary & Balance Cards -->
            <div class="row g-4 mb-4">
                <div class="col-lg-4">
                    <div class="dashboard-card h-100">
                        <div class="dashboard-card-header">
                            <div class="dashboard-card-title">
                                <i class="fa-solid fa-address-card"></i> Contact Information
                            </div>
                        </div>
                        <div class="dashboard-card-body" style="font-size: 13.5px; line-height: 1.8;">
                            <div><strong>Contact Person:</strong> <?= e($party['name']) ?></div>
                            <?php if ($party['company_name']): ?>
                                <div><strong>Company:</strong> <?= e($party['company_name']) ?></div>
                            <?php endif; ?>
                            <div><strong>Phone:</strong> <?= e($party['phone'] ?: '—') ?></div>
                            <div><strong>Email:</strong> <?= e($party['email'] ?: '—') ?></div>
                            <div><strong>PAN Number:</strong> <?= e($party['pan'] ?: '—') ?></div>
                            <div class="mt-2 pt-2 border-top">
                                <strong>Address:</strong><br>
                                <?= e($party['address'] ?: 'No address specified') ?><br>
                                <?= e($party['city'] ? $party['city'] . ', ' : '') ?><?= e($party['state']) ?><?= $party['pincode'] ? ' - ' . e($party['pincode']) : '' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="metric-card">
                                <div class="metric-title">Total Sales Invoiced</div>
                                <div class="metric-value"><?= format_currency($total_invoiced, $sym) ?></div>
                                <div class="metric-subtitle text-muted"><?= count($invoices) ?> Invoices</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="metric-card warning">
                                <div class="metric-title">Total Purchases</div>
                                <div class="metric-value"><?= format_currency($total_purchased, $sym) ?></div>
                                <div class="metric-subtitle text-muted"><?= count($purchases) ?> Bills</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="metric-card <?= ($total_inv_balance > 0) ? 'danger' : 'success' ?>">
                                <div class="metric-title">Outstanding Receivable</div>
                                <div class="metric-value" style="color: <?= ($total_inv_balance > 0) ? '#EF4444' : '#10B981' ?>;">
                                    <?= format_currency($total_inv_balance, $sym) ?>
                                </div>
                                <div class="metric-subtitle"><?= ($total_inv_balance > 0) ? 'Due from Customer' : 'No Overdue Balance' ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Invoices Ledger Tab -->
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div class="dashboard-card-title">
                                <i class="fa-solid fa-file-invoice"></i> Sales Invoices for this Party
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Invoice #</th>
                                        <th>Date</th>
                                        <th style="text-align: right;">Amount</th>
                                        <th style="text-align: right;">Balance</th>
                                        <th style="text-align: center;">Status</th>
                                        <th style="text-align: center;">View</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($invoices)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-3 text-muted">No invoices generated for this party yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($invoices as $inv): ?>
                                            <tr>
                                                <td><strong><?= e($inv['invoice_number']) ?></strong></td>
                                                <td><?= format_date($inv['invoice_date']) ?></td>
                                                <td style="text-align: right;"><?= format_currency($inv['total_amount'], $sym) ?></td>
                                                <td style="text-align: right; font-weight:700; color:<?= $inv['balance_due'] > 0 ? '#EF4444' : '#10B981' ?>;">
                                                    <?= format_currency($inv['balance_due'], $sym) ?>
                                                </td>
                                                <td style="text-align: center;"><?= get_badge($inv['status']) ?></td>
                                                <td style="text-align: center;">
                                                    <a href="<?= BASE_URL ?>sales/view.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline"><i class="fa-solid fa-eye text-primary"></i></a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
