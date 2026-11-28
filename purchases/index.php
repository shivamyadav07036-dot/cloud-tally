<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Purchase Bills & Accounts Payable Directory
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
    SELECT pu.*, pa.name as supplier_name, pa.company_name as supplier_company, pa.phone as supplier_phone
    FROM purchases pu
    JOIN parties pa ON pu.party_id = pa.id
    WHERE pu.company_id = ?
";
$params = [$company_id];

if ($status_filter) {
    $sql .= " AND pu.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $sql .= " AND (pu.bill_number LIKE ? OR pa.name LIKE ? OR pa.company_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY pu.purchase_date DESC, pu.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$purchases = $stmt->fetchAll();

// Summary stats
$stmtTotals = $pdo->prepare("
    SELECT 
        COUNT(*) as total_count,
        COALESCE(SUM(total_amount), 0) as total_purchased,
        COALESCE(SUM(paid_amount), 0) as total_paid,
        COALESCE(SUM(balance_due), 0) as total_payable
    FROM purchases
    WHERE company_id = ?
");
$stmtTotals->execute([$company_id]);
$summary = $stmtTotals->fetch();

$page_title = 'Purchase Bills & Vendors';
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
                    <h1>Purchase Bills</h1>
                    <p>Track vendor bills, Input Tax Credit (ITC) and accounts payable</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>purchases/create.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-plus"></i> Record Purchase Bill
                    </a>
                </div>
            </div>

            <!-- KPI Row -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="metric-card warning">
                        <div class="metric-title">Total Purchases Incurred</div>
                        <div class="metric-value"><?= format_currency($summary['total_purchased'], $sym) ?></div>
                        <div class="metric-subtitle text-muted"><?= $summary['total_count'] ?> Purchase Bills</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-card success">
                        <div class="metric-title">Supplier Payments Settled</div>
                        <div class="metric-value" style="color: #10B981;"><?= format_currency($summary['total_paid'], $sym) ?></div>
                        <div class="metric-subtitle text-success"><i class="fa-solid fa-circle-check"></i> Paid via Bank/Cash</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="metric-card danger">
                        <div class="metric-title">Accounts Payable (Outstanding)</div>
                        <div class="metric-value" style="color: #EF4444;"><?= format_currency($summary['total_payable'], $sym) ?></div>
                        <div class="metric-subtitle text-danger"><i class="fa-solid fa-clock"></i> Due to Suppliers</div>
                    </div>
                </div>
            </div>

            <!-- Filter & Search -->
            <div class="filter-card">
                <form method="GET" action="" class="filter-form">
                    <div style="flex-grow: 1; min-width: 220px;">
                        <label class="form-label">Search Purchase Bills</label>
                        <input type="text" name="search" class="form-control" placeholder="Bill #, Supplier Name, Vendor Company..." value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <div style="width: 180px;">
                        <label class="form-label">Status Filter</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid</option>
                            <option value="partial" <?= $status_filter === 'partial' ? 'selected' : '' ?>>Partial</option>
                            <option value="unpaid" <?= $status_filter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                        <a href="<?= BASE_URL ?>purchases/index.php" class="btn btn-outline btn-sm">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Purchases Table -->
            <div class="dashboard-card">
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Bill #</th>
                                <th>Vendor / Supplier</th>
                                <th>Date</th>
                                <th>Due Date</th>
                                <th style="text-align: right;">Total Amount</th>
                                <th style="text-align: right;">Balance Due</th>
                                <th style="text-align: center;">Status</th>
                                <th style="text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($purchases)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No purchase bills recorded yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($purchases as $p): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>purchases/view.php?id=<?= $p['id'] ?>" style="font-weight: 700; color: #2563EB;">
                                                <?= e($p['bill_number']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <strong><?= e($p['supplier_company'] ?: $p['supplier_name']) ?></strong>
                                        </td>
                                        <td><?= format_date($p['purchase_date']) ?></td>
                                        <td><?= format_date($p['due_date']) ?></td>
                                        <td style="text-align: right; font-weight: 700; color: #0F172A;">
                                            <?= format_currency($p['total_amount'], $sym) ?>
                                        </td>
                                        <td style="text-align: right; font-weight: 700; color: <?= $p['balance_due'] > 0 ? '#EF4444' : '#10B981' ?>;">
                                            <?= format_currency($p['balance_due'], $sym) ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <?= get_badge($p['status']) ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="<?= BASE_URL ?>purchases/view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline" title="View Bill Details">
                                                    <i class="fa-solid fa-eye text-primary"></i>
                                                </a>
                                                <?php if ($p['balance_due'] > 0): ?>
                                                    <a href="<?= BASE_URL ?>purchases/payment.php?purchase_id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" title="Disburse Payment">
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
