<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Executive SaaS Dashboard
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$stats = get_dashboard_stats($pdo, $company_id);
$chartData = get_cash_flow_monthly($pdo, $company_id);
$donutData = get_sales_category_breakdown($pdo, $company_id);

// Fetch recent 5 invoices
$stmtInv = $pdo->prepare("
    SELECT i.*, p.name as customer_name, p.company_name as customer_company
    FROM invoices i
    JOIN parties p ON i.party_id = p.id
    WHERE i.company_id = ?
    ORDER BY i.id DESC
    LIMIT 5
");
$stmtInv->execute([$company_id]);
$recent_invoices = $stmtInv->fetchAll();

// Fetch recent 5 journal vouchers
$stmtVch = $pdo->prepare("
    SELECT * FROM journal_entries
    WHERE company_id = ?
    ORDER BY id DESC
    LIMIT 5
");
$stmtVch->execute([$company_id]);
$recent_vouchers = $stmtVch->fetchAll();

// Fetch low stock items
$stmtLowStock = $pdo->prepare("
    SELECT * FROM products
    WHERE company_id = ? AND item_type = 'product' AND current_stock <= min_stock_alert AND status = 'active'
    ORDER BY current_stock ASC
    LIMIT 4
");
$stmtLowStock->execute([$company_id]);
$low_stock_items = $stmtLowStock->fetchAll();

$page_title = 'Executive Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> | <?= APP_NAME ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Main & Dashboard CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/responsive.css">
</head>
<body>

<div class="dashboard-layout">
    <!-- Sidebar Include -->
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="dashboard-main">
        <!-- Topbar Include -->
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <div class="dashboard-content">
            <?php display_flash(); ?>

            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title-box">
                    <h1>Financial Dashboard</h1>
                    <p>Overview of <?= e($company['name']) ?> &bull; FY <?= date('Y', strtotime($company['financial_year_start'])) ?>-<?= date('y', strtotime($company['financial_year_start'] . ' +1 year')) ?></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>sales/create.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-file-invoice"></i> Create Invoice
                    </a>
                    <a href="<?= BASE_URL ?>reports/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-chart-line"></i> Full Reports
                    </a>
                </div>
            </div>

            <!-- Quick Action Shortcuts Bar -->
            <div class="quick-actions-bar">
                <div class="quick-actions-label">
                    <i class="fa-solid fa-bolt text-primary"></i>
                    <span>Quick Workflows:</span>
                </div>
                <div class="quick-action-btns">
                    <a href="<?= BASE_URL ?>sales/create.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-plus text-primary"></i> Sales Invoice
                    </a>
                    <a href="<?= BASE_URL ?>purchases/create.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-plus text-warning"></i> Purchase Bill
                    </a>
                    <a href="<?= BASE_URL ?>accounting/journal_create.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-book text-info"></i> Journal Entry
                    </a>
                    <a href="<?= BASE_URL ?>banking/transactions.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-money-bill-transfer text-success"></i> Fund Transfer
                    </a>
                    <a href="<?= BASE_URL ?>customers/create.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-user-plus text-secondary"></i> Add Party
                    </a>
                </div>
            </div>

            <!-- 8 Key Financial Metrics Grid -->
            <div class="metrics-grid">
                <!-- Total Sales -->
                <div class="metric-card">
                    <div class="metric-header">
                        <span class="metric-title">Total Sales Revenue</span>
                        <div class="metric-icon-box"><i class="fa-solid fa-chart-line"></i></div>
                    </div>
                    <div class="metric-value"><?= format_currency($stats['total_sales'], $sym) ?></div>
                    <div class="metric-subtitle text-success">
                        <i class="fa-solid fa-arrow-trend-up"></i> Billed Invoices
                    </div>
                </div>

                <!-- Total Purchases -->
                <div class="metric-card warning">
                    <div class="metric-header">
                        <span class="metric-title">Total Purchases</span>
                        <div class="metric-icon-box warning"><i class="fa-solid fa-cart-shopping"></i></div>
                    </div>
                    <div class="metric-value"><?= format_currency($stats['total_purchases'], $sym) ?></div>
                    <div class="metric-subtitle text-muted">
                        <i class="fa-solid fa-file-invoice"></i> Cost of Supplies
                    </div>
                </div>

                <!-- Net Operating Profit -->
                <div class="metric-card <?= $stats['is_profit'] ? 'success' : 'danger' ?>">
                    <div class="metric-header">
                        <span class="metric-title">Net Operating Profit</span>
                        <div class="metric-icon-box <?= $stats['is_profit'] ? 'success' : 'danger' ?>">
                            <i class="fa-solid <?= $stats['is_profit'] ? 'fa-scale-balanced' : 'fa-triangle-exclamation' ?>"></i>
                        </div>
                    </div>
                    <div class="metric-value" style="color: <?= $stats['is_profit'] ? '#10B981' : '#EF4444' ?>;">
                        <?= format_currency($stats['net_profit'], $sym) ?>
                    </div>
                    <div class="metric-subtitle">
                        <?= $stats['is_profit'] ? '<span class="text-success"><i class="fa-solid fa-arrow-up"></i> Operating Surplus</span>' : '<span class="text-danger"><i class="fa-solid fa-arrow-down"></i> Operating Deficit</span>' ?>
                    </div>
                </div>

                <!-- Bank & Cash Balance -->
                <div class="metric-card info">
                    <div class="metric-header">
                        <span class="metric-title">Liquid Cash &amp; Bank</span>
                        <div class="metric-icon-box info"><i class="fa-solid fa-building-columns"></i></div>
                    </div>
                    <div class="metric-value"><?= format_currency($stats['bank_balance'], $sym) ?></div>
                    <div class="metric-subtitle text-info">
                        <i class="fa-solid fa-wallet"></i> Available Funds
                    </div>
                </div>

                <!-- Accounts Receivable -->
                <div class="metric-card">
                    <div class="metric-header">
                        <span class="metric-title">Accounts Receivable</span>
                        <div class="metric-icon-box"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                    </div>
                    <div class="metric-value" style="color:#2563EB;"><?= format_currency($stats['receivables'], $sym) ?></div>
                    <div class="metric-subtitle text-muted">
                        Pending from customers
                    </div>
                </div>

                <!-- Accounts Payable -->
                <div class="metric-card danger">
                    <div class="metric-header">
                        <span class="metric-title">Accounts Payable</span>
                        <div class="metric-icon-box danger"><i class="fa-solid fa-receipt"></i></div>
                    </div>
                    <div class="metric-value" style="color:#EF4444;"><?= format_currency($stats['payables'], $sym) ?></div>
                    <div class="metric-subtitle text-danger">
                        Due to suppliers
                    </div>
                </div>

                <!-- Operating Expenses -->
                <div class="metric-card warning">
                    <div class="metric-header">
                        <span class="metric-title">Operating Expenses</span>
                        <div class="metric-icon-box warning"><i class="fa-solid fa-money-bill-wave"></i></div>
                    </div>
                    <div class="metric-value"><?= format_currency($stats['total_expenses'], $sym) ?></div>
                    <div class="metric-subtitle text-muted">
                        Rent, Utilities, Staff
                    </div>
                </div>

                <!-- Active Parties & Stock Alerts -->
                <div class="metric-card <?= $stats['low_stock_count'] > 0 ? 'warning' : 'info' ?>">
                    <div class="metric-header">
                        <span class="metric-title">Inventory &amp; Parties</span>
                        <div class="metric-icon-box <?= $stats['low_stock_count'] > 0 ? 'warning' : 'info' ?>">
                            <i class="fa-solid <?= $stats['low_stock_count'] > 0 ? 'fa-box-open' : 'fa-users' ?>"></i>
                        </div>
                    </div>
                    <div class="metric-value">
                        <?= $stats['total_parties'] ?> <span style="font-size: 14px; font-weight: normal; color: #64748B;">Parties</span>
                    </div>
                    <div class="metric-subtitle <?= $stats['low_stock_count'] > 0 ? 'text-warning font-weight-bold' : 'text-muted' ?>">
                        <?= $stats['low_stock_count'] > 0 ? "<i class='fa-solid fa-triangle-exclamation'></i> {$stats['low_stock_count']} items low stock" : "<i class='fa-solid fa-check'></i> Stock healthy" ?>
                    </div>
                </div>
            </div>

            <!-- Interactive Charts Grid -->
            <div class="charts-grid">
                <!-- Chart 1: Cash Flow (Sales vs Purchases) -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div class="dashboard-card-title">
                            <i class="fa-solid fa-chart-column"></i>
                            <span>Financial Trends: Sales vs Purchases</span>
                        </div>
                        <span class="badge bg-light text-dark border">Last 6 Months</span>
                    </div>
                    <div class="dashboard-card-body" style="height: 320px; position: relative;">
                        <canvas id="cashFlowChart"
                            data-labels='<?= json_encode($chartData['labels']) ?>'
                            data-income='<?= json_encode($chartData['sales']) ?>'
                            data-expenses='<?= json_encode($chartData['purchases']) ?>'>
                        </canvas>
                    </div>
                </div>

                <!-- Chart 2: Category Breakdown Donut -->
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <div class="dashboard-card-title">
                            <i class="fa-solid fa-chart-pie"></i>
                            <span>Revenue by Category</span>
                        </div>
                    </div>
                    <div class="dashboard-card-body" style="height: 320px; position: relative;">
                        <canvas id="expenseDonutChart"
                            data-labels='<?= json_encode($donutData['labels']) ?>'
                            data-values='<?= json_encode($donutData['data']) ?>'
                            data-colors='<?= json_encode($donutData['colors']) ?>'>
                        </canvas>
                    </div>
                </div>
            </div>

            <!-- Tables Section: Recent Invoices & Recent Journal Vouchers -->
            <div class="row g-4">
                <!-- Recent Invoices Table -->
                <div class="col-lg-7">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div class="dashboard-card-title">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                                <span>Recent Sales Invoices</span>
                            </div>
                            <a href="<?= BASE_URL ?>sales/index.php" class="btn btn-outline-primary btn-sm">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Invoice #</th>
                                        <th>Customer</th>
                                        <th>Date</th>
                                        <th style="text-align: right;">Amount</th>
                                        <th style="text-align: center;">Status</th>
                                        <th style="text-align: center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_invoices)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No sales invoices recorded yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_invoices as $inv): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?= BASE_URL ?>sales/view.php?id=<?= $inv['id'] ?>" style="font-weight: 700;">
                                                        <?= e($inv['invoice_number']) ?>
                                                    </a>
                                                </td>
                                                <td>
                                                    <strong><?= e($inv['customer_company'] ?: $inv['customer_name']) ?></strong>
                                                </td>
                                                <td><?= format_date($inv['invoice_date']) ?></td>
                                                <td style="text-align: right; font-weight: 700;">
                                                    <?= format_currency($inv['total_amount'], $sym) ?>
                                                </td>
                                                <td style="text-align: center;">
                                                    <?= get_badge($inv['status']) ?>
                                                </td>
                                                <td style="text-align: center;">
                                                    <a href="<?= BASE_URL ?>sales/view.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline" title="View & Print">
                                                        <i class="fa-solid fa-eye text-primary"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Journal Entries -->
                <div class="col-lg-5">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div class="dashboard-card-title">
                                <i class="fa-solid fa-receipt"></i>
                                <span>Recent Accounting Vouchers</span>
                            </div>
                            <a href="<?= BASE_URL ?>accounting/journal.php" class="btn btn-outline-primary btn-sm">Day Book</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Voucher #</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th style="text-align: right;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_vouchers)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">No vouchers entered yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_vouchers as $v): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= e($v['voucher_number']) ?></strong>
                                                    <div style="font-size: 11.5px; color: #64748B;"><?= e(substr($v['narration'] ?? '', 0, 28)) ?>...</div>
                                                </td>
                                                <td><?= get_badge($v['voucher_type']) ?></td>
                                                <td><?= format_date($v['entry_date']) ?></td>
                                                <td style="text-align: right; font-weight: 700;">
                                                    <?= format_currency($v['total_debit'], $sym) ?>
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

            <!-- Low Stock Warnings If Any -->
            <?php if (!empty($low_stock_items)): ?>
                <div class="mt-4">
                    <div class="alert alert-warning d-flex align-items-center justify-content-between p-3 rounded-3 shadow-sm" role="alert">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fa-solid fa-triangle-exclamation fs-4"></i>
                            <div>
                                <strong>Inventory Alert:</strong> The following products are below minimum re-order threshold:
                                <div class="mt-1" style="font-size: 13px;">
                                    <?php foreach ($low_stock_items as $l): ?>
                                        <span class="badge bg-light text-dark border me-2">
                                            <?= e($l['name']) ?>: <strong><?= $l['current_stock'] ?> <?= $l['unit'] ?> left</strong> (Min: <?= $l['min_stock_alert'] ?>)
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <a href="<?= BASE_URL ?>purchases/create.php" class="btn btn-warning btn-sm" style="font-weight: 700;">
                            <i class="fa-solid fa-cart-plus"></i> Reorder Stock
                        </a>
                    </div>
                </div>
            <?php endif; ?>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
