<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * GSTR-1: Outward Supplies Statement
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

// Period filter — default to current month
$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));
if ($month < 1 || $month > 12) $month = (int)date('n');
if ($year < 2000 || $year > 2100) $year = (int)date('Y');

$from_date = sprintf('%04d-%02d-01', $year, $month);
$to_date   = date('Y-m-t', strtotime($from_date));
$period_label = date('F Y', strtotime($from_date));

// ── B2B Invoices (GST-registered customers with GSTIN) ─────────────────────
$stmtB2B = $pdo->prepare("
    SELECT
        p.company_name AS receiver_name,
        p.gstin        AS receiver_gstin,
        p.state        AS receiver_state,
        COUNT(i.id)    AS invoice_count,
        SUM(i.subtotal)      AS taxable_value,
        SUM(i.cgst_amount)   AS cgst,
        SUM(i.sgst_amount)   AS sgst,
        SUM(i.igst_amount)   AS igst,
        SUM(i.total_amount)  AS invoice_value
    FROM invoices i
    JOIN parties p ON i.party_id = p.id
    WHERE i.company_id = ?
      AND i.status != 'cancelled'
      AND i.invoice_date BETWEEN ? AND ?
      AND p.gstin IS NOT NULL AND p.gstin != ''
    GROUP BY p.id
    ORDER BY p.company_name ASC
");
$stmtB2B->execute([$company_id, $from_date, $to_date]);
$b2b_rows = $stmtB2B->fetchAll();

// ── B2C Summary (unregistered / no GSTIN customers) ────────────────────────
$stmtB2C = $pdo->prepare("
    SELECT
        SUM(i.subtotal)      AS taxable_value,
        SUM(i.cgst_amount)   AS cgst,
        SUM(i.sgst_amount)   AS sgst,
        SUM(i.igst_amount)   AS igst,
        SUM(i.total_amount)  AS invoice_value,
        COUNT(i.id)          AS count
    FROM invoices i
    JOIN parties p ON i.party_id = p.id
    WHERE i.company_id = ?
      AND i.status != 'cancelled'
      AND i.invoice_date BETWEEN ? AND ?
      AND (p.gstin IS NULL OR p.gstin = '')
");
$stmtB2C->execute([$company_id, $from_date, $to_date]);
$b2c = $stmtB2C->fetch();

// ── HSN-wise Tax Summary ────────────────────────────────────────────────────
$stmtHSN = $pdo->prepare("
    SELECT
        ii.hsn_code,
        SUM(ii.quantity)     AS total_qty,
        SUM(ii.total - ii.cgst_amount - ii.sgst_amount - ii.igst_amount) AS taxable_value,
        ii.tax_rate,
        SUM(ii.cgst_amount)  AS cgst,
        SUM(ii.sgst_amount)  AS sgst,
        SUM(ii.igst_amount)  AS igst,
        SUM(ii.total)        AS total_value
    FROM invoice_items ii
    JOIN invoices inv ON ii.invoice_id = inv.id
    WHERE inv.company_id = ?
      AND inv.status != 'cancelled'
      AND inv.invoice_date BETWEEN ? AND ?
    GROUP BY ii.hsn_code, ii.tax_rate
    ORDER BY ii.hsn_code ASC
");
$stmtHSN->execute([$company_id, $from_date, $to_date]);
$hsn_rows = $stmtHSN->fetchAll();

// ── All Invoices for detailed listing ──────────────────────────────────────
$stmtInvoices = $pdo->prepare("
    SELECT
        i.invoice_number, i.invoice_date, i.due_date,
        i.subtotal, i.cgst_amount, i.sgst_amount, i.igst_amount,
        i.tax_amount, i.total_amount, i.status,
        p.name AS customer_name, p.company_name, p.gstin AS customer_gstin, p.state AS customer_state
    FROM invoices i
    JOIN parties p ON i.party_id = p.id
    WHERE i.company_id = ? AND i.status != 'cancelled' AND i.invoice_date BETWEEN ? AND ?
    ORDER BY i.invoice_date ASC, i.id ASC
");
$stmtInvoices->execute([$company_id, $from_date, $to_date]);
$all_invoices = $stmtInvoices->fetchAll();

// ── Period Totals ───────────────────────────────────────────────────────────
$grand_taxable = array_sum(array_column($all_invoices, 'subtotal'));
$grand_cgst    = array_sum(array_column($all_invoices, 'cgst_amount'));
$grand_sgst    = array_sum(array_column($all_invoices, 'sgst_amount'));
$grand_igst    = array_sum(array_column($all_invoices, 'igst_amount'));
$grand_total   = array_sum(array_column($all_invoices, 'total_amount'));

$page_title = 'GSTR-1 — Outward Supplies for ' . $period_label;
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
                    <h1>GSTR-1 — Outward Supplies Statement</h1>
                    <p>Details of sales invoices issued during <strong><?= e($period_label) ?></strong></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>gst/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> GST Centre
                    </a>
                    <button onclick="window.print()" class="btn btn-outline btn-sm btn-print-hide">
                        <i class="fa-solid fa-print"></i> Print / PDF
                    </button>
                </div>
            </div>

            <!-- Period Selector -->
            <div class="chart-card mb-4 btn-print-hide">
                <div class="p-3">
                    <form method="GET" class="row g-2 align-items-center">
                        <div class="col-auto">
                            <label class="col-form-label fw-semibold">Select Period:</label>
                        </div>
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
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary btn-sm">Apply Period</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- GSTIN Info Banner -->
            <div class="chart-card mb-4" style="background: linear-gradient(135deg,#1E3A5F,#0F172A);color:#fff;">
                <div class="p-4 d-flex flex-wrap gap-4 justify-content-between align-items-center">
                    <div>
                        <div class="small text-white-50 mb-1">REGISTERED TAXPAYER</div>
                        <div class="fw-bold fs-5"><?= e($company['legal_name'] ?: $company['name']) ?></div>
                        <div class="small text-white-50">GSTIN: <code class="text-warning"><?= e($company['gstin'] ?: 'N/A') ?></code> &bull; Return Period: <strong class="text-white"><?= e($period_label) ?></strong></div>
                    </div>
                    <div class="text-end">
                        <div class="small text-white-50">Total Outward Supplies</div>
                        <div class="fs-3 fw-bold text-success"><?= format_currency($grand_total, $sym) ?></div>
                        <div class="small text-white-50"><?= count($all_invoices) ?> invoice(s) | Tax: <?= format_currency($grand_cgst + $grand_sgst + $grand_igst, $sym) ?></div>
                    </div>
                </div>
            </div>

            <!-- Section 4A — B2B Invoices -->
            <div class="chart-card mb-4">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-building text-primary me-2"></i> Table 4A — B2B Taxable Supplies (GST-Registered Recipients)</h3>
                </div>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Receiver Legal Name</th>
                                <th>GSTIN</th>
                                <th>State</th>
                                <th style="text-align:center">Invoices</th>
                                <th style="text-align:right">Taxable Value</th>
                                <th style="text-align:right">CGST</th>
                                <th style="text-align:right">SGST</th>
                                <th style="text-align:right">IGST</th>
                                <th style="text-align:right">Invoice Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($b2b_rows)): ?>
                                <tr><td colspan="10" class="text-center py-4 text-muted">No B2B invoices for this period.</td></tr>
                            <?php else: ?>
                                <?php $sno = 1; foreach ($b2b_rows as $r): ?>
                                <tr>
                                    <td><?= $sno++ ?></td>
                                    <td><strong><?= e($r['receiver_name']) ?></strong></td>
                                    <td><code><?= e($r['receiver_gstin']) ?></code></td>
                                    <td><?= e($r['receiver_state'] ?: '—') ?></td>
                                    <td style="text-align:center"><?= $r['invoice_count'] ?></td>
                                    <td style="text-align:right"><?= format_currency($r['taxable_value'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($r['cgst'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($r['sgst'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($r['igst'], $sym) ?></td>
                                    <td style="text-align:right" class="fw-bold"><?= format_currency($r['invoice_value'], $sym) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section 7 — B2C Summary -->
            <div class="chart-card mb-4">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-users text-success me-2"></i> Table 7 — B2C Summary (Unregistered / Consumer Supplies)</h3>
                </div>
                <div class="p-3">
                    <?php if (!$b2c || $b2c['count'] == 0): ?>
                        <p class="text-muted text-center py-3">No B2C supplies for this period.</p>
                    <?php else: ?>
                    <div class="row g-3">
                        <div class="col-sm-4"><div class="p-3 bg-light rounded"><div class="small text-muted mb-1">Taxable Value</div><strong><?= format_currency($b2c['taxable_value'], $sym) ?></strong></div></div>
                        <div class="col-sm-4"><div class="p-3 bg-light rounded"><div class="small text-muted mb-1">CGST + SGST</div><strong><?= format_currency((float)$b2c['cgst'] + (float)$b2c['sgst'], $sym) ?></strong></div></div>
                        <div class="col-sm-4"><div class="p-3 bg-light rounded"><div class="small text-muted mb-1">Total Invoice Value (<?= $b2c['count'] ?> invoices)</div><strong class="text-primary"><?= format_currency($b2c['invoice_value'], $sym) ?></strong></div></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- HSN Summary -->
            <div class="chart-card mb-4">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-hashtag text-warning me-2"></i> HSN-wise Summary of Outward Supplies</h3>
                </div>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>HSN / SAC Code</th>
                                <th style="text-align:right">Total Qty</th>
                                <th style="text-align:right">Taxable Value</th>
                                <th style="text-align:center">Rate</th>
                                <th style="text-align:right">CGST</th>
                                <th style="text-align:right">SGST</th>
                                <th style="text-align:right">IGST</th>
                                <th style="text-align:right">Total Tax</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($hsn_rows)): ?>
                                <tr><td colspan="9" class="text-center py-4 text-muted">No HSN data for this period.</td></tr>
                            <?php else: ?>
                                <?php $sno = 1; foreach ($hsn_rows as $h): ?>
                                <tr>
                                    <td><?= $sno++ ?></td>
                                    <td><code class="fw-bold"><?= e($h['hsn_code'] ?: 'N/A') ?></code></td>
                                    <td style="text-align:right"><?= number_format((float)$h['total_qty'], 2) ?></td>
                                    <td style="text-align:right"><?= format_currency($h['taxable_value'], $sym) ?></td>
                                    <td style="text-align:center"><span class="badge bg-info-subtle text-info border border-info-subtle"><?= (float)$h['tax_rate'] ?>%</span></td>
                                    <td style="text-align:right"><?= format_currency($h['cgst'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($h['sgst'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($h['igst'], $sym) ?></td>
                                    <td style="text-align:right" class="fw-bold text-primary"><?= format_currency((float)$h['cgst']+(float)$h['sgst']+(float)$h['igst'], $sym) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($hsn_rows)): ?>
                        <tfoot>
                            <tr class="table-primary fw-bold">
                                <td colspan="3" style="text-align:right">GRAND TOTAL</td>
                                <td style="text-align:right"><?= format_currency($grand_taxable, $sym) ?></td>
                                <td></td>
                                <td style="text-align:right"><?= format_currency($grand_cgst, $sym) ?></td>
                                <td style="text-align:right"><?= format_currency($grand_sgst, $sym) ?></td>
                                <td style="text-align:right"><?= format_currency($grand_igst, $sym) ?></td>
                                <td style="text-align:right"><?= format_currency($grand_cgst+$grand_sgst+$grand_igst, $sym) ?></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Full Invoice List -->
            <div class="chart-card">
                <div class="chart-card-header d-flex justify-content-between align-items-center">
                    <h3><i class="fa-solid fa-list text-muted me-2"></i> All Outward Invoices — <?= e($period_label) ?></h3>
                    <a href="<?= BASE_URL ?>reports/export_csv.php?type=invoices&from=<?= $from_date ?>&to=<?= $to_date ?>" class="btn btn-outline btn-sm btn-print-hide">
                        <i class="fa-solid fa-file-csv me-1"></i> Export CSV
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Invoice No.</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>GSTIN</th>
                                <th style="text-align:right">Taxable</th>
                                <th style="text-align:right">Tax</th>
                                <th style="text-align:right">Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($all_invoices)): ?>
                                <tr><td colspan="9" class="text-center py-4 text-muted">No invoices for this period.</td></tr>
                            <?php else: ?>
                                <?php $sno = 1; foreach ($all_invoices as $inv): ?>
                                <tr>
                                    <td><?= $sno++ ?></td>
                                    <td><strong class="text-primary"><?= e($inv['invoice_number']) ?></strong></td>
                                    <td><?= format_date($inv['invoice_date']) ?></td>
                                    <td><?= e($inv['company_name'] ?: $inv['customer_name']) ?></td>
                                    <td><code><?= e($inv['customer_gstin'] ?: 'Unregistered') ?></code></td>
                                    <td style="text-align:right"><?= format_currency($inv['subtotal'], $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($inv['tax_amount'], $sym) ?></td>
                                    <td style="text-align:right" class="fw-bold"><?= format_currency($inv['total_amount'], $sym) ?></td>
                                    <td><?= get_badge($inv['status']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="table-light fw-bold">
                                    <td colspan="5" style="text-align:right">TOTAL</td>
                                    <td style="text-align:right"><?= format_currency($grand_taxable, $sym) ?></td>
                                    <td style="text-align:right"><?= format_currency($grand_cgst+$grand_sgst+$grand_igst, $sym) ?></td>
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
