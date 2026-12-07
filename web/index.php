<?php
include 'functions.php';
require_role(['COORDINATOR', 'SUPERVISOR']);

$uid = $_SESSION['user_id'];
$is_coordinator = ($_SESSION['role'] == 'COORDINATOR');

// Numbers for the stat cards
$stats = get_rows($conn,
    "SELECT (SELECT COUNT(*) FROM student) AS students,
            (SELECT COUNT(*) FROM project_group) AS all_groups,
            (SELECT COUNT(*) FROM project_group WHERE supervisor_id = ?) AS my_groups,
            (SELECT COUNT(*) FROM group_phase WHERE status = 'ONGOING') AS ongoing,
            (SELECT COUNT(*) FROM group_phase WHERE phase_code = 'CSE400C' AND status = 'COMPLETED') AS finished",
    "i", [$uid])[0];

// Coordinator sees all groups, a supervisor sees only own groups
$sql = "SELECT g.group_id, g.title, g.semester, f.name AS supervisor,
               (SELECT COUNT(*) FROM student s WHERE s.group_id = g.group_id) AS members
        FROM project_group g JOIN faculty f ON f.faculty_id = g.supervisor_id";
if ($is_coordinator) {
    $groups = get_rows($conn, $sql . " ORDER BY g.group_id");
} else {
    $groups = get_rows($conn, $sql . " WHERE g.supervisor_id = ? ORDER BY g.group_id", "i", [$uid]);
}

// Status of every phase of every group (for the A / B / C pills)
$phase_status = [];
foreach (get_rows($conn, "SELECT group_id, phase_code, status FROM group_phase") as $p) {
    $phase_status[$p['group_id']][$p['phase_code']] = $p['status'];
}

$page_title = "Dashboard";
$page_sub = "Welcome, " . $_SESSION['name'];
include 'header.php';
?>

<div class="stats">
    <?php if ($is_coordinator) { ?>
        <div class="stat"><div class="num"><?= $stats['students'] ?></div><div class="label">Students</div></div>
        <div class="stat"><div class="num"><?= $stats['all_groups'] ?></div><div class="label">Capstone groups</div></div>
    <?php } else { ?>
        <div class="stat"><div class="num"><?= $stats['my_groups'] ?></div><div class="label">Groups I supervise</div></div>
    <?php } ?>
    <div class="stat"><div class="num"><?= $stats['ongoing'] ?></div><div class="label">Phases in progress</div></div>
    <div class="stat"><div class="num"><?= $stats['finished'] ?></div><div class="label">Groups finished CSE400C</div></div>
</div>

<div class="card">
    <h3><?= $is_coordinator ? 'All groups' : 'My groups' ?></h3>
    <div class="table-wrap">
    <table>
        <tr><th>ID</th><th>Title</th><th>Supervisor</th><th>Members</th><th>Progress</th></tr>
        <?php foreach ($groups as $g) { ?>
            <tr>
                <td><?= $g['group_id'] ?></td>
                <td><b><?= h($g['title']) ?></b><br><span class="muted"><?= h($g['semester']) ?></span></td>
                <td><?= h($g['supervisor']) ?></td>
                <td><span class="bar"><span style="width: <?= $g['members'] * 25 ?>%"></span></span><?= $g['members'] ?>/4</td>
                <td>
                    <div class="phases">
                        <?php foreach (['CSE400A' => 'A', 'CSE400B' => 'B', 'CSE400C' => 'C'] as $code => $short) {
                            $st = $phase_status[$g['group_id']][$code] ?? '';
                            $class = ($st == 'COMPLETED') ? 'done' : (($st == 'ONGOING') ? 'now' : '');
                            echo "<span class='phase-pill $class'>$short</span>";
                        } ?>
                    </div>
                </td>
            </tr>
        <?php } ?>
    </table>
    </div>
    <p class="muted">Green = completed, yellow = in progress, grey = not started.</p>
</div>

<?php include 'footer.php'; ?>
