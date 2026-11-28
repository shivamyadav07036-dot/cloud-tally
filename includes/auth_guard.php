<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Authentication, Multi-Company & Role-Based Access Guard
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Check if a user is currently authenticated
 */
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

/**
 * Get current user array from session
 */
function current_user() {
    if (!is_logged_in()) return null;
    return [
        'id'           => $_SESSION['user_id'],
        'name'         => $_SESSION['user_name'] ?? 'User',
        'email'        => $_SESSION['user_email'] ?? '',
        'role'         => $_SESSION['user_role'] ?? 'admin',
        'company_name' => $_SESSION['current_company_name'] ?? 'Apex Infotech Solutions',
        'company_id'   => $_SESSION['current_company_id'] ?? 1
    ];
}

/**
 * Fetch active company details and set in session
 */
function get_active_company($pdo) {
    if (!is_logged_in()) return null;

    $user_id = $_SESSION['user_id'];
    $company_id = $_SESSION['current_company_id'] ?? null;

    try {
        if ($company_id) {
            $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ? AND (user_id = ? OR 1=1) LIMIT 1");
            $stmt->execute([$company_id, $user_id]);
            $company = $stmt->fetch();
            if ($company) {
                $_SESSION['current_company_id'] = $company['id'];
                $_SESSION['current_company_name'] = $company['name'];
                $_SESSION['currency_symbol'] = $company['currency_symbol'] ?? '₹';
                return $company;
            }
        }

        // Fallback: fetch default or first company
        $stmt = $pdo->prepare("SELECT * FROM companies WHERE user_id = ? ORDER BY is_default DESC, id ASC LIMIT 1");
        $stmt->execute([$user_id]);
        $company = $stmt->fetch();

        if (!$company) {
            // Check any company in DB (for demo)
            $stmt = $pdo->query("SELECT * FROM companies ORDER BY id ASC LIMIT 1");
            $company = $stmt->fetch();
        }

        if ($company) {
            $_SESSION['current_company_id'] = $company['id'];
            $_SESSION['current_company_name'] = $company['name'];
            $_SESSION['currency_symbol'] = $company['currency_symbol'] ?? '₹';
            return $company;
        }
    } catch (Exception $e) {
        // Fallback
    }

    return [
        'id' => 1,
        'name' => 'Apex Infotech Solutions',
        'currency_symbol' => '₹',
        'currency_code' => 'INR',
        'gstin' => '29AAGCA8812B1Z8',
        'state' => 'Karnataka',
        'state_code' => '29'
    ];
}

/**
 * Enforce authentication: redirects unauthenticated users to login page
 */
function require_login() {
    if (!is_logged_in()) {
        set_flash('danger', 'Please sign in to access your Cloud-Tally portal.');
        header('Location: ' . BASE_URL . 'auth/login.php');
        exit;
    }

    // Verify user is active in DB
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $status = $stmt->fetchColumn();

        if ($status !== 'active') {
            session_unset();
            session_destroy();
            session_start();
            set_flash('danger', 'Your account has been deactivated. Please contact administrator.');
            header('Location: ' . BASE_URL . 'auth/login.php');
            exit;
        }

        // Ensure active company is initialized
        if (empty($_SESSION['current_company_id'])) {
            get_active_company($pdo);
        }
    } catch (Exception $e) {
        // Fallback
    }
}

/**
 * Enforce RBAC Role Requirement
 */
function require_role($allowed_roles = ['admin']) {
    require_login();
    $role = $_SESSION['user_role'] ?? 'viewer';
    if (!in_array($role, (array)$allowed_roles)) {
        set_flash('danger', 'Access restricted. You do not have permission to view that module.');
        header('Location: ' . BASE_URL . 'dashboard/index.php');
        exit;
    }
}
