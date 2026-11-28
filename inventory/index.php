<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Inventory & Stock Management Catalog
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

// Handle quick category creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_category') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $cat_name = trim($_POST['category_name'] ?? '');
        $cat_type = $_POST['category_type'] ?? 'product';
        if ($cat_name !== '') {
            $stmtCat = $pdo->prepare("INSERT INTO categories (company_id, name, type) VALUES (?, ?, ?)");
            $stmtCat->execute([$company_id, $cat_name, $cat_type]);
            set_flash('success', "Category '{$cat_name}' added successfully.");
            header('Location: ' . BASE_URL . 'inventory/index.php');
            exit;
        }
    }
}

// Fetch categories for filtering and dropdowns
$stmtCategories = $pdo->prepare("SELECT * FROM categories WHERE company_id = ? ORDER BY name ASC");
$stmtCategories->execute([$company_id]);
$categories = $stmtCategories->fetchAll();

// Filters
$search = trim($_GET['search'] ?? '');
$category_id = (int)($_GET['category_id'] ?? 0);
$type_filter = trim($_GET['type'] ?? '');
$stock_status = trim($_GET['status'] ?? '');

$sql = "
    SELECT p.*, c.name as category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.company_id = ?
";
$params = [$company_id];

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.hsn_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_id > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
}

if ($type_filter !== '' && in_array($type_filter, ['product', 'service'])) {
    $sql .= " AND p.item_type = ?";
    $params[] = $type_filter;
}

if ($stock_status === 'low') {
    $sql .= " AND p.item_type = 'product' AND p.current_stock > 0 AND p.current_stock <= p.min_stock_alert";
} elseif ($stock_status === 'out') {
    $sql .= " AND p.item_type = 'product' AND p.current_stock <= 0";
} elseif ($stock_status === 'in') {
    $sql .= " AND (p.item_type = 'service' OR p.current_stock > p.min_stock_alert)";
}

$sql .= " ORDER BY p.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Calculate inventory statistics
$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(id) as total_items,
        SUM(CASE WHEN item_type = 'product' AND current_stock <= min_stock_alert THEN 1 ELSE 0 END) as low_stock_items,
        SUM(CASE WHEN item_type = 'product' THEN current_stock * purchase_price ELSE 0 END) as inventory_valuation,
        SUM(CASE WHEN item_type = 'service' THEN 1 ELSE 0 END) as total_services
    FROM products
    WHERE company_id = ?
");
$stmtStats->execute([$company_id]);
$stats = $stmtStats->fetch();

