<?php
// marks.php
// Supervisor: gives the supervisor mark (60%) to own groups, and the board mark (40%) to other groups
// Coordinator: calculates the result (stored procedure) and starts the next phase
include 'functions.php';
require_role(['COORDINATOR', 'SUPERVISOR']);

$message = "";
$error = "";
$uid = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $gid = (int)$_POST['group_id'];
    $phase = $_POST['phase_code'];

    if ($action == 'give_mark' && $role == 'SUPERVISOR') {
        $marks = $_POST['marks'];
        if (!is_numeric($marks) || $marks < 0 || $marks > 100) {
            $error = "Marks must be a number from 0 to 100.";
        } else {
            // Own group = supervisor mark, other group = board mark
            $own = get_rows($conn, "SELECT group_id FROM project_group WHERE group_id = ? AND supervisor_id = ?", "ii", [$gid, $uid]);
            $type = count($own) > 0 ? 'SUPERVISOR' : 'BOARD';
            $error = run_sql($conn,
                "INSERT INTO evaluation (faculty_id, group_id, phase_code, evaluator_type, marks) VALUES (?, ?, ?, ?, ?)",
                "iissd", [$uid, $gid, $phase, $type, $marks]);
            if ($error == "") $message = "Mark saved as " . $type . " mark.";
        }
    }

    if ($action == 'calculate' && $role == 'COORDINATOR') {
        // Calls the stored procedure (60% supervisor + 40% board average)
        $error = run_sql($conn, "CALL sp_calculate_result(?, ?)", "is", [$gid, $phase]);
        if ($error == "") $message = "Result calculated.";
    }

    if ($action == 'next_phase' && $role == 'COORDINATOR') {
        $next = ($phase == 'CSE400A') ? 'CSE400B' : 'CSE400C';
        $semester = trim($_POST['semester']);
        if (!preg_match('/^(Spring|Summer|Fall) 20[0-9]{2}$/', $semester)) {
            $error = "Semester must look like 'Spring 2027'.";
        } else {
            // The trigger trg_phase_order checks that the previous phase is completed (BR6)
            $error = run_sql($conn, "INSERT INTO group_phase (group_id, phase_code, semester) VALUES (?, ?, ?)",
                             "iss", [$gid, $next, $semester]);
            if ($error == "") $message = "Group started " . $next . ".";
        }
    }
}

// All group phases with the marks given so far
$rows = get_rows($conn,
    "SELECT gp.*, g.title, g.supervisor_id,
            (SELECT COUNT(*) FROM evaluation e WHERE e.group_id = gp.group_id AND e.phase_code = gp.phase_code) AS marks_given,
            (SELECT marks FROM evaluation e WHERE e.group_id = gp.group_id AND e.phase_code = gp.phase_code AND e.faculty_id = ?) AS my_mark,
            (SELECT COUNT(*) FROM group_phase n JOIN phase p ON p.phase_code = n.phase_code
             WHERE n.group_id = gp.group_id AND p.prerequisite_phase = gp.phase_code) AS has_next
     FROM group_phase gp JOIN project_group g ON g.group_id = gp.group_id
     ORDER BY gp.status DESC, gp.group_id, gp.phase_code", "i", [$uid]);

$page_title = "Marks & Results";
$page_sub = "Final mark = 60% supervisor mark + 40% average board mark (CSE400A: supervisor mark only). "
          . "CSE400A and CSE400B get grade X; the letter grade is given after CSE400C.";
include 'header.php';
?>
<div class="table-wrap">

<table>
    <tr><th>Group</th><th>Phase</th><th>Semester</th><th>Marks given</th><th>Final mark</th><th>Grade</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($rows as $r) { ?>
        <tr>
            <td><b><?= h($r['title']) ?></b></td>
            <td><span class="badge navy"><?= h($r['phase_code']) ?></span></td>
            <td style="white-space:nowrap"><?= h($r['semester']) ?></td>
            <td><?= $r['marks_given'] ?></td>
            <td><?= h($r['final_mark'] ?? '-') ?></td>
            <td><?php if ($r['grade'] && $r['grade'] != 'X') { ?><span class="badge green"><?= h($r['grade']) ?></span><?php } else { echo h($r['grade'] ?? '-'); } ?></td>
            <td><span class="badge <?= $r['status'] == 'COMPLETED' ? 'green' : 'amber' ?>"><?= h($r['status']) ?></span></td>
            <td>
                <?php if ($role == 'SUPERVISOR' && $r['status'] == 'ONGOING') { ?>
                    <?php if ($r['my_mark'] !== null) { ?>
                        <span class="badge navy">My mark: <?= h($r['my_mark']) ?></span>
                    <?php } elseif ($r['phase_code'] == 'CSE400A' && $r['supervisor_id'] != $uid) { ?>
                        <span class="muted">supervisor only</span>
                    <?php } else { ?>
                        <form method="post" class="inline">
                            <input type="hidden" name="action" value="give_mark">
                            <input type="hidden" name="group_id" value="<?= $r['group_id'] ?>">
                            <input type="hidden" name="phase_code" value="<?= h($r['phase_code']) ?>">
                            <input type="number" name="marks" min="0" max="100" step="0.5" required style="width:70px">
                            <button class="small"><?= $r['supervisor_id'] == $uid ? 'Supervisor mark' : 'Board mark' ?></button>
                        </form>
                    <?php } ?>
                <?php } ?>

                <?php if ($role == 'COORDINATOR' && $r['status'] == 'ONGOING') { ?>
                    <form method="post" class="inline">
                        <input type="hidden" name="action" value="calculate">
                        <input type="hidden" name="group_id" value="<?= $r['group_id'] ?>">
                        <input type="hidden" name="phase_code" value="<?= h($r['phase_code']) ?>">
                        <button class="small">Calculate result</button>
                    </form>
                <?php } ?>

                <?php if ($role == 'COORDINATOR' && $r['status'] == 'COMPLETED' && $r['phase_code'] != 'CSE400C' && $r['has_next'] == 0) { ?>
                    <form method="post" class="inline">
                        <input type="hidden" name="action" value="next_phase">
                        <input type="hidden" name="group_id" value="<?= $r['group_id'] ?>">
                        <input type="hidden" name="phase_code" value="<?= h($r['phase_code']) ?>">
                        <input name="semester" placeholder="Spring 2027" required style="width:110px">
                        <button class="small secondary">Next phase</button>
                    </form>
                <?php } ?>
            </td>
        </tr>
    <?php } ?>
</table>
</div>

<?php include 'footer.php'; ?>
