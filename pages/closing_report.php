<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Disbursement Report';

$view = $_GET['view'] ?? 'donor';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

$donations_query = "SELECT donor_name, description, address, phone, amount, date FROM donations WHERE 1=1";
$disbursements_query = "SELECT recipient_name, description, address, amount, date FROM disbursements WHERE 1=1";
$donation_params = [];
$disbursement_params = [];
$dt = '';
$rt = '';

if (!empty($start_date)) {
    $donations_query .= " AND date >= ?";
    $disbursements_query .= " AND date >= ?";
    $donation_params[] = $start_date;
    $disbursement_params[] = $start_date;
    $dt .= 's';
    $rt .= 's';
}
if (!empty($end_date)) {
    $donations_query .= " AND date <= ?";
    $disbursements_query .= " AND date <= ?";
    $donation_params[] = $end_date;
    $disbursement_params[] = $end_date;
    $dt .= 's';
    $rt .= 's';
}

$donations_query .= " ORDER BY donor_name ASC, date ASC";
$disbursements_query .= " ORDER BY recipient_name ASC, date ASC";

$stmt = $conn->prepare($donations_query);
if (!empty($donation_params)) $stmt->bind_param($dt, ...$donation_params);
$stmt->execute();
$donations_result = $stmt->get_result();
$donations_rows = [];
while ($row = $donations_result->fetch_assoc()) $donations_rows[] = $row;

$stmt = $conn->prepare($disbursements_query);
if (!empty($disbursement_params)) $stmt->bind_param($rt, ...$disbursement_params);
$stmt->execute();
$disbursements_result = $stmt->get_result();
$disbursements_rows = [];
while ($row = $disbursements_result->fetch_assoc()) $disbursements_rows[] = $row;

$donations_total = 0;
$donations_count = 0;
$donors_summary = [];
foreach ($donations_rows as $r) {
    $donations_total += $r['amount'];
    $donations_count++;
    $name = $r['donor_name'];
    if (!isset($donors_summary[$name])) $donors_summary[$name] = ['total' => 0, 'count' => 0];
    $donors_summary[$name]['total'] += $r['amount'];
    $donors_summary[$name]['count']++;
}

