<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Add Disbursed Donation';
$success = '';
$error = '';
$from = $_GET['from'] ?? '';
$prefill_name = $_GET['person'] ?? '';
$saved_donation = null;

$all_people = $conn->query("SELECT name FROM people ORDER BY name ASC");
$people_list = [];
while ($r = $all_people->fetch_assoc()) $people_list[] = $r['name'];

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
                $new_id = $stmt->insert_id;
                $saved_donation = [
                    'id' => $new_id,
                    'recipient_name' => $recipient_name,
                    'father_husband_name' => $father_husband_name,
                    'cnic' => $cnic,
                    'address' => $address,
                    'description' => $description,
                    'amount' => $amount,
                    'method' => $method,
                    'date' => $date,
                ];
                $saved_donation['balance_after'] = $method == 'cash' ? getCashBalance() : getBankBalance();
                $saved_donation['entered_by'] = $current_user_name;
            } else {
                $error = 'Error saving: ' . $conn->error;
            }
        }
    }
}

include '../includes/header.php';

if ($saved_donation):
?>

<style>
    @media print {
        body * { visibility: hidden !important; }
        #invoicePrint, #invoicePrint * { visibility: visible !important; }
        #invoicePrint { position: absolute; left: 0; top: 0; width: 100%; }
        .no-print { display: none !important; }
        @page { size: A4 portrait; margin: 15mm; }
    }
    .invoice-box {
        max-width: 700px;
        margin: 0 auto;
        background: #fff;
        border: 1px solid #333;
        padding: 30px 35px;
        font-family: 'Inter', sans-serif;
        color: #1a1a1a;
        line-height: 1.5;
    }
    .invoice-box .inv-header {
        text-align: center;
        border-bottom: 2px solid #1a1a1a;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }
    .invoice-box .inv-header img {
        width: 60px;
        height: 60px;
        object-fit: contain;
        border-radius: 50%;
        margin-bottom: 8px;
    }
    .invoice-box .inv-header h2 {
        font-size: 18px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin: 0 0 4px 0;
    }
    .invoice-box .inv-header p {
        font-size: 12px;
        margin: 0;
        color: #555;
    }
    .invoice-box .inv-title {
        text-align: center;
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 2px;
        margin: 15px 0;
        padding: 8px;
        border: 1px solid #333;
    }
    .invoice-box .inv-meta {
        display: flex;
        justify-content: space-between;
        margin-bottom: 20px;
        font-size: 13px;
    }
    .invoice-box .inv-meta div span {
        font-weight: 700;
    }
    .invoice-box table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
        font-size: 13px;
    }
    .invoice-box table th {
        background: #f5f5f5;
        border: 1px solid #333;
        padding: 8px 10px;
        text-align: left;
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .invoice-box table td {
        border: 1px solid #333;
        padding: 8px 10px;
    }
    .invoice-box .inv-amount {
        text-align: right;
        font-size: 20px;
        font-weight: 800;
        margin: 15px 0;
        padding: 12px;
        border: 2px solid #333;
    }
    .invoice-box .inv-footer {
        display: flex;
        justify-content: space-between;
        margin-top: 40px;
        font-size: 12px;
        color: #555;
    }
    .inv-footer .inv-sig {
        text-align: center;
        width: 200px;
        border-top: 1px solid #333;
        padding-top: 5px;
        margin-top: 50px;
    }
</style>

<div class="no-print mb-3">
    <a href="add_disbursement.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>New Disbursement</a>
    <button class="btn btn-outline-secondary ms-2" onclick="window.print()"><i class="fas fa-print me-2"></i>Print Invoice</button>
    <a href="view_disbursements.php" class="btn btn-outline-secondary ms-2">View All</a>
</div>

<div id="invoicePrint">
    <div class="invoice-box">
        <div class="inv-header">
            <img src="<?php echo getOrgLogo(); ?>" alt="Logo">
            <h2><?php echo htmlspecialchars(getOrgName()); ?></h2>
            <p><?php echo htmlspecialchars(getOrgAddress()); ?></p>
            <p>Phone: <?php echo htmlspecialchars(getOrgPhone()); ?></p>
        </div>

        <div class="inv-title">Disbursed Donation Receipt</div>

        <div class="inv-meta">
            <div><span>Receipt #:</span> <?php echo str_pad($saved_donation['id'], 5, '0', STR_PAD_LEFT); ?></div>
            <div><span>Date:</span> <?php echo date('d M Y', strtotime($saved_donation['date'])); ?></div>
        </div>

        <table>
            <tr>
                <th style="width:35%">Recipient Name</th>
                <td><?php echo htmlspecialchars($saved_donation['recipient_name']); ?></td>
            </tr>
            <?php if (!empty($saved_donation['father_husband_name'])): ?>
            <tr>
                <th>Father / Husband Name</th>
                <td><?php echo htmlspecialchars($saved_donation['father_husband_name']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($saved_donation['cnic'])): ?>
            <tr>
                <th>CNIC</th>
                <td><?php echo htmlspecialchars($saved_donation['cnic']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($saved_donation['address'])): ?>
            <tr>
                <th>Address</th>
                <td><?php echo htmlspecialchars($saved_donation['address']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($saved_donation['description'])): ?>
            <tr>
                <th>Description</th>
                <td><?php echo htmlspecialchars($saved_donation['description']); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <th>Payment Method</th>
                <td><?php echo strtoupper($saved_donation['method']); ?></td>
            </tr>
        </table>

        <div class="inv-amount">
            Amount: <?php echo formatCurrency($saved_donation['amount']); ?>
        </div>

        <div class="inv-footer">
            <div class="inv-sig">
                <p style="font-size:11px; margin:0;">Authorized Signature</p>
            </div>
            <div class="inv-sig">
                <p style="font-size:11px; margin:0;">Recipient Signature</p>
            </div>
        </div>
    </div>
</div>

<script>
window.onload = function() { window.print(); };
</script>

<?php else: ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-donate me-2 text-danger"></i>Disbursed Donation Form</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6 position-relative">
                            <label class="form-label">Recipient Name <span class="text-danger">*</span></label>
                            <input type="text" name="recipient_name" id="recipient_name" class="form-control" required autocomplete="off" placeholder="Type name..." value="<?php echo htmlspecialchars($prefill_name); ?>">
                            <div id="suggestions" class="list-group position-absolute w-100" style="z-index:1000; display:none; max-height:200px; overflow-y:auto;"></div>
                            <small class="text-muted">Type to search registered people or enter new name</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Father / Husband Name</label>
                            <input type="text" name="father_husband_name" id="father_husband_name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">CNIC</label>
                            <input type="text" name="cnic" id="cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" id="address" class="form-control" rows="2"></textarea>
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
                                <a href="<?php echo $from == 'cash_book' ? 'cash_book.php' : 'view_disbursements.php'; ?>" class="btn btn-outline-secondary">Cancel</a>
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
            loadPersonHistory(name);
        });
}

