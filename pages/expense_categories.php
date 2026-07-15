<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Expense Categories';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_category'])) {
        $name = sanitize($_POST['name']);
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO expense_categories (name) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                $success = 'Category added!';
            } else {
                $error = 'Error adding category';
            }
        }
    }
    if (isset($_POST['delete_category'])) {
        $id = intval($_POST['cat_id']);
        $check = $conn->prepare("SELECT COUNT(*) as cnt FROM expenses WHERE category_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $cnt = $check->get_result()->fetch_assoc()['cnt'];
        if ($cnt > 0) {
            $error = 'Cannot delete category with existing expenses';
        } else {
            $conn->query("DELETE FROM expense_categories WHERE id = $id");
            $success = 'Category deleted!';
        }
    }
}

$categories = $conn->query("SELECT ec.*, (SELECT COUNT(*) FROM expenses WHERE category_id = ec.id) as expense_count FROM expense_categories ec ORDER BY ec.name");
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><h6 class="mb-0"><i class="fas fa-plus me-2"></i>Add Category</h6></div>
            <div class="card-body">
                <form method="POST" class="d-flex gap-2">
                    <input type="text" name="name" class="form-control" placeholder="Category name" required>
                    <input type="hidden" name="add_category" value="1">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Category</th><th>Expenses</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo $cat['expense_count']; ?></span></td>
                                <td>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this category?')">
                                        <input type="hidden" name="cat_id" value="<?php echo $cat['id']; ?>">
                                        <input type="hidden" name="delete_category" value="1">
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <a href="view_expenses.php" class="btn btn-outline-secondary mt-3"><i class="fas fa-arrow-left me-2"></i>Back to Expenses</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
