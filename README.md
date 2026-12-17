# Student Management System — Assignment 02

A clean, beginner-friendly **Student Management System (CRUD)** repository containing **two complete standalone PHP + MySQL implementations** with identical functionality:

1. **`student-management/`** — Built using **Core Procedural PHP + MySQLi**
2. **`student-management-pdo/`** — Built using **PHP PDO (PHP Data Objects)**

> **New to PHP & MySQL?** Read **[EXPLANATION.md](EXPLANATION.md)** for a step-by-step student guide comparing Procedural MySQLi vs PDO, prepared statements, XSS protection, and the Post/Redirect/Get pattern.

## Tech Stack

- **Frontend:** HTML5, CSS3 (responsive layout, custom stylesheets)
- **Backend:** Core Procedural PHP (`MySQLi`) & PHP `PDO`
- **Database:** MySQL / MariaDB
- **Local Server:** XAMPP (Apache + MySQL + phpMyAdmin)

## Features (Both Projects)

- **Create (`create.php`):** Add new students (`Name`, `Email`, `Phone`, `Address`) with server-side validation, sticky form values, duplicate-email protection, and prepared statements.
- **Read (`index.php`):** Responsive dashboard showing total student count, database status, flash notifications, and a clean student records table.
- **Update (`edit.php` & `update.php`):** Pre-filled edit form with prepared statements, validation, and session-flashed error/input preservation.
- **Delete (`delete.php`):** Secure `POST`-based record deletion with a JavaScript confirmation dialog and affected-row checks.
- **Security:** Output escaping via `escape_html()` (`htmlspecialchars`), prepared statements for all user inputs, and session-based success/error flash messages.

## Project Structure

```text
CRUD/
├── .gitignore
├── README.md
├── EXPLANATION.md                 # Beginner-friendly MySQLi vs PDO study guide
├── student-management/            # Project 1: Procedural PHP + MySQLi
│   ├── database.sql               # Database schema & sample seed records
│   ├── db.php                     # Procedural MySQLi connection & escape_html()
│   ├── style.css                  # Responsive CSS3 stylesheet (indigo theme)
│   ├── index.php                  # Dashboard & Read view
│   ├── create.php                 # Add Student form & insert handler
│   ├── edit.php                   # Edit Student pre-filled form
│   ├── update.php                 # Update Student POST handler
│   └── delete.php                 # Delete Student POST handler
└── student-management-pdo/        # Project 2: PHP PDO
    ├── database.sql               # Database schema & sample seed records
    ├── db.php                     # PDO connection (DSN, options) & escape_html()
    ├── style.css                  # Responsive CSS3 stylesheet (teal theme)
    ├── index.php                  # Dashboard & Read view using PDO
    ├── create.php                 # Add Student form & PDO insert handler
    ├── edit.php                   # Edit Student pre-filled form using PDO
    ├── update.php                 # Update Student PDO POST handler
    └── delete.php                 # Delete Student PDO POST handler
```

## Database Setup (`database.sql`)

Both projects share the same schema (importing `database.sql` once sets up the database for both):

```sql
CREATE DATABASE IF NOT EXISTS student_management
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE student_management;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO students (name, email, phone, address) VALUES
('Ayesha Khan', 'ayesha.khan@example.com', '+1 555-0101', '123 Maple Street, Springfield'),
('Daniel Rivera', 'daniel.rivera@example.com', '+1 555-0102', '456 Oak Avenue, Austin'),
('Priya Sharma', 'priya.sharma@example.com', '+1 555-0103', '789 Pine Road, Seattle');
```

## How to Run in XAMPP

1. **Copy both folders** (`student-management` and `student-management-pdo`) into your XAMPP `htdocs` directory (e.g., `C:\xampp\htdocs\` or `D:\xampp\htdocs\`).
2. **Start Apache and MySQL** in the XAMPP Control Panel.
3. **Import the database:**
   - Open `http://localhost/phpmyadmin`
   - Import `database.sql` from either project folder (or run the SQL above in the **SQL** tab).
4. *(Optional)* If your MySQL `root` account has a password, update `$db_pass` in each project's `db.php`.
5. **Open either application** in your browser:
   - **Procedural MySQLi version:** `http://localhost/student-management/`
   - **PHP PDO version:** `http://localhost/student-management-pdo/`
