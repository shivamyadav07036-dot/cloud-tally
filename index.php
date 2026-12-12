<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Banking & Cash Management Dashboard
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

// Fetch all bank accounts
$stmt = $pdo->prepare("
    SELECT b.*, l.name as ledger_name
    FROM bank_accounts b
    LEFT JOIN ledgers l ON b.ledger_id = l.id
    WHERE b.company_id = ?
    ORDER BY b.account_type ASC, b.bank_name ASC
");
$stmt->execute([$company_id]);
$accounts = $stmt->fetchAll();

// Calculate totals
$total_liquid = 0;
$total_bank = 0;
$total_cash = 0;

foreach ($accounts as $acc) {
    if ($acc['status'] === 'active') {
        $bal = (float)$acc['current_balance'];
        $total_liquid += $bal;
        if ($acc['account_type'] === 'cash') {
            $total_cash += $bal;
        } else {
            $total_bank += $bal;
        }
    }
}

// Fetch recent Contra fund transfers and bank payments
$stmtRecent = $pdo->prepare("
    SELECT je.id, je.voucher_type, je.voucher_number, je.entry_date, je.reference_no, je.narration, je.total_debit as amount
    FROM journal_entries je
    WHERE je.company_id = ? AND je.voucher_type IN ('contra', 'payment', 'receipt')
    ORDER BY je.entry_date DESC, je.id DESC
    LIMIT 10
");
$stmtRecent->execute([$company_id]);
$recent_txns = $stmtRecent->fetchAll();

$page_title = 'Banking & Cash Registers';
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
                    <h1>Banking &amp; Cash Accounts</h1>
                    <p>Corporate bank accounts, petty cash registers, and fund transfers</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>banking/transactions.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrows-turn-to-dots"></i> Transfer Funds (Contra)
                    </a>
                    <a href="<?= BASE_URL ?>banking/account_create.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-plus"></i> Add Account / Register
                    </a>
                </div>
            </div>

            <!-- KPI Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-4">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Total Liquid Capital</span>
                            <div class="stat-icon icon-success"><i class="fa-solid fa-vault"></i></div>
                        </div>
                        <div class="stat-value text-success"><?= format_currency($total_liquid, $sym) ?></div>
                        <div class="stat-subtext">Cumulative Bank &amp; Cash reserves</div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-4">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Bank Accounts Total</span>
                            <div class="stat-icon icon-primary"><i class="fa-solid fa-building-columns"></i></div>
                        </div>
                        <div class="stat-value text-primary"><?= format_currency($total_bank, $sym) ?></div>
                        <div class="stat-subtext">Commercial bank balance</div>
                    </div>
                </div>

                <div class="col-sm-6 col-xl-4">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-label">Cash-in-Hand Total</span>
                            <div class="stat-icon icon-warning"><i class="fa-solid fa-money-bill-wave"></i></div>
                        </div>
                        <div class="stat-value text-warning"><?= format_currency($total_cash, $sym) ?></div>
                        <div class="stat-subtext">Petty cash &amp; physical drawers</div>
                    </div>
                </div>
            </div>

            <!-- Bank Accounts Cards Grid -->
            <h3 class="mb-3 fw-bold" style="font-size: 17px; color: #1E293B;">
                <i class="fa-solid fa-wallet text-primary me-2"></i> Active Accounts &amp; Registers
            </h3>

            <div class="row g-3 mb-4">
                <?php if (empty($accounts)): ?>
                    <div class="col-12">
                        <div class="chart-card p-5 text-center text-muted">
                            <i class="fa-solid fa-building-columns fa-3x mb-3 text-secondary opacity-50"></i>
                            <p>No bank or cash accounts configured yet.</p>
                            <a href="<?= BASE_URL ?>banking/account_create.php" class="btn btn-primary btn-sm">Add First Bank Account</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($accounts as $acc): ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="chart-card h-100 d-flex flex-column justify-content-between p-4">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="stat-icon <?= $acc['account_type'] === 'cash' ? 'icon-warning' : 'icon-primary' ?>" style="width: 42px; height: 42px; border-radius: 10px; font-size: 16px;">
                                                <i class="fa-solid <?= $acc['account_type'] === 'cash' ? 'fa-money-bill-1-wave' : 'fa-building-columns' ?>"></i>
                                            </div>
                                            <div>
                                                <h4 class="mb-0 fw-bold fs-6 text-dark"><?= e($acc['bank_name']) ?></h4>
                                                <span class="badge bg-light text-secondary border text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">
                                                    <?= e($acc['account_type']) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <span class="badge <?= $acc['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary' ?>">
                                            <?= ucfirst($acc['status']) ?>
                                        </span>
                                    </div>

                                    <div class="mb-3 py-2 border-top border-bottom" style="font-size: 13px; color: #64748B;">
                                        <div class="d-flex justify-content-between py-1">
                                            <span>Account Holder:</span>
                                            <strong class="text-dark"><?= e($acc['account_holder']) ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between py-1">
                                            <span>A/C Number:</span>
                                            <code class="text-dark"><?= e($acc['account_number']) ?></code>
                                        </div>
                                        <?php if ($acc['ifsc_code']): ?>
                                            <div class="d-flex justify-content-between py-1">
                                                <span>IFSC / Branch:</span>
                                                <span><?= e($acc['ifsc_code']) ?> &bull; <?= e($acc['branch'] ?: 'Main') ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div>
                                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                                        <span class="small text-muted">Current Ledger Balance</span>
                                        <span class="fs-4 fw-bold <?= (float)$acc['current_balance'] >= 0 ? 'text-primary' : 'text-danger' ?>">
                                            <?= format_currency($acc['current_balance'], $sym) ?>
                                        </span>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <a href="<?= BASE_URL ?>banking/transactions.php?from_id=<?= $acc['id'] ?>" class="btn btn-outline btn-sm w-100">
                                            <i class="fa-solid fa-arrow-right-arrow-left me-1"></i> Transfer
                                        </a>
                                        <a href="<?= BASE_URL ?>accounting/index.php" class="btn btn-outline btn-sm" title="View Ledger Book">
                                            <i class="fa-solid fa-book-journal-whills"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Recent Banking Activity -->
            <div class="chart-card">
                <div class="chart-card-header d-flex justify-content-between align-items-center">
                    <h3><i class="fa-solid fa-receipt text-primary me-2"></i> Recent Treasury &amp; Banking Activity</h3>
                    <a href="<?= BASE_URL ?>accounting/journal.php" class="btn btn-outline btn-sm">Full Day Book</a>
                </div>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Voucher #</th>
                                <th>Type</th>
                                <th>Narration</th>
                                <th>Reference</th>
                                <th style="text-align: right;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_txns)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No treasury entries logged yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_txns as $tx): ?>
                                    <tr>
                                        <td><?= format_date($tx['entry_date']) ?></td>
                                        <td><strong class="text-primary"><?= e($tx['voucher_number']) ?></strong></td>
                                        <td>
                                            <?php if ($tx['voucher_type'] === 'contra'): ?>
                                                <span class="badge bg-purple-subtle text-primary border"><i class="fa-solid fa-arrows-turn-to-dots me-1"></i> CONTRA</span>
                                            <?php elseif ($tx['voucher_type'] === 'receipt'): ?>
                                                <span class="badge bg-success-subtle text-success border"><i class="fa-solid fa-arrow-down me-1"></i> RECEIPT</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-subtle text-danger border"><i class="fa-solid fa-arrow-up me-1"></i> PAYMENT</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($tx['narration']) ?></td>
                                        <td><code><?= e($tx['reference_no'] ?: '—') ?></code></td>
                                        <td style="text-align: right;" class="fw-bold"><?= format_currency($tx['amount'], $sym) ?></td>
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

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
</body>
</html>
