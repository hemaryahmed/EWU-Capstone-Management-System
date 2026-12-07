-- =====================================================================
-- Test cases
-- =====================================================================
USE capstone_db;

-- T1  BR1 (trigger): Hasib has 95 credits, so he cannot join a group
-- EXPECTED: ERROR  BR1: Student needs at least 105 credits to join a group.
UPDATE student SET group_id = 5 WHERE student_id = '2022-3-60-021';

-- T2  BR2 (trigger): group 1 already has 4 students
-- EXPECTED: ERROR  BR2: A group cannot have more than 4 students.
UPDATE student SET credits_completed = 110 WHERE student_id = '2022-3-60-022';
UPDATE student SET group_id = 1 WHERE student_id = '2022-3-60-022';

-- T3  BR6 (trigger): group 5 has not finished CSE400A, so it cannot start CSE400B
-- EXPECTED: ERROR  BR6: The group has not completed the previous phase.
INSERT INTO group_phase (group_id, phase_code, semester) VALUES (5, 'CSE400B', 'Spring 2027');

-- T4  CHECK constraint: marks must be between 0 and 100
-- EXPECTED: ERROR  check constraint chk_eval_marks
INSERT INTO evaluation (faculty_id, group_id, phase_code, evaluator_type, marks)
VALUES (6, 5, 'CSE400A', 'SUPERVISOR', 120);

-- T5  FOREIGN KEY: a group cannot have a supervisor that does not exist
-- EXPECTED: ERROR  foreign key constraint fails
INSERT INTO project_group (title, research_area, supervisor_id, semester)
VALUES ('Test Group', 'Testing', 99, 'Spring 2027');

-- T6  UNIQUE: two students cannot have the same email
-- EXPECTED: ERROR  Duplicate entry ... for key 'email'
INSERT INTO student (student_id, name, email, credits_completed, cgpa)
VALUES ('2022-3-60-099', 'Copy', 'hemary.ahmed@std.ewubd.edu', 110, 3.00);

-- T7  SUCCESS (procedure): supervisor of group 5 gives the CSE400A mark,
--     then the procedure calculates the result
-- EXPECTED: OK, group 5 CSE400A final_mark = 75.00, grade = X, status = COMPLETED
INSERT INTO evaluation (faculty_id, group_id, phase_code, evaluator_type, marks)
VALUES (6, 5, 'CSE400A', 'SUPERVISOR', 75);
CALL sp_calculate_result(5, 'CSE400A');
SELECT * FROM group_phase WHERE group_id = 5;

-- T8  PRIMARY KEY: the same group cannot be enrolled twice in the same phase
-- EXPECTED: ERROR  Duplicate entry '5-CSE400A' for key 'PRIMARY'
INSERT INTO group_phase (group_id, phase_code, semester) VALUES (5, 'CSE400A', 'Spring 2027');
