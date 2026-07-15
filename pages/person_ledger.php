<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Disbursed Donation Book';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: view_people.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM people WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$person = $stmt->get_result()->fetch_assoc();

if (!$person) {
    header("Location: view_people.php");
    exit();
}

$person_name = $person['name'];

$disbursements = $conn->prepare("SELECT * FROM disbursements WHERE recipient_name = ? ORDER BY date DESC, id DESC");
$disbursements->bind_param("s", $person_name);
$disbursements->execute();
$disb_result = $disbursements->get_result();

$total_amount = 0;
$disb_count = 0;
$last_date = null;
$disb_rows = [];
while ($row = $disb_result->fetch_assoc()) {
    $disb_rows[] = $row;
    $total_amount += $row['amount'];
    $disb_count++;
    if (!$last_date || $row['date'] > $last_date) {
        $last_date = $row['date'];
    }
}

include '../includes/header.php';
?>

<div class="mb-4">
    <a href="view_people.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i>Back to People
    </a>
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
        <h3>DISBURSED DONATION BOOK</h3>
        <p><?php echo htmlspecialchars($person['name']); ?></p>
        <p class="print-date">Printed on: <?php echo date('d M Y h:i A'); ?></p>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <span class="badge bg-danger fs-6">Total: <?php echo formatCurrency($total_amount); ?></span>
    </div>
    <button class="btn btn-outline-secondary" onclick="printPage()"><i class="fas fa-print me-2"></i>Print</button>
</div>

<div class="row g-4 mb-4 no-print">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-user me-2 text-primary"></i>Person Details</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="text-muted small">Name</label>
                        <div class="fw-bold fs-5"><?php echo htmlspecialchars($person['name']); ?></div>
                    </div>
                    <div class="col-6">
                        <label class="text-muted small">Father / Husband Name</label>
                        <div><?php echo htmlspecialchars($person['father_husband_name'] ?? '-'); ?></div>
                    </div>
                    <div class="col-4">
                        <label class="text-muted small">CNIC</label>
                        <div><code><?php echo htmlspecialchars($person['cnic'] ?? '-'); ?></code></div>
                    </div>
                    <div class="col-4">
                        <label class="text-muted small">Phone</label>
                        <div><?php echo htmlspecialchars($person['phone'] ?? '-'); ?></div>
                    </div>
                    <div class="col-12">
                        <label class="text-muted small">Address</label>
                        <div><?php echo htmlspecialchars($person['address'] ?? '-'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card shadow-sm text-center p-3">
                    <div class="text-muted small">Total Disbursements</div>
                    <div class="fs-3 fw-bold text-primary"><?php echo $disb_count; ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm text-center p-3">
                    <div class="text-muted small">Total Amount</div>
                    <div class="fs-3 fw-bold text-danger"><?php echo formatCurrency($total_amount); ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm text-center p-3">
                    <div class="text-muted small">Last Payment</div>
                    <div class="fs-5 fw-bold text-success"><?php echo $last_date ? date('d M Y', strtotime($last_date)) : '-'; ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-history me-2 text-danger"></i>Disbursement History</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th class="text-end">Amount</th>
                        <th>Method</th>
                        <th>Entered By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($disb_rows)): ?>
                        <?php $i = 1; foreach ($disb_rows as $row): ?>
                            <tr>
                                <td data-label="#"><?php echo $i++; ?></td>
                                <td data-label="Date"><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                <td data-label="Description"><?php echo htmlspecialchars($row['description'] ?? '-'); ?></td>
                                <td data-label="Amount" class="text-end fw-bold text-danger"><?php echo formatCurrency($row['amount']); ?></td>
                                <td data-label="Method"><span class="badge <?php echo $row['method'] == 'cash' ? 'badge-cash' : 'badge-bank'; ?>"><?php echo ucfirst($row['method']); ?></span></td>
                                <td data-label="Entered By"><?php echo htmlspecialchars($row['created_by'] ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No disbursements found for this person</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
