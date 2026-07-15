<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'Expense Report';

$filter_month = $_GET['month'] ?? '';
$filter_year = $_GET['year'] ?? '';
$filter_category = $_GET['category'] ?? '';

$query = "SELECT e.*, c.name as category_name, u.full_name as entered_by FROM expenses e JOIN expense_categories c ON e.category_id = c.id LEFT JOIN users u ON e.created_by = u.id WHERE 1=1";
$params = [];
$types = '';

if ($filter_month) { $query .= " AND MONTH(e.date) = ?"; $params[] = $filter_month; $types .= "i"; }
if ($filter_year) { $query .= " AND YEAR(e.date) = ?"; $params[] = $filter_year; $types .= "i"; }
if ($filter_category) { $query .= " AND e.category_id = ?"; $params[] = $filter_category; $types .= "i"; }

$query .= " ORDER BY e.date DESC, e.id DESC";
$stmt = $conn->prepare($query);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$expenses = $stmt->get_result();

$total_amount = 0;
$total_cash = 0;
$total_bank = 0;
$rows = [];
while ($row = $expenses->fetch_assoc()) {
    $rows[] = $row;
    $total_amount += $row['amount'];
    if ($row['method'] == 'cash') $total_cash += $row['amount'];
    else $total_bank += $row['amount'];
}

$categories = $conn->query("SELECT * FROM expense_categories ORDER BY name");
$cat_list = [];
while ($c = $categories->fetch_assoc()) $cat_list[] = $c;

// Category-wise summary
$cat_summary = [];
foreach ($rows as $row) {
    $name = $row['category_name'];
    if (!isset($cat_summary[$name])) $cat_summary[$name] = 0;
    $cat_summary[$name] += $row['amount'];
}
uasort($cat_summary, function($a, $b) { return $b - $a; });

include '../includes/header.php';
?>

<div class="mb-4">
    <a href="../index.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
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
        <h3>EXPENSE REPORT</h3>
        <p class="print-date">Printed on: <?php echo date('d M Y h:i A'); ?></p>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <span class="badge bg-danger fs-6">Total Expenses: <?php echo formatCurrency($total_amount); ?></span>
    </div>
    <button class="btn btn-outline-secondary" onclick="printPage()"><i class="fas fa-print me-2"></i>Print</button>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4 no-print">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="text-muted small">Total Expenses</div>
                <div class="fw-bold text-danger fs-5"><?php echo formatCurrency($total_amount); ?></div>
                <div class="text-muted small"><?php echo count($rows); ?> entries</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="text-muted small">Cash Expenses</div>
                <div class="fw-bold text-danger fs-5"><?php echo formatCurrency($total_cash); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <div class="text-muted small">Bank Expenses</div>
                <div class="fw-bold text-danger fs-5"><?php echo formatCurrency($total_bank); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm mb-4 no-print">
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
            <div class="col-md-3">
                <label class="form-label small">Category</label>
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($cat_list as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $filter_category == $cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i> Filter</button>
                <a href="expense_report.php" class="btn btn-outline-secondary ms-2">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <!-- Expense Table -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th class="text-end">Amount</th>
                                <th>Method</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($rows)): ?>
                                <?php $i = 1; foreach ($rows as $row): ?>
                                    <tr>
                                        <td data-label="#"><?php echo $i++; ?></td>
                                        <td data-label="Date"><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                        <td data-label="Category"><span class="badge bg-secondary"><?php echo htmlspecialchars($row['category_name']); ?></span></td>
                                        <td data-label="Description"><?php echo htmlspecialchars($row['description'] ?? '-'); ?></td>
                                        <td data-label="Amount" class="fw-bold text-danger"><?php echo formatCurrency($row['amount']); ?></td>
                                        <td data-label="Method"><span class="badge <?php echo $row['method'] == 'cash' ? 'bg-success' : 'bg-primary'; ?>"><?php echo ucfirst($row['method']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No expenses found</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-active">
                                <td data-label="Total" colspan="4" class="text-end fw-bold">Total:</td>
                                <td data-label="Total Amount" class="fw-bold text-danger"><?php echo formatCurrency($total_amount); ?></td>
                                <td data-label=""></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Summary -->
    <div class="col-lg-4 no-print">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="fas fa-chart-pie me-2 text-warning"></i>Category Summary</h6>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($cat_summary)): ?>
                    <?php foreach ($cat_summary as $cat => $amt): ?>
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <span class="fw-semibold"><?php echo htmlspecialchars($cat); ?></span>
                            <span class="fw-bold text-danger"><?php echo formatCurrency($amt); ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light">
                        <span class="fw-bold">Total</span>
                        <span class="fw-bold text-danger"><?php echo formatCurrency($total_amount); ?></span>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted py-3 mb-0">No data</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
