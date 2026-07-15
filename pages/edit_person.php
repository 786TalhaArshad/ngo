<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Edit Registration';
$success = '';
$error = '';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: view_people.php');
    exit;
}

$person = null;
$stmt = $conn->prepare("SELECT * FROM people WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$person = $stmt->get_result()->fetch_assoc();

if (!$person) {
    header('Location: view_people.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $father_husband_name = sanitize($_POST['father_husband_name'] ?? '');
    $cnic = sanitize($_POST['cnic'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');

    if (empty($name)) {
        $error = 'Name is required';
    } else {
        if ($name !== $person['name']) {
            $check = $conn->prepare("SELECT id FROM people WHERE name = ? AND id != ?");
            $check->bind_param("si", $name, $id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'Another person with this name already exists';
            }
        }

        if (empty($error)) {
            $old_name = $person['name'];
            $upd = $conn->prepare("UPDATE people SET name = ?, father_husband_name = ?, cnic = ?, address = ?, phone = ? WHERE id = ?");
            $upd->bind_param("sssssi", $name, $father_husband_name, $cnic, $address, $phone, $id);
            if ($upd->execute()) {
                if ($old_name !== $name) {
                    $conn->query("UPDATE disbursements SET recipient_name = '" . $conn->real_escape_string($name) . "' WHERE recipient_name = '" . $conn->real_escape_string($old_name) . "'");
                }
                $success = 'Registration updated!';
                $person['name'] = $name;
                $person['father_husband_name'] = $father_husband_name;
                $person['cnic'] = $cnic;
                $person['address'] = $address;
                $person['phone'] = $phone;
            } else {
                $error = 'Error updating: ' . $conn->error;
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
                <h5 class="mb-0"><i class="fas fa-user-edit me-2 text-warning"></i>Edit Registration — <?php echo htmlspecialchars($person['name']); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($person['name']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Father / Husband Name</label>
                            <input type="text" name="father_husband_name" class="form-control" value="<?php echo htmlspecialchars($person['father_husband_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">CNIC</label>
                            <input type="text" name="cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X" value="<?php echo htmlspecialchars($person['cnic'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" placeholder="03XXXXXXXXX" value="<?php echo htmlspecialchars($person['phone'] ?? ''); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($person['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-warning px-4">
                                    <i class="fas fa-save me-2"></i>Update
                                </button>
                                <a href="view_people.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>