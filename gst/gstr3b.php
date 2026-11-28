<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * GSTR-3B: Monthly Self-Assessed Return Computation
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

// 3.1 — Outward Tax Liability (from invoices)
$stmtOut = $pdo->prepare("
    SELECT
        COALESCE(SUM(subtotal), 0)      AS taxable_value,
        COALESCE(SUM(cgst_amount), 0)   AS cgst,
        COALESCE(SUM(sgst_amount), 0)   AS sgst,
        COALESCE(SUM(igst_amount), 0)   AS igst,
        COALESCE(SUM(tax_amount), 0)    AS total_tax
    FROM invoices
    WHERE company_id = ? AND status != 'cancelled' AND invoice_date BETWEEN ? AND ?
");
$stmtOut->execute([$company_id, $from_date, $to_date]);
$outward = $stmtOut->fetch();

// 4 — ITC Available (from purchases)
$stmtITC = $pdo->prepare("
    SELECT
        COALESCE(SUM(pu.cgst_amount), 0) AS itc_cgst,
        COALESCE(SUM(pu.sgst_amount), 0) AS itc_sgst,
        COALESCE(SUM(pu.igst_amount), 0) AS itc_igst,
        COALESCE(SUM(pu.tax_amount), 0)  AS total_itc
    FROM purchases pu
    JOIN parties p ON pu.party_id = p.id
    WHERE pu.company_id = ? AND pu.purchase_date BETWEEN ? AND ?
      AND p.gstin IS NOT NULL AND p.gstin != ''
");
$stmtITC->execute([$company_id, $from_date, $to_date]);
$itc = $stmtITC->fetch();

// Net Tax Payable
$net_cgst = max(0, (float)$outward['cgst'] - (float)$itc['itc_cgst']);
$net_sgst = max(0, (float)$outward['sgst'] - (float)$itc['itc_sgst']);
$net_igst = max(0, (float)$outward['igst'] - (float)$itc['itc_igst']);
$net_payable = $net_cgst + $net_sgst + $net_igst;

// Credit Carry Forward
$carry_cgst = max(0, (float)$itc['itc_cgst'] - (float)$outward['cgst']);
$carry_sgst = max(0, (float)$itc['itc_sgst'] - (float)$outward['sgst']);
$carry_igst = max(0, (float)$itc['itc_igst'] - (float)$outward['igst']);

$page_title = 'GSTR-3B Computation — ' . $period_label;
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
        .gstr3b-table { width: 100%; border-collapse: collapse; }
        .gstr3b-table th, .gstr3b-table td { padding: 10px 14px; border: 1px solid #E2E8F0; font-size: 13.5px; }
        .gstr3b-table thead th { background: #F1F5F9; font-weight: 700; }
        .gstr3b-table .section-header { background: #2563EB; color: white; font-weight: 700; padding: 8px 14px; }
        .gstr3b-table .total-row { background: #F0FDF4; font-weight: 700; }
        .gstr3b-table .payable-row { background: #FEF3C7; font-weight: 700; font-size: 14px; }
        .gstr3b-table td.amount { text-align: right; font-weight: 600; }
        @media print { .btn-print-hide { display: none !important; } }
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
                    <h1>GSTR-3B — Monthly Return Computation</h1>
                    <p>Self-assessed tax summary for <strong><?= e($period_label) ?></strong> — ready for GST portal filing</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>gst/index.php" class="btn btn-outline btn-sm btn-print-hide"><i class="fa-solid fa-arrow-left"></i> GST Centre</a>
                    <button onclick="window.print()" class="btn btn-primary btn-sm btn-print-hide"><i class="fa-solid fa-print"></i> Print / PDF</button>
                </div>
            </div>

            <!-- Period Selector -->
            <div class="chart-card mb-4 btn-print-hide">
                <div class="p-3">
                    <form method="GET" class="row g-2 align-items-center">
                        <div class="col-auto"><label class="col-form-label fw-semibold">Return Period:</label></div>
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
                        <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm">Generate</button></div>
                    </form>
                </div>
            </div>

            <!-- Filing Header -->
            <div class="chart-card mb-4" style="border: 2px solid #2563EB;">
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <table class="w-100" style="font-size:13.5px;">
                                <tr><td class="text-muted pe-3" style="width:45%">Legal Name:</td><td class="fw-bold"><?= e($company['legal_name'] ?: $company['name']) ?></td></tr>
                                <tr><td class="text-muted pe-3">GSTIN:</td><td><code class="fw-bold text-primary"><?= e($company['gstin'] ?: 'N/A') ?></code></td></tr>
                                <tr><td class="text-muted pe-3">State:</td><td><?= e($company['state'] ?: 'Karnataka') ?></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="w-100" style="font-size:13.5px;">
                                <tr><td class="text-muted pe-3" style="width:50%">Tax Period:</td><td class="fw-bold"><?= e($period_label) ?></td></tr>
                                <tr><td class="text-muted pe-3">Return Type:</td><td>GSTR-3B (Monthly)</td></tr>
                                <tr><td class="text-muted pe-3">Filing Status:</td><td><span class="badge bg-warning text-dark">Pending Verification</span></td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- GSTR-3B Main Table -->
            <div class="chart-card mb-4">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-table text-primary me-2"></i> GSTR-3B Computation Sheet</h3>
                </div>
                <div class="p-4">
                    <table class="gstr3b-table">
                        <thead>
                            <tr>
                                <th style="width:5%">Sr.</th>
                                <th style="width:35%">Description</th>
                                <th style="text-align:right; width:15%">Taxable Value (<?= $sym ?>)</th>
                                <th style="text-align:right; width:15%">CGST (<?= $sym ?>)</th>
                                <th style="text-align:right; width:15%">SGST/UTGST (<?= $sym ?>)</th>
                                <th style="text-align:right; width:15%">IGST (<?= $sym ?>)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Section 3.1: Outward Supplies -->
                            <tr><td colspan="6" class="section-header">3.1 — Details of Outward Supplies and Inward Supplies Liable to Reverse Charge</td></tr>
                            <tr>
                                <td>(a)</td>
                                <td>Outward taxable supplies (other than zero rated, nil and exempted)</td>
                                <td class="amount"><?= format_currency($outward['taxable_value'], $sym) ?></td>
                                <td class="amount"><?= format_currency($outward['cgst'], $sym) ?></td>
                                <td class="amount"><?= format_currency($outward['sgst'], $sym) ?></td>
                                <td class="amount"><?= format_currency($outward['igst'], $sym) ?></td>
                            </tr>
                            <tr>
                                <td>(b)</td>
                                <td>Outward taxable supplies (zero rated)</td>
                                <td class="amount">0.00</td>
                                <td class="amount">0.00</td>
                                <td class="amount">0.00</td>
                                <td class="amount">0.00</td>
                            </tr>
                            <tr>
                                <td>(c)</td>
                                <td>Other outward supplies (nil rated, exempted)</td>
                                <td class="amount">0.00</td>
                                <td class="amount">—</td>
                                <td class="amount">—</td>
                                <td class="amount">—</td>
                            </tr>
                            <tr>
                                <td>(d)</td>
                                <td>Inward supplies (liable to reverse charge)</td>
                                <td class="amount">0.00</td>
                                <td class="amount">0.00</td>
                                <td class="amount">0.00</td>
                                <td class="amount">0.00</td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="2"><strong>(e) Total Outward Tax Liability</strong></td>
                                <td class="amount"><?= format_currency($outward['taxable_value'], $sym) ?></td>
                                <td class="amount"><?= format_currency($outward['cgst'], $sym) ?></td>
                                <td class="amount"><?= format_currency($outward['sgst'], $sym) ?></td>
                                <td class="amount"><?= format_currency($outward['igst'], $sym) ?></td>
                            </tr>

                            <!-- Section 4: ITC Available -->
                            <tr><td colspan="6" class="section-header">4 — Eligible ITC (Input Tax Credit)</td></tr>
                            <tr>
                                <td>(A)(1)</td>
                                <td>ITC Available — All other ITC (From registered supplier invoices)</td>
                                <td class="amount">—</td>
                                <td class="amount text-success"><?= format_currency($itc['itc_cgst'], $sym) ?></td>
                                <td class="amount text-success"><?= format_currency($itc['itc_sgst'], $sym) ?></td>
                                <td class="amount text-success"><?= format_currency($itc['itc_igst'], $sym) ?></td>
                            </tr>
                            <tr>
                                <td>(A)(2)</td>
                                <td>ITC on import of goods / services</td>
                                <td class="amount">—</td>
                                <td class="amount">0.00</td>
                                <td class="amount">0.00</td>
                                <td class="amount">0.00</td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="2"><strong>(D) Net ITC Available</strong></td>
                                <td class="amount">—</td>
                                <td class="amount text-success"><?= format_currency($itc['itc_cgst'], $sym) ?></td>
                                <td class="amount text-success"><?= format_currency($itc['itc_sgst'], $sym) ?></td>
                                <td class="amount text-success"><?= format_currency($itc['itc_igst'], $sym) ?></td>
                            </tr>

                            <!-- Section 5: Payment of Tax -->
                            <tr><td colspan="6" class="section-header">5 — Values of Exempt, Nil-Rated and Non-GST Inward Supplies</td></tr>
                            <tr>
                                <td>(a)</td>
                                <td>From a registered composition taxable person</td>
                                <td class="amount">0.00</td>
                                <td class="amount">—</td>
                                <td class="amount">—</td>
                                <td class="amount">—</td>
                            </tr>

                            <!-- Net Tax Payable -->
                            <tr><td colspan="6" class="section-header">5.1 — Tax Payable after ITC Set-Off</td></tr>
                            <tr>
                                <td></td>
                                <td>Total Output Tax Liability</td>
                                <td class="amount">—</td>
                                <td class="amount"><?= format_currency($outward['cgst'], $sym) ?></td>
                                <td class="amount"><?= format_currency($outward['sgst'], $sym) ?></td>
                                <td class="amount"><?= format_currency($outward['igst'], $sym) ?></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>Less: ITC Utilised</td>
                                <td class="amount">—</td>
                                <td class="amount text-success">(<?= format_currency($itc['itc_cgst'], $sym) ?>)</td>
                                <td class="amount text-success">(<?= format_currency($itc['itc_sgst'], $sym) ?>)</td>
                                <td class="amount text-success">(<?= format_currency($itc['itc_igst'], $sym) ?>)</td>
                            </tr>
                            <tr class="payable-row">
                                <td colspan="2"><strong>NET TAX PAYABLE IN CASH</strong></td>
                                <td class="amount">—</td>
                                <td class="amount <?= $net_cgst > 0 ? 'text-danger' : 'text-primary' ?>"><?= format_currency($net_cgst, $sym) ?></td>
                                <td class="amount <?= $net_sgst > 0 ? 'text-danger' : 'text-primary' ?>"><?= format_currency($net_sgst, $sym) ?></td>
                                <td class="amount <?= $net_igst > 0 ? 'text-danger' : 'text-primary' ?>"><?= format_currency($net_igst, $sym) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Summary Boxes -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="chart-card p-4 text-center">
                        <div class="stat-icon icon-danger mx-auto mb-3" style="width:52px;height:52px;border-radius:12px;font-size:22px;"><i class="fa-solid fa-arrow-up"></i></div>
                        <div class="small text-muted mb-1">Total Output Tax Liability</div>
                        <div class="fs-3 fw-bold text-danger"><?= format_currency((float)$outward['cgst']+(float)$outward['sgst']+(float)$outward['igst'], $sym) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="chart-card p-4 text-center">
                        <div class="stat-icon icon-success mx-auto mb-3" style="width:52px;height:52px;border-radius:12px;font-size:22px;"><i class="fa-solid fa-arrow-down"></i></div>
                        <div class="small text-muted mb-1">Total ITC Available</div>
                        <div class="fs-3 fw-bold text-success"><?= format_currency((float)$itc['itc_cgst']+(float)$itc['itc_sgst']+(float)$itc['itc_igst'], $sym) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="chart-card p-4 text-center" style="border: 2px solid <?= $net_payable > 0 ? '#DC2626' : '#16A34A' ?>;">
                        <div class="stat-icon <?= $net_payable > 0 ? 'icon-danger' : 'icon-success' ?> mx-auto mb-3" style="width:52px;height:52px;border-radius:12px;font-size:22px;">
                            <i class="fa-solid fa-scale-balanced"></i>
                        </div>
                        <div class="small text-muted mb-1"><?= $net_payable > 0 ? 'Net Cash Tax Payable' : 'ITC Carry Forward' ?></div>
                        <div class="fs-3 fw-bold <?= $net_payable > 0 ? 'text-danger' : 'text-success' ?>"><?= format_currency($net_payable > 0 ? $net_payable : ($carry_cgst+$carry_sgst+$carry_igst), $sym) ?></div>
                        <div class="small text-muted mt-1"><?= $net_payable > 0 ? 'Pay via GST portal challan' : 'Carry forward to next month' ?></div>
                    </div>
                </div>
            </div>

            <?php if ($carry_cgst + $carry_sgst + $carry_igst > 0): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-info me-2"></i>
                <strong>ITC Credit Balance:</strong> CGST: <?= format_currency($carry_cgst, $sym) ?> &bull; SGST: <?= format_currency($carry_sgst, $sym) ?> &bull; IGST: <?= format_currency($carry_igst, $sym) ?> will carry forward to next month's return.
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
