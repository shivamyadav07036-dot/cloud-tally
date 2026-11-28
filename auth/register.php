<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * User Authentication - Sign Up & Automated Company Initialization
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'dashboard/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Invalid security session token. Please try again.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $company_name = trim($_POST['company_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($full_name) || empty($email) || empty($company_name) || empty($password)) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters in length.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match. Please verify.';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with this email address already exists. Please sign in instead.';
            } else {
                try {
                    $pdo->beginTransaction();

                    // 1. Create User
                    $hashed_pwd = password_hash($password, PASSWORD_DEFAULT);
                    $stmtUser = $pdo->prepare("
                        INSERT INTO users (full_name, email, password, phone, role, status, created_at)
                        VALUES (?, ?, ?, ?, 'admin', 'active', NOW())
                    ");
                    $stmtUser->execute([$full_name, $email, $hashed_pwd, $phone]);
                    $user_id = $pdo->lastInsertId();

                    // 2. Create Default Company
                    $stmtComp = $pdo->prepare("
                        INSERT INTO companies (user_id, name, legal_name, tagline, email, phone, city, state, country, currency_symbol, currency_code, financial_year_start, is_default, created_at)
                        VALUES (?, ?, ?, 'Smart Accounting. Simple Business.', ?, ?, 'Bengaluru', 'Karnataka', 'India', '₹', 'INR', '2026-04-01', 1, NOW())
                    ");
                    $stmtComp->execute([$user_id, $company_name, $company_name, $email, $phone]);
                    $company_id = $pdo->lastInsertId();

                    // 3. Seed Default Chart of Accounts Ledgers
                    $default_ledgers = [
                        [2, 'Bank Account (Primary)', 'LED-BANK-01', 50000.00, 'dr', 50000.00, 1, 0],
                        [3, 'Cash in Hand', 'LED-CASH-01', 10000.00, 'dr', 10000.00, 0, 1],
                        [9, 'Output GST Payable', 'LED-GST-OUT', 0.00, 'cr', 0.00, 0, 0],
                        [9, 'Input Tax Credit (ITC)', 'LED-GST-IN', 0.00, 'dr', 0.00, 0, 0],
                        [11, 'General Sales Revenue', 'LED-SALES', 0.00, 'cr', 0.00, 0, 0],
                        [13, 'Cost of Goods & Purchases', 'LED-PURCHASE', 0.00, 'dr', 0.00, 0, 0],
                        [14, 'Office Lease & Facilities', 'LED-RENT', 0.00, 'dr', 0.00, 0, 0],
                        [14, 'General Office Expenses', 'LED-OFFICE-EXP', 0.00, 'dr', 0.00, 0, 0],
                        [10, 'Capital Account', 'LED-CAPITAL', 60000.00, 'cr', 60000.00, 0, 0]
                    ];

                    $stmtLed = $pdo->prepare("
                        INSERT INTO ledgers (company_id, group_id, name, code, opening_balance, opening_balance_type, current_balance, is_bank, is_cash, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");

                    $bank_ledger_id = null;
                    foreach ($default_ledgers as $l) {
                        $stmtLed->execute([$company_id, $l[0], $l[1], $l[2], $l[3], $l[4], $l[5], $l[6], $l[7]]);
                        if ($l[6] == 1 && !$bank_ledger_id) {
                            $bank_ledger_id = $pdo->lastInsertId();
                        }
                    }

                    // 4. Create Default Bank Account Record
                    $stmtBank = $pdo->prepare("
                        INSERT INTO bank_accounts (company_id, ledger_id, bank_name, account_holder, account_number, account_type, opening_balance, current_balance, status, created_at)
                        VALUES (?, ?, 'Primary Operating Bank', ?, '009123456789', 'current', 50000.00, 50000.00, 'active', NOW())
                    ");
                    $stmtBank->execute([$company_id, $bank_ledger_id, $company_name]);

                    $pdo->commit();

                    // Automatic Login
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_name'] = $full_name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_role'] = 'admin';
                    $_SESSION['current_company_id'] = $company_id;
                    $_SESSION['current_company_name'] = $company_name;
                    $_SESSION['currency_symbol'] = '₹';

                    set_flash('success', 'Account and company created successfully! Welcome to Cloud-Tally.');
                    header('Location: ' . BASE_URL . 'dashboard/index.php');
                    exit;

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Free Account | Cloud-Tally</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body {
            background-color: #F8FAFC;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
        }
        .auth-card {
            background: #FFFFFF;
            max-width: 540px;
            width: 100%;
            border-radius: 16px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .auth-header {
            padding: 32px 32px 20px;
            text-align: center;
        }
        .auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 22px;
            font-weight: 800;
            color: #0F172A;
            margin-bottom: 12px;
            text-decoration: none;
        }
        .auth-brand .brand-icon {
            width: 38px;
            height: 38px;
            background: #2563EB;
            color: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .auth-body {
            padding: 10px 32px 32px;
        }
    </style>
</head>
<body>

<div class="auth-card">
    <div class="auth-header">
        <a href="<?= BASE_URL ?>index.php" class="auth-brand">
            <span class="brand-icon"><i class="fa-solid fa-calculator"></i></span>
            <span>Cloud<span style="color:#2563EB;">-Tally</span></span>
        </a>
        <h2 style="font-size: 20px; font-weight: 700; color: #0F172A; margin-bottom: 4px;">Get started with Cloud-Tally</h2>
        <p style="font-size: 13.5px; color: #64748B;">Complete cloud accounting for your business</p>
    </div>

    <div class="auth-body">
        <?php if ($error): ?>
            <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 14px; border-radius:8px; font-size:13.5px; margin-bottom:18px;">
                <i class="fa-solid fa-circle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                <div>
                    <label class="form-label" for="full_name">Full Name *</label>
                    <input type="text" name="full_name" id="full_name" class="form-control" placeholder="Aditya Sharma" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                </div>
                <div>
                    <label class="form-label" for="phone">Phone Number</label>
                    <input type="text" name="phone" id="phone" class="form-control" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
            </div>

            <div style="margin-bottom: 14px;">
                <label class="form-label" for="company_name">Company / Business Name *</label>
                <input type="text" name="company_name" id="company_name" class="form-control" placeholder="e.g. Apex Infotech Solutions Pvt Ltd" required value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>">
            </div>

            <div style="margin-bottom: 14px;">
                <label class="form-label" for="email">Work Email Address *</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="aditya@company.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 20px;">
                <div>
                    <label class="form-label" for="password">Password *</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="At least 6 chars" required>
                </div>
                <div>
                    <label class="form-label" for="confirm_password">Confirm Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px;">
                <i class="fa-solid fa-rocket"></i> Create Account &amp; Start Free
            </button>
        </form>

        <div style="margin-top: 22px; text-align: center; font-size: 13.5px; color: #64748B;">
            Already have an account? <a href="<?= BASE_URL ?>auth/login.php" style="color: #2563EB; font-weight: 600;">Sign in here</a>
        </div>
        
        <div style="margin-top: 14px; text-align: center;">
            <a href="<?= BASE_URL ?>index.php" style="font-size: 12.5px; color: #94A3B8; text-decoration: none;">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Homepage
            </a>
        </div>
    </div>
</div>

</body>
</html>
