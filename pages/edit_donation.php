<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Edit Received Donation';
$success = '';
$error = '';
$from = $_GET['from'] ?? '';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: view_donations.php');
    exit;
}

$donation = null;
$stmt = $conn->prepare("SELECT * FROM donations WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$donation = $stmt->get_result()->fetch_assoc();

if (!$donation) {
    header('Location: view_donations.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $donor_name = sanitize($_POST['donor_name']);
    $father_husband_name = sanitize($_POST['father_husband_name'] ?? '');
    $cnic = sanitize($_POST['cnic'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $date = sanitize($_POST['date']);

    if (empty($donor_name) || $amount <= 0 || empty($date) || !in_array($method, ['cash', 'bank'])) {
        $error = 'Please fill all required fields correctly';
    } else {
        $upd = $conn->prepare("UPDATE donations SET donor_name = ?, father_husband_name = ?, cnic = ?, address = ?, phone = ?, description = ?, amount = ?, method = ?, date = ? WHERE id = ?");
        $upd->bind_param("ssssssdssi", $donor_name, $father_husband_name, $cnic, $address, $phone, $description, $amount, $method, $date, $id);
        if ($upd->execute()) {
            $success = 'Donation updated! Balance adjusted automatically.';
            $donation['donor_name'] = $donor_name;
            $donation['father_husband_name'] = $father_husband_name;
            $donation['cnic'] = $cnic;
            $donation['address'] = $address;
            $donation['phone'] = $phone;
            $donation['description'] = $description;
            $donation['amount'] = $amount;
            $donation['method'] = $method;
            $donation['date'] = $date;
        } else {
            $error = 'Error updating: ' . $conn->error;
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-edit me-2 text-warning"></i>Edit Received Donation</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Donor Name <span class="text-danger">*</span></label>
                            <input type="text" name="donor_name" class="form-control" required value="<?php echo htmlspecialchars($donation['donor_name']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Father / Husband Name</label>
                            <input type="text" name="father_husband_name" class="form-control" value="<?php echo htmlspecialchars($donation['father_husband_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CNIC</label>
                            <input type="text" name="cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X" value="<?php echo htmlspecialchars($donation['cnic'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" placeholder="03XXXXXXXXX" value="<?php echo htmlspecialchars($donation['phone'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($donation['date']); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($donation['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($donation['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required value="<?php echo $donation['amount']; ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select name="method" class="form-select" required>
                                <option value="cash" <?php echo $donation['method'] == 'cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="bank" <?php echo $donation['method'] == 'bank' ? 'selected' : ''; ?>>Bank</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-warning px-4">
                                    <i class="fas fa-save me-2"></i>Update Donation
                                </button>
                                <a href="view_donations.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>