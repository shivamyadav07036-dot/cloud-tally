<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Contra Transfers & Banking Transactions Controller
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$from_id = (int)($_GET['from_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $from_account_id = (int)($_POST['from_account_id'] ?? 0);
        $to_account_id = (int)($_POST['to_account_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $transfer_date = $_POST['transfer_date'] ?? date('Y-m-d');
        $reference_no = trim($_POST['reference_no'] ?? '');
        $narration = trim($_POST['narration'] ?? '');

        if ($from_account_id <= 0 || $to_account_id <= 0) {
            $error = 'Please select both source and destination accounts.';
        } elseif ($from_account_id === $to_account_id) {
            $error = 'Source and destination accounts must be different.';
        } elseif ($amount <= 0) {
            $error = 'Transfer amount must be greater than zero.';
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Fetch both accounts
                $stmtFrom = $pdo->prepare("SELECT * FROM bank_accounts WHERE id = ? AND company_id = ?");
                $stmtFrom->execute([$from_account_id, $company_id]);
                $from_acc = $stmtFrom->fetch();

                $stmtTo = $pdo->prepare("SELECT * FROM bank_accounts WHERE id = ? AND company_id = ?");
                $stmtTo->execute([$to_account_id, $company_id]);
                $to_acc = $stmtTo->fetch();

                if (!$from_acc || !$to_acc) {
                    throw new Exception("One or both accounts could not be found.");
                }

                // 2. Generate Contra Voucher
                $voucher_no = generate_voucher_number($pdo, $company_id, 'contra');
                $default_narration = "Fund transfer from {$from_acc['bank_name']} to {$to_acc['bank_name']}";
                $full_narration = $narration ? "{$default_narration} - {$narration}" : $default_narration;

                // 3. Update account balances in bank_accounts table
                $stmtDeduct = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance - ? WHERE id = ?");
                $stmtDeduct->execute([$amount, $from_account_id]);

                $stmtCredit = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance + ? WHERE id = ?");
                $stmtCredit->execute([$amount, $to_account_id]);

                // 4. Double Entry Contra Journal Voucher
                $from_ledger = $from_acc['ledger_id'] ?: 1;
                $to_ledger = $to_acc['ledger_id'] ?: 1;

                $journal_items = [
                    ['ledger_id' => $to_ledger, 'debit' => $amount, 'credit' => 0.00, 'desc' => "Contra receipt from {$from_acc['bank_name']}"],
                    ['ledger_id' => $from_ledger, 'debit' => 0.00, 'credit' => $amount, 'desc' => "Contra transfer to {$to_acc['bank_name']}"]
                ];

                record_journal_entry($pdo, $company_id, 'contra', $voucher_no, $transfer_date, $reference_no, $full_narration, $journal_items);

                $pdo->commit();

                set_flash('success', "Contra voucher {$voucher_no} posted. Transferred " . format_currency($amount, $sym) . " successfully.");
                header('Location: ' . BASE_URL . 'banking/transactions.php');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Transfer failed: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all active accounts
$stmtAccounts = $pdo->prepare("SELECT * FROM bank_accounts WHERE company_id = ? AND status = 'active' ORDER BY bank_name ASC");
$stmtAccounts->execute([$company_id]);
$accounts = $stmtAccounts->fetchAll();

// Fetch history of Contra vouchers
$stmtContra = $pdo->prepare("
    SELECT je.*, 
        (SELECT GROUP_CONCAT(l.name SEPARATOR ' -> ') FROM journal_items ji JOIN ledgers l ON ji.ledger_id = l.id WHERE ji.journal_entry_id = je.id) as ledger_path
    FROM journal_entries je
    WHERE je.company_id = ? AND je.voucher_type = 'contra'
    ORDER BY je.entry_date DESC, je.id DESC
    LIMIT 20
");
$stmtContra->execute([$company_id]);
$contra_history = $stmtContra->fetchAll();

$page_title = 'Contra Transfers & Inter-Account Transfers';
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
                    <h1>Contra Vouchers &amp; Fund Transfers</h1>
                    <p>Deposit cash to bank, withdraw for office, or transfer between accounts</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>banking/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Accounts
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
                <!-- Transfer Form -->
                <div class="col-lg-5">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <h3><i class="fa-solid fa-arrows-turn-to-dots text-primary me-2"></i> New Contra Transfer</h3>
                        </div>
                        <div class="p-4">
                            <form action="" method="POST">
                                <?= csrf_field() ?>

                                <div class="mb-3">
                                    <label class="form-label required">Transfer From (Disbursing)</label>
                                    <select name="from_account_id" id="from_account_id" class="form-select" required>
                                        <option value="">-- Select Source Account --</option>
                                        <?php foreach ($accounts as $acc): ?>
                                            <option value="<?= $acc['id'] ?>" <?= ($from_id == $acc['id'] || (isset($_POST['from_account_id']) && $_POST['from_account_id'] == $acc['id'])) ? 'selected' : '' ?>>
                                                <?= e($acc['bank_name']) ?> (<?= e($acc['account_number']) ?>) - <?= format_currency($acc['current_balance'], $sym) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label required">Transfer To (Receiving)</label>
                                    <select name="to_account_id" id="to_account_id" class="form-select" required>
                                        <option value="">-- Select Destination Account --</option>
                                        <?php foreach ($accounts as $acc): ?>
                                            <option value="<?= $acc['id'] ?>" <?= (isset($_POST['to_account_id']) && $_POST['to_account_id'] == $acc['id']) ? 'selected' : '' ?>>
                                                <?= e($acc['bank_name']) ?> (<?= e($acc['account_number']) ?>) - <?= format_currency($acc['current_balance'], $sym) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label required">Amount (<?= $sym ?>)</label>
                                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Transfer Date</label>
                                        <input type="date" name="transfer_date" class="form-control" value="<?= htmlspecialchars($_POST['transfer_date'] ?? date('Y-m-d')) ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Reference / Cheque / UTR #</label>
                                    <input type="text" name="reference_no" class="form-control" placeholder="e.g. UTR-98273618 or Cheque 000122" value="<?= htmlspecialchars($_POST['reference_no'] ?? '') ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Narration / Remarks</label>
                                    <textarea name="narration" class="form-control" rows="2" placeholder="e.g. Cash deposited into Current Account for monthly payroll"><?= htmlspecialchars($_POST['narration'] ?? '') ?></textarea>
                                </div>

                                <div class="pt-2 border-top">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fa-solid fa-check me-2"></i> Execute &amp; Post Contra Voucher
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Contra History -->
                <div class="col-lg-7">
                    <div class="chart-card">
                        <div class="chart-card-header d-flex justify-content-between align-items-center">
                            <h3><i class="fa-solid fa-clock-rotate-left text-muted me-2"></i> Contra Transfer Journal History</h3>
                            <span class="badge bg-light text-secondary border">Double Entry Audited</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Voucher #</th>
                                        <th>Details</th>
                                        <th style="text-align: right;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($contra_history)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5 text-muted">
                                                <i class="fa-solid fa-arrows-turn-to-dots fa-3x mb-3 text-secondary opacity-50"></i>
                                                <p>No Contra transfer vouchers recorded yet.</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($contra_history as $c): ?>
                                            <tr>
                                                <td style="font-size: 13px;"><?= format_date($c['entry_date']) ?></td>
                                                <td>
                                                    <strong class="text-primary"><?= e($c['voucher_number']) ?></strong>
                                                    <?php if ($c['reference_no']): ?>
                                                        <div class="small text-muted">Ref: <?= e($c['reference_no']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark"><?= e($c['narration']) ?></div>
                                                </td>
                                                <td style="text-align: right;" class="fw-bold text-success">
                                                    <?= format_currency($c['total_debit'], $sym) ?>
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

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