function loadPersonHistory(name) {
    fetch('get_person_history.php?name=' + encodeURIComponent(name))
        .then(r => r.json())
        .then(data => {
            let html = '';
            if (data.disbursements && data.disbursements.length > 0) {
                html += '<div class="card shadow-sm mt-3"><div class="card-header bg-white"><h6 class="mb-0 text-danger"><i class="fas fa-arrow-up me-2"></i>Past Disbursements (' + data.disbursements.length + ')</h6></div><div class="card-body p-0"><table class="table table-sm table-hover mb-0"><thead><tr><th>Date</th><th>Description</th><th>Amount</th><th>Method</th></tr></thead><tbody>';
                data.disbursements.forEach(d => { html += '<tr><td data-label="Date">' + d.date + '</td><td data-label="Description">' + (d.description || '-') + '</td><td data-label="Amount" class="fw-bold text-danger">Rs. ' + parseFloat(d.amount).toLocaleString() + '</td><td data-label="Method">' + d.method.toUpperCase() + '</td></tr>'; });
                html += '</tbody></table></div></div>';
            }
            if (data.total_given !== undefined) {
                html += '<div class="alert alert-warning mt-3 mb-0"><strong>Total Given:</strong> Rs. ' + parseFloat(data.total_given).toLocaleString() + ' (' + (data.disbursements ? data.disbursements.length : 0) + ' payments)</div>';
            }
            document.getElementById('personHistory').innerHTML = html;
        });
}

<?php if (!empty($prefill_name)): ?>
window.addEventListener('load', function() {
    loadPersonData(<?php echo json_encode($prefill_name); ?>);
});
<?php endif; ?>
</script>

<div class="row justify-content-center mt-4">
    <div class="col-lg-8">
        <div id="personHistory"></div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<?php endif; ?>