<?php
// db_conn.php - database connection (same as CSE302 Lab 07)

$host = "localhost";
$user = "root";
$password = "";          // XAMPP default: no password
$dbname = "capstone_db";

// Show MySQL errors as exceptions, so trigger messages can be shown on the page
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $password, $dbname);
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
