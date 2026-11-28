<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Journal Entries & Day Book
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

$type_filter = trim($_GET['type'] ?? '');
$from_date = trim($_GET['from_date'] ?? date('Y-m-01'));
$to_date = trim($_GET['to_date'] ?? date('Y-m-d'));

$sql = "SELECT * FROM journal_entries WHERE company_id = ? AND entry_date BETWEEN ? AND ?";
$params = [$company_id, $from_date, $to_date];

if ($type_filter) {
    $sql .= " AND voucher_type = ?";
    $params[] = $type_filter;
}

$sql .= " ORDER BY entry_date DESC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vouchers = $stmt->fetchAll();

// Pre-fetch items for each voucher
$voucher_items = [];
if (!empty($vouchers)) {
    $ids = array_column($vouchers, 'id');
    $inClause = implode(',', array_fill(0, count($ids), '?'));
    $stmtItems = $pdo->prepare("
        SELECT ji.*, l.name as ledger_name, l.code as ledger_code
        FROM journal_items ji
        JOIN ledgers l ON ji.ledger_id = l.id
        WHERE ji.journal_entry_id IN ($inClause)
    ");
    $stmtItems->execute($ids);
    $itemsRaw = $stmtItems->fetchAll();
    foreach ($itemsRaw as $it) {
        $voucher_items[$it['journal_entry_id']][] = $it;
    }
}

$page_title = 'Journal Entries & Day Book';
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
                    <h1>Day Book &amp; Journal Vouchers</h1>
                    <p>Chronological record of double-entry accounting entries for <?= e($company['name']) ?></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>accounting/journal_create.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-plus"></i> New Journal Entry
                    </a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-card">
                <form method="GET" action="" class="filter-form">
                    <div style="width: 180px;">
                        <label class="form-label">Voucher Type</label>
                        <select name="type" class="form-select">
                            <option value="">All Types</option>
                            <option value="journal" <?= $type_filter === 'journal' ? 'selected' : '' ?>>Journal</option>
                            <option value="payment" <?= $type_filter === 'payment' ? 'selected' : '' ?>>Payment</option>
                            <option value="receipt" <?= $type_filter === 'receipt' ? 'selected' : '' ?>>Receipt</option>
                            <option value="contra" <?= $type_filter === 'contra' ? 'selected' : '' ?>>Contra (Cash/Bank)</option>
                            <option value="sales" <?= $type_filter === 'sales' ? 'selected' : '' ?>>Sales</option>
                            <option value="purchase" <?= $type_filter === 'purchase' ? 'selected' : '' ?>>Purchase</option>
                        </select>
                    </div>

                    <div style="width: 160px;">
                        <label class="form-label">From Date</label>
                        <input type="date" name="from_date" class="form-control" value="<?= htmlspecialchars($from_date) ?>">
                    </div>

                    <div style="width: 160px;">
                        <label class="form-label">To Date</label>
                        <input type="date" name="to_date" class="form-control" value="<?= htmlspecialchars($to_date) ?>">
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                        <a href="<?= BASE_URL ?>accounting/journal.php" class="btn btn-outline btn-sm">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Vouchers Table -->
            <div class="dashboard-card">
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Voucher #</th>
                                <th>Type</th>
                                <th>Reference</th>
                                <th>Particulars &amp; Narration</th>
                                <th style="text-align: right;">Debit (<?= $sym ?>)</th>
                                <th style="text-align: right;">Credit (<?= $sym ?>)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vouchers)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No vouchers found in this date range.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($vouchers as $v): 
                                    $items = $voucher_items[$v['id']] ?? [];
                                ?>
                                    <tr style="background:#FFFFFF;">
                                        <td><strong><?= format_date($v['entry_date']) ?></strong></td>
                                        <td><strong style="color:#2563EB;"><?= e($v['voucher_number']) ?></strong></td>
                                        <td><?= get_badge($v['voucher_type']) ?></td>
                                        <td><?= e($v['reference_no'] ?: '—') ?></td>
                                        <td>
                                            <div style="font-weight:600; color:#0F172A;"><?= e($v['narration']) ?></div>
                                            <!-- Detailed Debits & Credits breakdown -->
                                            <div class="mt-2 p-2 rounded bg-light border" style="font-size:12px; font-family: monospace;">
                                                <?php foreach ($items as $it): ?>
                                                    <div class="d-flex justify-content-between py-1">
                                                        <span><?= $it['debit'] > 0 ? 'Dr' : 'To' ?> <strong><?= e($it['ledger_name']) ?></strong></span>
                                                        <span><?= $it['debit'] > 0 ? format_currency($it['debit'], $sym) : format_currency($it['credit'], $sym) ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                        <td style="text-align: right; font-weight: 700; color: #0F172A;">
                                            <?= format_currency($v['total_debit'], $sym) ?>
                                        </td>
                                        <td style="text-align: right; font-weight: 700; color: #0F172A;">
                                            <?= format_currency($v['total_credit'], $sym) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
