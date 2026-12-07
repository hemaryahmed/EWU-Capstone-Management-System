<?php
// header.php - sidebar menu (different links for each role) and page title
$current = basename($_SERVER['PHP_SELF']);

function menu_link($file, $text, $current)
{
    $class = ($file == $current) ? "active" : "";
    echo "<a href='$file' class='$class'><span class='dot'></span>$text</a>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= h($page_title) ?> - EWU Capstone Management</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="logo">
            <img src="assets/ewu-logo.png" alt="East West University">
            <div class="app-name">Capstone Management</div>
        </div>
        <nav>
            <?php
            menu_link("index.php", "Dashboard", $current);
            if ($_SESSION['role'] == 'COORDINATOR') {
                menu_link("students.php", "Students", $current);
                menu_link("groups.php", "Groups", $current);
            }
            menu_link("marks.php", "Marks &amp; Results", $current);
            menu_link("reports.php", "Reports", $current);
            ?>
        </nav>
        <div class="user-box">
            <div class="name"><?= h($_SESSION['name']) ?></div>
            <div class="role"><?= $_SESSION['role'] == 'COORDINATOR' ? 'Capstone Coordinator' : 'Supervisor' ?></div>
            <a href="logout.php" class="btn secondary small">Logout</a>
        </div>
    </aside>

    <div class="content">
        <h1 class="page-title"><?= h($page_title) ?></h1>
        <p class="page-sub"><?= h($page_sub ?? '') ?></p>

        <?php if (!empty($message)) { ?><div class="alert success"><?= h($message) ?></div><?php } ?>
        <?php if (!empty($error)) { ?><div class="alert error"><?= h($error) ?></div><?php } ?>
