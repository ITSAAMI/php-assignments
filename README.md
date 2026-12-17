# Student Management System — Assignment 02

A clean, beginner-friendly **Student Management System (CRUD)** built with **Core Procedural PHP**, **MySQLi**, **HTML5**, and **CSS3** (no frameworks, no OOP, no PDO).

## Tech Stack

- **Frontend:** HTML5, CSS3 (responsive layout, custom stylesheet)
- **Backend:** Core Procedural PHP
- **Database:** MySQL / MariaDB via `MySQLi` (procedural functions & prepared statements)
- **Local Server:** XAMPP (Apache + MySQL + phpMyAdmin)

## Features

- **Create (`create.php`):** Add new students (`Name`, `Email`, `Phone`, `Address`) with server-side input validation, sticky form values, duplicate-email protection, and prepared statements.
- **Read (`index.php`):** Responsive dashboard showing total student count, database connection status, flash notifications, and a clean student records table.
- **Update (`edit.php` & `update.php`):** Pre-filled edit form with prepared statements, server-side validation, and session-flashed error/input preservation.
- **Delete (`delete.php`):** Secure `POST`-based record deletion with a JavaScript confirmation dialog and `mysqli_stmt_affected_rows()` verification.
- **Security & UX:** Output escaping via `escape_html()` (`htmlspecialchars`), prepared statements for all user inputs, and session-based success/error flash messages.

## Project Structure

```text
CRUD/
├── .gitignore
├── README.md
└── student-management/
    ├── database.sql   # Database schema & sample seed records
    ├── db.php         # Reusable procedural MySQLi connection & escape_html() helper
    ├── style.css      # Responsive CSS3 dashboard & form stylesheet
    ├── index.php      # Dashboard & Read view (all students table)
    ├── create.php     # Add Student form & insert handler
    ├── edit.php       # Edit Student pre-filled form
    ├── update.php     # Update Student POST handler
    └── delete.php     # Delete Student POST handler
```

## Database Setup (`student-management/database.sql`)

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

1. **Copy the app folder** `student-management` into your XAMPP `htdocs` directory (e.g., `C:\xampp\htdocs\student-management` or `D:\xampp\htdocs\student-management`).
2. **Start Apache and MySQL** in the XAMPP Control Panel.
3. **Import the database:**
   - Open `http://localhost/phpmyadmin`
   - Import `student-management/database.sql` (or run the SQL above in the **SQL** tab).
4. *(Optional)* If your MySQL `root` account has a password, update `$db_pass` in `student-management/db.php`.
5. **Open the application** in your browser:
   - `http://localhost/student-management/`
