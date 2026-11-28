<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * One-Click Database Installer & Demo Seeder
 */

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'cloud_tally';
$sql_file = __DIR__ . '/cloud_tally.sql';

$status_message = '';
$status_type = '';
$details = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['auto'])) {
    try {
        // Connect to MySQL server without selecting database
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
        ]);
        $details[] = "Connected to MySQL server on {$host} successfully.";

        // Read SQL script
        if (!file_exists($sql_file)) {
            // Fallback check in parent folder
            if (file_exists(__DIR__ . '/../database.sql')) {
                $sql_file = __DIR__ . '/../database.sql';
            } else {
                throw new Exception("SQL schema file not found.");
            }
        }

        $sql_content = file_get_contents($sql_file);
        
        // Execute multi-query
        $pdo->exec($sql_content);
        $details[] = "Database 'cloud_tally' created.";
        $details[] = "Tables created: users, business_settings, customers, invoices, invoice_items, expenses, transactions.";
        $details[] = "Realistic demo data seeded successfully.";

        $status_message = "Cloud-Tally database installed and seeded successfully!";
        $status_type = "success";
    } catch (Exception $e) {
        $status_message = "Installation failed: " . $e->getMessage();
        $status_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup | Cloud-Tally</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #16845B;
            --primary-dark: #104C38;
            --primary-light: #22A373;
            --bg-light: #F7F9F8;
            --dark: #17231F;
            --border: #E5ECE8;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: var(--bg-light); color: var(--dark); display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 24px; }
        .card { background: #FFFFFF; max-width: 600px; width: 100%; border-radius: 16px; box-shadow: 0 10px 30px rgba(16, 76, 56, 0.08); overflow: hidden; border: 1px solid var(--border); }
        .header { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; padding: 36px 30px; text-align: center; }
        .header .logo-badge { display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 50px; font-size: 13px; font-weight: 600; margin-bottom: 12px; }
        .header h1 { font-size: 26px; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 6px; letter-spacing: -0.5px; }
        .header p { font-size: 14px; opacity: 0.9; }
        .body { padding: 32px; }
        .alert { padding: 16px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; display: flex; align-items: flex-start; gap: 12px; }
        .alert-success { background: #E8F5EE; border: 1px solid #A7E0C5; color: #0C5036; }
        .alert-danger { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; }
        .info-box { background: #F2F7F4; border: 1px solid #D5E5DC; border-radius: 10px; padding: 18px; margin-bottom: 24px; font-size: 13.5px; color: #104C38; line-height: 1.6; }
        .info-box ul { margin-left: 20px; margin-top: 8px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 13px 24px; font-size: 15px; font-weight: 600; border-radius: 10px; cursor: pointer; text-decoration: none; border: none; transition: all 0.2s; }
        .btn-primary { background: var(--primary); color: white; width: 100%; box-shadow: 0 4px 12px rgba(22, 132, 91, 0.25); }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-success { background: #16845B; color: white; }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: #334D41; }
        .btn-outline:hover { background: #F7F9F8; color: var(--dark); }
        .button-group { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 20px; }
        .log-list { background: #17231F; color: #A7E0C5; font-family: monospace; font-size: 12.5px; padding: 14px; border-radius: 8px; margin-bottom: 20px; max-height: 160px; overflow-y: auto; }
        .log-item { margin-bottom: 4px; }
        .credentials { margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border); }
        .cred-card { background: #F7F9F8; border: 1px solid var(--border); border-radius: 10px; padding: 14px 16px; margin-top: 10px; display: flex; justify-content: space-between; align-items: center; font-size: 13.5px; }
    </style>
</head>
<body>

<div class="card">
    <div class="header">
        <div class="logo-badge"><i class="fa-solid fa-cloud"></i> CLOUD-TALLY</div>
        <h1><i class="fa-solid fa-database"></i> Database Setup</h1>
        <p>1-Click MySQL Installer &amp; Demo Data Seeder</p>
    </div>
    <div class="body">
        <?php if ($status_message): ?>
            <div class="alert alert-<?= $status_type ?>">
                <i class="fa-solid <?= $status_type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>" style="font-size: 18px; margin-top: 2px;"></i>
                <div>
                    <strong><?= $status_type === 'success' ? 'Success!' : 'Notice' ?></strong><br>
                    <?= htmlspecialchars($status_message) ?>
                </div>
            </div>

            <?php if (!empty($details)): ?>
                <div class="log-list">
                    <?php foreach ($details as $log): ?>
                        <div class="log-item"><i class="fa-solid fa-check"></i> <?= htmlspecialchars($log) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($status_type === 'success'): ?>
                <div class="credentials">
                    <h4 style="font-size: 15px; font-weight: 700; color: #17231F; margin-bottom: 8px;">Production Demo Accounts Ready:</h4>
                    <div class="cred-card">
                        <div>
                            <strong>Administrator &amp; Owner</strong><br>
                            <span style="color: #5A6B64; font-size: 12.5px;">Email: <strong>demo@cloudtally.com</strong></span>
                        </div>
                        <span style="font-family: monospace; background: #EFF6FF; color: #1E40AF; padding: 4px 10px; border-radius: 6px; font-weight: 600;">Admin@123</span>
                    </div>
                    <div class="cred-card">
                        <div>
                            <strong>Staff Accountant</strong><br>
                            <span style="color: #5A6B64; font-size: 12.5px;">Email: <strong>accountant@cloudtally.com</strong></span>
                        </div>
                        <span style="font-family: monospace; background: #EFF6FF; color: #1E40AF; padding: 4px 10px; border-radius: 6px; font-weight: 600;">Admin@123</span>
                    </div>

                    <div class="button-group">
                        <a href="../auth/login.php" class="btn btn-primary" style="flex: 1;"><i class="fa-solid fa-right-to-bracket"></i> Sign In to Cloud-Tally</a>
                        <a href="../index.php" class="btn btn-outline"><i class="fa-solid fa-house"></i> View Homepage</a>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="info-box">
                <strong><i class="fa-solid fa-circle-info"></i> Ready to initialize Cloud-Tally:</strong>
                <p style="margin-top: 6px;">This installer connects to MySQL server on <code>localhost</code> (user: <code>root</code>, password: blank) and creates:</p>
                <ul>
                    <li>Database <code>cloud_tally</code></li>
                    <li>7 Tables with foreign keys &amp; integrity constraints</li>
                    <li>Demo customer profiles, sample invoices, line items, expenses &amp; transactions</li>
                </ul>
            </div>

            <form method="POST" action="">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-bolt"></i> Run 1-Click Database Installer
                </button>
            </form>

            <div style="text-align: center; margin-top: 16px;">
                <a href="../index.php" style="color: #5A6B64; font-size: 13.5px; text-decoration: none;">
                    <i class="fa-solid fa-arrow-left"></i> Return to Homepage
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
