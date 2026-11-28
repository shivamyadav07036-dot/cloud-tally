<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Multi-Company Management
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$user = current_user();

$error = '';
$success = '';

// Handle Create Company Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_company') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $legal_name = trim($_POST['legal_name'] ?? $name);
        $gstin = trim($_POST['gstin'] ?? '');
        $pan = trim($_POST['pan'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? 'Bengaluru');
        $state = trim($_POST['state'] ?? 'Karnataka');
        $state_code = trim($_POST['state_code'] ?? '29');
        $currency_symbol = trim($_POST['currency_symbol'] ?? '₹');

        if (empty($name)) {
            $error = 'Company name is required.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO companies (user_id, name, legal_name, tagline, email, phone, gstin, pan, address, city, state, state_code, country, currency_symbol, currency_code, financial_year_start, is_default, created_at)
                    VALUES (?, ?, ?, 'Smart Accounting. Simple Business.', ?, ?, ?, ?, ?, ?, ?, ?, 'India', ?, 'INR', '2026-04-01', 0, NOW())
                ");
                $stmt->execute([$user['id'], $name, $legal_name, $email, $phone, $gstin, $pan, $address, $city, $state, $state_code, $currency_symbol]);
                $new_comp_id = $pdo->lastInsertId();

                // Seed basic ledgers for this new company
                $default_ledgers = [
                    [2, 'Bank Account (Primary)', 'LED-BANK-01', 0.00, 'dr', 0.00, 1, 0],
                    [3, 'Cash in Hand', 'LED-CASH-01', 0.00, 'dr', 0.00, 0, 1],
                    [9, 'Output GST', 'LED-GST-OUT', 0.00, 'cr', 0.00, 0, 0],
                    [9, 'Input Tax Credit', 'LED-GST-IN', 0.00, 'dr', 0.00, 0, 0],
                    [11, 'Sales Account', 'LED-SALES', 0.00, 'cr', 0.00, 0, 0],
                    [13, 'Purchase Account', 'LED-PURCHASE', 0.00, 'dr', 0.00, 0, 0],
                    [10, 'Capital Account', 'LED-CAPITAL', 0.00, 'cr', 0.00, 0, 0]
                ];

                $stmtLed = $pdo->prepare("INSERT INTO ledgers (company_id, group_id, name, code, opening_balance, opening_balance_type, current_balance, is_bank, is_cash, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                foreach ($default_ledgers as $l) {
                    $stmtLed->execute([$new_comp_id, $l[0], $l[1], $l[2], $l[3], $l[4], $l[5], $l[6], $l[7]]);
                }

                $pdo->commit();
                set_flash('success', 'Company "' . e($name) . '" successfully created!');
                header('Location: ' . BASE_URL . 'company/index.php');
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error adding company: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all companies
$stmt = $pdo->prepare("SELECT * FROM companies WHERE user_id = ? OR 1=1 ORDER BY is_default DESC, id ASC");
$stmt->execute([$user['id']]);
$companies = $stmt->fetchAll();

$page_title = 'Company Management';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> | <?= APP_NAME ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/responsive.css">
</head>
<body>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="dashboard-main">
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <div class="dashboard-content">
            <?php display_flash(); ?>

            <div class="page-header">
                <div class="page-title-box">
                    <h1>Company Profiles</h1>
                    <p>Manage multiple corporate entities, branches and GST profiles</p>
                </div>
                <div class="page-actions">
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newCompanyModal">
                        <i class="fa-solid fa-plus"></i> Add New Company
                    </button>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Companies Cards Grid -->
            <div class="row g-4">
                <?php foreach ($companies as $comp): 
                    $isActive = ($comp['id'] == ($_SESSION['current_company_id'] ?? 1));
                ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="dashboard-card h-100 <?= $isActive ? 'border-primary' : '' ?>" style="<?= $isActive ? 'border-width: 2px;' : '' ?>">
                            <div class="dashboard-card-header d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="metric-icon-box <?= $isActive ? 'primary' : 'info' ?>" style="width:34px; height:34px; font-size:14px;">
                                        <i class="fa-solid fa-building"></i>
                                    </div>
                                    <strong style="font-size: 15px; color: #0F172A;"><?= e($comp['name']) ?></strong>
                                </div>
                                <?php if ($isActive): ?>
                                    <span class="badge bg-primary" style="font-size: 11px;"><i class="fa-solid fa-circle-check me-1"></i> Active</span>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>company/switch.php?id=<?= $comp['id'] ?>" class="btn btn-outline-primary btn-sm py-1 px-2" style="font-size: 12px;">
                                        Switch Here
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                            <div class="dashboard-card-body" style="font-size: 13.5px; line-height: 1.8;">
                                <div class="d-flex justify-content-between border-bottom pb-1 mb-2">
                                    <span class="text-muted">GSTIN:</span>
                                    <span style="font-family: monospace; font-weight: 700;"><?= e($comp['gstin'] ?: 'Unregistered') ?></span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom pb-1 mb-2">
                                    <span class="text-muted">Location:</span>
                                    <span><?= e($comp['city'] . ', ' . $comp['state']) ?></span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom pb-1 mb-2">
                                    <span class="text-muted">Base Currency:</span>
                                    <span><?= e($comp['currency_symbol'] . ' (' . $comp['currency_code'] . ')') ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Financial Year:</span>
                                    <span>From <?= date('d M Y', strtotime($comp['financial_year_start'])) ?></span>
                                </div>

                                <div class="mt-3 pt-3 border-top d-flex gap-2">
                                    <a href="<?= BASE_URL ?>settings/index.php" class="btn btn-outline btn-sm flex-grow-1" style="font-size: 12.5px;">
                                        <i class="fa-solid fa-gear me-1"></i> Settings
                                    </a>
                                    <?php if (!$isActive): ?>
                                        <a href="<?= BASE_URL ?>company/switch.php?id=<?= $comp['id'] ?>" class="btn btn-primary btn-sm" style="font-size: 12.5px;">
                                            <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> Open
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </div> <!-- Close .dashboard-content -->

        <!-- Modal: Add New Company -->
        <div class="modal fade" id="newCompanyModal" tabindex="-1" aria-labelledby="newCompanyModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content" style="border-radius: 16px;">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title font-weight-bold" id="newCompanyModalLabel"><i class="fa-solid fa-building text-primary me-2"></i> Register New Company</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create_company">

                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Trade / Display Name *</label>
                                    <input type="text" name="name" class="form-control" placeholder="e.g. Kaveri Enterprises" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Legal Registered Name</label>
                                    <input type="text" name="legal_name" class="form-control" placeholder="e.g. Kaveri Enterprises Pvt Ltd">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">GSTIN (GST Number)</label>
                                    <input type="text" name="gstin" class="form-control" placeholder="29ABCDE1234F1Z5">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">PAN Number</label>
                                    <input type="text" name="pan" class="form-control" placeholder="ABCDE1234F">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Official Email</label>
                                    <input type="email" name="email" class="form-control" placeholder="billing@kaveri.in">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210">
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Registered Address</label>
                                    <textarea name="address" class="form-control" rows="2" placeholder="Street, Building, Landmark"></textarea>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-control" value="Bengaluru">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">State</label>
                                    <input type="text" name="state" class="form-control" value="Karnataka">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Currency Symbol</label>
                                    <select name="currency_symbol" class="form-select">
                                        <option value="₹">₹ (INR - Indian Rupee)</option>
                                        <option value="$">$ (USD - US Dollar)</option>
                                        <option value="€">€ (EUR - Euro)</option>
                                        <option value="£">£ (GBP - British Pound)</option>
                                        <option value="AED">AED (UAE Dirham)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer border-top bg-light">
                            <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check me-1"></i> Save &amp; Initialize Company</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
