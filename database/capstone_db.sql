-- =====================================================================
-- EWU Capstone Project Management System
-- CSE302 Database Systems - Final Project
-- How to run: phpMyAdmin > Import > choose this file > Import
-- Demo password for every user: pass123
-- =====================================================================

DROP DATABASE IF EXISTS capstone_db;
CREATE DATABASE capstone_db;
USE capstone_db;

-- =====================================================================
-- PART 1: TABLES
-- =====================================================================

-- Faculty members. role = COORDINATOR or SUPERVISOR (the two user roles)
CREATE TABLE faculty (
    faculty_id     INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    designation    VARCHAR(50)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           VARCHAR(20)  NOT NULL DEFAULT 'SUPERVISOR',
    CONSTRAINT chk_faculty_role CHECK (role IN ('COORDINATOR', 'SUPERVISOR'))
);

-- Capstone group. Every group has exactly one supervisor (BR3)
CREATE TABLE project_group (
    group_id       INT AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(150) NOT NULL UNIQUE,
    research_area  VARCHAR(80)  NOT NULL,
    supervisor_id  INT NOT NULL,
    semester       VARCHAR(20)  NOT NULL,
    CONSTRAINT fk_group_supervisor FOREIGN KEY (supervisor_id) REFERENCES faculty(faculty_id)
);

-- Student. group_id is NULL until the student joins a group
CREATE TABLE student (
    student_id         VARCHAR(20) PRIMARY KEY,
    name               VARCHAR(100) NOT NULL,
    email              VARCHAR(100) NOT NULL UNIQUE,
    credits_completed  INT NOT NULL,
    cgpa               DECIMAL(3,2) NOT NULL,
    group_id           INT,
    CONSTRAINT fk_student_group FOREIGN KEY (group_id) REFERENCES project_group(group_id) ON DELETE SET NULL,
    CONSTRAINT chk_student_credits CHECK (credits_completed BETWEEN 0 AND 160),
    CONSTRAINT chk_student_cgpa CHECK (cgpa BETWEEN 0 AND 4)
);

-- Phase: CSE400A, CSE400B, CSE400C. Recursive relationship: a phase requires the previous phase
CREATE TABLE phase (
    phase_code          VARCHAR(10) PRIMARY KEY,
    phase_name          VARCHAR(50) NOT NULL,
    credits             INT NOT NULL,
    prerequisite_phase  VARCHAR(10) UNIQUE,
    CONSTRAINT fk_phase_prereq FOREIGN KEY (prerequisite_phase) REFERENCES phase(phase_code),
    CONSTRAINT chk_phase_credits CHECK (credits IN (1, 2, 3))
);

-- M:N relationship between group and phase, with its own attributes
CREATE TABLE group_phase (
    group_id    INT NOT NULL,
    phase_code  VARCHAR(10) NOT NULL,
    semester    VARCHAR(20) NOT NULL,
    final_mark  DECIMAL(5,2),
    grade       VARCHAR(2),
    status      VARCHAR(15) NOT NULL DEFAULT 'ONGOING',
    PRIMARY KEY (group_id, phase_code),
    CONSTRAINT fk_gp_group FOREIGN KEY (group_id) REFERENCES project_group(group_id) ON DELETE CASCADE,
    CONSTRAINT fk_gp_phase FOREIGN KEY (phase_code) REFERENCES phase(phase_code),
    CONSTRAINT chk_gp_status CHECK (status IN ('ONGOING', 'COMPLETED')),
    CONSTRAINT chk_gp_mark CHECK (final_mark IS NULL OR final_mark BETWEEN 0 AND 100)
);

-- Main transaction table: one faculty member's mark for one group in one phase
CREATE TABLE evaluation (
    eval_id         INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id      INT NOT NULL,
    group_id        INT NOT NULL,
    phase_code      VARCHAR(10) NOT NULL,
    evaluator_type  VARCHAR(10) NOT NULL,
    marks           DECIMAL(5,2) NOT NULL,
    CONSTRAINT uq_one_mark UNIQUE (faculty_id, group_id, phase_code),
    CONSTRAINT fk_eval_faculty FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id),
    CONSTRAINT fk_eval_gp FOREIGN KEY (group_id, phase_code)
        REFERENCES group_phase(group_id, phase_code) ON DELETE CASCADE,
    CONSTRAINT chk_eval_type CHECK (evaluator_type IN ('SUPERVISOR', 'BOARD')),
    CONSTRAINT chk_eval_marks CHECK (marks BETWEEN 0 AND 100)
);

