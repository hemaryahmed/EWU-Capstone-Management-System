# EWU Capstone Project Management System

A relational database system with a PHP web application for managing the CSE400 capstone course of the Department of Computer Science and Engineering, East West University (EWU).

The system stores students, capstone groups, supervisors, the three capstone phases, supervisor and board marks, supervisor meetings and the documents each group submits. The main capstone rules are enforced by the database itself through constraints, triggers and a stored procedure, so an invalid operation is rejected no matter where it comes from.

![MySQL](https://img.shields.io/badge/MySQL-MariaDB_10.11-4479A1?logo=mysql&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8-777BB4?logo=php&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-Apache_and_MySQL-FB7A24?logo=xampp&logoColor=white)
![Course](https://img.shields.io/badge/Course-CSE302_Database_Systems-1F3A6E)

---

## Table of Contents

1. [Background](#background)
2. [Features](#features)
3. [Screenshots](#screenshots)
4. [Database Design](#database-design)
5. [Business Rules](#business-rules)
6. [Triggers and Stored Procedure](#triggers-and-stored-procedure)
7. [Validation Queries](#validation-queries)
8. [Security](#security)
9. [Testing](#testing)
10. [Project Structure](#project-structure)
11. [Installation and Setup](#installation-and-setup)
12. [Demo Accounts](#demo-accounts)
13. [Limitations and Future Work](#limitations-and-future-work)
14. [Author](#author)

---

## Background

The EWU capstone course runs over three consecutive semesters:

| Phase | Name | Credits | What happens |
|-------|------|---------|--------------|
| CSE400A | Proposal | 1 | The group finalizes the problem and presents a proposal to the supervisor |
| CSE400B | Design and Development | 2 | The design is completed and a first working version is defended before a board |
| CSE400C | Completion and Deployment | 3 | The complete system is deployed and the final defense is held |

A student needs at least **105 completed credits** to join the capstone, and a group has **at most 4 students** under **one supervisor**. The mark of a phase is **60% supervisor mark + 40% average board mark**, CSE400A and CSE400B receive grade **X**, and the letter grade for all 6 credits is given after CSE400C.

These checks and calculations are usually done by hand with spreadsheets and forms. This project moves them into one database, where the rules are applied in the same way for every group.

---

## Features

### Capstone Coordinator
- Add, view, edit and delete **students**, and assign a student to a group
- Create, view, edit and delete **capstone groups**, with one supervisor per group
- **Calculate the result** of a phase with one click (runs the stored procedure)
- **Start the next phase** of a group after the current phase is completed
- Dashboard with the number of students and groups and the A / B / C progress of every group
- Six live **reports** that run the validation queries on the database

### Supervisor (faculty member)
- See only the groups that they supervise
- Give the **supervisor mark** (60% part) to their own groups
- Give a **board mark** (40% part) to groups supervised by other faculty members
- View the reports

### Database
- 8 tables in **3NF**, with PRIMARY KEY, FOREIGN KEY, UNIQUE, CHECK and NOT NULL constraints
- **3 triggers** and **1 stored procedure**
- Realistic sample data: 10 faculty members, 22 students, 5 groups, 28 marks
- One SQL script creates everything on an empty server

---

## Screenshots

### 1. Login
![Login page](screenshots/1-login.png)

Every user logs in with an EWU email and a password. The password is checked against a bcrypt hash, and the role of the user (Coordinator or Supervisor) decides which menu and pages are shown after login. A wrong email or password shows the message *"Invalid email or password!"*.

### 2. Coordinator Dashboard
![Coordinator dashboard](screenshots/2-coordinator-dashboard.png)

The first page of the Coordinator. The cards at the top show the number of students, groups, ongoing phases and groups that have finished the capstone. The table lists every group with its supervisor and three phase badges (A, B, C), which show whether each phase is completed, ongoing or not started yet.

### 3. Students (Create, Read, Update, Delete)
![Students page](screenshots/3-students-crud.png)

The Coordinator adds a new student with the form at the top and manages existing students from the table below with **Edit** and **Delete**. The form validates the input (student ID, email format, credits 0 to 160, CGPA 0 to 4) before anything is sent to the database. When a student is assigned to a group, the database triggers check the 105-credit and 4-member rules.

### 4. Groups (Create, Read, Update, Delete)
![Groups page](screenshots/4-groups-crud.png)

The Coordinator creates a capstone group with a title, a research area, a supervisor and a semester. A new group is enrolled in CSE400A automatically. The table shows each group with its supervisor and number of members, and a group can be edited or deleted from here.

### 5. Marks and Results (Coordinator)
![Marks page for the coordinator](screenshots/5-marks-coordinator.png)

This page shows every group in every phase with the supervisor mark, the board marks, the final mark, the grade and the status. **Calculate result** calls the stored procedure `sp_calculate_result`, which stores the final mark and grade and marks the phase as completed. **Next phase** enrolls the group in the following phase, and it appears only when the next phase has not started yet.

### 6. Reports
![Reports page](screenshots/6-reports.png)

Six reports answer real questions about the capstone, such as which students are in each group, how many groups each faculty member supervises, how the groups rank by mark in each phase and which groups need more meetings. Each report runs one of the validation queries (join, aggregation, subquery, common table expression, window function and HAVING) directly on the database.

### 7. Business Rule Rejected by a Trigger
![Trigger error](screenshots/7-trigger-error-br1.png)

An example of the database protecting itself. Here a student with only 95 credits is assigned to a group. The trigger `trg_student_before_update` rejects the update with *"BR1: Student needs at least 105 credits to join a group."*, and the application shows the message in a red box. Nothing is saved.

### 8. Supervisor Dashboard
![Supervisor dashboard](screenshots/8-supervisor-dashboard.png)

A Supervisor sees a shorter menu and only the groups that they supervise. The pages for managing students and groups are not available for this role; opening them directly shows *"Access denied for your role."*

### 9. Marks (Supervisor)
![Marks page for a supervisor](screenshots/9-marks-supervisor.png)

The Supervisor gives marks from 0 to 100. For their own group the mark is saved as a **SUPERVISOR** mark, and for other groups it is saved as a **BOARD** mark. A faculty member can give only one mark to a group in a phase; a second mark is rejected by a UNIQUE constraint.

---

## Database Design

### EER Diagram
![EER diagram](diagram/EER_Diagram.png)

The model has **6 entity sets** and **7 relationship sets**:

- **Weak entity:** `MEETING` is identified by its group and the partial key `meeting_no` (identifying relationship `HOLDS`).
- **Recursive relationship:** `REQUIRES` on `PHASE` (CSE400B requires CSE400A, CSE400C requires CSE400B).
- **Many-to-many with attributes:** `ENROLLED_IN` (group and phase, with semester, status, final mark and grade) and the ternary `EVALUATES` (faculty, group and phase, with evaluator type and marks).

### Relational Schema
![Relational schema](diagram/Relational_Schema.png)

| Table | What it stores | Keys and notes |
|-------|----------------|----------------|
| `faculty` | Faculty members and their login | PK `faculty_id`; UNIQUE `email`; role is COORDINATOR or SUPERVISOR |
| `project_group` | Capstone groups | PK `group_id`; UNIQUE `title`; FK `supervisor_id` → faculty |
| `student` | Students | PK `student_id`; UNIQUE `email`; FK `group_id` → project_group |
| `phase` | CSE400A, CSE400B, CSE400C | PK `phase_code`; recursive FK `prerequisite_phase` → phase |
| `group_phase` | A group's progress in each phase | PK (`group_id`, `phase_code`); stores final mark, grade and status |
| `evaluation` | Each faculty member's mark (main transaction table) | PK `eval_id`; UNIQUE (`faculty_id`, `group_id`, `phase_code`) |
| `meeting` | Supervisor meetings (weak entity) | PK (`group_id`, `meeting_no`) |
| `submission` | Proposals, reports and black books | PK `submission_id`; FK `group_id` → project_group; CHECK on `doc_type` |

All tables are in **Third Normal Form**. `final_mark` and `grade` in `group_phase` are stored on purpose (deliberate denormalization), so that a published result does not change when a single mark row is edited later.

---

## Business Rules

| ID | Rule | Source | Enforced by |
|----|------|--------|-------------|
| BR1 | A student needs at least 105 credits to join a group | Stated | Triggers on `student` (insert and update) |
| BR2 | A group has at most 4 students | Stated | Triggers on `student` (insert and update) |
| BR3 | Every group has exactly one supervisor | Stated | NOT NULL foreign key `supervisor_id` |
| BR4 | Phase mark = 60% supervisor + 40% average board mark; CSE400A uses the supervisor mark only | Stated | Stored procedure `sp_calculate_result` |
| BR5 | All marks are between 0 and 100 | Self-identified | CHECK constraints and form validation |
| BR6 | A group can start a phase only after completing the previous phase | Self-identified | Trigger `trg_phase_order` |
| BR7 | CSE400A and CSE400B get grade X; the letter grade for 6 credits is given after CSE400C | Stated | Stored procedure `sp_calculate_result` |
| BR8 | A faculty member gives only one mark to a group in a phase | Self-identified | UNIQUE constraint `uq_one_mark` |
| BR9 | A student belongs to only one group at a time | Self-identified | Single `group_id` column in `student` |

---

## Triggers and Stored Procedure

| Object | Type | What it does |
|--------|------|--------------|
| `trg_student_before_insert` | Trigger | Rejects a new student with a group if the student has fewer than 105 credits or the group already has 4 students |
| `trg_student_before_update` | Trigger | Same checks when the group of an existing student is changed |
| `trg_phase_order` | Trigger | Reads the prerequisite of the new phase and rejects the enrollment if the group has not completed it |
| `sp_calculate_result(group, phase)` | Stored procedure | Calculates the phase mark, stores it with status COMPLETED, gives grade X for A and B, and after CSE400C converts the weighted 6-credit total (A×1 + B×2 + C×3) / 6 into an EWU letter grade |

Each trigger stops the operation with `SIGNAL SQLSTATE '45000'` and a clear message, which the web application shows to the user.

---

## Validation Queries

The queries are at the end of `database/capstone_db.sql` and are also shown live on the **Reports** page.

| Query | SQL feature | Question answered |
|-------|-------------|-------------------|
| Q1 | JOIN | Which students are in each group, and who is their supervisor? |
| Q2 | Aggregation (GROUP BY) | How many groups does each faculty member supervise? |
| Q3 | Subquery | Which groups scored above the average CSE400B mark? |
| Q4 | Common Table Expression | What are the supervisor mark and the average board mark of each group in each phase? |
| Q5 | Window function (RANK) | How do the groups rank by final mark within each phase? |
| Q6 | HAVING | Which groups have had fewer than 3 supervisor meetings? |

---

## Security

- **Authentication:** login with email and password; passwords are stored as bcrypt hashes and checked with `password_verify()`.
- **Role-based authorization:** every page calls `require_role()`; a user who opens a page of another role gets *"Access denied for your role."*
- **SQL injection prevention:** every query uses mysqli prepared statements (`prepare` + `bind_param`); user input is never joined into SQL text, so an input such as `' OR 1=1-- ` does not work.
- **Input validation:** emails, numbers, ranges and the semester format are checked on the server before the database is called.
- **Output escaping:** all values are printed with `htmlspecialchars()`.

---

## Testing

`database/test_cases.sql` contains the SQL tests. Each one is run on its own in the phpMyAdmin SQL tab.

| Test | What is tested | Expected result |
|------|----------------|-----------------|
| T1 | Student with 95 credits joins a group (BR1 trigger) | Rejected |
| T2 | Fifth student joins a group (BR2 trigger) | Rejected |
| T3 | Group starts the next phase before completing the current one (BR6 trigger) | Rejected |
| T4 | Mark of 120 (CHECK constraint) | Rejected |
| T5 | Group with a supervisor that does not exist (FOREIGN KEY) | Rejected |
| T6 | Two students with the same email (UNIQUE) | Rejected |
| T7 | Supervisor mark, then `CALL sp_calculate_result` | Final mark, grade X and COMPLETED stored |
| T8 | Same group enrolled twice in the same phase (PRIMARY KEY) | Rejected |

The web application was also tested for CRUD operations, invalid form input, user permissions, SQL injection in the login form and the full result flow between the two roles.

---

## Project Structure

```
EWU-Capstone-Management-System/
├── database/
│   ├── capstone_db.sql        # Tables, triggers, procedure, sample data and validation queries
│   └── test_cases.sql         # SQL test cases
├── diagram/
│   ├── EER_Diagram.png / .drawio / .drawio.svg
│   └── Relational_Schema.png / .drawio / .svg
├── screenshots/               # Screenshots of the web application
├── web/
│   ├── assets/                # style.css and the EWU logo
│   ├── db_conn.php            # Database connection
│   ├── functions.php          # Login check, role check and helper functions
│   ├── header.php, footer.php # Page layout and menu
│   ├── login.php, logout.php
│   ├── index.php              # Dashboard
│   ├── students.php           # Student CRUD
│   ├── groups.php             # Group CRUD
│   ├── marks.php              # Marks, results and next phase
│   └── reports.php            # Validation queries
├── .gitignore
└── README.md
```

---

## Installation and Setup

**Requirements:** [XAMPP](https://www.apachefriends.org/) (Apache, MariaDB/MySQL and PHP) and a web browser.

1. **Start the servers.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. **Create the database.** Open `http://localhost/phpmyadmin`, go to **Import**, choose `database/capstone_db.sql` and click **Import**. The script creates the `capstone_db` database with all tables, triggers, the procedure and the sample data.
3. **Copy the web application.** Copy the `web` folder into `C:\xampp\htdocs\` and rename it to `capstone`.
4. **Open the application.** Go to `http://localhost/capstone/login.php` and log in with a demo account.

The connection settings are in `web/db_conn.php` (host `localhost`, user `root`, empty password, database `capstone_db`), which are the XAMPP defaults. To reset the sample data at any time, import `capstone_db.sql` again.

---

## Demo Accounts

All demo accounts use the password **`pass123`**.

| Role | Name | Email |
|------|------|-------|
| Coordinator | Dr. Mohammad Anisur Islam | `mohammad.anisur.islam@ewubd.edu` |
| Supervisor | Antu Chowdhury | `antu.chowdhury@ewubd.edu` |

All other faculty members in the sample data can also log in as supervisors.

---

## Limitations and Future Work

- Students cannot log in yet; a student role could let them see their phases, marks and meetings.
- Defense boards are represented by the evaluator type BOARD and are not stored as a separate entity.
- Meetings and submissions are entered through SQL, and documents are stored as links rather than uploaded files.
- Email reminders before deadlines and an audit log of mark changes could be added.

---

## Author

**Hemary Ahmed**<br>
Department of Computer Science and Engineering, East West University<br>
CSE302 Database Systems, Fall 2026
