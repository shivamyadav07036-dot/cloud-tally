<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Stock Adjustment & Reconciliation Controller
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$preselect_id = (int)($_GET['product_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $adjust_mode = $_POST['adjust_mode'] ?? 'new_count';
        $quantity = (float)($_POST['quantity'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Physical stock count audit');
        $notes = trim($_POST['notes'] ?? '');
        $date = $_POST['adjust_date'] ?? date('Y-m-d');

        // Fetch product
        $stmtP = $pdo->prepare("SELECT * FROM products WHERE id = ? AND company_id = ? AND item_type = 'product'");
        $stmtP->execute([$product_id, $company_id]);
        $prod = $stmtP->fetch();

        if (!$prod) {
            $error = 'Please select a valid physical inventory item.';
        } else {
            $current_qty = (float)$prod['current_stock'];
            $new_qty = ($adjust_mode === 'new_count') ? $quantity : ($current_qty + $quantity);

            if ($new_qty < 0) {
                $error = 'Resulting stock quantity cannot be negative.';
            } else {
                try {
                    $pdo->beginTransaction();

                    $full_notes = $reason . ($notes ? " ({$notes})" : "");

                    record_stock_transaction(
                        $pdo, $company_id, $product_id, 'adjustment', $new_qty,
                        $prod['purchase_price'], 'adjustment', null, $date, $full_notes
                    );

                    $pdo->commit();

                    set_flash('success', "Stock for '{$prod['name']}' reconciled to {$new_qty} {$prod['unit']}.");
                    header('Location: ' . BASE_URL . 'inventory/index.php');
                    exit;

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Error adjusting stock: ' . $e->getMessage();
                }
            }
        }
    }
}

// Fetch all physical products
$stmtProducts = $pdo->prepare("SELECT id, name, sku, current_stock, unit FROM products WHERE company_id = ? AND item_type = 'product' AND status = 'active' ORDER BY name ASC");
$stmtProducts->execute([$company_id]);
$all_products = $stmtProducts->fetchAll();

// Fetch recent 15 stock transactions for audit trail
$stmtHistory = $pdo->prepare("
    SELECT st.*, p.name as product_name, p.unit
    FROM stock_transactions st
    JOIN products p ON st.product_id = p.id
    WHERE st.company_id = ?
    ORDER BY st.id DESC
    LIMIT 15
");
$stmtHistory->execute([$company_id]);
$history = $stmtHistory->fetchAll();

$page_title = 'Inventory Reconciliation & Stock Adjustment';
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
                    <h1>Stock Reconciliation &amp; Adjustment</h1>
                    <p>Reconcile physical inventory counts, write off damage, or adjust balances</p>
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

            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <h3><i class="fa-solid fa-sliders text-primary me-2"></i> Record Adjustment</h3>
                        </div>
                        <div class="p-4">
                            <form action="" method="POST">
                                <?= csrf_field() ?>

                                <div class="mb-3">
                                    <label class="form-label required">Select Item</label>
                                    <select name="product_id" id="product_id" class="form-select" onchange="updateCurrentStockDisplay()" required>
                                        <option value="">-- Choose Item --</option>
                                        <?php foreach ($all_products as $p): ?>
                                            <option value="<?= $p['id'] ?>" data-stock="<?= (float)$p['current_stock'] ?>" data-unit="<?= e($p['unit']) ?>" <?= ($preselect_id == $p['id']) ? 'selected' : '' ?>>
                                                <?= e($p['name']) ?> (Current: <?= (float)$p['current_stock'] ?> <?= e($p['unit']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="alert alert-info py-2 px-3 mb-3" id="currentStockNotice">
                                    <i class="fa-solid fa-circle-info me-1"></i> Current Stock: <strong id="stockCountSpan">—</strong>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label required">Adjustment Type</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="adjust_mode" id="modeCount" value="new_count" checked onchange="updateQtyLabel()">
                                            <label class="form-check-label" for="modeCount">Set Exact Count (Physical Audit)</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="adjust_mode" id="modeDelta" value="delta" onchange="updateQtyLabel()">
                                            <label class="form-check-label" for="modeDelta">Quantity +/- Delta</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label required" id="qtyLabel">New Physical Count</label>
                                        <input type="number" step="0.01" name="quantity" id="quantity" class="form-control" placeholder="0.00" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Adjustment Date</label>
                                        <input type="date" name="adjust_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label required">Reason for Adjustment</label>
                                    <select name="reason" class="form-select" required>
                                        <option value="Physical stock count audit">Physical stock count audit / Annual stock take</option>
                                        <option value="Damaged / broken goods written off">Damaged / broken goods written off</option>
                                        <option value="Expired inventory removal">Expired inventory removal</option>
                                        <option value="Found excess stock">Found excess stock</option>
                                        <option value="Internal office consumption">Internal office consumption</option>
                                        <option value="Inventory data correction">Data entry correction</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Audit Notes &amp; Comments</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Reference voucher, batch or auditor name..."></textarea>
                                </div>

                                <div class="pt-2 border-top">
                                    <button type="submit" class="btn btn-primary px-4">
                                        <i class="fa-solid fa-check me-2"></i> Save Adjustment
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <h3><i class="fa-solid fa-clock-rotate-left text-muted me-2"></i> Recent Stock Movements</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Product</th>
                                        <th>Type</th>
                                        <th style="text-align: right;">Qty</th>
                                        <th>Reason / Ref</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($history)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">No stock movements recorded yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($history as $h): ?>
                                            <tr>
                                                <td style="font-size: 12.5px;"><?= format_date($h['transaction_date']) ?></td>
                                                <td><span class="fw-semibold text-dark"><?= e($h['product_name']) ?></span></td>
                                                <td>
                                                    <?php if ($h['transaction_type'] === 'in'): ?>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="fa-solid fa-arrow-down me-1"></i> IN</span>
                                                    <?php elseif ($h['transaction_type'] === 'out'): ?>
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fa-solid fa-arrow-up me-1"></i> OUT</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-info-subtle text-info border border-info-subtle"><i class="fa-solid fa-arrows-rotate me-1"></i> ADJ</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="text-align: right;" class="fw-bold">
                                                    <?= (float)$h['quantity'] ?> <?= e($h['unit']) ?>
                                                </td>
                                                <td style="font-size: 12.5px; color: #64748B;">
                                                    <?= e($h['notes'] ?: ucfirst($h['reference_type'])) ?>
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
    </div>
</div>

<script>
function updateCurrentStockDisplay() {
    const sel = document.getElementById('product_id');
    const opt = sel.options[sel.selectedIndex];
    const span = document.getElementById('stockCountSpan');
    if (opt && opt.value) {
        span.textContent = opt.getAttribute('data-stock') + ' ' + opt.getAttribute('data-unit');
    } else {
        span.textContent = '—';
    }
}

function updateQtyLabel() {
    const isCount = document.getElementById('modeCount').checked;
    const label = document.getElementById('qtyLabel');
    const input = document.getElementById('quantity');
    if (isCount) {
        label.textContent = 'New Physical Count';
        input.placeholder = 'e.g. 25';
    } else {
        label.textContent = 'Quantity Adjustment (+ or -)';
        input.placeholder = 'e.g. -3 or +5';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    updateCurrentStockDisplay();
    updateQtyLabel();
});
</script>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
