<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Add Received Donation';
$success = '';
$error = '';
$from = $_GET['from'] ?? '';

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
        $stmt = $conn->prepare("INSERT INTO donations (donor_name, father_husband_name, cnic, address, phone, description, amount, method, date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssdssi", $donor_name, $father_husband_name, $cnic, $address, $phone, $description, $amount, $method, $date, $current_user_id);
        if ($stmt->execute()) {
            $success = 'Donation recorded successfully! (' . ucfirst($method) . ' balance updated)';
        } else {
            $error = 'Error saving donation: ' . $conn->error;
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
                <h5 class="mb-0"><i class="fas fa-hand-holding-heart me-2 text-info"></i>Received Donation Form</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Donor Name <span class="text-danger">*</span></label>
                            <input type="text" name="donor_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Father / Husband Name</label>
                            <input type="text" name="father_husband_name" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CNIC</label>
                            <input type="text" name="cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" placeholder="03XXXXXXXXX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select name="method" class="form-select" required>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-save me-2"></i>Save Donation
                                </button>
                                <a href="<?php echo $from == 'cash_book' ? 'cash_book.php' : 'view_donations.php'; ?>" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
