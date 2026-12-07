<?php
session_start();
include 'db_conn.php';

$error = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email.";
    } else {
        // Prepared statement: protects against SQL injection like ' OR 1=1--
        $stmt = $conn->prepare("SELECT faculty_id, name, password_hash, role FROM faculty WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        // The password is stored as a hash, so it is checked with password_verify
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['faculty_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid email or password!";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Login - EWU Capstone Management</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-box">
        <img src="assets/ewu-logo.png" alt="East West University" class="logo">
        <h2>Capstone Management System</h2>
        <p class="sub">Department of Computer Science and Engineering</p>

        <?php if ($error != "") { ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php } ?>

        <form method="POST">
            <label>Email</label>
            <input type="email" name="email" required placeholder="name@ewubd.edu"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            <label>Password</label>
            <input type="password" name="password" required placeholder="Password">
            <button type="submit" name="login">Login</button>
        </form>

        <div class="demo">
            <b>Demo users</b> (password <b>pass123</b>)<br>
            Coordinator: mohammad.anisur.islam@ewubd.edu<br>
            Supervisor: antu.chowdhury@ewubd.edu
        </div>
    </div>
</div>
</body>
</html>
