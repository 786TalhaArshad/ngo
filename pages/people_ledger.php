<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = "Disbursed Donation Register";

$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

$query = "SELECT p.id, p.name, p.father_husband_name, p.cnic, p.phone, p.clinic,
    COUNT(d.id) as total_disbursements,
    COALESCE(SUM(d.amount), 0) as total_amount
    FROM people p
    INNER JOIN disbursements d ON d.recipient_name = p.name
    WHERE 1=1";
$params = [];
$types = '';

if (!empty($start_date)) {
    $query .= " AND d.date >= ?";
    $params[] = $start_date;
    $types .= 's';
}
if (!empty($end_date)) {
    $query .= " AND d.date <= ?";
    $params[] = $end_date;
    $types .= 's';
}

$query .= " GROUP BY p.id, p.name, p.father_husband_name, p.cnic, p.phone, p.clinic
    ORDER BY total_amount DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$people = $stmt->get_result();

$grand_total = 0;
$grand_count = 0;
$rows = [];
while ($row = $people->fetch_assoc()) {
    $rows[] = $row;
    $grand_total += $row['total_amount'];
    $grand_count += $row['total_disbursements'];
}

include '../includes/header.php';
?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i> Filter</button>
                <a href="people_ledger.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total People</div>
            <div class="stat-value text-primary"><?php echo count($rows); ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total Disbursements</div>
            <div class="stat-value text-danger"><?php echo formatCurrency($grand_total); ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat"><div class="card-body text-center">
            <div class="text-muted small">Total Payments</div>
            <div class="stat-value text-warning"><?php echo $grand_count; ?></div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">
            <i class="fas fa-users me-2 text-danger"></i>
            Disbursement Summary
            <?php if (!empty($start_date) || !empty($end_date)): ?>
                <small class="text-muted ms-2">
                    (<?php echo !empty($start_date) ? date('d M Y', strtotime($start_date)) : 'Start'; ?>
                     —
                     <?php echo !empty($end_date) ? date('d M Y', strtotime($end_date)) : 'End'; ?>)
                </small>
            <?php endif; ?>
        </h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Father / Husband</th>
                        <th>CNIC</th>
                        <th>Phone</th>
                        <th>Clinic</th>
                        <th class="text-center">Payments</th>
                        <th class="text-end">Total Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $i => $row): ?>
                            <tr>
                                <td data-label="#"><?php echo $i + 1; ?></td>
                                <td data-label="Name" class="fw-bold"><?php echo htmlspecialchars($row['name']); ?></td>
                                <td data-label="Father / Husband"><?php echo htmlspecialchars($row['father_husband_name'] ?? '-'); ?></td>
                                <td data-label="CNIC"><code><?php echo htmlspecialchars($row['cnic'] ?? '-'); ?></code></td>
                                <td data-label="Phone"><?php echo htmlspecialchars($row['phone'] ?? '-'); ?></td>
                                <td data-label="Clinic"><?php echo htmlspecialchars($row['clinic'] ?? '-'); ?></td>
                                <td data-label="Payments" class="text-center"><span class="badge bg-danger"><?php echo $row['total_disbursements']; ?></span></td>
                                <td data-label="Total Amount" class="text-end fw-bold text-danger"><?php echo formatCurrency($row['total_amount']); ?></td>
                                <td data-label="Action">
                                    <a href="person_ledger.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary" title="View Ledger">
                                        <i class="fas fa-book"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold">
                            <td data-label="Grand Total" colspan="6" class="text-end">Grand Total</td>
                            <td data-label="Total Payments" class="text-center"><span class="badge bg-danger fs-6"><?php echo $grand_count; ?></span></td>
                            <td data-label="Total Amount" class="text-end text-danger fs-5"><?php echo formatCurrency($grand_total); ?></td>
                            <td data-label=""></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No disbursements found for the selected period</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
