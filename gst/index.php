<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * GST Compliance & Tax Center Dashboard
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

// Date filter (defaults to current fiscal month)
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-t');

// 1. Output Tax Collected (Sales Invoices)
$stmtSalesTax = $pdo->prepare("
    SELECT 
        COALESCE(SUM(subtotal), 0) as taxable_sales,
        COALESCE(SUM(cgst_amount), 0) as output_cgst,
        COALESCE(SUM(sgst_amount), 0) as output_sgst,
        COALESCE(SUM(igst_amount), 0) as output_igst,
        COALESCE(SUM(tax_amount), 0) as total_output_tax
    FROM invoices
    WHERE company_id = ? AND status != 'cancelled' AND invoice_date BETWEEN ? AND ?
");
$stmtSalesTax->execute([$company_id, $from_date, $to_date]);
$sales_tax = $stmtSalesTax->fetch();

// 2. Input Tax Credit Eligible (Purchases)
$stmtPurTax = $pdo->prepare("
    SELECT 
        COALESCE(SUM(subtotal), 0) as taxable_purchases,
        COALESCE(SUM(cgst_amount), 0) as input_cgst,
        COALESCE(SUM(sgst_amount), 0) as input_sgst,
        COALESCE(SUM(igst_amount), 0) as input_igst,
        COALESCE(SUM(tax_amount), 0) as total_input_tax
    FROM purchases
    WHERE company_id = ? AND purchase_date BETWEEN ? AND ?
");
$stmtPurTax->execute([$company_id, $from_date, $to_date]);
$purchases_tax = $stmtPurTax->fetch();

// 3. Net Tax Payable or Credit Carry Forward
$net_cgst = (float)$sales_tax['output_cgst'] - (float)$purchases_tax['input_cgst'];
$net_sgst = (float)$sales_tax['output_sgst'] - (float)$purchases_tax['input_sgst'];
$net_igst = (float)$sales_tax['output_igst'] - (float)$purchases_tax['input_igst'];
$net_tax_payable = (float)$sales_tax['total_output_tax'] - (float)$purchases_tax['total_input_tax'];

// 4. Rate-wise Tax Breakdown for Invoices
$stmtRateBreakdown = $pdo->prepare("
    SELECT 
        ii.tax_rate,
        SUM(ii.total - ii.cgst_amount - ii.sgst_amount - ii.igst_amount) as taxable_value,
        SUM(ii.cgst_amount) as cgst,
        SUM(ii.sgst_amount) as sgst,
        SUM(ii.igst_amount) as igst,
        SUM(ii.cgst_amount + ii.sgst_amount + ii.igst_amount) as total_tax
    FROM invoice_items ii
    JOIN invoices inv ON ii.invoice_id = inv.id
    WHERE inv.company_id = ? AND inv.status != 'cancelled' AND inv.invoice_date BETWEEN ? AND ?
    GROUP BY ii.tax_rate
    ORDER BY ii.tax_rate ASC
");
$stmtRateBreakdown->execute([$company_id, $from_date, $to_date]);
$rate_rows = $stmtRateBreakdown->fetchAll();

$page_title = 'GST Compliance & Tax Center';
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
                    <h1>GST &amp; Tax Compliance Center</h1>
                    <p>Automated GST calculation, Input Tax Credit (ITC) reconciliation &amp; return filing sheets</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>gst/gstr1.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-file-export"></i> GSTR-1 Outward
                    </a>
                    <a href="<?= BASE_URL ?>gst/gstr2.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-file-import"></i> GSTR-2 Inward (ITC)
                    </a>
                    <a href="<?= BASE_URL ?>gst/gstr3b.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-calculator"></i> GSTR-3B Computation
                    </a>
                </div>
            </div>

            <!-- GST Identification Banner -->
            <div class="chart-card mb-4" style="background: linear-gradient(135deg, #1E293B, #0F172A); color: white;">
                <div class="p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <span class="badge bg-primary text-uppercase mb-2" style="letter-spacing: 0.5px;">GST REGISTRATION DETAILS</span>
                        <h2 class="text-white mb-1 fs-4"><?= e($company['legal_name'] ?: $company['name']) ?></h2>
                        <div class="text-white-50" style="font-size: 13.5px;">
                            <strong>GSTIN:</strong> <code class="text-warning fs-6"><?= e($company['gstin'] ?: 'Unregistered / Composition') ?></code> &bull;
                            <strong>State:</strong> <?= e($company['state'] ?: 'Karnataka') ?> (Code: <?= substr($company['gstin'] ?? '29', 0, 2) ?>) &bull;
                            <strong>Tax Scheme:</strong> Regular Monthly Filing
                        </div>
                    </div>
                    <!-- Date Filter -->
                    <form method="GET" action="" class="d-flex align-items-center gap-2 bg-white bg-opacity-10 p-2 rounded">
                        <input type="date" name="from_date" class="form-control form-control-sm text-dark" value="<?= htmlspecialchars($from_date) ?>" required>
                        <span class="text-white-50">to</span>
                        <input type="date" name="to_date" class="form-control form-control-sm text-dark" value="<?= htmlspecialchars($to_date) ?>" required>
                        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                    </form>
                </div>
            </div>

            <!-- Tax KPI Cards -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Output Tax (Collected)</span>
                            <div class="stat-icon icon-danger"><i class="fa-solid fa-arrow-up"></i></div>
                        </div>
                        <div class="stat-value text-danger"><?= format_currency($sales_tax['total_output_tax'], $sym) ?></div>
                        <div class="stat-subtext">Tax on Outward Sales Invoices</div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Input Tax Credit (ITC)</span>
                            <div class="stat-icon icon-success"><i class="fa-solid fa-arrow-down"></i></div>
                        </div>
                        <div class="stat-value text-success"><?= format_currency($purchases_tax['total_input_tax'], $sym) ?></div>
                        <div class="stat-subtext">Eligible tax on Purchase Bills</div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Net GST Position</span>
                            <div class="stat-icon <?= $net_tax_payable > 0 ? 'icon-warning' : 'icon-primary' ?>">
                                <i class="fa-solid fa-scale-balanced"></i>
                            </div>
                        </div>
                        <div class="stat-value <?= $net_tax_payable > 0 ? 'text-danger' : 'text-primary' ?>">
                            <?= format_currency(abs($net_tax_payable), $sym) ?>
                        </div>
                        <div class="stat-subtext"><?= $net_tax_payable >= 0 ? 'Net Tax Payable in Cash' : 'ITC Carry Forward Credit' ?></div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Gross Taxable Turnover</span>
                            <div class="stat-icon icon-info"><i class="fa-solid fa-receipt"></i></div>
                        </div>
                        <div class="stat-value"><?= format_currency($sales_tax['taxable_sales'], $sym) ?></div>
                        <div class="stat-subtext">Assessable Value for Period</div>
                    </div>
                </div>
            </div>

            <!-- Tax Component Summary Table -->
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="chart-card h-100">
                        <div class="chart-card-header">
                            <h3><i class="fa-solid fa-calculator text-primary me-2"></i> Tax Component Reconciliation</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Tax Component</th>
                                        <th style="text-align: right;">Output Tax (Sales)</th>
                                        <th style="text-align: right;">Input Tax (ITC)</th>
                                        <th style="text-align: right;">Net Payable / (Credit)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>CGST (Central Tax)</strong></td>
                                        <td style="text-align: right;"><?= format_currency($sales_tax['output_cgst'], $sym) ?></td>
                                        <td style="text-align: right;" class="text-success"><?= format_currency($purchases_tax['input_cgst'], $sym) ?></td>
                                        <td style="text-align: right;" class="fw-bold <?= $net_cgst >= 0 ? 'text-danger' : 'text-primary' ?>">
                                            <?= format_currency($net_cgst, $sym) ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>SGST (State Tax)</strong></td>
                                        <td style="text-align: right;"><?= format_currency($sales_tax['output_sgst'], $sym) ?></td>
                                        <td style="text-align: right;" class="text-success"><?= format_currency($purchases_tax['input_sgst'], $sym) ?></td>
                                        <td style="text-align: right;" class="fw-bold <?= $net_sgst >= 0 ? 'text-danger' : 'text-primary' ?>">
                                            <?= format_currency($net_sgst, $sym) ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>IGST (Integrated Tax)</strong></td>
                                        <td style="text-align: right;"><?= format_currency($sales_tax['output_igst'], $sym) ?></td>
                                        <td style="text-align: right;" class="text-success"><?= format_currency($purchases_tax['input_igst'], $sym) ?></td>
                                        <td style="text-align: right;" class="fw-bold <?= $net_igst >= 0 ? 'text-danger' : 'text-primary' ?>">
                                            <?= format_currency($net_igst, $sym) ?>
                                        </td>
                                    </tr>
                                    <tr class="table-light fw-bold">
                                        <td>TOTAL TAX</td>
                                        <td style="text-align: right;"><?= format_currency($sales_tax['total_output_tax'], $sym) ?></td>
                                        <td style="text-align: right;" class="text-success"><?= format_currency($purchases_tax['total_input_tax'], $sym) ?></td>
                                        <td style="text-align: right;" class="<?= $net_tax_payable >= 0 ? 'text-danger' : 'text-primary' ?>">
                                            <?= format_currency($net_tax_payable, $sym) ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="chart-card h-100">
                        <div class="chart-card-header">
                            <h3><i class="fa-solid fa-percent text-success me-2"></i> Rate-Wise Outward Supplies Breakdown</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Rate</th>
                                        <th style="text-align: right;">Taxable Amount</th>
                                        <th style="text-align: right;">CGST</th>
                                        <th style="text-align: right;">SGST</th>
                                        <th style="text-align: right;">IGST</th>
                                        <th style="text-align: right;">Total Tax</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rate_rows)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No sales invoice items recorded for this period.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($rate_rows as $rr): ?>
                                            <tr>
                                                <td><span class="badge bg-light text-dark border"><?= (float)$rr['tax_rate'] ?>% GST</span></td>
                                                <td style="text-align: right;"><?= format_currency($rr['taxable_value'], $sym) ?></td>
                                                <td style="text-align: right;"><?= format_currency($rr['cgst'], $sym) ?></td>
                                                <td style="text-align: right;"><?= format_currency($rr['sgst'], $sym) ?></td>
                                                <td style="text-align: right;"><?= format_currency($rr['igst'], $sym) ?></td>
                                                <td style="text-align: right;" class="fw-bold text-primary"><?= format_currency($rr['total_tax'], $sym) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Return Filing Fast Access Cards -->
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="chart-card p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="stat-icon icon-primary" style="width: 48px; height: 48px; border-radius: 12px; font-size: 20px;">
                                <i class="fa-solid fa-file-export"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-bold fs-6">GSTR-1 Statement</h4>
                                <span class="small text-muted">Details of outward supplies (sales)</span>
                            </div>
                        </div>
                        <p class="small text-muted mb-3">Includes B2B invoice tables, B2C consumer summaries, and HSN-wise tax schedule.</p>
                        <a href="<?= BASE_URL ?>gst/gstr1.php" class="btn btn-outline btn-sm w-100">
                            Open GSTR-1 View <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="chart-card p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="stat-icon icon-success" style="width: 48px; height: 48px; border-radius: 12px; font-size: 20px;">
                                <i class="fa-solid fa-file-import"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-bold fs-6">GSTR-2 Summary</h4>
                                <span class="small text-muted">Inward supplies &amp; eligible ITC</span>
                            </div>
                        </div>
                        <p class="small text-muted mb-3">Reconcile supplier bills, verified GSTINs, and ensure zero loss of input tax credit.</p>
                        <a href="<?= BASE_URL ?>gst/gstr2.php" class="btn btn-outline btn-sm w-100">
                            Open GSTR-2 View <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="chart-card p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="stat-icon icon-warning" style="width: 48px; height: 48px; border-radius: 12px; font-size: 20px;">
                                <i class="fa-solid fa-calculator"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-bold fs-6">GSTR-3B Computation</h4>
                                <span class="small text-muted">Monthly self-assessed return</span>
                            </div>
                        </div>
                        <p class="small text-muted mb-3">Standard Table 3.1 &amp; Table 4 layout ready for portal filing and audit verification.</p>
                        <a href="<?= BASE_URL ?>gst/gstr3b.php" class="btn btn-primary btn-sm w-100">
                            Open GSTR-3B View <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
