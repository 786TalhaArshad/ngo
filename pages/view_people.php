<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
$page_title = 'View Registrations';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_person'])) {
    $id = intval($_POST['person_id']);
    $check = $conn->prepare("SELECT COUNT(*) as cnt FROM disbursements WHERE recipient_name = (SELECT name FROM people WHERE id = ?)");
    $check->bind_param("i", $id);
    $check->execute();
    $cnt = $check->get_result()->fetch_assoc()['cnt'];
    if ($cnt > 0) {
        $error = 'Cannot delete — this person has existing disbursement records.';
    } else {
        $del = $conn->prepare("DELETE FROM people WHERE id = ?");
        $del->bind_param("i", $id);
        $del->execute();
        if ($del->affected_rows > 0) {
            $success = 'Registration deleted!';
        } else {
            $error = 'Person not found.';
        }
    }
}

$search = $_GET['search'] ?? '';

$query = "SELECT p.*, u.full_name as registered_by,
    (SELECT COUNT(*) FROM disbursements WHERE recipient_name = p.name) as total_disbursements,
    (SELECT COALESCE(SUM(amount), 0) FROM disbursements WHERE recipient_name = p.name) as total_amount
    FROM people p LEFT JOIN users u ON p.created_by = u.id WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.cnic LIKE ? OR p.phone LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'sss';
}

$query .= " ORDER BY p.name ASC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$people = $stmt->get_result();

include '../includes/header.php';
?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <span class="badge bg-primary fs-6">Total: <?php echo $people->num_rows; ?> Registrations</span>
    </div>
    <a href="register_person.php" class="btn btn-success">
        <i class="fas fa-user-plus me-2"></i>New Registration
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label small">Search by Name, CNIC, or Phone</label>
                <div class="position-relative">
                    <input type="text" name="search" id="searchInput" class="form-control" placeholder="Type to search..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                    <div id="searchSuggestions" class="list-group position-absolute w-100" style="z-index:1050; display:none; top:100%; max-height:260px; overflow-y:auto;"></div>
                </div>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i> Search</button>
                <a href="view_people.php" class="btn btn-outline-secondary ms-2">Reset</a>
            </div>
        </form>
    </div>
</div>
<script>
(function() {
    const input = document.getElementById('searchInput');
    const dropdown = document.getElementById('searchSuggestions');
    let timer = null;

    input.addEventListener('input', function() {
        clearTimeout(timer);
        const q = this.value.trim();
        if (q.length < 1) { dropdown.style.display = 'none'; return; }
        timer = setTimeout(function() {
            fetch('search_people_ajax.php?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(function(rows) {
                    if (!rows.length) { dropdown.style.display = 'none'; return; }
                    let html = '';
                    rows.forEach(function(r) {
                        const sub = [r.father_husband_name, r.cnic, r.phone].filter(Boolean).join(' · ');
                        html += '<button type="button" class="list-group-item list-group-item-action py-2">'
                            + '<div class="fw-bold">' + r.name.replace(/</g,'&lt;') + '</div>'
                            + (sub ? '<small class="text-muted">' + sub.replace(/</g,'&lt;') + '</small>' : '')
                            + '</button>';
                    });
                    dropdown.innerHTML = html;
                    dropdown.style.display = 'block';
                    dropdown.querySelectorAll('button').forEach(function(btn, i) {
                        btn.addEventListener('click', function() {
                            input.value = rows[i].name;
                            dropdown.style.display = 'none';
                            input.closest('form').submit();
                        });
                    });
                });
        }, 250);
    });

    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });

    input.addEventListener('focus', function() {
        if (dropdown.innerHTML && input.value.trim().length >= 1) dropdown.style.display = 'block';
    });
})();
</script>

<div class="card shadow-sm">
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
                        <th>Address</th>
                        <th>Disbursed</th>
                        <th>Total Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($people->num_rows > 0): ?>
                        <?php $i = 1; while ($row = $people->fetch_assoc()): ?>
                            <tr>
                                <td data-label="#"><?php echo $i++; ?></td>
                                <td data-label="Name" class="fw-bold"><?php echo htmlspecialchars($row['name']); ?></td>
                                <td data-label="Father / Husband"><?php echo htmlspecialchars($row['father_husband_name'] ?? '-'); ?></td>
                                <td data-label="CNIC"><code><?php echo htmlspecialchars($row['cnic'] ?? '-'); ?></code></td>
                                <td data-label="Phone"><?php echo htmlspecialchars($row['phone'] ?? '-'); ?></td>
                                <td data-label="Address"><?php echo htmlspecialchars($row['address'] ?? '-'); ?></td>
                                <td data-label="Disbursed Donations"><span class="badge bg-info"><?php echo $row['total_disbursements']; ?></span></td>
                                <td data-label="Total Amount" class="fw-bold text-danger"><?php echo formatCurrency($row['total_amount']); ?></td>
                                <td data-label="Action">
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a href="person_ledger.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary" title="View Ledger">
                                            <i class="fas fa-book"></i>
                                        </a>
                                        <a href="edit_person.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this registration? This cannot be undone.')">
                                            <input type="hidden" name="person_id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="delete_person" value="1">
                                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No registrations yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>