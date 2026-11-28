<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Parties Directory (Customers & Suppliers)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$type_filter = trim($_GET['type'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM parties WHERE company_id = ?";
$params = [$company_id];

if ($type_filter) {
    if ($type_filter === 'customer') {
        $sql .= " AND party_type IN ('customer', 'both')";
    } elseif ($type_filter === 'supplier') {
        $sql .= " AND party_type IN ('supplier', 'both')";
    }
}

if ($search) {
    $sql .= " AND (name LIKE ? OR company_name LIKE ? OR gstin LIKE ? OR phone LIKE ? OR city LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$parties = $stmt->fetchAll();

// Metrics
$stmtM = $pdo->prepare("
    SELECT 
        COUNT(CASE WHEN party_type IN ('customer', 'both') THEN 1 END) as cust_count,
        COUNT(CASE WHEN party_type IN ('supplier', 'both') THEN 1 END) as supp_count
    FROM parties WHERE company_id = ?
");
$stmtM->execute([$company_id]);
$counts = $stmtM->fetch();

$page_title = 'Customers & Suppliers (Parties)';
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
                    <h1>Parties (Customers &amp; Suppliers)</h1>
                    <p>Manage clients, debtors, vendors, creditors, GSTIN and contact details</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>customers/create.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-user-plus"></i> Add New Party
                    </a>
                </div>
            </div>

            <!-- KPI Row -->
            <div class="row g-3 mb-4">
                <div class="col-md-6 col-lg-3">
                    <div class="metric-card">
                        <div class="metric-title">Active Customers</div>
                        <div class="metric-value"><?= $counts['cust_count'] ?></div>
                        <div class="metric-subtitle text-primary"><i class="fa-solid fa-users"></i> Debtors &amp; Clients</div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="metric-card warning">
                        <div class="metric-title">Active Suppliers</div>
                        <div class="metric-value"><?= $counts['supp_count'] ?></div>
                        <div class="metric-subtitle text-warning"><i class="fa-solid fa-truck"></i> Vendors &amp; Creditors</div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="metric-card success">
                        <div class="metric-title">Receivables Ledger</div>
                        <div class="metric-value text-success"><?= $company['currency_symbol'] ?> Live</div>
                        <div class="metric-subtitle text-muted">Customer statements</div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="metric-card info">
                        <div class="metric-title">GST Profiles</div>
                        <div class="metric-value text-info">B2B &amp; B2C</div>
                        <div class="metric-subtitle text-muted">HSN &amp; State compliance</div>
                    </div>
                </div>
            </div>

            <!-- Filter & Search Bar -->
            <div class="filter-card">
                <form method="GET" action="" class="filter-form">
                    <div style="flex-grow: 1; min-width: 220px;">
                        <label class="form-label">Search Parties</label>
                        <input type="text" name="search" class="form-control" placeholder="Name, Company, GSTIN, City, Phone..." value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <div style="width: 180px;">
                        <label class="form-label">Party Classification</label>
                        <select name="type" class="form-select">
                            <option value="">All Parties</option>
                            <option value="customer" <?= $type_filter === 'customer' ? 'selected' : '' ?>>Customers Only</option>
                            <option value="supplier" <?= $type_filter === 'supplier' ? 'selected' : '' ?>>Suppliers Only</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Search</button>
                        <a href="<?= BASE_URL ?>customers/index.php" class="btn btn-outline btn-sm">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Parties Directory Table -->
            <div class="dashboard-card">
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Party / Contact Name</th>
                                <th>Company / Trade Name</th>
                                <th>Classification</th>
                                <th>GSTIN</th>
                                <th>State / City</th>
                                <th>Contact</th>
                                <th style="text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($parties)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No customer or supplier records found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($parties as $p): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>customers/view.php?id=<?= $p['id'] ?>" style="font-weight: 700; color: #2563EB;">
                                                <?= e($p['name']) ?>
                                            </a>
                                        </td>
                                        <td><strong><?= e($p['company_name'] ?: '—') ?></strong></td>
                                        <td><?= get_badge($p['party_type']) ?></td>
                                        <td><code><?= e($p['gstin'] ?: 'Unregistered') ?></code></td>
                                        <td><?= e($p['city'] ? $p['city'] . ', ' . $p['state'] : $p['state']) ?></td>
                                        <td>
                                            <div style="font-size: 12.5px;"><?= e($p['phone'] ?: $p['email']) ?></div>
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="<?= BASE_URL ?>customers/view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline" title="View Statement">
                                                    <i class="fa-solid fa-eye text-primary"></i>
                                                </a>
                                                <a href="<?= BASE_URL ?>customers/edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline" title="Edit Profile">
                                                    <i class="fa-solid fa-pen text-muted"></i>
                                                </a>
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
