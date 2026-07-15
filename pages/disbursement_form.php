<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Add Disbursement';
$success = '';
$error = '';

$all_donors = $conn->query("SELECT DISTINCT donor_name FROM donations ORDER BY donor_name");
$donor_list = [];
while ($r = $all_donors->fetch_assoc()) $donor_list[] = $r['donor_name'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $recipient_name = sanitize($_POST['recipient_name']);
    $father_husband_name = sanitize($_POST['father_husband_name'] ?? '');
    $cnic = sanitize($_POST['cnic'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $clinic = sanitize($_POST['clinic'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $date = sanitize($_POST['date']);

    if (empty($recipient_name) || $amount <= 0 || empty($date) || !in_array($method, ['cash', 'bank'])) {
        $error = 'Please fill all required fields correctly';
    } else {
        $balance = $method == 'cash' ? getCashBalance() : getBankBalance();
        if ($amount > $balance) {
            $error = 'Insufficient ' . ucfirst($method) . ' balance! Available: ' . formatCurrency($balance);
        } else {
            $stmt = $conn->prepare("INSERT INTO disbursements (recipient_name, father_husband_name, cnic, address, clinic, description, amount, method, date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssdssi", $recipient_name, $father_husband_name, $cnic, $address, $clinic, $description, $amount, $method, $date, $current_user_id);
            if ($stmt->execute()) {
                $success = 'Disbursement recorded successfully! (' . ucfirst($method) . ' balance updated)';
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
                <h5 class="mb-0"><i class="fas fa-donate me-2 text-danger"></i>Disbursement Form</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6 position-relative">
                            <label class="form-label">Recipient Name <span class="text-danger">*</span></label>
                            <input type="text" name="recipient_name" id="recipient_name" class="form-control" required autocomplete="off" placeholder="Type name...">
                            <div id="suggestions" class="list-group position-absolute w-100" style="z-index:1000; display:none; max-height:200px; overflow-y:auto;"></div>
                            <small class="text-muted">Type to search existing people or enter new name</small>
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
                            <label class="form-label">Clinic</label>
                            <input type="text" name="clinic" class="form-control">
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
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-save me-2"></i>Save Disbursement
                                </button>
                                <a href="disbursements.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const people = <?php echo json_encode($donor_list); ?>;
const input = document.getElementById('recipient_name');
const suggestionsBox = document.getElementById('suggestions');

input.addEventListener('input', function() {
    const val = this.value.toLowerCase();
    suggestionsBox.innerHTML = '';
    if (val.length < 1) { suggestionsBox.style.display = 'none'; return; }
    const filtered = people.filter(p => p.toLowerCase().includes(val));
    if (filtered.length === 0) { suggestionsBox.style.display = 'none'; return; }
    filtered.forEach(p => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'list-group-item list-group-item-action';
        item.textContent = p;
        item.addEventListener('click', function() {
            input.value = p;
            suggestionsBox.style.display = 'none';
            loadPersonHistory(p);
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

function loadPersonHistory(name) {
    fetch('get_person_history.php?name=' + encodeURIComponent(name))
        .then(r => r.json())
        .then(data => {
            let html = '';
            if (data.donations && data.donations.length > 0) {
                html += '<div class="card shadow-sm mt-3"><div class="card-header bg-white"><h6 class="mb-0 text-success"><i class="fas fa-arrow-down me-2"></i>Donations Received (' + data.donations.length + ')</h6></div><div class="card-body p-0"><table class="table table-sm table-hover mb-0"><thead><tr><th>Date</th><th>Amount</th><th>Method</th></tr></thead><tbody>';
                data.donations.forEach(d => { html += '<tr><td>' + d.date + '</td><td class="fw-bold text-success">Rs. ' + parseFloat(d.amount).toLocaleString() + '</td><td>' + d.method.toUpperCase() + '</td></tr>'; });
                html += '</tbody></table></div></div>';
            }
            if (data.disbursements && data.disbursements.length > 0) {
                html += '<div class="card shadow-sm mt-3"><div class="card-header bg-white"><h6 class="mb-0 text-danger"><i class="fas fa-arrow-up me-2"></i>Disbursements Given (' + data.disbursements.length + ')</h6></div><div class="card-body p-0"><table class="table table-sm table-hover mb-0"><thead><tr><th>Date</th><th>Description</th><th>Amount</th><th>Method</th></tr></thead><tbody>';
                data.disbursements.forEach(d => { html += '<tr><td>' + d.date + '</td><td>' + (d.description || '-') + '</td><td class="fw-bold text-danger">Rs. ' + parseFloat(d.amount).toLocaleString() + '</td><td>' + d.method.toUpperCase() + '</td></tr>'; });
                html += '</tbody></table></div></div>';
            }
            if (data.total_received !== undefined) {
                html += '<div class="alert alert-info mt-3 mb-0"><strong>Net:</strong> Received: Rs. ' + parseFloat(data.total_received).toLocaleString() + ' | Given: Rs. ' + parseFloat(data.total_given).toLocaleString() + ' | Balance: Rs. ' + parseFloat(data.net).toLocaleString() + '</div>';
            }
            document.getElementById('personHistory').innerHTML = html;
        });
}
</script>

<div class="row justify-content-center mt-4">
    <div class="col-lg-8">
        <div id="personHistory"></div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
