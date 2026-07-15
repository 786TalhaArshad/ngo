<?php
require_once __DIR__ . '/../config/database.php';

function getSetting($key) {
    global $conn;
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['setting_value'];
    }
    return '';
}

function getOrgName() {
    return getSetting('org_name') ?: 'Mian Asad Bashir Foundation';
}

function getOrgAddress() {
    return getSetting('org_address') ?: '';
}

function getOrgPhone() {
    return getSetting('org_phone') ?: '';
}

function getOrgLogo() {
    $logo = getSetting('org_logo');
    $prefix = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
    if ($logo && file_exists(__DIR__ . '/../assets/images/' . $logo)) {
        return $prefix . 'assets/images/' . $logo;
    }
    if (file_exists(__DIR__ . '/../assets/images/logo.png')) {
        return $prefix . 'assets/images/logo.png';
    }
    return $prefix . 'assets/images/logo.svg';
}

function getCashBalance() {
    global $conn;
    $opening = 0;
    $stmt = $conn->prepare("SELECT amount FROM opening_balances WHERE account_type = 'cash'");
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $opening = $row['amount'];
    }
    $received = 0;
    $stmt = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM donations WHERE method = 'cash'");
    if ($row = $stmt->fetch_assoc()) $received = $row['total'];
    $spent = 0;
    $stmt = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements WHERE method = 'cash'");
    if ($row = $stmt->fetch_assoc()) $spent = $row['total'];
    $expenses = 0;
    $stmt = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE method = 'cash'");
    if ($row = $stmt->fetch_assoc()) $expenses = $row['total'];
    return $opening + $received - $spent - $expenses;
}

function getBankBalance() {
    global $conn;
    $opening = 0;
    $stmt = $conn->prepare("SELECT amount FROM opening_balances WHERE account_type = 'bank'");
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $opening = $row['amount'];
    }
    $received = 0;
    $stmt = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM donations WHERE method = 'bank'");
    if ($row = $stmt->fetch_assoc()) $received = $row['total'];
    $spent = 0;
    $stmt = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements WHERE method = 'bank'");
    if ($row = $stmt->fetch_assoc()) $spent = $row['total'];
    $expenses = 0;
    $stmt = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE method = 'bank'");
    if ($row = $stmt->fetch_assoc()) $expenses = $row['total'];
    return $opening + $received - $spent - $expenses;
}

function getMonthDonations($month = null, $year = null) {
    global $conn;
    if (!$month) $month = date('m');
    if (!$year) $year = date('Y');
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM donations WHERE MONTH(date) = ? AND YEAR(date) = ?");
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['total'];
}

function getMonthDisbursements($month = null, $year = null) {
    global $conn;
    if (!$month) $month = date('m');
    if (!$year) $year = date('Y');
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements WHERE MONTH(date) = ? AND YEAR(date) = ?");
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['total'];
}

function getMonthExpenses($month = null, $year = null) {
    global $conn;
    if (!$month) $month = date('m');
    if (!$year) $year = date('Y');
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE MONTH(date) = ? AND YEAR(date) = ?");
    $stmt->bind_param("ii", $month, $year);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['total'];
}

function getAllDonors() {
    global $conn;
    $result = $conn->query("SELECT DISTINCT donor_name FROM donations ORDER BY donor_name");
    $donors = [];
    while ($row = $result->fetch_assoc()) {
        $donors[] = $row['donor_name'];
    }
    return $donors;
}

function getAllRecipients() {
    global $conn;
    $result = $conn->query("SELECT DISTINCT recipient_name FROM disbursements ORDER BY recipient_name");
    $recipients = [];
    while ($row = $result->fetch_assoc()) {
        $recipients[] = $row['recipient_name'];
    }
    return $recipients;
}

function formatCurrency($amount) {
    return 'Rs. ' . number_format($amount, 2);
}

function sanitize($data) {
    global $conn;
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}
?>
