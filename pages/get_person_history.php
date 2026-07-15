<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$name = $_GET['name'] ?? '';
if (empty($name)) { echo json_encode([]); exit; }

$q = "SELECT date, amount, method FROM donations WHERE donor_name = ? ORDER BY date DESC";
$stmt = $conn->prepare($q);
$stmt->bind_param("s", $name);
$stmt->execute();
$donations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$q = "SELECT date, description, amount, method FROM disbursements WHERE recipient_name = ? ORDER BY date DESC";
$stmt = $conn->prepare($q);
$stmt->bind_param("s", $name);
$stmt->execute();
$disbursements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$total_received = 0;
foreach ($donations as $d) $total_received += $d['amount'];

$total_given = 0;
foreach ($disbursements as $d) $total_given += $d['amount'];

echo json_encode([
    'donations' => $donations,
    'disbursements' => $disbursements,
    'total_received' => $total_received,
    'total_given' => $total_given,
    'net' => $total_received - $total_given
]);
