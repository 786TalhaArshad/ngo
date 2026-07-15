<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
$page_title = 'Dashboard';
$month = date('m');
$year = date('Y');
$cash_balance = getCashBalance();
$bank_balance = getBankBalance();
$month_donations = getMonthDonations($month, $year);
$month_disbursements = getMonthDisbursements($month, $year);
$month_expenses = getMonthExpenses($month, $year);

$recent_donations = $conn->query("SELECT * FROM donations ORDER BY date DESC, id DESC LIMIT 5");
$recent_disbursements = $conn->query("SELECT * FROM disbursements ORDER BY date DESC, id DESC LIMIT 5");

$chart_labels = [];
$chart_donations = [];
$chart_disbursements = [];
$chart_expenses = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('n', strtotime("-{$i} months"));
    $y = date('Y', strtotime("-{$i} months"));
    $chart_labels[] = date('M Y', strtotime("-{$i} months"));
    $chart_donations[] = floatval(getMonthDonations($m, $y));
    $chart_disbursements[] = floatval(getMonthDisbursements($m, $y));
    $chart_expenses[] = floatval(getMonthExpenses($m, $y));
}

include 'includes/header.php';
?>

<div class="dashboard-welcome animate-in">
    <div class="welcome-content">
        <h4 class="fw-bold text-white mb-1">Welcome, <?php echo htmlspecialchars($current_user_name); ?></h4>
        <p class="mb-0 text-white-50">Here's what's happening with <strong><?php echo getOrgName(); ?></strong> today</p>
    </div>
    <div class="welcome-date">
        <i class="fas fa-calendar-alt me-1"></i><?php echo date('l, d M Y'); ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6 col-6 animate-in" style="animation-delay: 0.1s">
        <div class="dash-card dash-card-green">
            <div class="dash-card-icon"><i class="fas fa-money-bill-wave"></i></div>
            <div class="dash-card-info">
                <span class="dash-card-label">Cash Balance</span>
                <span class="dash-card-value"><?php echo formatCurrency($cash_balance); ?></span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 animate-in" style="animation-delay: 0.2s">
        <div class="dash-card dash-card-blue">
            <div class="dash-card-icon"><i class="fas fa-university"></i></div>
            <div class="dash-card-info">
                <span class="dash-card-label">Bank Balance</span>
                <span class="dash-card-value"><?php echo formatCurrency($bank_balance); ?></span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 animate-in" style="animation-delay: 0.3s">
        <div class="dash-card dash-card-teal">
            <div class="dash-card-icon"><i class="fas fa-hand-holding-heart"></i></div>
            <div class="dash-card-info">
                <span class="dash-card-label">This Month Donations</span>
                <span class="dash-card-value"><?php echo formatCurrency($month_donations); ?></span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 animate-in" style="animation-delay: 0.4s">
        <div class="dash-card dash-card-red">
            <div class="dash-card-icon"><i class="fas fa-donate"></i></div>
            <div class="dash-card-info">
                <span class="dash-card-label">This Month Disbursed</span>
                <span class="dash-card-value"><?php echo formatCurrency($month_disbursements); ?></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6 col-12 animate-in" style="animation-delay: 0.5s">
        <div class="dash-card dash-card-orange">
            <div class="dash-card-icon"><i class="fas fa-receipt"></i></div>
            <div class="dash-card-info">
                <span class="dash-card-label">This Month Expenses</span>
                <span class="dash-card-value"><?php echo formatCurrency($month_expenses); ?></span>
            </div>
        </div>
    </div>
    <div class="col-xl-9 col-md-6 col-12 animate-in" style="animation-delay: 0.6s">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="fas fa-chart-line me-2 text-primary"></i>Last 6 Months Donations/Disbursements</h6>
            </div>
            <div class="card-body">
                <div class="chart-wrap"><canvas id="overviewChart"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6 animate-in" style="animation-delay: 0.7s">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-arrow-circle-down me-2 text-success"></i>Recent Received Donations</h6>
                <a href="pages/view_donations.php" class="btn btn-sm btn-outline-success rounded-pill">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>Date</th><th>Donor</th><th>Amount</th><th>Method</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_donations->num_rows > 0): ?>
                                <?php while ($row = $recent_donations->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Date"><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                        <td data-label="Donor" class="fw-bold"><?php echo htmlspecialchars($row['donor_name']); ?></td>
                                        <td data-label="Amount" class="fw-bold text-success"><?php echo formatCurrency($row['amount']); ?></td>
                                        <td data-label="Method"><span class="badge <?php echo $row['method'] == 'cash' ? 'badge-cash' : 'badge-bank'; ?>"><?php echo ucfirst($row['method']); ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" data-label="" class="text-center text-muted py-4"><i class="fas fa-inbox me-2"></i>No donations yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 animate-in" style="animation-delay: 0.8s">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-arrow-circle-up me-2 text-danger"></i>Recent Disbursed Donations</h6>
                <a href="pages/view_disbursements.php" class="btn btn-sm btn-outline-danger rounded-pill">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>Date</th><th>Recipient</th><th>Amount</th><th>Method</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_disbursements->num_rows > 0): ?>
                                <?php while ($row = $recent_disbursements->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Date"><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                                        <td data-label="Recipient" class="fw-bold"><?php echo htmlspecialchars($row['recipient_name']); ?></td>
                                        <td data-label="Amount" class="fw-bold text-danger"><?php echo formatCurrency($row['amount']); ?></td>
                                        <td data-label="Method"><span class="badge <?php echo $row['method'] == 'cash' ? 'badge-cash' : 'badge-bank'; ?>"><?php echo ucfirst($row['method']); ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" data-label="" class="text-center text-muted py-4"><i class="fas fa-inbox me-2"></i>No disbursements yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="quick-actions-bar animate-in mt-4" style="animation-delay: 0.9s">
    <a href="pages/add_donation.php" class="quick-action-pill pill-green"><i class="fas fa-plus-circle me-1"></i> Add Received Donation</a>
    <a href="pages/add_disbursement.php" class="quick-action-pill pill-red"><i class="fas fa-plus-circle me-1"></i> Add Disbursed Donation</a>
    <a href="pages/add_expense.php" class="quick-action-pill pill-orange"><i class="fas fa-plus-circle me-1"></i> Add Expense</a>
    <a href="pages/register_person.php" class="quick-action-pill pill-blue"><i class="fas fa-user-plus me-1"></i> New Registration</a>
    <a href="pages/people_ledger.php" class="quick-action-pill pill-teal"><i class="fas fa-book me-1"></i> Disbursed Donation Register</a>
    <a href="pages/closing_report.php" class="quick-action-pill pill-purple"><i class="fas fa-chart-bar me-1"></i> Disbursement Report</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('overviewChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [
            {
                label: 'Donations',
                data: <?php echo json_encode($chart_donations); ?>,
                borderColor: '#0D7C3F',
                backgroundColor: 'rgba(13, 124, 63, 0.1)',
                borderWidth: 3,
                pointBackgroundColor: '#0D7C3F',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                fill: true,
                tension: 0.3
            },
            {
                label: 'Disbursements',
                data: <?php echo json_encode($chart_disbursements); ?>,
                borderColor: '#DC3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                borderWidth: 3,
                pointBackgroundColor: '#DC3545',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                fill: true,
                tension: 0.3
            },
            {
                label: 'Expenses',
                data: <?php echo json_encode($chart_expenses); ?>,
                borderColor: '#F5A623',
                backgroundColor: 'rgba(245, 166, 35, 0.1)',
                borderWidth: 3,
                pointBackgroundColor: '#F5A623',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                fill: true,
                tension: 0.3
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
                labels: { usePointStyle: true, pointStyle: 'circle', padding: 20, font: { size: 13, weight: '600' } }
            },
            tooltip: {
                backgroundColor: '#1A1A1A',
                titleFont: { size: 13, weight: '600' },
                bodyFont: { size: 12 },
                padding: 12,
                cornerRadius: 8,
                callbacks: {
                    label: function(c) { return c.dataset.label + ': Rs. ' + c.parsed.y.toLocaleString(); }
                }
            }
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { font: { size: 12, weight: '500' }, color: '#6B7280' }
            },
            y: {
                beginAtZero: true,
                grid: { color: '#F1F5F2' },
                ticks: {
                    font: { size: 12 },
                    color: '#6B7280',
                    callback: function(v) { return 'Rs. ' + (v >= 1000 ? (v/1000).toFixed(0) + 'k' : v); }
                }
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
