<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Financial Reports Centre
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

// Quick Stats for the index page
$fy_start = date('Y-04-01');
if (date('n') < 4) $fy_start = (date('Y')-1) . '-04-01';
$fy_end   = date('Y-03-31', strtotime('+1 year', strtotime($fy_start)));

$stmtSales = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE company_id=? AND status!='cancelled' AND invoice_date BETWEEN ? AND ?");
$stmtSales->execute([$company_id, $fy_start, $fy_end]);
$fy_sales = (float)$stmtSales->fetchColumn();

$stmtPurch = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM purchases WHERE company_id=? AND purchase_date BETWEEN ? AND ?");
$stmtPurch->execute([$company_id, $fy_start, $fy_end]);
$fy_purchases = (float)$stmtPurch->fetchColumn();

$fy_profit = $fy_sales - $fy_purchases;

$page_title = 'Financial Reports Centre';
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
                    <h1>Financial Reports</h1>
                    <p>Statutory financial statements, analytics, and data exports for <?= e($company['name']) ?></p>
                </div>
            </div>

            <!-- FY Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-sm-4">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">FY Total Revenue</span>
                            <div class="stat-icon icon-success"><i class="fa-solid fa-chart-line"></i></div>
                        </div>
                        <div class="stat-value text-success"><?= format_currency($fy_sales, $sym) ?></div>
                        <div class="stat-subtext">FY <?= date('Y', strtotime($fy_start)) ?>-<?= date('y', strtotime($fy_end)) ?></div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">FY Total Purchases</span>
                            <div class="stat-icon icon-danger"><i class="fa-solid fa-cart-shopping"></i></div>
                        </div>
                        <div class="stat-value text-danger"><?= format_currency($fy_purchases, $sym) ?></div>
                        <div class="stat-subtext">Cost of goods &amp; services</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Net Profit / (Loss)</span>
                            <div class="stat-icon <?= $fy_profit >= 0 ? 'icon-success' : 'icon-danger' ?>"><i class="fa-solid fa-scale-balanced"></i></div>
                        </div>
                        <div class="stat-value <?= $fy_profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_currency($fy_profit, $sym) ?></div>
                        <div class="stat-subtext"><?= $fy_profit >= 0 ? 'Profitable Year' : 'Net Loss — Review Expenses' ?></div>
                    </div>
                </div>
            </div>

            <!-- Report Card Grid -->
            <div class="row g-3">
                <?php
                $reports = [
                    ['title'=>'Profit &amp; Loss Statement', 'desc'=>'Trading account, gross profit, indirect expenses and net profit/loss for any date range.', 'icon'=>'fa-chart-line', 'color'=>'icon-success', 'url'=>'profit_loss.php'],
                    ['title'=>'Balance Sheet', 'desc'=>'Assets, liabilities, and capital position. Verifies that double-entry books balance.', 'icon'=>'fa-scale-balanced', 'color'=>'icon-primary', 'url'=>'balance_sheet.php'],
                    ['title'=>'Trial Balance', 'desc'=>'All ledger accounts with debit/credit columns verifying mathematical balance.', 'icon'=>'fa-list-check', 'color'=>'icon-info', 'url'=>'trial_balance.php'],
                    ['title'=>'Cash Flow Statement', 'desc'=>'Monthly inflows vs outflows — receipts from customers and payments to suppliers.', 'icon'=>'fa-arrow-trend-up', 'color'=>'icon-warning', 'url'=>'cash_flow.php'],
                    ['title'=>'Sales Invoice Export', 'desc'=>'Download all sales invoices for any date range as a CSV spreadsheet.', 'icon'=>'fa-file-csv', 'color'=>'icon-success', 'url'=>'export_csv.php?type=invoices'],
                    ['title'=>'Purchase Bills Export', 'desc'=>'Download all purchase bills for any date range as a CSV spreadsheet.', 'icon'=>'fa-file-csv', 'color'=>'icon-warning', 'url'=>'export_csv.php?type=purchases'],
                ];
                foreach ($reports as $r): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="chart-card h-100 p-4" style="cursor:pointer;" onclick="window.location='<?= BASE_URL ?>reports/<?= $r['url'] ?>'">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="stat-icon <?= $r['color'] ?>" style="width:50px;height:50px;border-radius:12px;font-size:22px; flex-shrink:0;">
                                <i class="fa-solid <?= $r['icon'] ?>"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-bold" style="font-size:15px;"><?= $r['title'] ?></h4>
                            </div>
                        </div>
                        <p class="small text-muted mb-3"><?= $r['desc'] ?></p>
                        <a href="<?= BASE_URL ?>reports/<?= $r['url'] ?>" class="btn btn-outline btn-sm w-100">
                            Open Report <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
