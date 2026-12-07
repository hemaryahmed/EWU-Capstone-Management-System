<?php
// reports.php - shows the 6 validation queries with their results
include 'functions.php';
require_role(['COORDINATOR', 'SUPERVISOR']);

$queries = [
    "Q1 (JOIN): Students with their group and supervisor" =>
        "SELECT s.student_id, s.name AS student, g.title, f.name AS supervisor
         FROM student s
         JOIN project_group g ON g.group_id = s.group_id
         JOIN faculty f ON f.faculty_id = g.supervisor_id
         ORDER BY g.group_id, s.name",

    "Q2 (GROUP BY): Number of groups each faculty member supervises" =>
        "SELECT f.name, COUNT(g.group_id) AS groups_supervised
         FROM faculty f
         LEFT JOIN project_group g ON g.supervisor_id = f.faculty_id
         GROUP BY f.faculty_id, f.name
         ORDER BY groups_supervised DESC",

    "Q3 (SUBQUERY): Groups above the average CSE400B mark" =>
        "SELECT g.title, gp.final_mark
         FROM group_phase gp
         JOIN project_group g ON g.group_id = gp.group_id
         WHERE gp.phase_code = 'CSE400B'
           AND gp.final_mark > (SELECT AVG(final_mark) FROM group_phase WHERE phase_code = 'CSE400B')",

    "Q4 (CTE): Supervisor mark and average board mark of each group" =>
        "WITH avg_marks AS (
             SELECT group_id, phase_code,
                    MAX(CASE WHEN evaluator_type = 'SUPERVISOR' THEN marks END) AS supervisor_mark,
                    AVG(CASE WHEN evaluator_type = 'BOARD' THEN marks END) AS board_average
             FROM evaluation
             GROUP BY group_id, phase_code
         )
         SELECT g.title, a.phase_code, a.supervisor_mark, ROUND(a.board_average, 2) AS board_average
         FROM avg_marks a
         JOIN project_group g ON g.group_id = a.group_id
         ORDER BY g.group_id, a.phase_code",

    "Q5 (WINDOW FUNCTION): Rank of groups inside each phase" =>
        "SELECT gp.phase_code, g.title, gp.final_mark,
                RANK() OVER (PARTITION BY gp.phase_code ORDER BY gp.final_mark DESC) AS phase_rank
         FROM group_phase gp
         JOIN project_group g ON g.group_id = gp.group_id
         WHERE gp.final_mark IS NOT NULL",

    "Q6 (HAVING): Groups with fewer than 3 meetings" =>
        "SELECT g.title, COUNT(m.meeting_no) AS meetings
         FROM project_group g
         LEFT JOIN meeting m ON m.group_id = g.group_id
         GROUP BY g.group_id, g.title
         HAVING COUNT(m.meeting_no) < 3",
];

$page_title = "Reports";
$page_sub = "The six validation queries of the project, run live on the database.";
include 'header.php';
?>

<?php foreach ($queries as $title => $sql) {
    $rows = get_rows($conn, $sql); ?>
    <div class="card">
        <h3><?= h($title) ?></h3>
        <?php if (count($rows) == 0) { ?>
            <p class="muted">No rows.</p>
        <?php } else { ?>
            <div class="table-wrap"><table>
                <tr><?php foreach (array_keys($rows[0]) as $col) { ?><th><?= h($col) ?></th><?php } ?></tr>
                <?php foreach ($rows as $row) { ?>
                    <tr><?php foreach ($row as $value) { ?><td><?= h($value) ?></td><?php } ?></tr>
                <?php } ?>
            </table></div>
        <?php } ?>
    </div>
<?php } ?>

<?php include 'footer.php'; ?>
