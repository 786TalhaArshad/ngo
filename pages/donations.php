<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Donations Received';

$filter_month = $_GET['month'] ?? date('m');
$filter_year = $_GET['year'] ?? date('Y');
$search = $_GET['search'] ?? '';

$query = "SELECT d.*, u.full_name as entered_by FROM donations d LEFT JOIN users u ON d.created_by = u.id WHERE 1=1";
$params = [];
$types = '';

if ($filter_month) {
    $query .= " AND MONTH(d.date) = ?";
    $params[] = $filter_month;
    $types .= "i";
}
if ($filter_year) {
    $query .= " AND YEAR(d.date) = ?";
    $params[] = $filter_year;
    $types .= "i";
}
if ($search) {
    $query .= " AND (d.donor_name LIKE ? OR d.cnic LIKE ? OR d.phone LIKE ?)";
    $s = "%$search%";
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
    $types .= "sss";
}

$query .= " ORDER BY d.date DESC, d.id DESC";
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$donations = $stmt->get_result();

$total_amount = 0;
$rows = [];
while ($row = $donations->fetch_assoc()) {
    $rows[] = $row;
    $total_amount += $row['amount'];
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div></div>
    <a href="donation_form.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Donation
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">Month</label>
                <select name="month" class="form-select">
                    <option value="">All Months</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo $m; ?>" <?php echo $filter_month == $m ? 'selected' : ''; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Year</label>
                <select name="year" class="form-select">
                    <option value="">All Years</option>
                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo $filter_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search by name, CNIC, phone..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Donor Name</th>
                        <th>Father/Husband</th>
                        <th>CNIC</th>
                        <th>Phone</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Entered By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $i = 1; foreach ($rows as $row): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['father_husband_name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['cnic'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['phone'] ?? ''); ?></td>
                                <td class="fw-bold text-success"><?php echo formatCurrency($row['amount']); ?></td>
                                <td><span class="badge <?php echo $row['method'] == 'cash' ? 'badge-cash' : 'badge-bank'; ?>"><?php echo ucfirst($row['method']); ?></span></td>
                                <td><?php echo htmlspecialchars($row['entered_by'] ?? ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No donations found</td></tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-active">
                        <td colspan="6" class="text-end fw-bold">Total:</td>
                        <td class="fw-bold text-success"><?php echo formatCurrency($total_amount); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