-- Weak entity: a meeting is identified by its group + meeting number
CREATE TABLE meeting (
    group_id      INT NOT NULL,
    meeting_no    INT NOT NULL,
    meeting_date  DATE NOT NULL,
    topic         VARCHAR(150) NOT NULL,
    PRIMARY KEY (group_id, meeting_no),
    CONSTRAINT fk_meeting_group FOREIGN KEY (group_id) REFERENCES project_group(group_id) ON DELETE CASCADE
);

-- Document that a group submits (proposal, report or black book). 1:N with project_group
CREATE TABLE submission (
    submission_id  INT AUTO_INCREMENT PRIMARY KEY,
    group_id       INT NOT NULL,
    doc_type       VARCHAR(20) NOT NULL,
    title          VARCHAR(150) NOT NULL,
    submit_date    DATE NOT NULL,
    file_link      VARCHAR(255),
    CONSTRAINT fk_submission_group FOREIGN KEY (group_id) REFERENCES project_group(group_id) ON DELETE CASCADE,
    CONSTRAINT chk_submission_type CHECK (doc_type IN ('PROPOSAL', 'PROGRESS_REPORT', 'FINAL_REPORT', 'BLACK_BOOK'))
);

-- =====================================================================
-- PART 2: TRIGGERS
-- =====================================================================

DELIMITER //

-- BR1: a student needs at least 105 credits to join a group
-- BR2: a group can have at most 4 students
CREATE TRIGGER trg_student_before_insert
BEFORE INSERT ON student
FOR EACH ROW
BEGIN
    DECLARE total INT;
    IF NEW.group_id IS NOT NULL THEN
        IF NEW.credits_completed < 105 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR1: Student needs at least 105 credits to join a group.';
        END IF;
        SELECT COUNT(*) INTO total FROM student WHERE group_id = NEW.group_id;
        IF total >= 4 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR2: A group cannot have more than 4 students.';
        END IF;
    END IF;
END //

CREATE TRIGGER trg_student_before_update
BEFORE UPDATE ON student
FOR EACH ROW
BEGIN
    DECLARE total INT;
    IF NEW.group_id IS NOT NULL AND (OLD.group_id IS NULL OR NEW.group_id <> OLD.group_id) THEN
        IF NEW.credits_completed < 105 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR1: Student needs at least 105 credits to join a group.';
        END IF;
        SELECT COUNT(*) INTO total FROM student WHERE group_id = NEW.group_id;
        IF total >= 4 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR2: A group cannot have more than 4 students.';
        END IF;
    END IF;
END //

-- BR6: a group can start a phase only after completing the previous phase
CREATE TRIGGER trg_phase_order
BEFORE INSERT ON group_phase
FOR EACH ROW
BEGIN
    DECLARE prev VARCHAR(10);
    DECLARE done INT;
    SELECT prerequisite_phase INTO prev FROM phase WHERE phase_code = NEW.phase_code;
    IF prev IS NOT NULL THEN
        SELECT COUNT(*) INTO done FROM group_phase
        WHERE group_id = NEW.group_id AND phase_code = prev AND status = 'COMPLETED';
        IF done = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BR6: The group has not completed the previous phase.';
        END IF;
    END IF;
END //

-- =====================================================================
-- PART 3: STORED PROCEDURE
-- =====================================================================

