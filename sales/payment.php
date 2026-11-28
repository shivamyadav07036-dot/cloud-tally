<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Record Customer Payment Receipt Controller
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$invoice_id = (int)($_GET['invoice_id'] ?? 0);
if ($invoice_id <= 0) {
    set_flash('danger', 'Please select an invoice to record payment.');
    header('Location: ' . BASE_URL . 'sales/index.php');
    exit;
}

// Fetch invoice
$stmt = $pdo->prepare("
    SELECT i.*, p.name as customer_name, p.company_name as customer_company, p.ledger_id as customer_ledger_id
    FROM invoices i
    JOIN parties p ON i.party_id = p.id
    WHERE i.id = ? AND i.company_id = ?
    LIMIT 1
");
$stmt->execute([$invoice_id, $company_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    set_flash('danger', 'Invoice not found.');
    header('Location: ' . BASE_URL . 'sales/index.php');
    exit;
}

if ($invoice['balance_due'] <= 0) {
    set_flash('info', 'This invoice is already paid in full.');
    header('Location: ' . BASE_URL . 'sales/view.php?id=' . $invoice['id']);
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
            $error = 'Please enter a valid payment amount greater than zero.';
        } elseif ($amount > ($invoice['balance_due'] + 0.01)) {
            $error = 'Amount exceeds the remaining balance due of ' . format_currency($invoice['balance_due'], $sym);
        } elseif ($bank_account_id <= 0) {
            $error = 'Please select a receiving bank account or cash register.';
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
                    VALUES (?, 'receipt', ?, NULL, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmtPay->execute([$company_id, $invoice_id, $invoice['party_id'], $bank_account_id, $payment_date, $amount, $payment_mode, $reference_number, $notes]);

                // 3. Update invoice balances
                $new_paid = (float)$invoice['paid_amount'] + $amount;
                $new_balance = max(0, (float)$invoice['total_amount'] - $new_paid);
                $new_status = ($new_balance <= 0.01) ? 'paid' : 'partial';

                $stmtUpdInv = $pdo->prepare("
                    UPDATE invoices SET paid_amount = ?, balance_due = ?, status = ? WHERE id = ?
                ");
                $stmtUpdInv->execute([$new_paid, $new_balance, $new_status, $invoice_id]);

                // 4. Update Bank Account current balance
                $stmtUpdBank = $pdo->prepare("UPDATE bank_accounts SET current_balance = current_balance + ? WHERE id = ?");
                $stmtUpdBank->execute([$amount, $bank_account_id]);

                // 5. Post Double-Entry Receipt Journal Voucher
                $vch_no = generate_voucher_number($pdo, $company_id, 'receipt');
                $bank_ledger_id = $bank['ledger_id'] ?: 1;
                $customer_ledger_id = $invoice['customer_ledger_id'] ?: 1;

                $j_items = [
                    ['ledger_id' => $bank_ledger_id, 'debit' => $amount, 'credit' => 0.00, 'desc' => "Receipt for {$invoice['invoice_number']}"],
                    ['ledger_id' => $customer_ledger_id, 'debit' => 0.00, 'credit' => $amount, 'desc' => "Payment from {$invoice['customer_name']}"]
                ];

                record_journal_entry($pdo, $company_id, 'receipt', $vch_no, $payment_date, $reference_number, "Payment received for Invoice {$invoice['invoice_number']}", $j_items);

                $pdo->commit();

                set_flash('success', 'Payment of ' . format_currency($amount, $sym) . ' successfully received and reconciled!');
                header('Location: ' . BASE_URL . 'sales/view.php?id=' . $invoice['id']);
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

$page_title = 'Record Payment for ' . $invoice['invoice_number'];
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
                    <h1>Record Customer Payment Receipt</h1>
                    <p>Apply inward funds against outstanding invoice <?= e($invoice['invoice_number']) ?></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>sales/view.php?id=<?= $invoice['id'] ?>" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Invoice
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div class="dashboard-card-title">
                                <i class="fa-solid fa-hand-holding-dollar"></i> Payment Receipt Details
                            </div>
                        </div>
                        <div class="dashboard-card-body">
                            <form method="POST" action="">
                                <?= csrf_field() ?>

                                <div class="mb-3">
                                    <label class="form-label">Payment Amount (<?= $sym ?>) *</label>
                                    <input type="number" step="0.01" name="amount" class="form-control" style="font-size: 18px; font-weight: 700; color: #10B981;" value="<?= htmlspecialchars($_POST['amount'] ?? $invoice['balance_due']) ?>" max="<?= $invoice['balance_due'] ?>" required>
                                    <div class="form-text">Maximum receivable balance: <strong><?= format_currency($invoice['balance_due'], $sym) ?></strong></div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Deposit To Account *</label>
                                        <select name="bank_account_id" class="form-select" required>
                                            <option value="">-- Choose Account --</option>
                                            <?php foreach ($bank_accounts as $b): ?>
                                                <option value="<?= $b['id'] ?>">
                                                    <?= e($b['bank_name']) ?> (<?= e($b['account_number']) ?>) &bull; <?= format_currency($b['current_balance'], $sym) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Payment Date *</label>
                                        <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Payment Mode *</label>
                                        <select name="payment_mode" class="form-select">
                                            <option value="Bank Transfer">Bank Transfer (NEFT/RTGS/IMPS)</option>
                                            <option value="UPI / QR">UPI / QR Code</option>
                                            <option value="Cheque">Cheque</option>
                                            <option value="Cash">Cash in Hand</option>
                                            <option value="Credit / Debit Card">Credit / Debit Card</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Transaction Reference / UTR / Cheque #</label>
                                        <input type="text" name="reference_number" class="form-control" placeholder="e.g. UTR-99218274" value="<?= htmlspecialchars($_POST['reference_number'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Receipt Note / Narration</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Payment received via bank transfer with thanks..."></textarea>
                                </div>

                                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                                    <a href="<?= BASE_URL ?>sales/view.php?id=<?= $invoice['id'] ?>" class="btn btn-outline">Cancel</a>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fa-solid fa-check"></i> Submit Receipt &amp; Post to Books
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Invoice Summary Sidebar -->
                <div class="col-lg-5">
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div class="dashboard-card-title">
                                <i class="fa-solid fa-file-invoice"></i> Invoice Summary
                            </div>
                        </div>
                        <div class="dashboard-card-body" style="font-size: 13.5px; line-height: 1.8;">
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                <span class="text-muted">Invoice #:</span>
                                <strong><?= e($invoice['invoice_number']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                <span class="text-muted">Customer:</span>
                                <span><?= e($invoice['customer_company'] ?: $invoice['customer_name']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                <span class="text-muted">Invoice Date:</span>
                                <span><?= format_date($invoice['invoice_date']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                <span class="text-muted">Total Invoice Amount:</span>
                                <strong><?= format_currency($invoice['total_amount'], $sym) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2 text-success">
                                <span>Already Cleared:</span>
                                <span><?= format_currency($invoice['paid_amount'], $sym) ?></span>
                            </div>
                            <div class="d-flex justify-content-between text-danger font-weight-bold" style="font-size: 16px;">
                                <span>Balance Remaining:</span>
                                <span><?= format_currency($invoice['balance_due'], $sym) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