$page_title = 'Inventory & Stock Management';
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
                    <h1>Inventory &amp; Stock Master</h1>
                    <p>Catalog products, services, valuation, HSN codes, and stock levels</p>
                </div>
                <div class="page-actions">
                    <button type="button" class="btn btn-outline btn-sm" data-bs-toggle="modal" data-bs-target="#categoryModal">
                        <i class="fa-solid fa-folder-plus"></i> New Category
                    </button>
                    <a href="<?= BASE_URL ?>inventory/stock_adjust.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-sliders"></i> Reconcile / Adjust Stock
                    </a>
                    <a href="<?= BASE_URL ?>inventory/create.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-plus"></i> Add Item / Service
                    </a>
                </div>
            </div>

            <!-- KPI Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Total Catalog Items</span>
                            <div class="stat-icon icon-primary"><i class="fa-solid fa-boxes-stacked"></i></div>
                        </div>
                        <div class="stat-value"><?= number_format($stats['total_items'] ?? 0) ?></div>
                        <div class="stat-subtext">Active items in catalog</div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Stock Valuation (Cost)</span>
                            <div class="stat-icon icon-success"><i class="fa-solid fa-vault"></i></div>
                        </div>
                        <div class="stat-value"><?= format_currency($stats['inventory_valuation'] ?? 0, $sym) ?></div>
                        <div class="stat-subtext">Current stock asset value</div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Low Stock Warnings</span>
                            <div class="stat-icon icon-danger"><i class="fa-solid fa-triangle-exclamation"></i></div>
                        </div>
                        <div class="stat-value text-danger"><?= number_format($stats['low_stock_items'] ?? 0) ?></div>
                        <div class="stat-subtext">At or below reorder threshold</div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Services / Billables</span>
                            <div class="stat-icon icon-info"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                        </div>
                        <div class="stat-value"><?= number_format($stats['total_services'] ?? 0) ?></div>
                        <div class="stat-subtext">Non-physical offerings</div>
                    </div>
                </div>
            </div>

            <!-- Filter Controls -->
            <div class="chart-card mb-4">
                <div class="p-3">
                    <form method="GET" action="" class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                <input type="text" name="search" class="form-control border-start-0" placeholder="Search by name, SKU or HSN..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select name="category_id" class="form-select">
                                <option value="0">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $category_id == $cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="type" class="form-select">
                                <option value="">All Types</option>
                                <option value="product" <?= $type_filter === 'product' ? 'selected' : '' ?>>Products</option>
                                <option value="service" <?= $type_filter === 'service' ? 'selected' : '' ?>>Services</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="status" class="form-select">
                                <option value="">All Stock Levels</option>
                                <option value="low" <?= $stock_status === 'low' ? 'selected' : '' ?>>Low Stock</option>
                                <option value="out" <?= $stock_status === 'out' ? 'selected' : '' ?>>Out of Stock</option>
                                <option value="in" <?= $stock_status === 'in' ? 'selected' : '' ?>>Adequate</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-flex gap-1">
                            <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter"></i></button>
                            <?php if ($search || $category_id || $type_filter || $stock_status): ?>
                                <a href="<?= BASE_URL ?>inventory/index.php" class="btn btn-outline" title="Reset Filters"><i class="fa-solid fa-rotate-left"></i></a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Items Table -->
            <div class="chart-card">
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Item Details</th>
                                <th>Category</th>
                                <th>HSN/SAC</th>
                                <th style="text-align: right;">Unit Cost</th>
                                <th style="text-align: right;">Selling Price</th>
                                <th style="text-align: center;">GST %</th>
                                <th style="text-align: center;">Stock Status</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($products)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-box-open fa-3x mb-3 d-block text-secondary opacity-50"></i>
                                        No inventory or service items found matching your criteria.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($products as $p): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($p['name']) ?></div>
                                            <div class="small text-muted">
                                                SKU: <span class="badge bg-light text-secondary border"><?= e($p['sku'] ?: 'N/A') ?></span>
                                                &bull; <?= ucfirst($p['item_type']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= e($p['category_name'] ?: 'Uncategorized') ?></span>
                                        </td>
                                        <td><code><?= e($p['hsn_code'] ?: '—') ?></code></td>
                                        <td style="text-align: right;"><?= format_currency($p['purchase_price'], $sym) ?></td>
                                        <td style="text-align: right;" class="fw-semibold text-primary"><?= format_currency($p['sale_price'], $sym) ?></td>
                                        <td style="text-align: center;">
                                            <span class="badge bg-info-subtle text-info border border-info-subtle"><?= (float)$p['tax_rate'] ?>%</span>
                                        </td>
                                        <td style="text-align: center;">
                                            <?php if ($p['item_type'] === 'service'): ?>
                                                <span class="badge bg-secondary-subtle text-secondary">Service (N/A)</span>
                                            <?php else: ?>
                                                <?php 
                                                    $stk = (float)$p['current_stock'];
                                                    $alert = (float)$p['min_stock_alert'];
                                                ?>
                                                <?php if ($stk <= 0): ?>
                                                    <span class="badge bg-danger">Out of Stock (0 <?= e($p['unit']) ?>)</span>
                                                <?php elseif ($stk <= $alert): ?>
                                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-triangle-exclamation me-1"></i> Low (<?= $stk ?> <?= e($p['unit']) ?>)</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?= $stk ?> <?= e($p['unit']) ?></span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right;">
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($p['item_type'] === 'product'): ?>
                                                    <a href="<?= BASE_URL ?>inventory/stock_adjust.php?product_id=<?= $p['id'] ?>" class="btn btn-outline" title="Adjust Stock">
                                                        <i class="fa-solid fa-sliders"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="<?= BASE_URL ?>inventory/edit.php?id=<?= $p['id'] ?>" class="btn btn-outline" title="Edit Item">
                                                    <i class="fa-solid fa-pen-to-square"></i>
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

        </div>
    </div>
</div>

<!-- Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_category">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-folder-plus text-primary me-2"></i> Add Item Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label required">Category Name</label>
                    <input type="text" name="category_name" class="form-control" placeholder="e.g. Laptops &amp; Computers, Networking, Consulting" required>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Category Type</label>
                    <select name="category_type" class="form-select" required>
                        <option value="product">Product / Inventory</option>
                        <option value="expense">Expense Category</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Category</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
