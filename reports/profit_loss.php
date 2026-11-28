<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Profit & Loss Statement
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

// Default to current financial year (April - March)
$cur_month = (int)date('n');
$cur_year  = (int)date('Y');
$default_from = ($cur_month >= 4 ? $cur_year : $cur_year - 1) . '-04-01';
$default_to   = ($cur_month >= 4 ? $cur_year + 1 : $cur_year) . '-03-31';

$from_date = $_GET['from'] ?? $default_from;
$to_date   = $_GET['to']   ?? $default_to;

// ── Revenue ─────────────────────────────────────────────────────────────────
$stmtSales = $pdo->prepare("
    SELECT COALESCE(SUM(subtotal),0) as gross_sales, COALESCE(SUM(tax_amount),0) as sales_tax
    FROM invoices WHERE company_id=? AND status!='cancelled' AND invoice_date BETWEEN ? AND ?
");
$stmtSales->execute([$company_id, $from_date, $to_date]);
$sales = $stmtSales->fetch();

// ── Cost of Goods Sold (Purchases) ─────────────────────────────────────────
$stmtCOGS = $pdo->prepare("
    SELECT COALESCE(SUM(subtotal),0) as cogs, COALESCE(SUM(tax_amount),0) as purchase_tax
    FROM purchases WHERE company_id=? AND purchase_date BETWEEN ? AND ?
");
$stmtCOGS->execute([$company_id, $from_date, $to_date]);
$cogs = $stmtCOGS->fetch();

// ── Expense Ledger Totals ───────────────────────────────────────────────────
$stmtExpenses = $pdo->prepare("
    SELECT l.name, l.current_balance, ag.name as group_name
    FROM ledgers l
    JOIN account_groups ag ON l.group_id = ag.id
    WHERE l.company_id = ? AND ag.nature = 'expense' AND l.current_balance != 0
    ORDER BY ag.name, l.name
");
$stmtExpenses->execute([$company_id]);
$expense_ledgers = $stmtExpenses->fetchAll();
$total_indirect_expenses = array_sum(array_column($expense_ledgers, 'current_balance'));

// ── P&L Computation ─────────────────────────────────────────────────────────
$gross_sales      = (float)$sales['gross_sales'];
$cost_of_sales    = (float)$cogs['cogs'];
$gross_profit     = $gross_sales - $cost_of_sales;
$net_profit       = $gross_profit - $total_indirect_expenses;
$gross_margin_pct = $gross_sales > 0 ? round(($gross_profit / $gross_sales) * 100, 2) : 0;

$page_title = 'Profit & Loss Statement';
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
    <style>
        .pl-table { width:100%; border-collapse:collapse; font-size:13.5px; }
        .pl-table td, .pl-table th { padding:9px 14px; border-bottom:1px solid #F1F5F9; }
        .pl-table .section-head { background:#2563EB; color:#fff; font-weight:700; padding:9px 14px; }
        .pl-table .subtotal-row { background:#F8FAFC; font-weight:600; }
        .pl-table .total-row { background:#EFF6FF; font-weight:700; font-size:14.5px; }
        .pl-table .profit-row { background:#F0FDF4; font-weight:800; font-size:15px; color:#15803D; }
        .pl-table .loss-row { background:#FEF2F2; font-weight:800; font-size:15px; color:#DC2626; }
        .pl-table td.amount { text-align:right; }
        @media print { .btn-print-hide { display:none !important; } }
    </style>
</head>
<body>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
        <div class="dashboard-content">

            <div class="page-header">
                <div class="page-title-box">
                    <h1>Profit &amp; Loss Statement</h1>
                    <p>Trading account with gross profit and net profit computation</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>reports/index.php" class="btn btn-outline btn-sm btn-print-hide"><i class="fa-solid fa-arrow-left"></i> Reports</a>
                    <button onclick="window.print()" class="btn btn-primary btn-sm btn-print-hide"><i class="fa-solid fa-print"></i> Print</button>
                </div>
            </div>

            <!-- Date Filter -->
            <div class="chart-card mb-4 btn-print-hide">
                <div class="p-3">
                    <form method="GET" class="row g-2 align-items-center">
                        <div class="col-auto"><label class="col-form-label fw-semibold">From:</label></div>
                        <div class="col-auto"><input type="date" name="from" class="form-control form-control-sm" value="<?= htmlspecialchars($from_date) ?>"></div>
                        <div class="col-auto"><label class="col-form-label fw-semibold">To:</label></div>
                        <div class="col-auto"><input type="date" name="to" class="form-control form-control-sm" value="<?= htmlspecialchars($to_date) ?>"></div>
                        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm">Generate</button></div>
                    </form>
                </div>
            </div>

            <!-- Company Header for Print -->
            <div class="chart-card mb-4" style="border:2px solid #2563EB;">
                <div class="p-4 text-center">
                    <h2 class="fw-bold mb-1"><?= e($company['legal_name'] ?: $company['name']) ?></h2>
                    <div class="text-muted small"><?= e($company['address']) ?></div>
                    <h4 class="mt-2 mb-0 text-primary fw-bold">PROFIT &amp; LOSS STATEMENT</h4>
                    <div class="small text-muted">For the period: <strong><?= format_date($from_date) ?></strong> to <strong><?= format_date($to_date) ?></strong></div>
                </div>
            </div>

            <!-- P&L Table -->
            <div class="row g-4 mb-4">
                <!-- DEBIT side: Expenses & Losses -->
                <div class="col-lg-6">
                    <div class="chart-card">
                        <table class="pl-table">
                            <thead><tr><td class="section-head" colspan="2">Dr. — Expenditure</td></tr></thead>
                            <tbody>
                                <tr><td class="section-head" colspan="2" style="background:#334155;">Cost of Revenue (Direct Costs)</td></tr>
                                <tr>
                                    <td>Opening Stock</td>
                                    <td class="amount">0.00</td>
                                </tr>
                                <tr>
                                    <td>Purchases (Net of Returns)</td>
                                    <td class="amount"><?= format_currency($cost_of_sales, $sym) ?></td>
                                </tr>
                                <tr class="subtotal-row">
                                    <td>Total Cost of Goods Sold</td>
                                    <td class="amount"><?= format_currency($cost_of_sales, $sym) ?></td>
                                </tr>

                                <tr><td class="section-head" colspan="2" style="background:#334155;">Indirect Expenses</td></tr>
                                <?php if (empty($expense_ledgers)): ?>
                                    <tr><td colspan="2" class="text-muted text-center py-3">No expense ledger entries recorded.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($expense_ledgers as $exp): ?>
                                    <tr>
                                        <td><?= e($exp['name']) ?></td>
                                        <td class="amount"><?= format_currency($exp['current_balance'], $sym) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <tr class="subtotal-row">
                                    <td>Total Indirect Expenses</td>
                                    <td class="amount"><?= format_currency($total_indirect_expenses, $sym) ?></td>
                                </tr>

                                <?php if ($net_profit >= 0): ?>
                                <tr class="profit-row">
                                    <td><i class="fa-solid fa-trophy me-2"></i> NET PROFIT (Transfer to Capital)</td>
                                    <td class="amount"><?= format_currency($net_profit, $sym) ?></td>
                                </tr>
                                <?php endif; ?>

                                <tr class="total-row">
                                    <td>TOTAL</td>
                                    <td class="amount"><?= format_currency(max($gross_sales, $cost_of_sales + $total_indirect_expenses + max(0,$net_profit)), $sym) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- CREDIT side: Revenue & Income -->
                <div class="col-lg-6">
                    <div class="chart-card">
                        <table class="pl-table">
                            <thead><tr><td class="section-head" colspan="2">Cr. — Income</td></tr></thead>
                            <tbody>
                                <tr><td class="section-head" colspan="2" style="background:#334155;">Trading Revenue</td></tr>
                                <tr>
                                    <td>Gross Sales (Excl. GST)</td>
                                    <td class="amount"><?= format_currency($gross_sales, $sym) ?></td>
                                </tr>
                                <tr>
                                    <td>Sales Returns / Discounts</td>
                                    <td class="amount">0.00</td>
                                </tr>
                                <tr class="subtotal-row">
                                    <td>Gross Revenue</td>
                                    <td class="amount"><?= format_currency($gross_sales, $sym) ?></td>
                                </tr>

                                <tr><td class="section-head" colspan="2" style="background:#334155;">Gross Profit</td></tr>
                                <tr class="<?= $gross_profit >= 0 ? 'profit-row' : 'loss-row' ?>">
                                    <td>Gross Profit (Sales – COGS)</td>
                                    <td class="amount"><?= format_currency($gross_profit, $sym) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted" style="font-size:12px;">Gross Margin:</td>
                                    <td class="amount" style="font-size:12px;"><?= $gross_margin_pct ?>%</td>
                                </tr>

                                <?php if ($net_profit < 0): ?>
                                <tr class="loss-row">
                                    <td><i class="fa-solid fa-triangle-exclamation me-2"></i> NET LOSS (Transferred from Capital)</td>
                                    <td class="amount"><?= format_currency(abs($net_profit), $sym) ?></td>
                                </tr>
                                <?php endif; ?>

                                <tr class="total-row">
                                    <td>TOTAL</td>
                                    <td class="amount"><?= format_currency(max($gross_sales, $cost_of_sales + $total_indirect_expenses + max(0,$net_profit)), $sym) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Summary Box -->
            <div class="chart-card p-4 mb-4">
                <div class="row g-3 text-center">
                    <div class="col-md-3">
                        <div class="small text-muted mb-1">Gross Revenue</div>
                        <div class="fw-bold fs-5 text-success"><?= format_currency($gross_sales, $sym) ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="small text-muted mb-1">Total COGS</div>
                        <div class="fw-bold fs-5 text-danger"><?= format_currency($cost_of_sales, $sym) ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="small text-muted mb-1">Indirect Expenses</div>
                        <div class="fw-bold fs-5 text-warning"><?= format_currency($total_indirect_expenses, $sym) ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="small text-muted mb-1">Net <?= $net_profit >= 0 ? 'Profit' : 'Loss' ?></div>
                        <div class="fw-bold fs-5 <?= $net_profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_currency(abs($net_profit), $sym) ?></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
