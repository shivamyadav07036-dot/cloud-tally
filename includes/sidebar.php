<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Production SaaS Sidebar Navigation
 */
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$current_file = basename($_SERVER['PHP_SELF']);
$user = current_user();
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-header">
        <a href="<?= BASE_URL ?>dashboard/index.php" class="sidebar-brand">
            <span class="brand-icon"><i class="fa-solid fa-calculator"></i></span>
            <span>Cloud-Tally</span>
            <span class="sidebar-badge">SaaS</span>
        </a>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-label">Overview</li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>dashboard/index.php" class="sidebar-link <?= $current_dir === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>company/index.php" class="sidebar-link <?= $current_dir === 'company' ? 'active' : '' ?>">
                <i class="fa-solid fa-building"></i>
                <span>Companies</span>
            </a>
        </li>

        <li class="sidebar-label">Accounting &amp; Books</li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>accounting/index.php" class="sidebar-link <?= ($current_dir === 'accounting' && in_array($current_file, ['index.php', 'ledger_create.php'])) ? 'active' : '' ?>">
                <i class="fa-solid fa-book-journal-whills"></i>
                <span>Ledgers &amp; Accounts</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>accounting/journal.php" class="sidebar-link <?= ($current_dir === 'accounting' && in_array($current_file, ['journal.php', 'journal_create.php'])) ? 'active' : '' ?>">
                <i class="fa-solid fa-receipt"></i>
                <span>Journal Entries</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>banking/index.php" class="sidebar-link <?= $current_dir === 'banking' ? 'active' : '' ?>">
                <i class="fa-solid fa-building-columns"></i>
                <span>Banking &amp; Cash</span>
            </a>
        </li>

        <li class="sidebar-label">Sales &amp; Purchases</li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>sales/index.php" class="sidebar-link <?= $current_dir === 'sales' ? 'active' : '' ?>">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <span>Sales Invoices</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>purchases/index.php" class="sidebar-link <?= $current_dir === 'purchases' ? 'active' : '' ?>">
                <i class="fa-solid fa-cart-shopping"></i>
                <span>Purchase Bills</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>customers/index.php" class="sidebar-link <?= $current_dir === 'customers' ? 'active' : '' ?>">
                <i class="fa-solid fa-users"></i>
                <span>Parties (Cust / Supp)</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>inventory/index.php" class="sidebar-link <?= $current_dir === 'inventory' ? 'active' : '' ?>">
                <i class="fa-solid fa-boxes-stacked"></i>
                <span>Inventory &amp; Stock</span>
            </a>
        </li>

        <li class="sidebar-label">Compliance &amp; Reports</li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>gst/index.php" class="sidebar-link <?= $current_dir === 'gst' ? 'active' : '' ?>">
                <i class="fa-solid fa-shield-halved"></i>
                <span>GST Returns &amp; Tax</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>reports/index.php" class="sidebar-link <?= $current_dir === 'reports' ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-line"></i>
                <span>Financial Reports</span>
            </a>
        </li>

        <li class="sidebar-label">Administration</li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>users/index.php" class="sidebar-link <?= $current_dir === 'users' ? 'active' : '' ?>">
                <i class="fa-solid fa-user-shield"></i>
                <span>User Roles</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>settings/index.php" class="sidebar-link <?= $current_dir === 'settings' ? 'active' : '' ?>">
                <i class="fa-solid fa-gear"></i>
                <span>Company Settings</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <div class="user-snippet">
            <div class="user-avatar">
                <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="user-meta">
                <div class="user-name"><?= e($user['name'] ?? 'User') ?></div>
                <div class="user-role"><?= ucfirst(e($user['role'] ?? 'admin')) ?></div>
            </div>
            <a href="<?= BASE_URL ?>auth/logout.php" title="Sign Out" style="color: #94A3B8; font-size: 15px; margin-left: 4px;">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>
