<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Edit Party (Customer / Supplier)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

require_login();
$company = get_active_company($pdo);
$company_id = $company['id'];

$party_id = (int)($_GET['id'] ?? 0);
if ($party_id <= 0) {
    header('Location: ' . BASE_URL . 'customers/index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM parties WHERE id = ? AND company_id = ?");
$stmt->execute([$party_id, $company_id]);
$party = $stmt->fetch();

if (!$party) {
    set_flash('danger', 'Party not found.');
    header('Location: ' . BASE_URL . 'customers/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $company_name = trim($_POST['company_name'] ?? '');
        $party_type = in_array($_POST['party_type'] ?? '', ['customer', 'supplier', 'both']) ? $_POST['party_type'] : $party['party_type'];
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gstin = strtoupper(trim($_POST['gstin'] ?? ''));
        $pan = strtoupper(trim($_POST['pan'] ?? ''));
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? 'Karnataka');
        $pincode = trim($_POST['pincode'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if (empty($name)) {
            $error = 'Party name cannot be empty.';
        } else {
            try {
                $stmtUpd = $pdo->prepare("
                    UPDATE parties
                    SET name = ?, company_name = ?, party_type = ?, email = ?, phone = ?,
                        gstin = ?, pan = ?, address = ?, city = ?, state = ?, pincode = ?, notes = ?
                    WHERE id = ? AND company_id = ?
                ");
                $stmtUpd->execute([$name, $company_name, $party_type, $email, $phone, $gstin, $pan, $address, $city, $state, $pincode, $notes, $party_id, $company_id]);

                // Also update linked ledger name if present
                if ($party['ledger_id']) {
                    $ledger_name = $company_name ? "{$company_name} ({$name})" : $name;
                    $stmtL = $pdo->prepare("UPDATE ledgers SET name = ? WHERE id = ? AND company_id = ?");
                    $stmtL->execute([$ledger_name, $party['ledger_id'], $company_id]);
                }

                set_flash('success', 'Party profile for "' . e($name) . '" updated successfully!');
                header('Location: ' . BASE_URL . 'customers/view.php?id=' . $party_id);
                exit;
            } catch (Exception $e) {
                $error = 'Error updating party: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Edit Party Profile';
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
                    <h1>Edit Party Profile</h1>
                    <p>Update contact, address and tax identification details</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>customers/view.php?id=<?= $party['id'] ?>" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> View Statement
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 rounded-3 shadow-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="dashboard-card" style="max-width: 900px;">
                <div class="dashboard-card-header">
                    <div class="dashboard-card-title">
                        <i class="fa-solid fa-pen-to-square"></i> Update <?= e($party['name']) ?>
                    </div>
                </div>
                <div class="dashboard-card-body">
                    <form method="POST" action="">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Contact Person Name *</label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? $party['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Business / Organization Name</label>
                                <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($_POST['company_name'] ?? $party['company_name']) ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Party Classification *</label>
                                <select name="party_type" class="form-select" required>
                                    <option value="customer" <?= $party['party_type'] === 'customer' ? 'selected' : '' ?>>Customer</option>
                                    <option value="supplier" <?= $party['party_type'] === 'supplier' ? 'selected' : '' ?>>Supplier / Vendor</option>
                                    <option value="both" <?= $party['party_type'] === 'both' ? 'selected' : '' ?>>Both (Cust &amp; Supp)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone'] ?? $party['phone']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? $party['email']) ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">GSTIN</label>
                                <input type="text" name="gstin" class="form-control text-uppercase" value="<?= htmlspecialchars($_POST['gstin'] ?? $party['gstin']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">PAN Number</label>
                                <input type="text" name="pan" class="form-control text-uppercase" value="<?= htmlspecialchars($_POST['pan'] ?? $party['pan']) ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Street Address</label>
                                <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($_POST['address'] ?? $party['address']) ?></textarea>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($_POST['city'] ?? $party['city']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">State</label>
                                <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($_POST['state'] ?? $party['state']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">PIN Code</label>
                                <input type="text" name="pincode" class="form-control" value="<?= htmlspecialchars($_POST['pincode'] ?? $party['pincode']) ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Notes &amp; Internal Remarks</label>
                                <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($_POST['notes'] ?? $party['notes']) ?></textarea>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                            <a href="<?= BASE_URL ?>customers/view.php?id=<?= $party['id'] ?>" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-check"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div> <!-- Close .dashboard-content -->

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>
