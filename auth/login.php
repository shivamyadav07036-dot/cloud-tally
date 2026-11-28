<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * User Authentication - Sign In
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'dashboard/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Invalid security session token. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both your registered email and password.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'active') {
                    $error = 'Your account has been deactivated. Please contact administrator.';
                } else {
                    // Set user session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];

                    // Fetch active company
                    $stmtComp = $pdo->prepare("SELECT * FROM companies WHERE user_id = ? ORDER BY is_default DESC, id ASC LIMIT 1");
                    $stmtComp->execute([$user['id']]);
                    $comp = $stmtComp->fetch();

                    if (!$comp) {
                        // Check any demo company
                        $stmtComp = $pdo->query("SELECT * FROM companies ORDER BY id ASC LIMIT 1");
                        $comp = $stmtComp->fetch();
                    }

                    if ($comp) {
                        $_SESSION['current_company_id'] = $comp['id'];
                        $_SESSION['current_company_name'] = $comp['name'];
                        $_SESSION['currency_symbol'] = $comp['currency_symbol'] ?? '₹';
                    }

                    set_flash('success', 'Welcome back, ' . e($user['full_name']) . '! You are now signed in.');
                    header('Location: ' . BASE_URL . 'dashboard/index.php');
                    exit;
                }
            } else {
                $error = 'Invalid email address or password. Please verify and try again.';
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
    <title>Sign In | Cloud-Tally</title>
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
            padding: 24px;
        }
        .auth-card {
            background: #FFFFFF;
            max-width: 460px;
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
        .demo-box {
            background: #EFF6FF;
            border: 1px solid #DBEAFE;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 20px;
            font-size: 12.5px;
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
        <h2 style="font-size: 20px; font-weight: 700; color: #0F172A; margin-bottom: 4px;">Sign in to your account</h2>
        <p style="font-size: 13.5px; color: #64748B;">Access your cloud accounting dashboard</p>
    </div>

    <div class="auth-body">
        <?php if ($error): ?>
            <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 14px; border-radius:8px; font-size:13.5px; margin-bottom:18px;">
                <i class="fa-solid fa-circle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php display_flash(); ?>

        <!-- Quick Demo Fill Box -->
        <div class="demo-box">
            <div style="font-weight: 700; color: #1E40AF; margin-bottom: 6px;">
                <i class="fa-solid fa-bolt"></i> One-Click Demo Credentials:
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" style="flex:1; font-size:12px; background:white;" onclick="fillDemo('demo@cloudtally.com', 'Admin@123')">
                    <i class="fa-solid fa-user-tie"></i> Admin Demo
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" style="flex:1; font-size:12px; background:white;" onclick="fillDemo('accountant@cloudtally.com', 'Admin@123')">
                    <i class="fa-solid fa-user-pen"></i> Accountant
                </button>
            </div>
        </div>

        <form method="POST" action="">
            <?= csrf_field() ?>

            <div style="margin-bottom: 16px;">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="name@company.com" required autofocus value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div style="margin-bottom: 18px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0" for="password">Password</label>
                    <a href="<?= BASE_URL ?>auth/forgot-password.php" style="font-size: 12.5px; color: #2563EB;">Forgot password?</a>
                </div>
                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px;">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In to Dashboard
            </button>
        </form>

        <div style="margin-top: 24px; text-align: center; font-size: 13.5px; color: #64748B;">
            Don't have an account? <a href="<?= BASE_URL ?>auth/register.php" style="color: #2563EB; font-weight: 600;">Create free account</a>
        </div>
        
        <div style="margin-top: 14px; text-align: center;">
            <a href="<?= BASE_URL ?>index.php" style="font-size: 12.5px; color: #94A3B8; text-decoration: none;">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Homepage
            </a>
        </div>
    </div>
</div>

<script>
function fillDemo(email, pass) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
}
</script>

</body>
</html>
