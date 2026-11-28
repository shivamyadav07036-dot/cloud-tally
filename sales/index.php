<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Sales Invoices Directory
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$status_filter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT i.*, p.name as customer_name, p.company_name as customer_company, p.phone as customer_phone
    FROM invoices i
    JOIN parties p ON i.party_id = p.id
    WHERE i.company_id = ?
";
$params = [$company_id];

if ($status_filter) {
    $sql .= " AND i.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $sql .= " AND (i.invoice_number LIKE ? OR p.name LIKE ? OR p.company_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY i.invoice_date DESC, i.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

// Summary counts
$stmtTotals = $pdo->prepare("
    SELECT 
        COUNT(*) as total_count,
        COALESCE(SUM(total_amount), 0) as total_revenue,
        COALESCE(SUM(paid_amount), 0) as total_received,
        COALESCE(SUM(balance_due), 0) as total_due
    FROM invoices
    WHERE company_id = ? AND status != 'cancelled'
");
$stmtTotals->execute([$company_id]);
$summary = $stmtTotals->fetch();

$page_title = 'Sales Invoices';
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
                    <h1>Sales Invoices</h1>
                    <p>GST tax invoices, customer billings and receivables tracking</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>sales/create.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-plus"></i> Create New Invoice
                    </a>
                </div>
            </div>

            <!-- KPI Row -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="metric-card">
                        <div class="metric-title">Total Billed Revenue</div>
                        <div class="metric-value"><?= format_currency($summary['total_revenue'], $sym) ?></div>
                        <div class="metric-subtitle text-muted"><?= $summary['total_count'] ?> Total Invoices</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-card success">
                        <div class="metric-title">Total Payments Cleared</div>
                        <div class="metric-value" style="color: #10B981;"><?= format_currency($summary['total_received'], $sym) ?></div>
                        <div class="metric-subtitle text-success"><i class="fa-solid fa-circle-check"></i> Credited to Bank/Cash</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-card danger">
                        <div class="metric-title">Outstanding Receivables</div>
                        <div class="metric-value" style="color: #EF4444;"><?= format_currency($summary['total_due'], $sym) ?></div>
                        <div class="metric-subtitle text-danger"><i class="fa-solid fa-clock"></i> Pending Collection</div>
                    </div>
                </div>
            </div>

            <!-- Filter & Search -->
            <div class="filter-card">
                <form method="GET" action="" class="filter-form">
                    <div style="flex-grow: 1; min-width: 220px;">
                        <label class="form-label">Search Invoices</label>
                        <input type="text" name="search" class="form-control" placeholder="Invoice #, Customer Name, Company..." value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <div style="width: 180px;">
                        <label class="form-label">Status Filter</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid in Full</option>
                            <option value="partial" <?= $status_filter === 'partial' ? 'selected' : '' ?>>Partial</option>
                            <option value="unpaid" <?= $status_filter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                            <option value="overdue" <?= $status_filter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                        <a href="<?= BASE_URL ?>sales/index.php" class="btn btn-outline btn-sm">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Invoices Table -->
            <div class="dashboard-card">
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer &amp; Company</th>
                                <th>Date</th>
                                <th>Due Date</th>
                                <th style="text-align: right;">Total Amount</th>
                                <th style="text-align: right;">Balance Due</th>
                                <th style="text-align: center;">Status</th>
                                <th style="text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($invoices)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No sales invoices found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($invoices as $inv): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>sales/view.php?id=<?= $inv['id'] ?>" style="font-weight: 700; color: #2563EB;">
                                                <?= e($inv['invoice_number']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <strong><?= e($inv['customer_company'] ?: $inv['customer_name']) ?></strong>
                                            <?php if ($inv['customer_company']): ?>
                                                <div style="font-size: 12px; color: #64748B;">Attn: <?= e($inv['customer_name']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= format_date($inv['invoice_date']) ?></td>
                                        <td>
                                            <?php
                                            $isOverdue = ($inv['status'] !== 'paid' && strtotime($inv['due_date']) < time());
                                            ?>
                                            <span style="<?= $isOverdue ? 'color:#EF4444; font-weight:700;' : '' ?>">
                                                <?= format_date($inv['due_date']) ?>
                                            </span>
                                        </td>
                                        <td style="text-align: right; font-weight: 700; color: #0F172A;">
                                            <?= format_currency($inv['total_amount'], $sym) ?>
                                        </td>
                                        <td style="text-align: right; font-weight: 700; color: <?= $inv['balance_due'] > 0 ? '#EF4444' : '#10B981' ?>;">
                                            <?= format_currency($inv['balance_due'], $sym) ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <?= get_badge($inv['status']) ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="<?= BASE_URL ?>sales/view.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline" title="View & Print">
                                                    <i class="fa-solid fa-eye text-primary"></i>
                                                </a>
                                                <?php if ($inv['balance_due'] > 0): ?>
                                                    <a href="<?= BASE_URL ?>sales/payment.php?invoice_id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-success" title="Record Payment Receipt">
                                                        <i class="fa-solid fa-money-bill-wave"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
