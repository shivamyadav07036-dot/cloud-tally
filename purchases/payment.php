<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Record Supplier Payment Outward Controller
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$purchase_id = (int)($_GET['purchase_id'] ?? 0);
if ($purchase_id <= 0) {
    set_flash('danger', 'Please select a purchase bill to record payment.');
    header('Location: ' . BASE_URL . 'purchases/index.php');
    exit;
}

// Fetch purchase bill
$stmt = $pdo->prepare("
    SELECT p.*, s.name as supplier_name, s.company_name as supplier_company, s.ledger_id as supplier_ledger_id
    FROM purchases p
    JOIN parties s ON p.party_id = s.id
    WHERE p.id = ? AND p.company_id = ?
    LIMIT 1
");
$stmt->execute([$purchase_id, $company_id]);
$purchase = $stmt->fetch();

if (!$purchase) {
    set_flash('danger', 'Purchase bill not found.');
    header('Location: ' . BASE_URL . 'purchases/index.php');
    exit;
}

if ($purchase['balance_due'] <= 0) {
    set_flash('info', 'This purchase bill is already settled in full.');
    header('Location: ' . BASE_URL . 'purchases/view.php?id=' . $purchase['id']);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $amount = (float)($_POST['amount'] ?? 0);
        $bank_account_id = (int)($_POST['bank_account_id'] ?? 0);
        $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
        $payment_mode = $_POST['payment_mode'] ?? 'Bank Transfer';
        $reference_number = trim($_POST['reference_number'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($amount <= 0) {
            $error = 'Please enter a valid disbursement amount greater than zero.';
        } elseif ($amount > ($purchase['balance_due'] + 0.01)) {
            $error = 'Amount exceeds the remaining balance due of ' . format_currency($purchase['balance_due'], $sym);
        } elseif ($bank_account_id <= 0) {
            $error = 'Please select a paying bank account or cash register.';
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Fetch bank account and its linked ledger
                $stmtBank = $pdo->prepare("SELECT * FROM bank_accounts WHERE id = ? AND company_id = ?");
                $stmtBank->execute([$bank_account_id, $company_id]);
                $bank = $stmtBank->fetch();

                if (!$bank) {
                    throw new Exception("Bank account not found.");
                }

                // 2. Insert payment record
                $stmtPay = $pdo->prepare("
                    INSERT INTO payments (company_id, type, invoice_id, purchase_id, party_id, bank_account_id, payment_date, amount, payment_mode, reference_number, notes, created_at)
                    VALUES (?, 'payment', NULL, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmtPay->execute([$company_id, $purchase_id, $purchase['party_id'], $bank_account_id, $payment_date, $amount, $payment_mode, $reference_number, $notes]);

                // 3. Update purchase bill balances
                $new_paid = (float)$purchase['paid_amount'] + $amount;
                $new_balance = max(0, (float)$purchase['total_amount'] - $new_paid);
                $new_status = ($new_balance <= 0.01) ? 'paid' : 'partial';

                $stmtUpdPur = $pdo->prepare("
                    UPDATE purchases SET paid_amount = ?, balance_due = ?, status = ? WHERE id = ?
                ");
                $stmtUpdPur->execute([$new_paid, $new_balance, $new_status, $purchase_id]);

                // 4. Update Bank Account current balance (deduct disbursement)
                $stmtUpdBank = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance - ? WHERE id = ?");
                $stmtUpdBank->execute([$amount, $bank_account_id]);

                // 5. Post Double-Entry Payment Journal Voucher
                $vch_no = generate_voucher_number($pdo, $company_id, 'payment');
                $bank_ledger_id = $bank['ledger_id'] ?: 1;
                $supplier_ledger_id = $purchase['supplier_ledger_id'] ?: 1;

                $j_items = [
                    ['ledger_id' => $supplier_ledger_id, 'debit' => $amount, 'credit' => 0.00, 'desc' => "Disbursement for Bill {$purchase['bill_number']}"],
                    ['ledger_id' => $bank_ledger_id, 'debit' => 0.00, 'credit' => $amount, 'desc' => "Paid to {$purchase['supplier_name']} via {$payment_mode}"]
                ];

                record_journal_entry($pdo, $company_id, 'payment', $vch_no, $payment_date, $reference_number, "Payment made for Purchase Bill {$purchase['bill_number']}", $j_items);

                $pdo->commit();

                set_flash('success', 'Disbursement of ' . format_currency($amount, $sym) . ' successfully recorded and ledger updated!');
                header('Location: ' . BASE_URL . 'purchases/view.php?id=' . $purchase['id']);
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error processing payment: ' . $e->getMessage();
            }
        }
    }
}

// Fetch active bank accounts
$stmtBanks = $pdo->prepare("SELECT * FROM bank_accounts WHERE company_id = ? AND status = 'active' ORDER BY bank_name ASC");
$stmtBanks->execute([$company_id]);
$bank_accounts = $stmtBanks->fetchAll();

$page_title = 'Disburse Payment for ' . $purchase['bill_number'];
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
                    <h1>Record Supplier Payment</h1>
                    <p>Disburse outward payment towards purchase bill #<?= e($purchase['bill_number']) ?></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>purchases/view.php?id=<?= $purchase['id'] ?>" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Bill
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fa-solid fa-circle-exclamation me-2"></i> <?= e($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Bill Summary Card -->
                <div class="col-lg-4">
                    <div class="chart-card mb-4">
                        <div class="chart-card-header">
                            <h3><i class="fa-solid fa-file-invoice text-warning me-2"></i> Bill Summary</h3>
                        </div>
                        <div class="p-3">
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Supplier</span>
                                <strong class="text-end"><?= e($purchase['supplier_company'] ?: $purchase['supplier_name']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Bill Number</span>
                                <strong class="text-primary"><?= e($purchase['bill_number']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Bill Date</span>
                                <span><?= format_date($purchase['purchase_date']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Total Amount</span>
                                <strong class="text-dark"><?= format_currency($purchase['total_amount'], $sym) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-muted">Already Paid</span>
                                <span class="text-success"><?= format_currency($purchase['paid_amount'], $sym) ?></span>
                            </div>
                            <div class="d-flex justify-content-between py-3 bg-light rounded mt-3 px-2">
                                <span class="fw-bold text-danger">Balance Payable</span>
                                <span class="fw-bold text-danger fs-5"><?= format_currency($purchase['balance_due'], $sym) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Form Card -->
                <div class="col-lg-8">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <h3><i class="fa-solid fa-money-bill-wave text-success me-2"></i> Disbursement Details</h3>
                        </div>
                        <div class="p-4">
                            <form action="" method="POST" id="paymentForm">
                                <?= csrf_field() ?>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required">Disbursement Amount (<?= $sym ?>)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><?= $sym ?></span>
                                            <input type="number" step="0.01" min="0.01" max="<?= $purchase['balance_due'] ?>" name="amount" id="amount" class="form-control" value="<?= htmlspecialchars($_POST['amount'] ?? $purchase['balance_due']) ?>" required>
                                        </div>
                                        <div class="form-text">Enter up to full balance of <?= format_currency($purchase['balance_due'], $sym) ?></div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label required">Paid Out From (Bank / Cash)</label>
                                        <select name="bank_account_id" id="bank_account_id" class="form-select" required>
                                            <option value="">-- Choose Account --</option>
                                            <?php foreach ($bank_accounts as $acc): ?>
                                                <option value="<?= $acc['id'] ?>" <?= (isset($_POST['bank_account_id']) && $_POST['bank_account_id'] == $acc['id']) ? 'selected' : '' ?>>
                                                    <?= e($acc['bank_name']) ?> (<?= e($acc['account_number'] ?: 'Cash') ?>) - Bal: <?= format_currency($acc['current_balance'], $sym) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label required">Payment Date</label>
                                        <input type="date" name="payment_date" class="form-control" value="<?= htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')) ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label required">Payment Method</label>
                                        <select name="payment_mode" class="form-select" required>
                                            <option value="Bank Transfer">Bank Transfer / NEFT / RTGS</option>
                                            <option value="UPI">UPI / Instant Pay</option>
                                            <option value="Cheque">Cheque</option>
                                            <option value="Cash">Cash</option>
                                            <option value="Credit Card">Corporate Card</option>
                                        </select>
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label">Reference / UTR / Cheque Number</label>
                                        <input type="text" name="reference_number" class="form-control" placeholder="e.g. UTR894729183 or Cheque #004521" value="<?= htmlspecialchars($_POST['reference_number'] ?? '') ?>">
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label">Notes / Narration</label>
                                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes for Day Book and audit trail..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-top d-flex gap-2">
                                    <button type="submit" class="btn btn-primary px-4">
                                        <i class="fa-solid fa-check me-2"></i> Confirm &amp; Post Payment Voucher
                                    </button>
                                    <a href="<?= BASE_URL ?>purchases/view.php?id=<?= $purchase['id'] ?>" class="btn btn-outline">Cancel</a>
                                </div>
                            </form>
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
