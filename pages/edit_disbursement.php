<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Edit Disbursed Donation';
$success = '';
$error = '';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: view_disbursements.php');
    exit;
}

$disbursement = null;
$stmt = $conn->prepare("SELECT * FROM disbursements WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$disbursement = $stmt->get_result()->fetch_assoc();

if (!$disbursement) {
    header('Location: view_disbursements.php');
    exit;
}

$all_people = $conn->query("SELECT name FROM people ORDER BY name ASC");
$people_list = [];
while ($r = $all_people->fetch_assoc()) $people_list[] = $r['name'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $recipient_name = sanitize($_POST['recipient_name']);
    $father_husband_name = sanitize($_POST['father_husband_name'] ?? '');
    $cnic = sanitize($_POST['cnic'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $date = sanitize($_POST['date']);

    if (empty($recipient_name) || $amount <= 0 || empty($date) || !in_array($method, ['cash', 'bank'])) {
        $error = 'Please fill all required fields correctly';
    } else {
        $upd = $conn->prepare("UPDATE disbursements SET recipient_name = ?, father_husband_name = ?, cnic = ?, address = ?, description = ?, amount = ?, method = ?, date = ? WHERE id = ?");
        $upd->bind_param("sssssdssi", $recipient_name, $father_husband_name, $cnic, $address, $description, $amount, $method, $date, $id);
        if ($upd->execute()) {
            $success = 'Disbursement updated! Balance adjusted automatically.';
            $disbursement['recipient_name'] = $recipient_name;
            $disbursement['father_husband_name'] = $father_husband_name;
            $disbursement['cnic'] = $cnic;
            $disbursement['address'] = $address;
            $disbursement['description'] = $description;
            $disbursement['amount'] = $amount;
            $disbursement['method'] = $method;
            $disbursement['date'] = $date;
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
                <h5 class="mb-0"><i class="fas fa-edit me-2 text-warning"></i>Edit Disbursed Donation</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6 position-relative">
                            <label class="form-label">Recipient Name <span class="text-danger">*</span></label>
                            <input type="text" name="recipient_name" id="recipient_name" class="form-control" required autocomplete="off" value="<?php echo htmlspecialchars($disbursement['recipient_name']); ?>">
                            <div id="suggestions" class="list-group position-absolute w-100" style="z-index:1000; display:none; max-height:200px; overflow-y:auto;"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Father / Husband Name</label>
                            <input type="text" name="father_husband_name" id="father_husband_name" class="form-control" value="<?php echo htmlspecialchars($disbursement['father_husband_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">CNIC</label>
                            <input type="text" name="cnic" id="cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X" value="<?php echo htmlspecialchars($disbursement['cnic'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($disbursement['date']); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" id="address" class="form-control" rows="2"><?php echo htmlspecialchars($disbursement['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($disbursement['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required value="<?php echo $disbursement['amount']; ?>">
                            <small class="text-muted">Cash: <?php echo formatCurrency(getCashBalance()); ?> | Bank: <?php echo formatCurrency(getBankBalance()); ?></small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select name="method" class="form-select" required>
                                <option value="cash" <?php echo $disbursement['method'] == 'cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="bank" <?php echo $disbursement['method'] == 'bank' ? 'selected' : ''; ?>>Bank</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-warning px-4">
                                    <i class="fas fa-save me-2"></i>Update Disbursement
                                </button>
                                <a href="view_disbursements.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const peopleNames = <?php echo json_encode($people_list); ?>;
const input = document.getElementById('recipient_name');
const suggestionsBox = document.getElementById('suggestions');

input.addEventListener('input', function() {
    const val = this.value.toLowerCase();
    suggestionsBox.innerHTML = '';
    if (val.length < 1) { suggestionsBox.style.display = 'none'; return; }
    const filtered = peopleNames.filter(p => p.toLowerCase().includes(val));
    if (filtered.length === 0) { suggestionsBox.style.display = 'none'; return; }
    filtered.forEach(p => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'list-group-item list-group-item-action';
        item.textContent = p;
        item.addEventListener('click', function() {
            input.value = p;
            suggestionsBox.style.display = 'none';
            loadPersonData(p);
        });
        suggestionsBox.appendChild(item);
    });
    suggestionsBox.style.display = 'block';
});

document.addEventListener('click', function(e) {
    if (!input.contains(e.target) && !suggestionsBox.contains(e.target)) {
        suggestionsBox.style.display = 'none';
    }
});

function loadPersonData(name) {
    fetch('get_person_data.php?name=' + encodeURIComponent(name))
        .then(r => r.json())
        .then(data => {
            if (data.father_husband_name) document.getElementById('father_husband_name').value = data.father_husband_name;
            if (data.cnic) document.getElementById('cnic').value = data.cnic;
            if (data.address) document.getElementById('address').value = data.address;
        });
}
</script>

<?php include '../includes/footer.php'; ?>