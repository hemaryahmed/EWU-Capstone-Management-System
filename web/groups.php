<?php
// groups.php - CRUD for capstone groups (Coordinator only)
include 'functions.php';
require_role(['COORDINATOR']);

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'add' || $action == 'update') {
        $title    = trim($_POST['title']);
        $area     = trim($_POST['research_area']);
        $sup      = (int)$_POST['supervisor_id'];
        $semester = trim($_POST['semester']);

        // Input validation
        if ($title == '' || $area == '') {
            $error = "Title and research area are required.";
        } elseif (!preg_match('/^(Spring|Summer|Fall) 20[0-9]{2}$/', $semester)) {
            $error = "Semester must look like 'Spring 2027'.";
        } elseif ($action == 'add') {
            // CREATE: the group starts with phase CSE400A
            $error = run_sql($conn,
                "INSERT INTO project_group (title, research_area, supervisor_id, semester) VALUES (?, ?, ?, ?)",
                "ssis", [$title, $area, $sup, $semester]);
            if ($error == "") {
                $error = run_sql($conn, "INSERT INTO group_phase (group_id, phase_code, semester) VALUES (?, 'CSE400A', ?)",
                                 "is", [$conn->insert_id, $semester]);
                if ($error == "") $message = "Group created and started in CSE400A.";
            }
        } else {
            // UPDATE
            $error = run_sql($conn,
                "UPDATE project_group SET title = ?, research_area = ?, supervisor_id = ?, semester = ? WHERE group_id = ?",
                "ssisi", [$title, $area, $sup, $semester, (int)$_POST['group_id']]);
            if ($error == "") $message = "Group updated.";
        }
    }

    if ($action == 'delete') {
        // DELETE (students of this group get group_id = NULL because of ON DELETE SET NULL)
        $error = run_sql($conn, "DELETE FROM project_group WHERE group_id = ?", "i", [(int)$_POST['group_id']]);
        if ($error == "") $message = "Group deleted.";
    }
}

// READ
$groups = get_rows($conn,
    "SELECT g.*, f.name AS supervisor,
            (SELECT COUNT(*) FROM student s WHERE s.group_id = g.group_id) AS members
     FROM project_group g JOIN faculty f ON f.faculty_id = g.supervisor_id
     ORDER BY g.group_id");
$faculty = get_rows($conn, "SELECT faculty_id, name FROM faculty ORDER BY name");

$edit = null;
if (isset($_GET['edit'])) {
    $rows = get_rows($conn, "SELECT * FROM project_group WHERE group_id = ?", "i", [(int)$_GET['edit']]);
    $edit = $rows[0] ?? null;
}

$page_title = "Capstone Groups";
$page_sub = "Create, edit and delete groups. Every group has one supervisor and up to 4 students.";
include 'header.php';
?>

<div class="card">
    <h3><?= $edit ? "Edit group" : "Create group" ?></h3>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
        <input type="hidden" name="group_id" value="<?= h($edit['group_id'] ?? '') ?>">
        <label class="wide">Title <input name="title" required maxlength="150" value="<?= h($edit['title'] ?? '') ?>"></label>
        <label>Research area <input name="research_area" required maxlength="80" value="<?= h($edit['research_area'] ?? '') ?>"></label>
        <label>Supervisor
            <select name="supervisor_id">
                <?php foreach ($faculty as $f) { ?>
                    <option value="<?= $f['faculty_id'] ?>" <?= ($edit['supervisor_id'] ?? '') == $f['faculty_id'] ? 'selected' : '' ?>>
                        <?= h($f['name']) ?>
                    </option>
                <?php } ?>
            </select>
        </label>
        <label>Semester <input name="semester" required placeholder="Spring 2027" value="<?= h($edit['semester'] ?? '') ?>"></label>
        <div class="actions">
            <button type="submit"><?= $edit ? "Update group" : "Create group" ?></button>
            <?php if ($edit) { ?><a class="btn secondary" href="groups.php">Cancel</a><?php } ?>
        </div>
    </form>
</div>

<div class="table-wrap">
<table>
    <tr><th>ID</th><th>Title</th><th>Area</th><th>Supervisor</th><th>Semester</th><th>Members</th><th>Actions</th></tr>
    <?php foreach ($groups as $g) { ?>
        <tr>
            <td><?= $g['group_id'] ?></td>
            <td><b><?= h($g['title']) ?></b></td>
            <td><?= h($g['research_area']) ?></td>
            <td><?= h($g['supervisor']) ?></td>
            <td><?= h($g['semester']) ?></td>
            <td><span class="bar"><span style="width: <?= $g['members'] * 25 ?>%"></span></span><?= $g['members'] ?>/4</td>
            <td class="actions">
                <a class="btn outline small" href="groups.php?edit=<?= $g['group_id'] ?>">Edit</a>
                <form method="post" class="inline" onsubmit="return confirm('Delete this group?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="group_id" value="<?= $g['group_id'] ?>">
                    <button class="small danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php } ?>
</table>
</div>

<?php include 'footer.php'; ?>
