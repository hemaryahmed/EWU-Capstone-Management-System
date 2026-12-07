# EWU Capstone Project Management System

A database system with a PHP web front end that manages EWU CSE capstone groups, their phases (CSE400A, CSE400B, CSE400C), supervisor and board marks, meetings and submitted documents.

**Course:** CSE302 Database Systems (Final Project)
**Stack:** MySQL/MariaDB (XAMPP), PHP with mysqli prepared statements

![Marks page](screenshots/5-marks-coordinator.png)

## Database (8 tables)

| Table | What it stores | Notes |
|-------|----------------|-------|
| `faculty` | Faculty members and their login | Role: COORDINATOR or SUPERVISOR |
| `student` | Students | `group_id` links a student to a group |
| `project_group` | Capstone groups | One supervisor per group |
| `phase` | CSE400A, CSE400B, CSE400C | **Recursive**: each phase requires the previous phase |
| `group_phase` | Group's progress in each phase | **M:N with attributes** (semester, final mark, grade, status) |
| `evaluation` | Each faculty member's mark (main transaction table) | **M:N with attributes** (evaluator type, marks) |
| `meeting` | Supervisor meetings | **Weak entity** (group_id + meeting_no) |
| `submission` | Documents a group submits (proposal, report, black book) | 1:N with project_group, CHECK on doc_type |

## Business rules

| Rule | Type | How it is enforced |
|------|------|--------------------|
| BR1 A student needs at least 105 credits to join a group | Stated (course outline) | Trigger on `student` |
| BR2 A group has at most 4 students | Stated (course outline) | Trigger on `student` |
| BR3 Every group has exactly one supervisor | Stated | `NOT NULL` foreign key |
| BR4 Final mark = 60% supervisor + 40% average board mark | Stated | Stored procedure `sp_calculate_result` |
| BR5 Marks are between 0 and 100 | Self-identified | `CHECK` constraint |
| BR6 A group starts a phase only after completing the previous one | Self-identified | Trigger `trg_phase_order` |
| BR7 X grade for CSE400A/B; letter grade for 6 credits after CSE400C | Stated | Stored procedure `sp_calculate_result` |

## User roles

| Role | Can do |
|------|--------|
| Coordinator | CRUD students, CRUD groups, calculate results, start the next phase, view reports |
| Supervisor | See own groups, give supervisor marks (own groups) and board marks (other groups), view reports |

## Security

- Login with email and password; passwords stored as bcrypt hashes (`password_verify`)
- Every page checks the user's role (`require_role`)
- Every query uses prepared statements (`prepare` + `bind_param`), so SQL injection does not work
- Form input is validated on the server (email, numbers, ranges, semester format)
- Output is escaped with `htmlspecialchars`

## Setup (Windows + XAMPP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin`, click **Import**, choose `database/capstone_db.sql`, click **Import**.
3. Copy the `web` folder into `xampp/htdocs` and rename it `capstone`.
4. Open `http://localhost/capstone/login.php`.

Demo users (password `pass123`):
- Coordinator: `mohammad.anisur.islam@ewubd.edu`
- Supervisor: `antu.chowdhury@ewubd.edu`

## Test cases (`database/test_cases.sql`)

| Test | Checks | Expected |
|------|--------|----------|
| T1 | Student with 95 credits joins a group (BR1) | Rejected |
| T2 | 5th student in a group (BR2) | Rejected |
| T3 | CSE400B before CSE400A is completed (BR6) | Rejected |
| T4 | Mark of 120 (CHECK) | Rejected |
| T5 | Supervisor that does not exist (FOREIGN KEY) | Rejected |
| T6 | Duplicate student email (UNIQUE) | Rejected |
| T7 | Supervisor mark, then the procedure calculates the result | Success |

## Validation queries

Q1 JOIN, Q2 GROUP BY, Q3 subquery, Q4 CTE, Q5 window function (RANK), Q6 HAVING. They are at the end of `capstone_db.sql` and on the **Reports** page.

## Team

Hemary Ahmed, Nazmoon Mindy, Tasnia Azra, Ashiqur Saki