-- BR4: phase mark = 60% supervisor mark + 40% average board mark
--      (CSE400A has no board, so its mark is the supervisor mark)
-- BR7: CSE400A and CSE400B get grade X. After CSE400C the letter grade is given
--      for all 6 credits: (A x 1 + B x 2 + C x 3) / 6, using the EWU grading scale.
CREATE PROCEDURE sp_calculate_result(IN p_group INT, IN p_phase VARCHAR(10))
BEGIN
    DECLARE sup_mark DECIMAL(5,2);
    DECLARE board_avg DECIMAL(5,2);
    DECLARE result DECIMAL(5,2);
    DECLARE total DECIMAL(5,2);
    DECLARE letter VARCHAR(2) DEFAULT 'X';

    SELECT marks INTO sup_mark FROM evaluation
    WHERE group_id = p_group AND phase_code = p_phase AND evaluator_type = 'SUPERVISOR';

    SELECT AVG(marks) INTO board_avg FROM evaluation
    WHERE group_id = p_group AND phase_code = p_phase AND evaluator_type = 'BOARD';

    IF sup_mark IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Supervisor mark is missing.';
    END IF;

    IF p_phase = 'CSE400A' THEN
        SET result = sup_mark;
    ELSEIF board_avg IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Board marks are missing.';
    ELSE
        SET result = ROUND(0.60 * sup_mark + 0.40 * board_avg, 2);
    END IF;

    UPDATE group_phase SET final_mark = result, status = 'COMPLETED'
    WHERE group_id = p_group AND phase_code = p_phase;

    IF p_phase = 'CSE400C' THEN
        SELECT ROUND(SUM(gp.final_mark * p.credits) / 6, 2) INTO total
        FROM group_phase gp JOIN phase p ON p.phase_code = gp.phase_code
        WHERE gp.group_id = p_group;

        SET letter = CASE
            WHEN total >= 80 THEN 'A+'
            WHEN total >= 75 THEN 'A'
            WHEN total >= 70 THEN 'A-'
            WHEN total >= 65 THEN 'B+'
            WHEN total >= 60 THEN 'B'
            WHEN total >= 55 THEN 'B-'
            WHEN total >= 50 THEN 'C+'
            WHEN total >= 45 THEN 'C'
            WHEN total >= 40 THEN 'D'
            ELSE 'F'
        END;
    END IF;

    UPDATE group_phase SET grade = letter
    WHERE group_id = p_group AND phase_code = p_phase;
END //

DELIMITER ;

-- =====================================================================
-- PART 4: SAMPLE DATA
-- =====================================================================

INSERT INTO phase (phase_code, phase_name, credits, prerequisite_phase) VALUES
('CSE400A', 'Capstone A: Proposal', 1, NULL),
('CSE400B', 'Capstone B: Design and Development', 2, 'CSE400A'),
('CSE400C', 'Capstone C: Completion and Deployment', 3, 'CSE400B');

