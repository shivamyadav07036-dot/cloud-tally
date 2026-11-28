<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Create New Product or Service Item Controller
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0) ?: null;
        $item_type = in_array($_POST['item_type'] ?? '', ['product', 'service']) ? $_POST['item_type'] : 'product';
        $sku = trim($_POST['sku'] ?? '');
        $hsn_code = trim($_POST['hsn_code'] ?? ($item_type === 'service' ? '998311' : '847130'));
        $unit = strtoupper(trim($_POST['unit'] ?? 'PCS'));
        $sale_price = (float)($_POST['sale_price'] ?? 0);
        $purchase_price = (float)($_POST['purchase_price'] ?? 0);
        $tax_rate = (float)($_POST['tax_rate'] ?? 18.00);
        $initial_stock = ($item_type === 'product') ? (float)($_POST['initial_stock'] ?? 0) : 0;
        $min_stock_alert = (float)($_POST['min_stock_alert'] ?? 5);

        if ($name === '') {
            $error = 'Please enter an item name.';
        } elseif ($sale_price < 0 || $purchase_price < 0) {
            $error = 'Price values cannot be negative.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO products (
                        company_id, category_id, name, sku, hsn_code, unit,
                        sale_price, purchase_price, tax_rate, current_stock, min_stock_alert,
                        item_type, status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                ");
                $stmt->execute([
                    $company_id, $category_id, $name, $sku, $hsn_code, $unit,
                    $sale_price, $purchase_price, $tax_rate, $initial_stock, $min_stock_alert,
                    $item_type
                ]);
                $product_id = $pdo->lastInsertId();

                // If opening stock provided, record initial stock transaction
                if ($initial_stock > 0 && $item_type === 'product') {
                    record_stock_transaction(
                        $pdo, $company_id, $product_id, 'in', $initial_stock, $purchase_price,
                        'opening', null, date('Y-m-d'), 'Opening inventory balance'
                    );
                }

                $pdo->commit();

                set_flash('success', "Item '{$name}' created successfully.");
                header('Location: ' . BASE_URL . 'inventory/index.php');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch categories
$stmtCategories = $pdo->prepare("SELECT * FROM categories WHERE company_id = ? ORDER BY name ASC");
$stmtCategories->execute([$company_id]);
$categories = $stmtCategories->fetchAll();

$page_title = 'Add New Item / Service';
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
                    <h1>Add New Catalog Item</h1>
                    <p>Register inventory stock or billable services with pricing and tax</p>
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
                    <h3><i class="fa-solid fa-box-open text-primary me-2"></i> Item Specifications</h3>
                </div>
                <div class="p-4">
                    <form action="" method="POST">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label required">Item / Product Name</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Dell Latitude 7420 or Cloud Migration Consulting" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label required">Item Classification</label>
                                <select name="item_type" id="item_type" class="form-select" onchange="toggleItemType(this.value)" required>
                                    <option value="product" <?= (isset($_POST['item_type']) && $_POST['item_type'] === 'product') ? 'selected' : '' ?>>Physical Product (Stockable)</option>
                                    <option value="service" <?= (isset($_POST['item_type']) && $_POST['item_type'] === 'service') ? 'selected' : '' ?>>Service (Billable Hours/Jobs)</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">-- No Category --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                            <?= e($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">SKU / Item Code</label>
                                <input type="text" name="sku" class="form-control" placeholder="e.g. DELL-LAT-7420" value="<?= htmlspecialchars($_POST['sku'] ?? '') ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">HSN / SAC Code</label>
                                <input type="text" name="hsn_code" id="hsn_code" class="form-control" placeholder="e.g. 847130 or 998311" value="<?= htmlspecialchars($_POST['hsn_code'] ?? '847130') ?>">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label required">Unit of Measurement</label>
                                <select name="unit" class="form-select" required>
                                    <option value="PCS">PCS (Pieces)</option>
                                    <option value="BOX">BOX (Box)</option>
                                    <option value="NOS">NOS (Numbers)</option>
                                    <option value="KGS">KGS (Kilograms)</option>
                                    <option value="MTR">MTR (Meters)</option>
                                    <option value="HRS">HRS (Hours)</option>
                                    <option value="SET">SET (Set)</option>
                                    <option value="JOB">JOB (Job / Project)</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label required">Purchase Cost (<?= $sym ?>)</label>
                                <input type="number" step="0.01" min="0" name="purchase_price" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($_POST['purchase_price'] ?? '0.00') ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label required">Selling Price (<?= $sym ?>)</label>
                                <input type="number" step="0.01" min="0" name="sale_price" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($_POST['sale_price'] ?? '0.00') ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label required">GST Tax Rate</label>
                                <select name="tax_rate" class="form-select" required>
                                    <option value="0.00">0% (Nil / Exempt)</option>
                                    <option value="5.00">5% GST</option>
                                    <option value="12.00">12% GST</option>
                                    <option value="18.00" selected>18% GST (Standard)</option>
                                    <option value="28.00">28% GST (Luxury)</option>
                                </select>
                            </div>

                            <div class="col-md-6 stock-field">
                                <label class="form-label">Opening Stock Quantity</label>
                                <input type="number" step="0.01" min="0" name="initial_stock" id="initial_stock" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($_POST['initial_stock'] ?? '0') ?>">
                                <div class="form-text">Available quantity on hand right now</div>
                            </div>

                            <div class="col-md-6 stock-field">
                                <label class="form-label">Low Stock Warning Threshold</label>
                                <input type="number" step="0.01" min="0" name="min_stock_alert" id="min_stock_alert" class="form-control" placeholder="5.00" value="<?= htmlspecialchars($_POST['min_stock_alert'] ?? '5.00') ?>">
                                <div class="form-text">System alerts when stock falls below this amount</div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa-solid fa-check me-2"></i> Save Catalog Item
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
    const hsnInput = document.getElementById('hsn_code');
    if (type === 'service') {
        stockFields.forEach(el => el.style.display = 'none');
        if (hsnInput.value === '847130') hsnInput.value = '998311';
    } else {
        stockFields.forEach(el => el.style.display = 'block');
        if (hsnInput.value === '998311') hsnInput.value = '847130';
    }
}
document.addEventListener('DOMContentLoaded', () => {
    toggleItemType(document.getElementById('item_type').value);
});
</script>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
