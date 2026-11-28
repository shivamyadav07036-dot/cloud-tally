<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Active Company Switcher Controller
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();

$company_id = (int)($_GET['id'] ?? 0);
if ($company_id > 0) {
    $stmt = $pdo->prepare("SELECT id, name, currency_symbol FROM companies WHERE id = ? LIMIT 1");
    $stmt->execute([$company_id]);
    $company = $stmt->fetch();

    if ($company) {
        $_SESSION['current_company_id'] = $company['id'];
        $_SESSION['current_company_name'] = $company['name'];
        $_SESSION['currency_symbol'] = $company['currency_symbol'] ?? '₹';
        set_flash('success', 'Active company switched to: ' . e($company['name']));
    } else {
        set_flash('danger', 'Company not found.');
    }
}

// Redirect back to referring page or dashboard
$referrer = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'dashboard/index.php');
header('Location: ' . $referrer);
exit;
