<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Chart of Accounts & General Ledgers
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];
$sym = $company['currency_symbol'] ?? '₹';

// Search and filter
$search = trim($_GET['search'] ?? '');
$nature_filter = trim($_GET['nature'] ?? '');

$sql = "
    SELECT l.*, ag.name as group_name, ag.nature
    FROM ledgers l
    JOIN account_groups ag ON l.group_id = ag.id
    WHERE l.company_id = ?
";
$params = [$company_id];

if ($search) {
    $sql .= " AND (l.name LIKE ? OR l.code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($nature_filter) {
    $sql .= " AND ag.nature = ?";
    $params[] = $nature_filter;
}

$sql .= " ORDER BY ag.nature ASC, l.name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ledgers = $stmt->fetchAll();

// Group counts
$stmtTotals = $pdo->prepare("
    SELECT ag.nature, COUNT(l.id) as count, SUM(l.current_balance) as balance
    FROM ledgers l
    JOIN account_groups ag ON l.group_id = ag.id
    WHERE l.company_id = ?
    GROUP BY ag.nature
");
$stmtTotals->execute([$company_id]);
$nature_totals = $stmtTotals->fetchAll();

$page_title = 'Chart of Accounts & Ledgers';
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
                    <h1>Chart of Accounts</h1>
                    <p>Double-entry ledgers, account classifications and current balances</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>accounting/ledger_create.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-plus"></i> New Ledger Account
                    </a>
                    <a href="<?= BASE_URL ?>accounting/journal_create.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-book"></i> Journal Entry
                    </a>
                </div>
            </div>

            <!-- Nature Breakdown Pills -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="metric-card">
                        <div class="metric-title">Assets (Resources)</div>
                        <div class="metric-value" style="font-size: 19px; color: #2563EB;">Dr Balances</div>
                        <div class="metric-subtitle">Bank, Cash, Receivables, Inventory</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card warning">
                        <div class="metric-title">Liabilities (Obligations)</div>
                        <div class="metric-value" style="font-size: 19px; color: #D97706;">Cr Balances</div>
                        <div class="metric-subtitle">Payables, Taxes, Loans</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card success">
                        <div class="metric-title">Income (Revenue)</div>
                        <div class="metric-value" style="font-size: 19px; color: #10B981;">Cr Incomes</div>
                        <div class="metric-subtitle">Sales &amp; Consulting Revenue</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card danger">
                        <div class="metric-title">Expenses (Outflows)</div>
                        <div class="metric-value" style="font-size: 19px; color: #EF4444;">Dr Costs</div>
                        <div class="metric-subtitle">Purchases, Rent, Salaries</div>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Bar -->
            <div class="filter-card">
                <form method="GET" action="" class="filter-form">
                    <div style="flex-grow: 1; min-width: 200px;">
                        <label class="form-label">Search Ledger Name or Code</label>
                        <input type="text" name="search" class="form-control" placeholder="e.g. Bank, Sales, Rent..." value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <div style="width: 200px;">
                        <label class="form-label">Filter by Nature</label>
                        <select name="nature" class="form-select">
                            <option value="">All Account Natures</option>
                            <option value="asset" <?= $nature_filter === 'asset' ? 'selected' : '' ?>>Assets</option>
                            <option value="liability" <?= $nature_filter === 'liability' ? 'selected' : '' ?>>Liabilities</option>
                            <option value="equity" <?= $nature_filter === 'equity' ? 'selected' : '' ?>>Equity</option>
                            <option value="income" <?= $nature_filter === 'income' ? 'selected' : '' ?>>Incomes</option>
                            <option value="expense" <?= $nature_filter === 'expense' ? 'selected' : '' ?>>Expenses</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply Filter</button>
                        <a href="<?= BASE_URL ?>accounting/index.php" class="btn btn-outline btn-sm">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Ledgers Table -->
            <div class="dashboard-card">
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Ledger Account Name</th>
                                <th>Code</th>
                                <th>Accounting Group</th>
                                <th>Nature</th>
                                <th style="text-align: right;">Opening Balance</th>
                                <th style="text-align: right;">Current Balance</th>
                                <th style="text-align: center;">Flags</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ledgers)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No ledger accounts found matching your query.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ledgers as $l): ?>
                                    <tr>
                                        <td>
                                            <strong style="color: #0F172A;"><?= e($l['name']) ?></strong>
                                        </td>
                                        <td><code><?= e($l['code'] ?: '—') ?></code></td>
                                        <td><?= e($l['group_name']) ?></td>
                                        <td>
                                            <?php
                                            $nature_badges = [
                                                'asset' => 'badge-primary',
                                                'liability' => 'badge-warning',
                                                'equity' => 'badge-secondary',
                                                'income' => 'badge-success',
                                                'expense' => 'badge-danger'
                                            ];
                                            $bClass = $nature_badges[$l['nature']] ?? 'badge-secondary';
                                            ?>
                                            <span class="status-badge <?= $bClass ?>"><?= strtoupper(e($l['nature'])) ?></span>
                                        </td>
                                        <td style="text-align: right; color: #64748B;">
                                            <?= format_currency($l['opening_balance'], $sym) ?> <?= strtoupper($l['opening_balance_type']) ?>
                                        </td>
                                        <td style="text-align: right; font-weight: 700; color: #0F172A;">
                                            <?= format_currency($l['current_balance'], $sym) ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <?php if ($l['is_bank']): ?>
                                                <span class="badge bg-info text-white" title="Bank Account"><i class="fa-solid fa-building-columns"></i> Bank</span>
                                            <?php elseif ($l['is_cash']): ?>
                                                <span class="badge bg-success text-white" title="Cash Account"><i class="fa-solid fa-money-bill-1"></i> Cash</span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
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
