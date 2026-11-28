<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Multi-Line Double-Entry Journal Voucher Creator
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
        $voucher_type = $_POST['voucher_type'] ?? 'journal';
        $voucher_number = trim($_POST['voucher_number'] ?? '');
        $entry_date = $_POST['entry_date'] ?? date('Y-m-d');
        $reference_no = trim($_POST['reference_no'] ?? '');
        $narration = trim($_POST['narration'] ?? '');

        $ledger_ids = $_POST['ledger_id'] ?? [];
        $debits = $_POST['debit'] ?? [];
        $credits = $_POST['credit'] ?? [];
        $descriptions = $_POST['desc'] ?? [];

        $total_dr = 0;
        $total_cr = 0;
        $items = [];

        for ($i = 0; $i < count($ledger_ids); $i++) {
            $lid = (int)($ledger_ids[$i] ?? 0);
            $dr = (float)($debits[$i] ?? 0);
            $cr = (float)($credits[$i] ?? 0);
            $desc = trim($descriptions[$i] ?? '');

            if ($lid > 0 && ($dr > 0 || $cr > 0)) {
                $total_dr += $dr;
                $total_cr += $cr;
                $items[] = [
                    'ledger_id' => $lid,
                    'debit' => $dr,
                    'credit' => $cr,
                    'desc' => $desc
                ];
            }
        }

        if (count($items) < 2) {
            $error = 'A double-entry accounting voucher requires at least two accounts (one Debit and one Credit).';
        } elseif (abs($total_dr - $total_cr) > 0.01) {
            $error = "Voucher out of balance! Total Debits (" . format_currency($total_dr, $sym) . ") must equal Total Credits (" . format_currency($total_cr, $sym) . ").";
        } else {
            try {
                $pdo->beginTransaction();
                record_journal_entry($pdo, $company_id, $voucher_type, $voucher_number, $entry_date, $reference_no, $narration, $items);
                $pdo->commit();

                set_flash('success', "Journal voucher {$voucher_number} recorded successfully!");
                header('Location: ' . BASE_URL . 'accounting/journal.php');
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error recording entry: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all company ledgers
$stmtLed = $pdo->prepare("SELECT l.id, l.name, l.code, ag.name as group_name FROM ledgers l JOIN account_groups ag ON l.group_id = ag.id WHERE l.company_id = ? ORDER BY l.name ASC");
$stmtLed->execute([$company_id]);
$ledgers = $stmtLed->fetchAll();

$next_voucher_no = generate_voucher_number($pdo, $company_id, 'journal');
$page_title = 'Create Journal Entry';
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
                    <h1>Record Journal Voucher</h1>
                    <p>Enter double-entry debits and credits for <?= e($company['name']) ?></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>accounting/journal.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Day Book
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <div class="dashboard-card-title">
                        <i class="fa-solid fa-receipt"></i> Voucher Header Details
                    </div>
                </div>
                <div class="dashboard-card-body">
                    <form method="POST" action="" id="journalForm">
                        <?= csrf_field() ?>

                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label">Voucher Type *</label>
                                <select name="voucher_type" id="voucher_type" class="form-select" required>
                                    <option value="journal">Journal (General)</option>
                                    <option value="payment">Payment (Cash/Bank Outflow)</option>
                                    <option value="receipt">Receipt (Cash/Bank Inflow)</option>
                                    <option value="contra">Contra (Bank-to-Cash / Cash-to-Bank)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Voucher Number *</label>
                                <input type="text" name="voucher_number" class="form-control" value="<?= e($next_voucher_no) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Voucher Date *</label>
                                <input type="date" name="entry_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Reference No (Cheque/UTR)</label>
                                <input type="text" name="reference_no" class="form-control" placeholder="e.g. CHQ-99124">
                            </div>
                        </div>

                        <!-- Multi-Line Journal Items -->
                        <h5 class="mb-3 font-weight-bold" style="font-size: 15px; color:#0F172A;">
                            Accounting Entries (Debits &amp; Credits)
                        </h5>

                        <div class="table-responsive mb-3">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th style="width: 40%;">Ledger Account</th>
                                        <th style="width: 25%;">Item Description / Remark</th>
                                        <th style="width: 15%; text-align: right;">Debit (<?= $sym ?>)</th>
                                        <th style="width: 15%; text-align: right;">Credit (<?= $sym ?>)</th>
                                        <th style="width: 5%; text-align: center;"></th>
                                    </tr>
                                </thead>
                                <tbody id="journalItemsBody">
                                    <!-- Row 1: Debit -->
                                    <tr class="journal-row">
                                        <td>
                                            <select name="ledger_id[]" class="form-select" required>
                                                <option value="">-- Select Ledger --</option>
                                                <?php foreach ($ledgers as $l): ?>
                                                    <option value="<?= $l['id'] ?>"><?= e($l['name']) ?> (<?= e($l['group_name']) ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td><input type="text" name="desc[]" class="form-control" placeholder="Particulars"></td>
                                        <td><input type="number" step="0.01" name="debit[]" class="form-control j-debit text-end" value="0.00"></td>
                                        <td><input type="number" step="0.01" name="credit[]" class="form-control j-credit text-end" value="0.00"></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="fa-solid fa-trash-can"></i></button>
                                        </td>
                                    </tr>
                                    <!-- Row 2: Credit -->
                                    <tr class="journal-row">
                                        <td>
                                            <select name="ledger_id[]" class="form-select" required>
                                                <option value="">-- Select Ledger --</option>
                                                <?php foreach ($ledgers as $l): ?>
                                                    <option value="<?= $l['id'] ?>"><?= e($l['name']) ?> (<?= e($l['group_name']) ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td><input type="text" name="desc[]" class="form-control" placeholder="Particulars"></td>
                                        <td><input type="number" step="0.01" name="debit[]" class="form-control j-debit text-end" value="0.00"></td>
                                        <td><input type="number" step="0.01" name="credit[]" class="form-control j-credit text-end" value="0.00"></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row"><i class="fa-solid fa-trash-can"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr style="background:#F8FAFC; font-weight:800;">
                                        <td colspan="2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="addJournalRowBtn">
                                                <i class="fa-solid fa-plus"></i> Add Account Line
                                            </button>
                                        </td>
                                        <td style="text-align: right;" id="totalDebitDisplay">₹ 0.00</td>
                                        <td style="text-align: right;" id="totalCreditDisplay">₹ 0.00</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Balance Check Alert -->
                        <div id="balanceAlert" class="alert alert-info py-2 px-3 mb-3 d-flex justify-content-between align-items-center" style="font-size: 13px;">
                            <span><i class="fa-solid fa-scale-balanced me-2"></i> Difference: <strong id="balanceDiff">₹ 0.00</strong></span>
                            <span id="balanceStatusBadge" class="badge bg-success">Balanced</span>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Narration / Explanatory Note *</label>
                            <textarea name="narration" class="form-control" rows="2" placeholder="Being payment of office lease rent for current period..." required></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2 border-top pt-3">
                            <a href="<?= BASE_URL ?>accounting/journal.php" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="saveVoucherBtn">
                                <i class="fa-solid fa-check"></i> Post Journal Entry
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div> <!-- Close .dashboard-content -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.getElementById('journalItemsBody');
    const addBtn = document.getElementById('addJournalRowBtn');
    const totalDrEl = document.getElementById('totalDebitDisplay');
    const totalCrEl = document.getElementById('totalCreditDisplay');
    const diffEl = document.getElementById('balanceDiff');
    const badgeEl = document.getElementById('balanceStatusBadge');
    const submitBtn = document.getElementById('saveVoucherBtn');

    function calcJournal() {
        let drTotal = 0;
        let crTotal = 0;

        document.querySelectorAll('.j-debit').forEach(i => drTotal += (parseFloat(i.value) || 0));
        document.querySelectorAll('.j-credit').forEach(i => crTotal += (parseFloat(i.value) || 0));

        totalDrEl.textContent = '₹ ' + drTotal.toFixed(2);
        totalCrEl.textContent = '₹ ' + crTotal.toFixed(2);

        const diff = Math.abs(drTotal - crTotal);
        diffEl.textContent = '₹ ' + diff.toFixed(2);

        if (drTotal > 0 && diff < 0.01) {
            badgeEl.className = 'badge bg-success';
            badgeEl.textContent = 'Balanced';
            submitBtn.disabled = false;
        } else {
            badgeEl.className = 'badge bg-danger';
            badgeEl.textContent = 'Out of Balance';
            submitBtn.disabled = true;
        }
    }

    tableBody.addEventListener('input', function(e) {
        if (e.target.matches('.j-debit, .j-credit')) {
            calcJournal();
        }
    });

    tableBody.addEventListener('click', function(e) {
        const remove = e.target.closest('.btn-remove-row');
        if (remove) {
            if (document.querySelectorAll('.journal-row').length > 2) {
                remove.closest('.journal-row').remove();
                calcJournal();
            } else {
                alert('Voucher requires at least 2 lines.');
            }
        }
    });

    addBtn.addEventListener('click', function() {
        const template = document.querySelector('.journal-row').cloneNode(true);
        template.querySelectorAll('input').forEach(i => i.value = (i.type === 'number' ? '0.00' : ''));
        template.querySelector('select').selectedIndex = 0;
        tableBody.appendChild(template);
        calcJournal();
    });

    calcJournal();
});
</script>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