$disbursements_total = 0;
$disbursements_count = 0;
$receivers_summary = [];
foreach ($disbursements_rows as $r) {
    $disbursements_total += $r['amount'];
    $disbursements_count++;
    $name = $r['recipient_name'];
    if (!isset($receivers_summary[$name])) $receivers_summary[$name] = ['total' => 0, 'count' => 0];
    $receivers_summary[$name]['total'] += $r['amount'];
    $receivers_summary[$name]['count']++;
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="btn-group" role="group">
        <input type="radio" class="btn-check" name="viewToggle" id="viewDonor" value="donor" <?php echo $view === 'donor' ? 'checked' : ''; ?>>
        <label class="btn btn-outline-success" for="viewDonor"><i class="fas fa-hand-holding-heart me-1"></i> Donors</label>
        <input type="radio" class="btn-check" name="viewToggle" id="viewReceiver" value="receiver" <?php echo $view === 'receiver' ? 'checked' : ''; ?>>
        <label class="btn btn-outline-danger" for="viewReceiver"><i class="fas fa-donate me-1"></i> Receivers</label>
    </div>
    <button class="btn btn-outline-secondary" onclick="printPage()"><i class="fas fa-print me-2"></i>Print</button>
</div>

<!-- Print Only Header -->
<div class="print-header">
    <div class="print-header-inner">
        <div class="print-logo-area">
            <img src="<?php echo getOrgLogo(); ?>" alt="Logo" class="print-logo">
        </div>
        <div class="print-org-info">
            <h2><?php echo strtoupper(getOrgName()); ?></h2>
            <p><?php echo getOrgAddress(); ?></p>
            <p>Phone: <?php echo getOrgPhone(); ?></p>
        </div>
    </div>
    <div class="print-report-title">
        <h3>DISBURSEMENT REPORT</h3>
        <?php if (!empty($start_date) || !empty($end_date)): ?>
            <p><?php echo !empty($start_date) ? date('d M Y', strtotime($start_date)) : 'Start'; ?> — <?php echo !empty($end_date) ? date('d M Y', strtotime($end_date)) : 'End'; ?></p>
        <?php endif; ?>
        <p class="print-date">Printed on: <?php echo date('d M Y h:i A'); ?></p>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4 no-print">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end" id="filterForm">
            <input type="hidden" name="view" id="viewInput" value="<?php echo htmlspecialchars($view); ?>">
            <div class="col-md-4">
                <label class="form-label small">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="closing_report.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if ($view === 'donor'): ?>

<!-- Summary Cards -->
<div class="row g-3 mb-4 no-print">
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total Donors</div>
            <div class="stat-value text-success"><?php echo count($donors_summary); ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total Donations</div>
            <div class="stat-value text-success"><?php echo formatCurrency($donations_total); ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total Payments</div>
            <div class="stat-value text-primary"><?php echo $donations_count; ?></div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Donor Name</th>
                        <th>Description</th>
                        <th>Address</th>
                        <th>Phone</th>
                        <th>Date</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($donations_rows)): ?>
                        <?php foreach ($donations_rows as $i => $row): ?>
                            <tr>
                                <td data-label="#"><?php echo $i + 1; ?></td>
                                <td data-label="Donor Name" class="fw-bold"><?php echo htmlspecialchars($row['donor_name']); ?></td>
                                <td data-label="Description"><?php echo htmlspecialchars($row['description'] ?? '-'); ?></td>
                                <td data-label="Address"><?php echo htmlspecialchars($row['address'] ?? '-'); ?></td>
                                <td data-label="Phone"><?php echo htmlspecialchars($row['phone'] ?? '-'); ?></td>
                                <td data-label="Date"><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                <td data-label="Amount" class="text-end fw-bold text-success"><?php echo formatCurrency($row['amount']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold">
                            <td data-label="Grand Total" colspan="6" class="text-end">Grand Total</td>
                            <td data-label="Total Amount" class="text-end text-success fs-5"><?php echo formatCurrency($donations_total); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No donors found for the selected period</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>

<!-- Summary Cards -->
<div class="row g-3 mb-4 no-print">
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total Receivers</div>
            <div class="stat-value text-danger"><?php echo count($receivers_summary); ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total Disbursements</div>
            <div class="stat-value text-danger"><?php echo formatCurrency($disbursements_total); ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total Payments</div>
            <div class="stat-value text-primary"><?php echo $disbursements_count; ?></div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Receiver Name</th>
                        <th>Description</th>
                        <th>Address</th>
                        <th>Date</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($disbursements_rows)): ?>
                        <?php foreach ($disbursements_rows as $i => $row): ?>
                            <tr>
                                <td data-label="#"><?php echo $i + 1; ?></td>
                                <td data-label="Receiver Name" class="fw-bold"><?php echo htmlspecialchars($row['recipient_name']); ?></td>
                                <td data-label="Description"><?php echo htmlspecialchars($row['description'] ?? '-'); ?></td>
                                <td data-label="Address"><?php echo htmlspecialchars($row['address'] ?? '-'); ?></td>
                                <td data-label="Date"><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                <td data-label="Amount" class="text-end fw-bold text-danger"><?php echo formatCurrency($row['amount']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold">
                            <td data-label="Grand Total" colspan="5" class="text-end">Grand Total</td>
                            <td data-label="Total Amount" class="text-end text-danger fs-5"><?php echo formatCurrency($disbursements_total); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No receivers found for the selected period</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>

<script>
document.querySelectorAll('input[name="viewToggle"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        document.getElementById('viewInput').value = this.value;
        document.getElementById('filterForm').submit();
    });
});
</script>

<?php include '../includes/footer.php'; ?>
