<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * GSTR-2: Inward Supplies (Input Tax Credit Summary)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));
if ($month < 1 || $month > 12) $month = (int)date('n');
if ($year < 2000 || $year > 2100) $year = (int)date('Y');

$from_date   = sprintf('%04d-%02d-01', $year, $month);
$to_date     = date('Y-m-t', strtotime($from_date));
$period_label = date('F Y', strtotime($from_date));

// ── All Purchase Bills for period ───────────────────────────────────────────
$stmtPur = $pdo->prepare("
    SELECT
        p.name AS supplier_name, p.company_name AS supplier_company,
        p.gstin AS supplier_gstin, p.state AS supplier_state,
        pu.id, pu.bill_number, pu.purchase_date,
        pu.subtotal, pu.cgst_amount, pu.sgst_amount, pu.igst_amount,
        pu.tax_amount, pu.total_amount, pu.status
    FROM purchases pu
    JOIN parties p ON pu.party_id = p.id
    WHERE pu.company_id = ? AND pu.purchase_date BETWEEN ? AND ?
    ORDER BY pu.purchase_date ASC, pu.id ASC
");
$stmtPur->execute([$company_id, $from_date, $to_date]);
$all_purchases = $stmtPur->fetchAll();

// ── ITC Summary Totals ──────────────────────────────────────────────────────
$grand_taxable = array_sum(array_column($all_purchases, 'subtotal'));
$grand_cgst    = array_sum(array_column($all_purchases, 'cgst_amount'));
$grand_sgst    = array_sum(array_column($all_purchases, 'sgst_amount'));
$grand_igst    = array_sum(array_column($all_purchases, 'igst_amount'));
$grand_total   = array_sum(array_column($all_purchases, 'total_amount'));

// ── Registered vs Unregistered supplier split ───────────────────────────────
$itc_eligible  = 0; // from GSTIN-registered suppliers
$itc_ineligible = 0; // from unregistered suppliers
foreach ($all_purchases as $pu) {
    if (!empty($pu['supplier_gstin'])) {
        $itc_eligible += (float)$pu['tax_amount'];
    } else {
        $itc_ineligible += (float)$pu['tax_amount'];
    }
}

// ── Rate-wise breakdown ─────────────────────────────────────────────────────
$stmtRate = $pdo->prepare("
    SELECT
        pi.tax_rate,
        SUM(pi.total - pi.cgst_amount - pi.sgst_amount - pi.igst_amount) AS taxable_value,
        SUM(pi.cgst_amount) AS cgst,
        SUM(pi.sgst_amount) AS sgst,
        SUM(pi.igst_amount) AS igst,
        SUM(pi.total)       AS total_value
    FROM purchase_items pi
    JOIN purchases pu ON pi.purchase_id = pu.id
    WHERE pu.company_id = ? AND pu.purchase_date BETWEEN ? AND ?
    GROUP BY pi.tax_rate
    ORDER BY pi.tax_rate ASC
");
$stmtRate->execute([$company_id, $from_date, $to_date]);
$rate_rows = $stmtRate->fetchAll();

$page_title = 'GSTR-2 — Inward Supplies & ITC for ' . $period_label;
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
                    <h1>GSTR-2 — Inward Supplies &amp; ITC</h1>
                    <p>Input Tax Credit eligible from purchase bills for <strong><?= e($period_label) ?></strong></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>gst/index.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> GST Centre</a>
                    <button onclick="window.print()" class="btn btn-outline btn-sm btn-print-hide"><i class="fa-solid fa-print"></i> Print</button>
                </div>
            </div>

            <!-- Period Selector -->
            <div class="chart-card mb-4 btn-print-hide">
                <div class="p-3">
                    <form method="GET" class="row g-2 align-items-center">
                        <div class="col-auto"><label class="col-form-label fw-semibold">Period:</label></div>
                        <div class="col-auto">
                            <select name="month" class="form-select form-select-sm">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <select name="year" class="form-select form-select-sm">
                                <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                    <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm">Apply</button></div>
                    </form>
                </div>
            </div>

            <!-- ITC KPI Cards -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Total Inward Purchases</span>
                            <div class="stat-icon icon-primary"><i class="fa-solid fa-cart-shopping"></i></div>
                        </div>
                        <div class="stat-value"><?= format_currency($grand_total, $sym) ?></div>
                        <div class="stat-subtext"><?= count($all_purchases) ?> bill(s) for the period</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Total Tax Paid (ITC Pool)</span>
                            <div class="stat-icon icon-success"><i class="fa-solid fa-piggy-bank"></i></div>
                        </div>
                        <div class="stat-value text-success"><?= format_currency($grand_cgst+$grand_sgst+$grand_igst, $sym) ?></div>
                        <div class="stat-subtext">Gross GST paid to suppliers</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Eligible ITC (Registered Suppliers)</span>
                            <div class="stat-icon icon-success"><i class="fa-solid fa-check-circle"></i></div>
                        </div>
                        <div class="stat-value text-success"><?= format_currency($itc_eligible, $sym) ?></div>
                        <div class="stat-subtext">Claimable against Output Tax</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Ineligible ITC (Unregistered)</span>
                            <div class="stat-icon icon-warning"><i class="fa-solid fa-triangle-exclamation"></i></div>
                        </div>
                        <div class="stat-value text-warning"><?= format_currency($itc_ineligible, $sym) ?></div>
                        <div class="stat-subtext">Cannot be claimed as ITC</div>
                    </div>
                </div>
            </div>

            <!-- Rate-wise ITC Breakdown -->
            <div class="chart-card mb-4">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-percent text-primary me-2"></i> Rate-wise ITC Summary</h3>
                </div>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>GST Rate</th>
                                <th style="text-align:right">Taxable Value</th>
                                <th style="text-align:right">CGST (ITC)</th>
                                <th style="text-align:right">SGST (ITC)</th>
                                <th style="text-align:right">IGST (ITC)</th>
                                <th style="text-align:right">Total ITC</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rate_rows)): ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">No purchase items for this period.</td></tr>
                            <?php else: ?>
                                <?php $sno = 1; foreach ($rate_rows as $r): ?>
                                <tr>
                                    <td><?= $sno++ ?></td>
                                    <td><span class="badge bg-info-subtle text-info border border-info-subtle"><?= (float)$r['tax_rate'] ?>% GST</span></td>
                                    <td style="text-align:right"><?= format_currency($r['taxable_value'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($r['cgst'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($r['sgst'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($r['igst'], $sym) ?></td>
                                    <td style="text-align:right" class="fw-bold text-success"><?= format_currency((float)$r['cgst']+(float)$r['sgst']+(float)$r['igst'], $sym) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="table-success fw-bold">
                                    <td colspan="2" style="text-align:right">TOTAL ITC</td>
                                    <td style="text-align:right"><?= format_currency($grand_taxable, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_cgst, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_sgst, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_igst, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_cgst+$grand_sgst+$grand_igst, $sym) ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Full Purchase Bills Table -->
            <div class="chart-card">
                <div class="chart-card-header d-flex justify-content-between align-items-center">
                    <h3><i class="fa-solid fa-list text-muted me-2"></i> All Inward Supply Bills — <?= e($period_label) ?></h3>
                    <a href="<?= BASE_URL ?>reports/export_csv.php?type=purchases&from=<?= $from_date ?>&to=<?= $to_date ?>" class="btn btn-outline btn-sm btn-print-hide">
                        <i class="fa-solid fa-file-csv me-1"></i> Export CSV
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Bill Number</th>
                                <th>Date</th>
                                <th>Supplier</th>
                                <th>GSTIN</th>
                                <th style="text-align:right">Taxable</th>
                                <th style="text-align:right">CGST</th>
                                <th style="text-align:right">SGST</th>
                                <th style="text-align:right">IGST</th>
                                <th style="text-align:right">Total</th>
                                <th>ITC</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($all_purchases)): ?>
                                <tr><td colspan="11" class="text-center py-4 text-muted">No purchase bills for this period.</td></tr>
                            <?php else: ?>
                                <?php $sno = 1; foreach ($all_purchases as $pu): ?>
                                <tr>
                                    <td><?= $sno++ ?></td>
                                    <td><strong class="text-warning"><?= e($pu['bill_number']) ?></strong></td>
                                    <td><?= format_date($pu['purchase_date']) ?></td>
                                    <td><?= e($pu['supplier_company'] ?: $pu['supplier_name']) ?></td>
                                    <td><code><?= e($pu['supplier_gstin'] ?: 'Unregistered') ?></code></td>
                                    <td style="text-align:right"><?= format_currency($pu['subtotal'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($pu['cgst_amount'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($pu['sgst_amount'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($pu['igst_amount'], $sym) ?></td>
                                    <td style="text-align:right" class="fw-bold"><?= format_currency($pu['total_amount'], $sym) ?></td>
                                    <td>
                                        <?php if (!empty($pu['supplier_gstin'])): ?>
                                            <span class="badge bg-success-subtle text-success border">Eligible</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Ineligible</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="table-light fw-bold">
                                    <td colspan="5" style="text-align:right">TOTAL</td>
                                    <td style="text-align:right"><?= format_currency($grand_taxable, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_cgst, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_sgst, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_igst, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_total, $sym) ?></td>
                                    <td></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
