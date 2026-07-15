<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Settings';
$success = '';
$error = '';

$settings = [];
$settings_result = $conn->query("SELECT * FROM settings");
while ($row = $settings_result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$balances = [];
$bal_result = $conn->query("SELECT * FROM opening_balances");
while ($row = $bal_result->fetch_assoc()) {
    $balances[$row['account_type']] = $row;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_settings'])) {
        $org_name = sanitize($_POST['org_name']);
        $org_address = sanitize($_POST['org_address']);
        $org_phone = sanitize($_POST['org_phone']);

        foreach (['org_name' => $org_name, 'org_address' => $org_address, 'org_phone' => $org_phone] as $key => $val) {
            $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->bind_param("sss", $key, $val, $val);
            $stmt->execute();
        }

        if (!empty($_FILES['org_logo']['name'])) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($_FILES['org_logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $filename = 'logo.' . $ext;
                $dest = __DIR__ . '/../assets/images/' . $filename;
                if (move_uploaded_file($_FILES['org_logo']['tmp_name'], $dest)) {
                    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('org_logo', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                    $stmt->bind_param("ss", $filename, $filename);
                    $stmt->execute();
                }
            } else {
                $error = 'Invalid logo format. Use JPG, PNG, or GIF.';
            }
        }

        if (empty($error)) $success = 'Settings updated successfully!';
    }

    if (isset($_POST['save_balances'])) {
        $cash_locked = isset($balances['cash']) && (($balances['cash']['amount'] > 0) || ($balances['cash']['notes'] != 'Opening balance'));
        $bank_locked = isset($balances['bank']) && (($balances['bank']['amount'] > 0) || ($balances['bank']['notes'] != 'Opening balance'));

        if ($cash_locked || $bank_locked) {
            $error = 'Opening balances are locked and cannot be changed after being set.';
        } else {
            $cash_balance = floatval($_POST['cash_balance']);
            $bank_balance = floatval($_POST['bank_balance']);
            $cash_notes = sanitize($_POST['cash_notes'] ?? '');
            $bank_notes = sanitize($_POST['bank_notes'] ?? '');

            $today = date('Y-m-d');
            $stmt = $conn->prepare("INSERT INTO opening_balances (account_type, amount, date, notes) VALUES ('cash', ?, ?, ?) ON DUPLICATE KEY UPDATE amount = ?, date = ?, notes = ?");
            $stmt->bind_param("dssdss", $cash_balance, $today, $cash_notes, $cash_balance, $today, $cash_notes);
            $stmt->execute();

            $stmt = $conn->prepare("INSERT INTO opening_balances (account_type, amount, date, notes) VALUES ('bank', ?, ?, ?) ON DUPLICATE KEY UPDATE amount = ?, date = ?, notes = ?");
            $stmt->bind_param("dssdss", $bank_balance, $today, $bank_notes, $bank_balance, $today, $bank_notes);
            $stmt->execute();

            $success = 'Opening balances saved and locked!';
        }
    }

    if (isset($_POST['change_password'])) {
        $current_pass = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($current_pass !== $user['password']) {
            $error = 'Current password is incorrect';
        } elseif ($new_pass !== $confirm_pass) {
            $error = 'New passwords do not match';
        } else {
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $new_pass, $current_user_id);
            $stmt->execute();
            $success = 'Password changed successfully!';
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Organization Settings -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-building me-2"></i>Organization Settings</h5></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="save_settings" value="1">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Organization Name</label>
                            <input type="text" name="org_name" class="form-control" value="<?php echo htmlspecialchars($settings['org_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="org_phone" class="form-control" value="<?php echo htmlspecialchars($settings['org_phone'] ?? ''); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="org_address" class="form-control" rows="2"><?php echo htmlspecialchars($settings['org_address'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Logo</label>
                            <input type="file" name="org_logo" class="form-control" accept="image/*">
                            <small class="text-muted">Current: <?php echo htmlspecialchars($settings['org_logo'] ?? 'logo.png'); ?></small>
                        </div>
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?php echo getOrgLogo(); ?>" alt="Current Logo" style="width:60px; height:60px; object-fit:contain; border-radius:8px; border:1px solid #ddd; padding:4px;">
                                <span class="text-muted small">Current Logo Preview</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Settings</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Opening Balances -->
        <?php
        $cash_locked = isset($balances['cash']) && (($balances['cash']['amount'] > 0) || ($balances['cash']['notes'] != 'Opening balance'));
        $bank_locked = isset($balances['bank']) && (($balances['bank']['amount'] > 0) || ($balances['bank']['notes'] != 'Opening balance'));
        ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-balance-scale me-2"></i>Opening Balances</h5>
                <?php if ($cash_locked || $bank_locked): ?>
                    <span class="badge bg-success"><i class="fas fa-lock me-1"></i>Locked</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($cash_locked || $bank_locked): ?>
                    <div class="alert alert-warning mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Opening balances can only be set once. After saving, they are permanently locked.</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Cash Opening Balance</label>
                            <div class="form-control bg-light"><?php echo formatCurrency($balances['cash']['amount'] ?? 0); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars($balances['cash']['notes'] ?? ''); ?></small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Bank Opening Balance</label>
                            <div class="form-control bg-light"><?php echo formatCurrency($balances['bank']['amount'] ?? 0); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars($balances['bank']['notes'] ?? ''); ?></small>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="save_balances" value="1">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Cash Opening Balance (Rs.)</label>
                                <input type="number" name="cash_balance" class="form-control" step="0.01" value="<?php echo $balances['cash']['amount'] ?? 0; ?>">
                                <small class="text-muted">Notes: <?php echo htmlspecialchars($balances['cash']['notes'] ?? ''); ?></small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Bank Opening Balance (Rs.)</label>
                                <input type="number" name="bank_balance" class="form-control" step="0.01" value="<?php echo $balances['bank']['amount'] ?? 0; ?>">
                                <small class="text-muted">Notes: <?php echo htmlspecialchars($balances['bank']['notes'] ?? ''); ?></small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Cash Notes</label>
                                <input type="text" name="cash_notes" class="form-control" value="<?php echo htmlspecialchars($balances['cash']['notes'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Bank Notes</label>
                                <input type="text" name="bank_notes" class="form-control" value="<?php echo htmlspecialchars($balances['bank']['notes'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-warning"><i class="fas fa-save me-2"></i>Save & Lock Opening Balances</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-key me-2"></i>Change Password</h5></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" minlength="6" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-secondary"><i class="fas fa-key me-2"></i>Change Password</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