-- password for everyone: pass123 (stored as a bcrypt hash)
INSERT INTO faculty (faculty_id, name, email, designation, password_hash, role) VALUES
(1,  'Dr. Mohammad Anisur Islam', 'mohammad.anisur.islam@ewubd.edu', 'Professor',           '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'COORDINATOR'),
(2,  'Antu Chowdhury',            'antu.chowdhury@ewubd.edu',        'Senior Lecturer',     '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR'),
(3,  'Dr. Manzurul Islam',        'manzurul.islam@ewubd.edu',        'Associate Professor', '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR'),
(4,  'Dr. Mohammad Mahdi',        'mohammad.mahdi@ewubd.edu',        'Assistant Professor', '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR'),
(5,  'Dr. Rifat Hossain',         'rifat.hossain@ewubd.edu',         'Assistant Professor', '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR'),
(6,  'Khalid Rahman',             'khalid.rahman@ewubd.edu',         'Lecturer',            '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR'),
(7,  'Dr. Mahbub Alam',           'mahbub.alam@ewubd.edu',           'Professor',           '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR'),
(8,  'Shirin Sultana',            'shirin.sultana@ewubd.edu',        'Assistant Professor', '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR'),
(9,  'Arif Hossain',              'arif.hossain@ewubd.edu',          'Senior Lecturer',     '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR'),
(10, 'Dr. Rumana Haque',          'rumana.haque@ewubd.edu',          'Associate Professor', '$2y$10$vX3WQAYDiUal0QCmb3KYwe2IHI.1Bz8yLb.5r.7uibHnQD3oeHkoG', 'SUPERVISOR');

INSERT INTO project_group (group_id, title, research_area, supervisor_id, semester) VALUES
(1, 'Smart Attendance System Using Face Recognition',   'Computer Vision',             2, 'Spring 2026'),
(2, 'Bangla Fake News Detection Using Transformers',    'Natural Language Processing', 3, 'Spring 2026'),
(3, 'IoT Based Smart Parking for EWU Campus',            'Internet of Things',          4, 'Summer 2026'),
(4, 'Crop Disease Detection Mobile App',                 'Machine Learning',            5, 'Summer 2026'),
(5, 'Online Mental Health Support Portal for Students', 'Web Development',             6, 'Fall 2026');

-- The last two students have fewer than 105 credits, so they have no group
INSERT INTO student (student_id, name, email, credits_completed, cgpa, group_id) VALUES
('2022-1-60-001', 'Hemary Ahmed',    'hemary.ahmed@std.ewubd.edu',    122, 3.30, 1),
('2022-1-60-002', 'Nazmoon Mindy',   'nazmoon.mindy@std.ewubd.edu',   118, 3.52, 1),
('2022-1-60-003', 'Tasnia Azra',     'tasnia.azra@std.ewubd.edu',     115, 3.61, 1),
('2022-1-60-004', 'Ashiqur Saki',    'ashiqur.saki@std.ewubd.edu',    120, 3.18, 1),
('2022-1-60-005', 'Nafis Rahman',    'nafis.rahman@std.ewubd.edu',    125, 3.44, 2),
('2022-1-60-006', 'Tasnim Akter',    'tasnim.akter@std.ewubd.edu',    119, 3.72, 2),
('2022-1-60-007', 'Fahim Chowdhury', 'fahim.chowdhury@std.ewubd.edu', 112, 2.95, 2),
('2022-1-60-008', 'Lamia Sarker',    'lamia.sarker@std.ewubd.edu',    128, 3.85, 2),
('2022-2-60-009', 'Rakib Uddin',     'rakib.uddin@std.ewubd.edu',     110, 3.05, 3),
('2022-2-60-010', 'Nadia Haque',     'nadia.haque@std.ewubd.edu',     114, 3.40, 3),
('2022-2-60-011', 'Siam Kabir',      'siam.kabir@std.ewubd.edu',      108, 2.88, 3),
('2022-2-60-012', 'Mim Alam',        'mim.alam@std.ewubd.edu',        116, 3.57, 3),
('2022-2-60-013', 'Tanjim Mahmud',   'tanjim.mahmud@std.ewubd.edu',   121, 3.26, 4),
('2022-2-60-014', 'Riya Sultana',    'riya.sultana@std.ewubd.edu',    109, 3.12, 4),
('2022-2-60-015', 'Arnob Das',       'arnob.das@std.ewubd.edu',       113, 3.48, 4),
('2022-2-60-016', 'Jannat Begum',    'jannat.begum@std.ewubd.edu',    117, 3.66, 4),
('2022-3-60-017', 'Sakib Hasan',     'sakib.hasan@std.ewubd.edu',     106, 2.91, 5),
('2022-3-60-018', 'Puja Roy',        'puja.roy@std.ewubd.edu',        111, 3.35, 5),
('2022-3-60-019', 'Imtiaz Karim',    'imtiaz.karim@std.ewubd.edu',    107, 3.02, 5),
('2022-3-60-020', 'Raisa Noor',      'raisa.noor@std.ewubd.edu',      124, 3.78, 5),
('2022-3-60-021', 'Hasib Bhuiyan',   'hasib.bhuiyan@std.ewubd.edu',    95, 3.10, NULL),
('2022-3-60-022', 'Tania Ferdous',   'tania.ferdous@std.ewubd.edu',   100, 3.25, NULL);

-- Step 1: CSE400A (supervisor mark only)
INSERT INTO group_phase (group_id, phase_code, semester) VALUES
(1, 'CSE400A', 'Spring 2026'), (2, 'CSE400A', 'Spring 2026'),
(3, 'CSE400A', 'Summer 2026'), (4, 'CSE400A', 'Summer 2026'),
(5, 'CSE400A', 'Fall 2026');

INSERT INTO evaluation (faculty_id, group_id, phase_code, evaluator_type, marks) VALUES
(2, 1, 'CSE400A', 'SUPERVISOR', 84),
(3, 2, 'CSE400A', 'SUPERVISOR', 76),
(4, 3, 'CSE400A', 'SUPERVISOR', 68),
(5, 4, 'CSE400A', 'SUPERVISOR', 73);

CALL sp_calculate_result(1, 'CSE400A');
CALL sp_calculate_result(2, 'CSE400A');
CALL sp_calculate_result(3, 'CSE400A');
CALL sp_calculate_result(4, 'CSE400A');

-- Step 2: CSE400B (supervisor + 3 board members)
INSERT INTO group_phase (group_id, phase_code, semester) VALUES
(1, 'CSE400B', 'Summer 2026'), (2, 'CSE400B', 'Summer 2026'),
(3, 'CSE400B', 'Fall 2026'),   (4, 'CSE400B', 'Fall 2026');

INSERT INTO evaluation (faculty_id, group_id, phase_code, evaluator_type, marks) VALUES
(2, 1, 'CSE400B', 'SUPERVISOR', 92), (7, 1, 'CSE400B', 'BOARD', 87), (8, 1, 'CSE400B', 'BOARD', 83), (9, 1, 'CSE400B', 'BOARD', 78),
(3, 2, 'CSE400B', 'SUPERVISOR', 80), (7, 2, 'CSE400B', 'BOARD', 74), (8, 2, 'CSE400B', 'BOARD', 77), (10, 2, 'CSE400B', 'BOARD', 72),
(4, 3, 'CSE400B', 'SUPERVISOR', 72), (7, 3, 'CSE400B', 'BOARD', 66), (9, 3, 'CSE400B', 'BOARD', 70), (10, 3, 'CSE400B', 'BOARD', 64),
(5, 4, 'CSE400B', 'SUPERVISOR', 70), (8, 4, 'CSE400B', 'BOARD', 68), (9, 4, 'CSE400B', 'BOARD', 72), (10, 4, 'CSE400B', 'BOARD', 65);

CALL sp_calculate_result(1, 'CSE400B');
CALL sp_calculate_result(2, 'CSE400B');
CALL sp_calculate_result(3, 'CSE400B');
CALL sp_calculate_result(4, 'CSE400B');

-- Step 3: CSE400C for the two groups that started first
INSERT INTO group_phase (group_id, phase_code, semester) VALUES
(1, 'CSE400C', 'Fall 2026'), (2, 'CSE400C', 'Fall 2026');

INSERT INTO evaluation (faculty_id, group_id, phase_code, evaluator_type, marks) VALUES
(2, 1, 'CSE400C', 'SUPERVISOR', 91), (7, 1, 'CSE400C', 'BOARD', 80), (8, 1, 'CSE400C', 'BOARD', 82), (9, 1, 'CSE400C', 'BOARD', 79),
(3, 2, 'CSE400C', 'SUPERVISOR', 78), (7, 2, 'CSE400C', 'BOARD', 75), (8, 2, 'CSE400C', 'BOARD', 70), (10, 2, 'CSE400C', 'BOARD', 73);

CALL sp_calculate_result(1, 'CSE400C');
CALL sp_calculate_result(2, 'CSE400C');

INSERT INTO meeting (group_id, meeting_no, meeting_date, topic) VALUES
(1, 1, '2026-09-13', 'Problem statement discussion'),
(1, 2, '2026-09-20', 'Literature review feedback'),
(1, 3, '2026-10-04', 'System design review'),
(1, 4, '2026-10-18', 'Report draft review'),
(2, 1, '2026-09-14', 'Dataset collection plan'),
(2, 2, '2026-09-28', 'Model training results'),
(2, 3, '2026-10-12', 'Report draft review'),
(3, 1, '2026-09-15', 'Sensor selection'),
(3, 2, '2026-10-06', 'Prototype demo'),
(4, 1, '2026-09-16', 'App design review'),
(5, 1, '2026-09-17', 'Proposal topic selection');

INSERT INTO submission (group_id, doc_type, title, submit_date, file_link) VALUES
(1, 'PROPOSAL',        'Project proposal',            '2026-09-27', 'https://drive.google.com/ewu-capstone/g1-proposal'),
(1, 'PROGRESS_REPORT', 'CSE400B progress report',     '2026-10-25', 'https://drive.google.com/ewu-capstone/g1-progress'),
(1, 'FINAL_REPORT',    'Final report',                '2026-11-29', 'https://drive.google.com/ewu-capstone/g1-final'),
(1, 'BLACK_BOOK',      'Black book',                  '2026-12-06', NULL),
(2, 'PROPOSAL',        'Project proposal',            '2026-09-28', 'https://drive.google.com/ewu-capstone/g2-proposal'),
(2, 'PROGRESS_REPORT', 'CSE400B progress report',     '2026-10-26', 'https://drive.google.com/ewu-capstone/g2-progress'),
(2, 'FINAL_REPORT',    'Final report',                '2026-11-30', 'https://drive.google.com/ewu-capstone/g2-final'),
(3, 'PROPOSAL',        'Project proposal',            '2026-09-29', 'https://drive.google.com/ewu-capstone/g3-proposal'),
(3, 'PROGRESS_REPORT', 'CSE400B progress report',     '2026-10-27', 'https://drive.google.com/ewu-capstone/g3-progress'),
(4, 'PROPOSAL',        'Project proposal',            '2026-09-30', 'https://drive.google.com/ewu-capstone/g4-proposal'),
(5, 'PROPOSAL',        'Project proposal',            '2026-10-01', NULL);

-- =====================================================================
-- PART 5: VALIDATION QUERIES
-- =====================================================================

-- Q1 (JOIN): every student with their group and supervisor
SELECT s.student_id, s.name AS student, g.title, f.name AS supervisor
FROM student s
JOIN project_group g ON g.group_id = s.group_id
JOIN faculty f ON f.faculty_id = g.supervisor_id
ORDER BY g.group_id, s.name;

-- Q2 (AGGREGATION): number of groups each faculty member supervises
SELECT f.name, COUNT(g.group_id) AS groups_supervised
FROM faculty f
LEFT JOIN project_group g ON g.supervisor_id = f.faculty_id
GROUP BY f.faculty_id, f.name
ORDER BY groups_supervised DESC;

-- Q3 (SUBQUERY): groups whose CSE400B mark is above the average CSE400B mark
SELECT g.title, gp.final_mark
FROM group_phase gp
JOIN project_group g ON g.group_id = gp.group_id
WHERE gp.phase_code = 'CSE400B'
  AND gp.final_mark > (SELECT AVG(final_mark) FROM group_phase WHERE phase_code = 'CSE400B');

-- Q4 (CTE): average board mark and supervisor mark of each group in each phase
WITH avg_marks AS (
    SELECT group_id, phase_code,
           MAX(CASE WHEN evaluator_type = 'SUPERVISOR' THEN marks END) AS supervisor_mark,
           AVG(CASE WHEN evaluator_type = 'BOARD' THEN marks END)      AS board_average
    FROM evaluation
    GROUP BY group_id, phase_code
)
SELECT g.title, a.phase_code, a.supervisor_mark, ROUND(a.board_average, 2) AS board_average
FROM avg_marks a
JOIN project_group g ON g.group_id = a.group_id
ORDER BY g.group_id, a.phase_code;

-- Q5 (WINDOW FUNCTION): rank groups by mark inside each phase
SELECT gp.phase_code, g.title, gp.final_mark,
       RANK() OVER (PARTITION BY gp.phase_code ORDER BY gp.final_mark DESC) AS phase_rank
FROM group_phase gp
JOIN project_group g ON g.group_id = gp.group_id
WHERE gp.final_mark IS NOT NULL;

-- Q6 (GROUP BY + HAVING): groups with fewer than 3 meetings
SELECT g.title, COUNT(m.meeting_no) AS meetings
FROM project_group g
LEFT JOIN meeting m ON m.group_id = g.group_id
GROUP BY g.group_id, g.title
HAVING COUNT(m.meeting_no) < 3;
