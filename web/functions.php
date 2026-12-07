<?php
// functions.php - login/role check and prepared statement helpers

session_start();
include 'db_conn.php';

// Role-based access: stop the page if the user is not logged in or has the wrong role
function require_role($roles)
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
    if (!in_array($_SESSION['role'], $roles)) {
        die("Access denied for your role. <a href='index.php'>Back</a>");
    }
}

// Safe output: stops HTML/JavaScript inside data from running (XSS)
function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// SELECT with a prepared statement. Returns all rows.
// $types: i = integer, d = decimal, s = string
function get_rows($conn, $sql, $types = "", $params = [])
{
    $stmt = $conn->prepare($sql);
    if ($types != "") {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

// INSERT / UPDATE / DELETE / CALL with a prepared statement.
// Returns "" on success, or the error message (for example a trigger message).
function run_sql($conn, $sql, $types = "", $params = [])
{
    try {
        $stmt = $conn->prepare($sql);
        if ($types != "") {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $stmt->close();
        return "";
    } catch (mysqli_sql_exception $e) {
        return $e->getMessage();
    }
}
?>
