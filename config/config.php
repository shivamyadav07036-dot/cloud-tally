<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Global Configuration & Session Management
 */

// Error reporting settings
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Secure Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400, // 24 hours
        'path'     => '/',
        'domain'   => $_SERVER['HTTP_HOST'] ?? '',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Application Constants
define('APP_NAME', 'Cloud-Tally');
define('APP_TAGLINE', 'Smart Accounting. Simple Business.');
define('APP_VERSION', '1.0.0 (Commercial Edition)');
define('CURRENCY_DEFAULT', '₹');

// Database Credentials (Standard XAMPP default)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cloud_tally');
define('DB_CHARSET', 'utf8mb4');

// Dynamic Base URL Detection
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Determine root folder relative to doc root
$doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$app_root = str_replace('\\', '/', realpath(__DIR__ . '/..'));

$sub_path = '';
if (!empty($doc_root) && strpos($app_root, $doc_root) === 0) {
    $sub_path = substr($app_root, strlen($doc_root));
} else {
    // Fallback based on script name
    $script_dir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    $parts = explode('/', trim($script_dir, '/'));
    if (!empty($parts[0])) {
        $sub_path = '/' . $parts[0];
    }
}
$sub_path = '/' . trim($sub_path, '/');
if ($sub_path === '/') {
    $sub_path = '';
}

define('BASE_URL', rtrim($protocol . $host . $sub_path, '/') . '/');

/**
 * XSS Clean Helper
 */
function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * CSRF Token Generator
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Field Helper for HTML Forms
 */
function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

/**
 * Flash Message Setter
 */
function set_flash($type, $message) {
    $_SESSION['flash_notification'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Flash Message Display & Clear
 */
function display_flash() {
    if (isset($_SESSION['flash_notification'])) {
        $flash = $_SESSION['flash_notification'];
        unset($_SESSION['flash_notification']);
        
        $type = e($flash['type']);
        $icon = 'fa-circle-info';
        if ($type === 'success') $icon = 'fa-circle-check';
        if ($type === 'danger') $icon = 'fa-circle-xmark';
        if ($type === 'warning') $icon = 'fa-triangle-exclamation';

        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show d-flex align-items-center justify-content-between p-3 rounded-3 mb-4 shadow-sm" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid ' . $icon . ' fs-5"></i>
                    <div>' . $flash['message'] . '</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
    }
}
 