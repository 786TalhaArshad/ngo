<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'View Received Donations';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_donation'])) {
    $id = intval($_POST['donation_id']);
    $del = $conn->prepare("DELETE FROM donations WHERE id = ?");
    $del->bind_param("i", $id);
    $del->execute();
    if ($del->affected_rows > 0) {
        $success = 'Donation deleted! Balance updated automatically.';
    } else {
        $error = 'Donation not found.';
    }
}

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

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div></div>
    <a href="add_donation.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Received Donation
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
                        <th>Address</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php $i = 1; foreach ($rows as $row): ?>
                            <tr>
                                <td data-label="#"><?php echo $i++; ?></td>
                                <td data-label="Date"><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                <td data-label="Donor Name" class="fw-bold"><?php echo htmlspecialchars($row['donor_name']); ?></td>
                                <td data-label="Father/Husband"><?php echo htmlspecialchars($row['father_husband_name'] ?? '-'); ?></td>
                                <td data-label="CNIC"><code><?php echo htmlspecialchars($row['cnic'] ?? '-'); ?></code></td>
                                <td data-label="Phone"><?php echo htmlspecialchars($row['phone'] ?? '-'); ?></td>
                                <td data-label="Address"><?php echo htmlspecialchars($row['address'] ?? '-'); ?></td>
                                <td data-label="Description"><?php echo htmlspecialchars($row['description'] ?? '-'); ?></td>
                                <td data-label="Amount" class="fw-bold text-success"><?php echo formatCurrency($row['amount']); ?></td>
                                <td data-label="Method"><span class="badge <?php echo $row['method'] == 'cash' ? 'badge-cash' : 'badge-bank'; ?>"><?php echo ucfirst($row['method']); ?></span></td>
                                <td data-label="Action">
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a href="edit_donation.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this donation? Balance will be adjusted automatically.')">
                                            <input type="hidden" name="donation_id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="delete_donation" value="1">
                                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="11" class="text-center text-muted py-4">No donations found</td></tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-active">
                        <td colspan="8" class="text-end fw-bold">Total:</td>
                        <td class="fw-bold text-success"><?php echo formatCurrency($total_amount); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>