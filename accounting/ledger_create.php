<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Create New Chart of Accounts Ledger
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $group_id = (int)($_POST['group_id'] ?? 0);
        $code = trim($_POST['code'] ?? '');
        $opening_bal = (float)($_POST['opening_balance'] ?? 0.00);
        $opening_type = in_array($_POST['opening_balance_type'] ?? '', ['dr', 'cr']) ? $_POST['opening_balance_type'] : 'dr';
        $is_bank = isset($_POST['is_bank']) ? 1 : 0;
        $is_cash = isset($_POST['is_cash']) ? 1 : 0;

        if (empty($name) || $group_id <= 0) {
            $error = 'Please provide an account name and select an accounting group.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO ledgers (company_id, group_id, name, code, opening_balance, opening_balance_type, current_balance, is_bank, is_cash, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$company_id, $group_id, $name, $code, $opening_bal, $opening_type, $opening_bal, $is_bank, $is_cash]);

                set_flash('success', 'Ledger "' . e($name) . '" created successfully!');
                header('Location: ' . BASE_URL . 'accounting/index.php');
                exit;
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all account groups
$stmtGroups = $pdo->query("SELECT * FROM account_groups ORDER BY nature ASC, name ASC");
$groups = $stmtGroups->fetchAll();

$page_title = 'Create New Ledger Account';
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
                    <h1>Add New Ledger Account</h1>
                    <p>Create a chart of accounts entry for double-entry bookkeeping</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>accounting/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Ledgers
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="dashboard-card" style="max-width: 780px;">
                <div class="dashboard-card-header">
                    <div class="dashboard-card-title">
                        <i class="fa-solid fa-book"></i> Ledger Account Information
                    </div>
                </div>
                <div class="dashboard-card-body">
                    <form method="POST" action="">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Ledger Account Name *</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. ICICI Bank Current A/c, Travel Expenses" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Account Code (Optional)</label>
                                <input type="text" name="code" class="form-control" placeholder="e.g. LED-TRV-01" value="<?= htmlspecialchars($_POST['code'] ?? '') ?>">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Under Accounting Group *</label>
                                <select name="group_id" class="form-select" required>
                                    <option value="">-- Select Parent Group --</option>
                                    <?php foreach ($groups as $g): ?>
                                        <option value="<?= $g['id'] ?>">
                                            [<?= strtoupper($g['nature']) ?>] &bull; <?= e($g['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Classifies whether this account impacts the Balance Sheet or Profit &amp; Loss statement.</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Opening Balance</label>
                                <input type="number" step="0.01" name="opening_balance" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($_POST['opening_balance'] ?? '0.00') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Opening Balance Nature</label>
                                <select name="opening_balance_type" class="form-select">
                                    <option value="dr">Debit (Dr) - Standard for Assets &amp; Expenses</option>
                                    <option value="cr">Credit (Cr) - Standard for Liabilities &amp; Incomes</option>
                                </select>
                            </div>

                            <div class="col-12 mt-4">
                                <label class="form-label d-block mb-2">Account Characteristics</label>
                                <div class="d-flex gap-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_bank" value="1" id="is_bank">
                                        <label class="form-check-label" for="is_bank">
                                            This is a Bank Account
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_cash" value="1" id="is_cash">
                                        <label class="form-check-label" for="is_cash">
                                            This is a Petty Cash / Cash Register
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                            <a href="<?= BASE_URL ?>accounting/index.php" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-check"></i> Save Ledger Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
