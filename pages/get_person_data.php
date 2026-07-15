<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$name = $_GET['name'] ?? '';
if (empty($name)) { echo json_encode([]); exit; }

$stmt = $conn->prepare("SELECT name, father_husband_name, cnic, address, phone, clinic FROM people WHERE name = ?");
$stmt->bind_param("s", $name);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

echo json_encode($row ?: []);
