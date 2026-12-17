# PHP Assignments

A beginner-friendly collection of **Core PHP & MySQL** assignments covering user authentication, procedural MySQLi CRUD, and PHP PDO CRUD—designed for students learning backend web development in XAMPP.

> **New to PHP & MySQL?** Read **[EXPLANATION.md](EXPLANATION.md)** for a complete student guide covering Authentication & Sessions (Assignment 01) and a side-by-side comparison of **Procedural MySQLi vs PHP PDO** (Assignments 02 & 03).

---

## Assignments Overview

| Assignment | Folder | Tech Stack | Key Concepts Covered |
| :--- | :--- | :--- | :--- |
| **Assignment 01** | [`assignment-01-php-login-system/`](assignment-01-php-login-system/) | Core Procedural PHP, MySQLi, HTML5, CSS3 | Registration, Login, `password_hash()` / `password_verify()`, PHP Sessions, Auth Guard, Secure Logout |
| **Assignment 02** | [`assignment-02-student-crud-mysqli/`](assignment-02-student-crud-mysqli/) | Core Procedural PHP, MySQLi, HTML5, CSS3 | Student CRUD (Create, Read, Update, Delete), Prepared Statements (`?`), Input Validation, XSS Escaping |
| **Assignment 03** | [`assignment-03-student-crud-pdo/`](assignment-03-student-crud-pdo/) | PHP PDO, MySQL, HTML5, CSS3 | Student CRUD using `PDO`, DSN Configuration, Named Placeholders (`:name`), `PDOException` Handling |

---

## Repository Structure

```text
php-assignments/
├── .gitignore
├── README.md
├── EXPLANATION.md                          # Student learning guide (Auth + MySQLi vs PDO)
├── assignment-01-php-login-system/         # Assignment 01: Login & Registration System
│   ├── database.sql                        # php_login_system DB & users table
│   ├── db.php                              # Procedural MySQLi connection & is_logged_in()
│   ├── style.css                           # Responsive blue-themed auth & dashboard CSS3
│   ├── index.php                           # Redirects to dashboard.php or login.php
│   ├── register.php                        # User registration with password_hash()
│   ├── login.php                           # Login verification with password_verify()
│   ├── dashboard.php                       # Protected user profile dashboard
│   └── logout.php                          # Session destruction & safe logout
├── assignment-02-student-crud-mysqli/      # Assignment 02: Student CRUD (Procedural MySQLi)
│   ├── database.sql                        # student_management DB & sample students
│   ├── db.php                              # Procedural MySQLi connection & escape_html()
│   ├── style.css                           # Responsive indigo-themed CRUD dashboard CSS3
│   ├── index.php                           # Read all students dashboard
│   ├── create.php                          # Create student form & handler
│   ├── edit.php                            # Pre-filled edit form
│   ├── update.php                          # Update student POST handler
│   └── delete.php                          # Delete student POST handler
└── assignment-03-student-crud-pdo/         # Assignment 03: Student CRUD (PHP PDO)
    ├── database.sql                        # student_management DB & sample students
    ├── db.php                              # PDO connection (DSN, options) & escape_html()
    ├── style.css                           # Responsive teal-themed CRUD dashboard CSS3
    ├── index.php                           # Read all students dashboard using PDO
    ├── create.php                          # Create student form & PDO handler
    ├── edit.php                            # Pre-filled edit form using PDO
    ├── update.php                          # Update student PDO POST handler
    └── delete.php                          # Delete student PDO POST handler
```

---

## Database Setup

1. Start **Apache** and **MySQL** in the **XAMPP Control Panel**.
2. Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
3. Import the SQL files:
   - For **Assignment 01**, import `assignment-01-php-login-system/database.sql` (creates database `php_login_system` and table `users`).
   - For **Assignments 02 & 03**, import `assignment-02-student-crud-mysqli/database.sql` (creates database `student_management` and table `students`, shared by both CRUD projects).
4. *(Optional)* If your MySQL `root` user has a password, update `$db_pass` inside each assignment's `db.php`.

---

## How to Run in XAMPP

1. Copy all three assignment folders into your XAMPP `htdocs` directory (e.g., `C:\xampp\htdocs\` or `D:\xampp\htdocs\`):
   - `assignment-01-php-login-system`
   - `assignment-02-student-crud-mysqli`
   - `assignment-03-student-crud-pdo`
2. Open each project in your browser:
   - **Assignment 01 (Login System):** `http://localhost/assignment-01-php-login-system/`
   - **Assignment 02 (Student CRUD — MySQLi):** `http://localhost/assignment-02-student-crud-mysqli/`
   - **Assignment 03 (Student CRUD — PDO):** `http://localhost/assignment-03-student-crud-pdo/`
