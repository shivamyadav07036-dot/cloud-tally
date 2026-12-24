<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Production SaaS Navbar & Company Switcher
 */
$user = current_user();

// Fetch companies for company switcher
$user_companies = [];
if (!empty($pdo)) {
    try {
        $stmtComp = $pdo->prepare("SELECT id, name, gstin FROM companies WHERE user_id = ? OR 1=1 ORDER BY id ASC");
        $stmtComp->execute([$user['id'] ?? 0]);
        $user_companies = $stmtComp->fetchAll();
    } catch (Exception $e) {}
}
?>
<header class="dashboard-topbar">
    <div class="topbar-left">
        <button type="button" class="topbar-toggle" aria-label="Toggle Navigation">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="topbar-title">
            <?= isset($page_title) ? e($page_title) : 'Dashboard' ?>
        </div>
        
        <!-- Company Switcher Dropdown -->
        <div class="dropdown d-none d-md-inline-block ms-2">
            <button class="btn btn-outline btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" id="companySwitchDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="background:#F1F5F9; border-color:#CBD5E1; font-weight:700; color:#1E293B;">
                <i class="fa-solid fa-building text-primary"></i>
                <span><?= e($_SESSION['current_company_name'] ?? 'Apex Infotech Solutions') ?></span>
            </button>
            <ul class="dropdown-menu shadow-sm border-0" aria-labelledby="companySwitchDropdown" style="font-size: 13.5px; border-radius: 10px; min-width: 240px;">
                <li class="dropdown-header text-uppercase" style="font-size: 11px; font-weight:700;">Switch Active Company</li>
                <?php foreach ($user_companies as $c): ?>
                    <li>
                        <a class="dropdown-item py-2 d-flex justify-content-between align-items-center <?= ($c['id'] == ($_SESSION['current_company_id'] ?? 1)) ? 'active' : '' ?>" href="<?= BASE_URL ?>company/switch.php?id=<?= $c['id'] ?>">
                            <span><i class="fa-solid fa-briefcase me-2 text-muted"></i> <?= e($c['name']) ?></span>
                            <?php if ($c['id'] == ($_SESSION['current_company_id'] ?? 1)): ?>
                                <i class="fa-solid fa-check text-success"></i>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item py-2 text-primary" href="<?= BASE_URL ?>company/index.php"><i class="fa-solid fa-plus-circle me-2"></i> Manage Companies</a></li>
            </ul>
        </div>
    </div>

    <div class="topbar-right">
        <!-- Quick Action Dropdown -->
        <div class="dropdown">
            <button class="btn btn-primary btn-sm dropdown-toggle" type="button" id="quickActionDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-plus"></i> <span class="d-none d-sm-inline">Quick Action</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="quickActionDropdown" style="font-size: 13.5px; border-radius: 10px; min-width: 200px;">
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>sales/create.php"><i class="fa-solid fa-file-invoice text-primary me-2"></i> Sales Invoice</a></li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>purchases/create.php"><i class="fa-solid fa-cart-shopping text-warning me-2"></i> Purchase Bill</a></li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>accounting/journal_create.php"><i class="fa-solid fa-book text-info me-2"></i> Journal Entry</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>customers/create.php"><i class="fa-solid fa-user-plus text-success me-2"></i> Add Party (Client/Vendor)</a></li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>inventory/create.php"><i class="fa-solid fa-box text-secondary me-2"></i> Add Inventory Product</a></li>
            </ul>
        </div>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-outline btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="user-avatar" style="width: 28px; height: 28px; font-size: 12px;">
                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                </div>
                <span class="d-none d-md-inline" style="font-weight: 600; font-size: 13.5px;"><?= e($user['name'] ?? 'User') ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="userMenuDropdown" style="font-size: 13.5px; border-radius: 10px; min-width: 200px;">
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>settings/index.php"><i class="fa-solid fa-gear me-2 text-muted"></i> Company Settings</a></li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>settings/backup.php"><i class="fa-solid fa-database me-2 text-muted"></i> Download Backup</a></li>
                <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>index.php" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square me-2 text-muted"></i> Public Homepage</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item py-2 text-danger" href="<?= BASE_URL ?>auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Sign Out</a></li>
            </ul>
        </div>
    </div>
</header>
