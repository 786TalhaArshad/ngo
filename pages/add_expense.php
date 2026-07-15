<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Add Expense';
$success = '';
$error = '';
$from = $_GET['from'] ?? '';

$categories = $conn->query("SELECT * FROM expense_categories ORDER BY name");
$cat_list = [];
while ($c = $categories->fetch_assoc()) $cat_list[] = $c;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = intval($_POST['category_id']);
    $description = sanitize($_POST['description'] ?? '');
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $date = sanitize($_POST['date']);

    if ($category_id <= 0 || $amount <= 0 || empty($date) || !in_array($method, ['cash', 'bank'])) {
        $error = 'Please fill all required fields correctly';
    } else {
        $balance = $method == 'cash' ? getCashBalance() : getBankBalance();
        if ($amount > $balance) {
            $error = 'Insufficient ' . ucfirst($method) . ' balance! Available: ' . formatCurrency($balance);
        } else {
            $stmt = $conn->prepare("INSERT INTO expenses (category_id, description, amount, method, date, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isdssi", $category_id, $description, $amount, $method, $date, $current_user_id);
            if ($stmt->execute()) {
                $success = 'Expense recorded successfully! (' . ucfirst($method) . ' balance updated)';
            } else {
                $error = 'Error saving: ' . $conn->error;
            }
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
                <h5 class="mb-0"><i class="fas fa-receipt me-2 text-warning"></i>Add Expense</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php foreach ($cat_list as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                            <small class="text-muted">Cash: <?php echo formatCurrency(getCashBalance()); ?> | Bank: <?php echo formatCurrency(getBankBalance()); ?></small>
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
                                <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-2"></i>Save Expense</button>
                                <a href="<?php echo $from == 'cash_book' ? 'cash_book.php' : ($from == 'bank_book' ? 'bank_book.php' : 'view_expenses.php'); ?>" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
