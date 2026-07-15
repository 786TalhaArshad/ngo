<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

$term = '%' . $q . '%';
$stmt = $conn->prepare("SELECT name, father_husband_name, cnic, phone FROM people WHERE name LIKE ? OR cnic LIKE ? OR phone LIKE ? ORDER BY name ASC LIMIT 8");
$stmt->bind_param("sss", $term, $term, $term);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode($rows);
