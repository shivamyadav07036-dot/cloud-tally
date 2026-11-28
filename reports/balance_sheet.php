<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Balance Sheet — Assets vs Liabilities & Equity
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$as_on = $_GET['as_on'] ?? date('Y-m-d');

// ── Fetch all ledger balances grouped by nature ──────────────────────────────
$stmtLedgers = $pdo->prepare("
    SELECT
        l.name, l.current_balance, l.balance_type,
        ag.name AS group_name, ag.nature, ag.code AS group_code
    FROM ledgers l
    JOIN account_groups ag ON l.group_id = ag.id
    WHERE l.company_id = ?
    ORDER BY ag.nature, ag.name, l.name
");
$stmtLedgers->execute([$company_id]);
$all_ledgers = $stmtLedgers->fetchAll();

// Group ledgers by nature
$groups = ['assets' => [], 'liabilities' => [], 'equity' => [], 'income' => [], 'expense' => []];
foreach ($all_ledgers as $l) {
    $nature = $l['nature'] ?? 'assets';
    if (!isset($groups[$nature])) $groups[$nature] = [];
    if (!isset($groups[$nature][$l['group_name']])) {
        $groups[$nature][$l['group_name']] = ['items' => [], 'total' => 0];
    }
    $bal = (float)$l['current_balance'];
    $groups[$nature][$l['group_name']]['items'][] = $l;
    $groups[$nature][$l['group_name']]['total'] += $bal;
}

// Calculate section totals
function section_total($groups, $nature) {
    $total = 0;
    if (isset($groups[$nature])) {
        foreach ($groups[$nature] as $g) $total += $g['total'];
    }
    return $total;
}

// Net P&L from invoices and purchases (retained earnings)
$stmtPL = $pdo->prepare("
    SELECT
        (SELECT COALESCE(SUM(subtotal),0) FROM invoices WHERE company_id=? AND status!='cancelled') -
        (SELECT COALESCE(SUM(subtotal),0) FROM purchases WHERE company_id=?) AS net_profit
");
$stmtPL->execute([$company_id, $company_id]);
$retained = (float)$stmtPL->fetchColumn();

$total_assets      = section_total($groups, 'assets');
$total_liabilities = section_total($groups, 'liabilities');
$total_equity      = section_total($groups, 'equity') + $retained;
$total_right       = $total_liabilities + $total_equity;

$page_title = 'Balance Sheet';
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
        .bs-table { width:100%; border-collapse:collapse; font-size:13.5px; }
        .bs-table td { padding:8px 14px; border-bottom:1px solid #F1F5F9; }
        .bs-table .section-head { background:#1E40AF; color:#fff; font-weight:700; padding:9px 14px; }
        .bs-table .group-head { background:#EFF6FF; font-weight:600; color:#1E3A5F; }
        .bs-table .group-total { background:#F8FAFC; font-weight:700; border-top:2px solid #E2E8F0; }
        .bs-table .grand-total { background:#1E293B; color:#fff; font-weight:800; font-size:14.5px; }
        .bs-table td.amount { text-align:right; }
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
                    <h1>Balance Sheet</h1>
                    <p>Financial position statement — Assets vs Liabilities &amp; Equity</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>reports/index.php" class="btn btn-outline btn-sm btn-print-hide"><i class="fa-solid fa-arrow-left"></i> Reports</a>
                    <button onclick="window.print()" class="btn btn-primary btn-sm btn-print-hide"><i class="fa-solid fa-print"></i> Print</button>
                </div>
            </div>

            <!-- Date Selector -->
            <div class="chart-card mb-4 btn-print-hide">
                <div class="p-3">
                    <form method="GET" class="row g-2 align-items-center">
                        <div class="col-auto"><label class="col-form-label fw-semibold">As on Date:</label></div>
                        <div class="col-auto"><input type="date" name="as_on" class="form-control form-control-sm" value="<?= htmlspecialchars($as_on) ?>"></div>
                        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm">Generate</button></div>
                    </form>
                </div>
            </div>

            <!-- Balance Check Alert -->
            <?php $diff = abs($total_assets - $total_right); ?>
            <?php if ($diff < 1): ?>
                <div class="alert alert-success btn-print-hide"><i class="fa-solid fa-check-circle me-2"></i><strong>Books Balance!</strong> Total Assets = Total Liabilities + Equity (Double-entry verified).</div>
            <?php else: ?>
                <div class="alert alert-warning btn-print-hide"><i class="fa-solid fa-triangle-exclamation me-2"></i><strong>Difference of <?= format_currency($diff, $sym) ?></strong> — This is typically caused by unposted journal entries or retained earnings. The net P&L (<?= format_currency($retained, $sym) ?>) has been added to Equity automatically.</div>
            <?php endif; ?>

            <!-- Company Header -->
            <div class="chart-card mb-4" style="border:2px solid #1E40AF;">
                <div class="p-4 text-center">
                    <h2 class="fw-bold mb-1"><?= e($company['legal_name'] ?: $company['name']) ?></h2>
                    <div class="text-muted small"><?= e($company['address']) ?></div>
                    <h4 class="mt-2 mb-0 text-primary fw-bold">BALANCE SHEET</h4>
                    <div class="small text-muted">As on: <strong><?= format_date($as_on) ?></strong></div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left: Assets -->
                <div class="col-lg-6">
                    <div class="chart-card">
                        <table class="bs-table">
                            <tbody>
                                <tr><td class="section-head" colspan="2">ASSETS</td></tr>

                                <?php foreach ($groups['assets'] as $gname => $gdata): ?>
                                    <tr class="group-head"><td colspan="2"><?= e($gname) ?></td></tr>
                                    <?php foreach ($gdata['items'] as $item): ?>
                                        <tr>
                                            <td style="padding-left:28px;"><?= e($item['name']) ?></td>
                                            <td class="amount"><?= format_currency($item['current_balance'], $sym) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="group-total">
                                        <td>Total <?= e($gname) ?></td>
                                        <td class="amount"><?= format_currency($gdata['total'], $sym) ?></td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($groups['assets'])): ?>
                                    <tr><td colspan="2" class="text-muted text-center py-3">No asset ledgers found.</td></tr>
                                <?php endif; ?>

                                <tr class="grand-total">
                                    <td>TOTAL ASSETS</td>
                                    <td class="amount"><?= format_currency($total_assets, $sym) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right: Liabilities + Equity -->
                <div class="col-lg-6">
                    <div class="chart-card">
                        <table class="bs-table">
                            <tbody>
                                <tr><td class="section-head" colspan="2">LIABILITIES</td></tr>
                                <?php foreach ($groups['liabilities'] as $gname => $gdata): ?>
                                    <tr class="group-head"><td colspan="2"><?= e($gname) ?></td></tr>
                                    <?php foreach ($gdata['items'] as $item): ?>
                                        <tr>
                                            <td style="padding-left:28px;"><?= e($item['name']) ?></td>
                                            <td class="amount"><?= format_currency($item['current_balance'], $sym) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="group-total">
                                        <td>Total <?= e($gname) ?></td>
                                        <td class="amount"><?= format_currency($gdata['total'], $sym) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($groups['liabilities'])): ?>
                                    <tr><td colspan="2" class="text-muted text-center py-2">No liability ledgers.</td></tr>
                                <?php endif; ?>
                                <tr class="group-total">
                                    <td>Total Liabilities</td>
                                    <td class="amount"><?= format_currency($total_liabilities, $sym) ?></td>
                                </tr>

                                <tr><td class="section-head" colspan="2" style="background:#166534;">EQUITY &amp; CAPITAL</td></tr>
                                <?php foreach ($groups['equity'] as $gname => $gdata): ?>
                                    <tr class="group-head"><td colspan="2"><?= e($gname) ?></td></tr>
                                    <?php foreach ($gdata['items'] as $item): ?>
                                        <tr>
                                            <td style="padding-left:28px;"><?= e($item['name']) ?></td>
                                            <td class="amount"><?= format_currency($item['current_balance'], $sym) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                                <tr>
                                    <td style="padding-left:28px;">Retained Earnings / Net P&amp;L</td>
                                    <td class="amount <?= $retained >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_currency($retained, $sym) ?></td>
                                </tr>
                                <tr class="group-total">
                                    <td>Total Equity</td>
                                    <td class="amount"><?= format_currency($total_equity, $sym) ?></td>
                                </tr>

                                <tr class="grand-total">
                                    <td>TOTAL LIABILITIES + EQUITY</td>
                                    <td class="amount"><?= format_currency($total_right, $sym) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
