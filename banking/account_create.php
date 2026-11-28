<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Add Bank Account or Cash Drawer Controller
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
        $bank_name = trim($_POST['bank_name'] ?? '');
        $account_holder = trim($_POST['account_holder'] ?? $company['name']);
        $account_number = trim($_POST['account_number'] ?? '');
        $ifsc_code = strtoupper(trim($_POST['ifsc_code'] ?? ''));
        $branch = trim($_POST['branch'] ?? '');
        $account_type = in_array($_POST['account_type'] ?? '', ['current', 'savings', 'overdraft', 'cash']) ? $_POST['account_type'] : 'current';
        $opening_balance = (float)($_POST['opening_balance'] ?? 0);

        if ($bank_name === '' || $account_number === '') {
            $error = 'Please provide the bank name and account number.';
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Find appropriate group_id: 'Bank Accounts' (code '1004') or 'Cash-in-hand' (code '1005')
                $grp_code = ($account_type === 'cash') ? '1005' : '1004';
                $stmtGrp = $pdo->prepare("SELECT id FROM account_groups WHERE company_id = ? AND code = ? LIMIT 1");
                $stmtGrp->execute([$company_id, $grp_code]);
                $group_id = $stmtGrp->fetchColumn();

                if (!$group_id) {
                    // Fallback to first asset group
                    $stmtGrpFallback = $pdo->prepare("SELECT id FROM account_groups WHERE company_id = ? AND nature = 'assets' LIMIT 1");
                    $stmtGrpFallback->execute([$company_id]);
                    $group_id = $stmtGrpFallback->fetchColumn() ?: 1;
                }

                // 2. Create matching Ledger
                $ledger_name = $bank_name . ($account_number ? " ({$account_number})" : "");
                $ledger_code = strtoupper(substr($bank_name, 0, 3)) . '-' . rand(100, 999);

                $stmtLedger = $pdo->prepare("
                    INSERT INTO ledgers (company_id, group_id, name, code, opening_balance, current_balance, balance_type, is_system, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'dr', 0, NOW())
                ");
                $stmtLedger->execute([$company_id, $group_id, $ledger_name, $ledger_code, $opening_balance, $opening_balance]);
                $ledger_id = $pdo->lastInsertId();

                // 3. Create Bank Account record
                $stmtBank = $pdo->prepare("
                    INSERT INTO bank_accounts (
                        company_id, ledger_id, bank_name, account_holder, account_number,
                        ifsc_code, branch, account_type, opening_balance, current_balance,
                        status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                ");
                $stmtBank->execute([
                    $company_id, $ledger_id, $bank_name, $account_holder, $account_number,
                    $ifsc_code, $branch, $account_type, $opening_balance, $opening_balance
                ]);

                $pdo->commit();

                set_flash('success', "Account '{$bank_name}' created and linked to Chart of Accounts.");
                header('Location: ' . BASE_URL . 'banking/index.php');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Add Bank / Cash Account';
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
                    <h1>Add Bank or Cash Register</h1>
                    <p>Connect a corporate banking account or physical cash register</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>banking/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Banking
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
                    <h3><i class="fa-solid fa-building-columns text-primary me-2"></i> Account Parameters</h3>
                </div>
                <div class="p-4">
                    <form action="" method="POST">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Bank / Registry Name</label>
                                <input type="text" name="bank_name" class="form-control" placeholder="e.g. HDFC Bank Ltd or Petty Cash Safe" value="<?= htmlspecialchars($_POST['bank_name'] ?? '') ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label required">Account Classification</label>
                                <select name="account_type" class="form-select" required>
                                    <option value="current">Current Account (Corporate)</option>
                                    <option value="savings">Savings Account</option>
                                    <option value="overdraft">Bank Overdraft / Cash Credit</option>
                                    <option value="cash">Cash Register / Petty Cash</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label required">Account Holder Name</label>
                                <input type="text" name="account_holder" class="form-control" value="<?= htmlspecialchars($_POST['account_holder'] ?? ($company['legal_name'] ?: $company['name'])) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label required">Account / Register Number</label>
                                <input type="text" name="account_number" class="form-control" placeholder="e.g. 50200058192840 or CASH-REG-01" value="<?= htmlspecialchars($_POST['account_number'] ?? '') ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">IFSC Code / Routing Code</label>
                                <input type="text" name="ifsc_code" class="form-control" placeholder="e.g. HDFC0001234 (Optional for cash)" value="<?= htmlspecialchars($_POST['ifsc_code'] ?? '') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Branch Name / Location</label>
                                <input type="text" name="branch" class="form-control" placeholder="e.g. Koramangala 5th Block, Bangalore" value="<?= htmlspecialchars($_POST['branch'] ?? '') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label required">Opening Balance (<?= $sym ?>)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><?= $sym ?></span>
                                    <input type="number" step="0.01" name="opening_balance" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($_POST['opening_balance'] ?? '0.00') ?>" required>
                                </div>
                                <div class="form-text">Available funds at the start of book records</div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa-solid fa-check me-2"></i> Save &amp; Link to General Ledger
                            </button>
                            <a href="<?= BASE_URL ?>banking/index.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
