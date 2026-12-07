<?php
// students.php - CRUD for students (Coordinator only)
include 'functions.php';
require_role(['COORDINATOR']);

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'add' || $action == 'update') {
        $id      = trim($_POST['student_id']);
        $name    = trim($_POST['name']);
        $email   = trim($_POST['email']);
        $credits = $_POST['credits_completed'];
        $cgpa    = $_POST['cgpa'];
        $group   = ($_POST['group_id'] == '') ? null : (int)$_POST['group_id'];

        // Input validation
        if ($id == '' || $name == '') {
            $error = "Student ID and name are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid email.";
        } elseif (!ctype_digit($credits) || $credits > 160) {
            $error = "Credits must be a whole number from 0 to 160.";
        } elseif (!is_numeric($cgpa) || $cgpa < 0 || $cgpa > 4) {
            $error = "CGPA must be between 0 and 4.";
        } elseif ($action == 'add') {
            // CREATE (the trigger checks BR1 and BR2 if a group is chosen)
            $error = run_sql($conn,
                "INSERT INTO student (student_id, name, email, credits_completed, cgpa, group_id) VALUES (?, ?, ?, ?, ?, ?)",
                "sssidi", [$id, $name, $email, $credits, $cgpa, $group]);
            if ($error == "") $message = "Student added.";
        } else {
            // UPDATE (the trigger checks BR1 and BR2 if the group changes)
            $error = run_sql($conn,
                "UPDATE student SET name = ?, email = ?, credits_completed = ?, cgpa = ?, group_id = ? WHERE student_id = ?",
                "ssidis", [$name, $email, $credits, $cgpa, $group, $id]);
            if ($error == "") $message = "Student updated.";
        }
    }

    if ($action == 'delete') {
        // DELETE
        $error = run_sql($conn, "DELETE FROM student WHERE student_id = ?", "s", [$_POST['student_id']]);
        if ($error == "") $message = "Student deleted.";
    }
}

// READ
$students = get_rows($conn,
    "SELECT s.*, g.title FROM student s LEFT JOIN project_group g ON g.group_id = s.group_id ORDER BY s.student_id");
$groups = get_rows($conn, "SELECT group_id, title FROM project_group ORDER BY group_id");

// The student being edited (if the Edit button was clicked)
$edit = null;
if (isset($_GET['edit'])) {
    $rows = get_rows($conn, "SELECT * FROM student WHERE student_id = ?", "s", [$_GET['edit']]);
    $edit = $rows[0] ?? null;
}

$page_title = "Students";
$page_sub = "Add, edit and delete students. A student needs 105 credits to join a group.";
include 'header.php';
?>

<div class="card">
    <h3><?= $edit ? "Edit student" : "Add student" ?></h3>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
        <label>Student ID
            <input name="student_id" required maxlength="20" value="<?= h($edit['student_id'] ?? '') ?>" <?= $edit ? 'readonly' : '' ?>>
        </label>
        <label>Name <input name="name" required maxlength="100" value="<?= h($edit['name'] ?? '') ?>"></label>
        <label>Email <input type="email" name="email" required maxlength="100" value="<?= h($edit['email'] ?? '') ?>"></label>
        <label>Credits <input type="number" name="credits_completed" min="0" max="160" required value="<?= h($edit['credits_completed'] ?? '') ?>"></label>
        <label>CGPA <input type="number" name="cgpa" step="0.01" min="0" max="4" required value="<?= h($edit['cgpa'] ?? '') ?>"></label>
        <label class="wide">Group
            <select name="group_id">
                <option value="">No group</option>
                <?php foreach ($groups as $g) { ?>
                    <option value="<?= $g['group_id'] ?>" <?= ($edit['group_id'] ?? '') == $g['group_id'] ? 'selected' : '' ?>>
                        <?= h($g['group_id'] . ". " . $g['title']) ?>
                    </option>
                <?php } ?>
            </select>
        </label>
        <div class="actions">
            <button type="submit"><?= $edit ? "Update student" : "Add student" ?></button>
            <?php if ($edit) { ?><a class="btn secondary" href="students.php">Cancel</a><?php } ?>
        </div>
    </form>
</div>

<div class="table-wrap">
<table>
    <tr><th>Student ID</th><th>Name</th><th>Email</th><th>Credits</th><th>CGPA</th><th>Group</th><th>Actions</th></tr>
    <?php foreach ($students as $s) { ?>
        <tr>
            <td class="nowrap"><?= h($s['student_id']) ?></td>
            <td><?= h($s['name']) ?></td>
            <td><?= h($s['email']) ?></td>
            <td><?= h($s['credits_completed']) ?>
                <?php if ($s['credits_completed'] < 105) { ?><span class="badge red">not eligible</span><?php } ?></td>
            <td><?= h($s['cgpa']) ?></td>
            <td><?= $s['title'] ? h($s['title']) : "<span class='badge'>No group</span>" ?></td>
            <td class="actions">
                <a class="btn outline small" href="students.php?edit=<?= urlencode($s['student_id']) ?>">Edit</a>
                <form method="post" class="inline" onsubmit="return confirm('Delete this student?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="student_id" value="<?= h($s['student_id']) ?>">
                    <button class="small danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php } ?>
</table>
</div>

<?php include 'footer.php'; ?>
