<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ngo_foundation');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function initDatabase() {
    global $conn;
    $check = $conn->query("SHOW TABLES LIKE 'users'");
    if ($check->num_rows == 0) {
        $sql = file_get_contents(__DIR__ . '/../database/ngo_foundation.sql');
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $stmt) {
            if (!empty($stmt) && $stmt !== '--') {
                $conn->query($stmt);
            }
        }
        return true;
    }
    return false;
}

function migrateDatabase() {
    global $conn;
    $check = $conn->query("SHOW TABLES LIKE 'people'");
    if ($check->num_rows == 0) {
        $conn->query("CREATE TABLE `people` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(150) NOT NULL,
            `father_husband_name` varchar(150) DEFAULT NULL,
            `cnic` varchar(20) DEFAULT NULL,
            `address` text,
            `phone` varchar(20) DEFAULT NULL,
            `clinic` varchar(150) DEFAULT NULL,
            `created_by` int(11) DEFAULT NULL,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `created_by` (`created_by`),
            CONSTRAINT `people_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $conn->query("INSERT INTO people (name, father_husband_name, cnic, address, clinic, created_by)
            SELECT DISTINCT recipient_name, father_husband_name, cnic, address, clinic, created_by
            FROM disbursements d
            WHERE recipient_name NOT IN (SELECT name FROM people)
            GROUP BY recipient_name");
    }
}

initDatabase();
migrateDatabase();
?>
