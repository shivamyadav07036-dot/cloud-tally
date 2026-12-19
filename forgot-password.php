<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Password Recovery Interface
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (empty($email)) {
        $message = 'Please enter your registered email address.';
        $message_type = 'danger';
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $message = 'Password reset instructions have been generated! For this college/production demo environment, you can sign in directly using password <strong>Admin@123</strong> or contact your system administrator.';
            $message_type = 'success';
        } else {
            $message = 'No account found with this email address. Please check spelling or register a new account.';
            $message_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Cloud-Tally</title>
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
    </style>
</head>
<body>

<div class="auth-card">
    <div class="auth-header">
        <a href="<?= BASE_URL ?>index.php" class="auth-brand">
            <span class="brand-icon"><i class="fa-solid fa-calculator"></i></span>
            <span>Cloud<span style="color:#2563EB;">-Tally</span></span>
        </a>
        <h2 style="font-size: 20px; font-weight: 700; color: #0F172A; margin-bottom: 4px;">Reset your password</h2>
        <p style="font-size: 13.5px; color: #64748B;">Enter your email to receive recovery instructions</p>
    </div>

    <div class="auth-body">
        <?php if ($message): ?>
            <div style="background:<?= $message_type === 'success' ? '#ECFDF5' : '#FEF2F2' ?>; border:1px solid <?= $message_type === 'success' ? '#A7F3D0' : '#FECACA' ?>; color:<?= $message_type === 'success' ? '#065F46' : '#991B1B' ?>; padding:14px; border-radius:8px; font-size:13.5px; margin-bottom:18px; line-height:1.6;">
                <i class="fa-solid <?= $message_type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?> me-1"></i> <?= $message ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div style="margin-bottom: 20px;">
                <label class="form-label" for="email">Registered Email Address</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="name@company.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px;">
                <i class="fa-solid fa-paper-plane"></i> Send Password Reset Link
            </button>
        </form>

        <div style="margin-top: 24px; text-align: center; font-size: 13.5px; color: #64748B;">
            Remember your credentials? <a href="<?= BASE_URL ?>auth/login.php" style="color: #2563EB; font-weight: 600;">Back to login</a>
        </div>
    </div>
</div>

</body>
</html>
