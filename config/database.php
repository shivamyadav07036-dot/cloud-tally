<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * PDO Database Connection Handler
 */

require_once __DIR__ . '/config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Check if error is database missing (Unknown database 'cloud_tally')
    if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Database Setup Required | Cloud-Tally</title>
            <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <style>
                body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F7F9F8; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; padding: 20px; }
                .box { background: white; padding: 40px; border-radius: 16px; box-shadow: 0 10px 30px rgba(16, 76, 56, 0.08); max-width: 520px; text-align: center; border: 1px solid #E5ECE8; }
                .icon { width: 70px; height: 70px; background: #E8F5EE; color: #16845B; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; margin: 0 auto 20px; }
                h2 { color: #17231F; margin-bottom: 12px; font-size: 24px; font-weight: 800; }
                p { color: #5A6B64; font-size: 14.5px; line-height: 1.6; margin-bottom: 28px; }
                .btn { display: inline-flex; align-items: center; gap: 8px; background: #16845B; color: white; padding: 13px 26px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 14.5px; transition: background 0.2s; box-shadow: 0 4px 14px rgba(22, 132, 91, 0.25); }
                .btn:hover { background: #104C38; }
            </style>
        </head>
        <body>
            <div class="box">
                <div class="icon"><i class="fa-solid fa-database"></i></div>
                <h2>Database Setup Required</h2>
                <p>The database <strong><?= htmlspecialchars(DB_NAME) ?></strong> has not been created yet. You can initialize it and load realistic demo data with our 1-click installer.</p>
                <a href="<?= BASE_URL ?>database/install.php" class="btn"><i class="fa-solid fa-bolt"></i> Run 1-Click Database Installer</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }

    // Generic fallback error
    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
}
