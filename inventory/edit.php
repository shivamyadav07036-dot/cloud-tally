<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Edit Product or Service Item Controller
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Please select an item to edit.');
    header('Location: ' . BASE_URL . 'inventory/index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND company_id = ?");
$stmt->execute([$id, $company_id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('danger', 'Item not found.');
    header('Location: ' . BASE_URL . 'inventory/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0) ?: null;
        $item_type = in_array($_POST['item_type'] ?? '', ['product', 'service']) ? $_POST['item_type'] : 'product';
        $sku = trim($_POST['sku'] ?? '');
        $hsn_code = trim($_POST['hsn_code'] ?? '');
        $unit = strtoupper(trim($_POST['unit'] ?? 'PCS'));
        $sale_price = (float)($_POST['sale_price'] ?? 0);
        $purchase_price = (float)($_POST['purchase_price'] ?? 0);
        $tax_rate = (float)($_POST['tax_rate'] ?? 18.00);
        $min_stock_alert = (float)($_POST['min_stock_alert'] ?? 5);
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($name === '') {
            $error = 'Please enter an item name.';
        } elseif ($sale_price < 0 || $purchase_price < 0) {
            $error = 'Price values cannot be negative.';
        } else {
            try {
                $stmtUpd = $pdo->prepare("
                    UPDATE products SET 
                        category_id = ?, name = ?, sku = ?, hsn_code = ?, unit = ?,
                        sale_price = ?, purchase_price = ?, tax_rate = ?, min_stock_alert = ?,
                        item_type = ?, status = ?
                    WHERE id = ? AND company_id = ?
                ");
                $stmtUpd->execute([
                    $category_id, $name, $sku, $hsn_code, $unit,
                    $sale_price, $purchase_price, $tax_rate, $min_stock_alert,
                    $item_type, $status, $id, $company_id
                ]);

                set_flash('success', "Item '{$name}' updated successfully.");
                header('Location: ' . BASE_URL . 'inventory/index.php');
                exit;

            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch categories
$stmtCategories = $pdo->prepare("SELECT * FROM categories WHERE company_id = ? ORDER BY name ASC");
$stmtCategories->execute([$company_id]);
$categories = $stmtCategories->fetchAll();

$page_title = 'Edit ' . $product['name'];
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
                    <h1>Edit Catalog Item</h1>
                    <p>Modify specifications, pricing and tax for <?= e($product['name']) ?></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>inventory/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Inventory
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fa-solid fa-circle-exclamation me-2"></i> <?= e($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="chart-card">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Item Details</h3>
                </div>
                <div class="p-4">
                    <form action="" method="POST">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label required">Item / Product Name</label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? $product['name']) ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label required">Item Classification</label>
                                <select name="item_type" id="item_type" class="form-select" onchange="toggleItemType(this.value)" required>
                                    <option value="product" <?= (($_POST['item_type'] ?? $product['item_type']) === 'product') ? 'selected' : '' ?>>Physical Product (Stockable)</option>
                                    <option value="service" <?= (($_POST['item_type'] ?? $product['item_type']) === 'service') ? 'selected' : '' ?>>Service (Billable Hours/Jobs)</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">-- No Category --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id'] ?? $product['category_id']) == $cat['id']) ? 'selected' : '' ?>>
                                            <?= e($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">SKU / Item Code</label>
                                <input type="text" name="sku" class="form-control" value="<?= htmlspecialchars($_POST['sku'] ?? $product['sku']) ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">HSN / SAC Code</label>
                                <input type="text" name="hsn_code" id="hsn_code" class="form-control" value="<?= htmlspecialchars($_POST['hsn_code'] ?? $product['hsn_code']) ?>">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label required">Unit of Measurement</label>
                                <select name="unit" class="form-select" required>
                                    <?php 
                                    $units = ['PCS', 'BOX', 'NOS', 'KGS', 'MTR', 'HRS', 'SET', 'JOB'];
                                    $cur_unit = $_POST['unit'] ?? $product['unit'];
                                    foreach ($units as $u): 
                                    ?>
                                        <option value="<?= $u ?>" <?= ($cur_unit === $u) ? 'selected' : '' ?>><?= $u ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label required">Purchase Cost (<?= $sym ?>)</label>
                                <input type="number" step="0.01" min="0" name="purchase_price" class="form-control" value="<?= htmlspecialchars($_POST['purchase_price'] ?? $product['purchase_price']) ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label required">Selling Price (<?= $sym ?>)</label>
                                <input type="number" step="0.01" min="0" name="sale_price" class="form-control" value="<?= htmlspecialchars($_POST['sale_price'] ?? $product['sale_price']) ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label required">GST Tax Rate</label>
                                <select name="tax_rate" class="form-select" required>
                                    <?php 
                                    $rates = [0.00, 5.00, 12.00, 18.00, 28.00];
                                    $cur_rate = (float)($_POST['tax_rate'] ?? $product['tax_rate']);
                                    foreach ($rates as $r):
                                    ?>
                                        <option value="<?= number_format($r, 2, '.', '') ?>" <?= ($cur_rate == $r) ? 'selected' : '' ?>><?= (float)$r ?>% GST</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4 stock-field">
                                <label class="form-label">Current Stock Quantity</label>
                                <input type="text" class="form-control bg-light" value="<?= (float)$product['current_stock'] ?> <?= e($product['unit']) ?>" disabled>
                                <div class="form-text">To modify stock count, use <a href="<?= BASE_URL ?>inventory/stock_adjust.php?product_id=<?= $product['id'] ?>">Stock Adjustment</a>.</div>
                            </div>

                            <div class="col-md-4 stock-field">
                                <label class="form-label">Low Stock Warning Threshold</label>
                                <input type="number" step="0.01" min="0" name="min_stock_alert" class="form-control" value="<?= htmlspecialchars($_POST['min_stock_alert'] ?? $product['min_stock_alert']) ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label required">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="active" <?= (($_POST['status'] ?? $product['status']) === 'active') ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= (($_POST['status'] ?? $product['status']) === 'inactive') ? 'selected' : '' ?>>Inactive / Discontinued</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa-solid fa-check me-2"></i> Update Item
                            </button>
                            <a href="<?= BASE_URL ?>inventory/index.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function toggleItemType(type) {
    const stockFields = document.querySelectorAll('.stock-field');
    stockFields.forEach(el => el.style.display = (type === 'service') ? 'none' : 'block');
}
document.addEventListener('DOMContentLoaded', () => {
    toggleItemType(document.getElementById('item_type').value);
});
</script>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
