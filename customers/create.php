<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Add New Customer / Supplier (Party)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $company_name = trim($_POST['company_name'] ?? '');
        $party_type = in_array($_POST['party_type'] ?? '', ['customer', 'supplier', 'both']) ? $_POST['party_type'] : 'customer';
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gstin = strtoupper(trim($_POST['gstin'] ?? ''));
        $pan = strtoupper(trim($_POST['pan'] ?? ''));
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? 'Karnataka');
        $state_code = trim($_POST['state_code'] ?? '29');
        $pincode = trim($_POST['pincode'] ?? '');
        $opening_bal = (float)($_POST['opening_balance'] ?? 0);
        $balance_type = in_array($_POST['balance_type'] ?? '', ['dr', 'cr']) ? $_POST['balance_type'] : 'dr';
        $notes = trim($_POST['notes'] ?? '');

        if (empty($name)) {
            $error = 'Party name is required.';
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Provision a linked Accounting Ledger in Chart of Accounts
                // Group 4 = Sundry Debtors (Asset), Group 8 = Sundry Creditors (Liability)
                $group_id = ($party_type === 'supplier') ? 8 : 4;
                $ledger_name = $company_name ? "{$company_name} ({$name})" : $name;
                $ledger_code = strtoupper(substr($party_type, 0, 3)) . '-' . substr(uniqid(), -4);

                $stmtLed = $pdo->prepare("
                    INSERT INTO ledgers (company_id, group_id, name, code, opening_balance, opening_balance_type, current_balance, is_bank, is_cash, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, NOW())
                ");
                $stmtLed->execute([$company_id, $group_id, $ledger_name, $ledger_code, $opening_bal, $balance_type, $opening_bal]);
                $ledger_id = $pdo->lastInsertId();

                // 2. Insert Party
                $stmt = $pdo->prepare("
                    INSERT INTO parties (company_id, ledger_id, name, company_name, party_type, email, phone, gstin, pan, address, city, state, state_code, pincode, opening_balance, balance_type, status, notes, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
                ");
                $stmt->execute([$company_id, $ledger_id, $name, $company_name, $party_type, $email, $phone, $gstin, $pan, $address, $city, $state, $state_code, $pincode, $opening_bal, $balance_type, $notes]);

                $pdo->commit();
                set_flash('success', 'Party "' . e($name) . '" successfully registered and linked to ledger!');
                header('Location: ' . BASE_URL . 'customers/index.php');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error saving party: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Add New Party';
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
            <div class="page-header">
                <div class="page-title-box">
                    <h1>Add New Customer or Supplier</h1>
                    <p>Register client or vendor profile for <?= e($company['name']) ?></p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>customers/index.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Parties
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="dashboard-card" style="max-width: 900px;">
                <div class="dashboard-card-header">
                    <div class="dashboard-card-title">
                        <i class="fa-solid fa-user-plus"></i> Party Contact &amp; Taxation Profile
                    </div>
                </div>
                <div class="dashboard-card-body">
                    <form method="POST" action="">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Contact Person Name *</label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Rajesh Kannan" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Business / Organization Name</label>
                                <input type="text" name="company_name" class="form-control" placeholder="e.g. GreenLeaf Retail Chains Pvt Ltd" value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Party Classification *</label>
                                <select name="party_type" class="form-select" required>
                                    <option value="customer">Customer (Receivable / Debtor)</option>
                                    <option value="supplier">Supplier / Vendor (Payable / Creditor)</option>
                                    <option value="both">Both (Customer &amp; Vendor)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" placeholder="billing@client.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">GSTIN (GST Identification Number)</label>
                                <input type="text" name="gstin" class="form-control text-uppercase" placeholder="29AADCG3312P1ZV" value="<?= htmlspecialchars($_POST['gstin'] ?? '') ?>">
                                <div class="form-text">Required for B2B GST tax credit and e-invoicing.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">PAN Number</label>
                                <input type="text" name="pan" class="form-control text-uppercase" placeholder="AADCG3312P" value="<?= htmlspecialchars($_POST['pan'] ?? '') ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Street Billing Address</label>
                                <textarea name="address" class="form-control" rows="2" placeholder="Suite, Street, Industrial Area"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" placeholder="Bengaluru" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">State</label>
                                <input type="text" name="state" class="form-control" placeholder="Karnataka" value="<?= htmlspecialchars($_POST['state'] ?? 'Karnataka') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">PIN Code</label>
                                <input type="text" name="pincode" class="form-control" placeholder="560001" value="<?= htmlspecialchars($_POST['pincode'] ?? '') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Opening Balance</label>
                                <input type="number" step="0.01" name="opening_balance" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($_POST['opening_balance'] ?? '0.00') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Balance Nature</label>
                                <select name="balance_type" class="form-select">
                                    <option value="dr">Debit (Dr) - Amount Due from Customer</option>
                                    <option value="cr">Credit (Cr) - Amount Owed to Supplier</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Internal Remarks</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Preferred payment terms, credit limits, or notes..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                            <a href="<?= BASE_URL ?>customers/index.php" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-check"></i> Register Party &amp; Create Ledger
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
