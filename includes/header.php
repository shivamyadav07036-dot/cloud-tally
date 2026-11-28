<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Public Site Header
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? e($page_title) . ' | ' . APP_NAME : APP_NAME . ' – ' . APP_TAGLINE ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Main & Responsive CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/responsive.css">
</head>
<body>

<header class="navbar">
    <div class="container nav-container">
        <a href="<?= BASE_URL ?>index.php" class="navbar-brand">
            <span class="brand-icon"><i class="fa-solid fa-calculator"></i></span>
            <span>Cloud<span class="highlight">-Tally</span></span>
            <span class="badge-tag">SaaS</span>
        </a>

        <button class="nav-toggle" aria-label="Toggle Navigation">
            <i class="fa-solid fa-bars"></i>
        </button>

        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>index.php" class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>">Home</a></li>
            <li><a href="<?= BASE_URL ?>index.php#features" class="nav-link">Features</a></li>
            <li><a href="<?= BASE_URL ?>index.php#about" class="nav-link">About</a></li>
            <li><a href="<?= BASE_URL ?>index.php#how-it-works" class="nav-link">How It Works</a></li>
            <li><a href="<?= BASE_URL ?>index.php#faq" class="nav-link">FAQ</a></li>
            <li><a href="<?= BASE_URL ?>index.php#contact" class="nav-link">Contact</a></li>
            
            <li class="mobile-actions d-md-none">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <a href="<?= BASE_URL ?>dashboard/index.php" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-gauge"></i> Dashboard
                    </a>
                    <a href="<?= BASE_URL ?>auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>auth/login.php" class="btn btn-outline btn-sm">Sign In</a>
                    <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-primary btn-sm">Get Started</a>
                <?php endif; ?>
            </li>
        </ul>

        <div class="nav-actions">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="<?= BASE_URL ?>dashboard/index.php" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-gauge"></i> Dashboard
                </a>
                <a href="<?= BASE_URL ?>auth/logout.php" class="btn btn-outline btn-sm" title="Sign Out">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>auth/login.php" class="btn btn-outline btn-sm">
                    <i class="fa-solid fa-right-to-bracket"></i> Login
                </a>
                <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-rocket"></i> Get Started
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
