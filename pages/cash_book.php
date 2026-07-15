<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Received Donation Book';

$filter_month = $_GET['month'] ?? '';
$filter_year = $_GET['year'] ?? '';

$opening = 0;
$stmt = $conn->prepare("SELECT amount, date, notes FROM opening_balances WHERE account_type = 'cash'");
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if ($row) {
    $opening = $row['amount'];
}

$transactions = [];
$running_balance = $opening;

// Add opening balance as first entry
$transactions[] = [
    'date' => $row['date'] ?? date('Y-m-d'),
    'type' => 'Opening Balance',
    'description' => $row['notes'] ?? 'Opening balance',
    'debit' => $opening,
    'credit' => 0,
    'balance' => $running_balance
];

// Cash Donations Received
$q = "SELECT id, description, amount, date FROM donations WHERE method = 'cash'";
$p = [];
$t = '';
if ($filter_month) { $q .= " AND MONTH(date) = ?"; $p[] = $filter_month; $t .= 'i'; }
if ($filter_year) { $q .= " AND YEAR(date) = ?"; $p[] = $filter_year; $t .= 'i'; }
$q .= " ORDER BY date ASC, id ASC";
$stmt = $conn->prepare($q);
if (!empty($p)) $stmt->bind_param($t, ...$p);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $running_balance += $row['amount'];
    $transactions[] = [
        'date' => $row['date'],
        'type' => 'Received Donation',
        'description' => $row['description'] ?: 'Cash donation',
        'debit' => $row['amount'],
        'credit' => 0,
        'balance' => $running_balance
    ];
}

// Cash Disbursements
$q = "SELECT id, description, amount, date FROM disbursements WHERE method = 'cash'";
$p = [];
$t = '';
if ($filter_month) { $q .= " AND MONTH(date) = ?"; $p[] = $filter_month; $t .= 'i'; }
if ($filter_year) { $q .= " AND YEAR(date) = ?"; $p[] = $filter_year; $t .= 'i'; }
$q .= " ORDER BY date ASC, id ASC";
$stmt = $conn->prepare($q);
if (!empty($p)) $stmt->bind_param($t, ...$p);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $running_balance -= $row['amount'];
    $transactions[] = [
        'date' => $row['date'],
        'type' => 'Disbursement',
        'description' => $row['description'] ?: 'Cash disbursement',
        'debit' => 0,
        'credit' => $row['amount'],
        'balance' => $running_balance
    ];
}

// Cash Expenses
$q = "SELECT e.id, e.description, e.amount, e.date, c.name as category FROM expenses e JOIN expense_categories c ON e.category_id = c.id WHERE e.method = 'cash'";
$p = [];
$t = '';
if ($filter_month) { $q .= " AND MONTH(e.date) = ?"; $p[] = $filter_month; $t .= 'i'; }
if ($filter_year) { $q .= " AND YEAR(e.date) = ?"; $p[] = $filter_year; $t .= 'i'; }
$q .= " ORDER BY e.date ASC, e.id ASC";
$stmt = $conn->prepare($q);
if (!empty($p)) $stmt->bind_param($t, ...$p);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $running_balance -= $row['amount'];
    $transactions[] = [
        'date' => $row['date'],
        'type' => 'Expense - ' . $row['category'],
        'description' => $row['description'] ?: $row['category'],
        'debit' => 0,
        'credit' => $row['amount'],
        'balance' => $running_balance
    ];
}

usort($transactions, function($a, $b) {
    return strtotime($a['date']) - strtotime($b['date']);
});

include '../includes/header.php';
?>

<div class="mb-4">
    <a href="../index.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>

<!-- Print Only Header -->
<div class="print-header" id="printHeader">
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
        <h3>RECEIVED DONATION BOOK (CASH)</h3>
        <p class="print-date">Printed on: <?php echo date('d M Y h:i A'); ?></p>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <span class="badge bg-success fs-6">Closing Balance: <?php echo formatCurrency($running_balance); ?></span>
    </div>
    <div class="d-flex gap-2">
        <a href="add_donation.php?from=cash_book" class="btn btn-success"><i class="fas fa-plus me-2"></i>Add Received Donation</a>
        <a href="add_disbursement.php?from=cash_book" class="btn btn-danger"><i class="fas fa-plus me-2"></i>Add Disbursed Donation</a>
        <button class="btn btn-outline-secondary" onclick="printPage()"><i class="fas fa-print me-2"></i>Print</button>
    </div>
</div>

<div class="card shadow-sm mb-4 no-print">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Month</label>
                <select name="month" class="form-select">
                    <option value="">All Months</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo $m; ?>" <?php echo $filter_month == $m ? 'selected' : ''; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Year</label>
                <select name="year" class="form-select">
                    <option value="">All Years</option>
                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo $filter_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i> Apply Filter</button>
                <a href="cash_book.php" class="btn btn-outline-secondary ms-2">Reset</a>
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
                        <th>Date</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th class="text-end">Debit (In)</th>
                        <th class="text-end">Credit (Out)</th>
                        <th class="text-end">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td data-label="Date"><?php echo date('d M Y', strtotime($t['date'])); ?></td>
                            <td data-label="Type"><span class="badge bg-secondary"><?php echo $t['type']; ?></span></td>
                            <td data-label="Description"><?php echo htmlspecialchars($t['description']); ?></td>
                            <td data-label="Debit (In)" class="text-end text-success"><?php echo $t['debit'] > 0 ? formatCurrency($t['debit']) : '-'; ?></td>
                            <td data-label="Credit (Out)" class="text-end text-danger"><?php echo $t['credit'] > 0 ? formatCurrency($t['credit']) : '-'; ?></td>
                            <td data-label="Balance" class="text-end fw-bold"><?php echo formatCurrency($t['balance']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
