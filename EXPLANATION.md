# Student Guide: PHP Authentication & CRUD (MySQLi vs PDO)

Welcome! This guide explains all **three PHP & MySQL assignments** in this repository so beginners can understand not just *what* the code does, but *why* each security and architecture choice is used.

---

## Part 1 — Assignment 01: PHP Login & Registration System (`assignment-01-php-login-system/`)

Assignment 01 uses **Core Procedural PHP + MySQLi** to implement user registration, login, a protected dashboard, and logout.

### 1.1 Never Store Plain-Text Passwords (`password_hash` & `password_verify`)
Storing a user's password as plain text in MySQL is a major security risk. Instead:

- **During Registration (`register.php`):**
  ```php
  $hashed_password = password_hash($password, PASSWORD_DEFAULT);
  ```
  `password_hash()` uses strong one-way hashing (bcrypt/argon2) with an automatic random salt. You cannot "decrypt" it back to the original password.

- **During Login (`login.php`):**
  ```php
  if ($user && password_verify($password, $user['password'])) { ... }
  ```
  `password_verify()` safely checks whether the typed password matches the stored hash in the database.

### 1.2 Sessions & Preventing Session Fixation (`session_regenerate_id`)
HTTP is stateless—each page request forgets who you are unless the server remembers you with a **PHP Session** (`session_start()` in `db.php`).

- When login succeeds in `login.php`, we call:
  ```php
  session_regenerate_id(true);
  ```
  This creates a brand-new session ID and deletes the old one, protecting against **session fixation** attacks.
- We then store safe user details in `$_SESSION['user_id']`, `$_SESSION['user_name']`, `$_SESSION['user_email']`, and `$_SESSION['user_created_at']`.

### 1.3 Protecting Pages with an Auth Guard (`dashboard.php`)
At the very top of `dashboard.php`, we call `is_logged_in()` (defined in `db.php`):
```php
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to access the dashboard.';
    mysqli_close($conn);
    header('Location: login.php');
    exit;
}
```
If someone tries to visit `dashboard.php` directly without logging in, they are immediately redirected to `login.php`.

### 1.4 Clean Logout (`logout.php`)
Simply calling `unset($_SESSION['user_id'])` is not enough for a clean logout. `logout.php` does three things:
1. Clears `$_SESSION = []`.
2. Destroys the server session with `session_destroy()`.
3. Starts a fresh session (`session_start()`) with a new session ID (`session_regenerate_id(true)`) solely to display `"You have been logged out successfully."` on `login.php`.

---

## Part 2 — Assignments 02 & 03: Student CRUD (Procedural MySQLi vs PHP PDO)

Assignments 02 and 03 build the **exact same Student Management System** in two ways so you can compare them directly:

1. **`assignment-02-student-crud-mysqli/`** — Built with **Core Procedural PHP + MySQLi** (indigo theme).
2. **`assignment-03-student-crud-pdo/`** — Built with **PHP PDO (PHP Data Objects)** (teal theme).

### 2.1 What is CRUD?

| Letter | Operation | HTTP / Form Action | SQL Command | File in Project |
| :--- | :--- | :--- | :--- | :--- |
| **C** | **Create** | `POST` form submission | `INSERT INTO students ...` | `create.php` |
| **R** | **Read** | `GET` page load | `SELECT ... FROM students` | `index.php` |
| **U** | **Update** | `GET` (`edit.php`) + `POST` (`update.php`) | `UPDATE students SET ... WHERE id = ?` | `edit.php`, `update.php` |
| **D** | **Delete** | `POST` form with JS confirm | `DELETE FROM students WHERE id = ?` | `delete.php` |

### 2.2 Procedural MySQLi vs PHP PDO — Key Differences

| Feature | Procedural MySQLi (`assignment-02-student-crud-mysqli/`) | PHP PDO (`assignment-03-student-crud-pdo/`) |
| :--- | :--- | :--- |
| **Database Support** | MySQL / MariaDB only | 12+ databases (MySQL, PostgreSQL, SQLite, SQL Server, etc.) |
| **Coding Style** | Pure functions (`mysqli_connect()`, `mysqli_prepare()`) | Light object methods (`new PDO()`, `$pdo->prepare()`) |
| **Placeholders** | Positional `?` only | Named `:name` (easier to read) or positional `?` |
| **Binding Parameters** | Requires type string (`'ssssi'`) in `mysqli_stmt_bind_param()` | Pass an associative array directly to `$stmt->execute([...])` |
| **Fetching All Rows** | Loop with `while ($row = mysqli_fetch_assoc($result))` | One line: `$students = $stmt->fetchAll()` |
| **Fetching One Row** | `mysqli_stmt_get_result($stmt)` + `mysqli_fetch_assoc()` | `$student = $stmt->fetch()` |
| **Error Handling** | `mysqli_report(MYSQLI_REPORT_OFF)` + `if (!$stmt)` checks | `try { ... } catch (PDOException $e)` |
| **Duplicate Email Check** | `mysqli_errno($conn) === 1062` | `(string) $e->getCode() === '23000'` |
| **Affected Rows** | `mysqli_stmt_affected_rows($stmt)` | `$stmt->rowCount()` |
| **Closing Connection** | `mysqli_close($conn);` | `$pdo = null;` |

### 2.3 File-by-File Side-by-Side Walkthrough

#### A. Database Connection (`db.php`)

**Procedural MySQLi (`assignment-02-student-crud-mysqli/db.php`):**
```php
mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect('localhost', 'root', '', 'student_management');
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');
```
- `mysqli_report(MYSQLI_REPORT_OFF)` stops PHP 8.1+ from throwing unhandled exceptions so `if (!$conn)` and `mysqli_errno()` checks work cleanly.

**PHP PDO (`assignment-03-student-crud-pdo/db.php`):**
```php
$dsn = "mysql:host=localhost;dbname=student_management;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
try {
    $pdo = new PDO($dsn, 'root', '', $options);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}
```
- `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` throws a `PDOException` on SQL failures so we handle errors in `try / catch`.
- `PDO::ATTR_EMULATE_PREPARES => false` ensures MySQL executes native prepared statements.

#### B. Reading Records (`index.php`)

**MySQLi:**
```php
$sql = "SELECT id, name, email, phone, address, created_at FROM students ORDER BY id DESC";
$result = mysqli_query($conn, $sql);
$total_students = mysqli_num_rows($result);
while ($student = mysqli_fetch_assoc($result)) { ... }
```

**PDO:**
```php
$sql = "SELECT id, name, email, phone, address, created_at FROM students ORDER BY id DESC";
$stmt = $pdo->query($sql);
$students = $stmt->fetchAll();
$total_students = count($students);
foreach ($students as $student) { ... }
```

#### C. Creating a Student (`create.php`)

**MySQLi (Positional `?` + type string `'ssss'`):**
```php
$sql = "INSERT INTO students (name, email, phone, address) VALUES (?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ssss', $name, $email, $phone, $address);
mysqli_stmt_execute($stmt);
```

**PDO (Named `:placeholders` + array):**
```php
$sql = "INSERT INTO students (name, email, phone, address) VALUES (:name, :email, :phone, :address)";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':name'    => $name,
    ':email'   => $email,
    ':phone'   => $phone,
    ':address' => $address,
]);
```

#### D. Editing & Updating (`edit.php` and `update.php`)
1. `edit.php` (`GET`) validates `?id=...`, fetches the existing student via prepared statement, and pre-fills the form.
2. `update.php` (`POST`) validates inputs and runs `UPDATE students SET ... WHERE id = ...`. If validation fails or a duplicate email is entered, it stores `$_SESSION['errors']` and `$_SESSION['old']` and redirects back to `edit.php?id=...`.

#### E. Deleting a Student (`delete.php`)

**MySQLi:**
```php
$stmt = mysqli_prepare($conn, "DELETE FROM students WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
if (mysqli_stmt_affected_rows($stmt) > 0) { ... }
```

**PDO:**
```php
$stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
$stmt->execute([':id' => $id]);
if ($stmt->rowCount() > 0) { ... }
```

---

## Part 3 — Core Web Security & Architecture Concepts

1. **Prepared Statements (Preventing SQL Injection):** Never interpolate `$_POST` or `$_GET` variables directly inside SQL strings. Prepared statements keep SQL commands and user data strictly separated.
2. **Output Escaping (Preventing XSS):** All user-supplied values printed in HTML pass through `escape_html($value)` (`htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')`).
3. **Why Delete & Logout Use `POST` Instead of `GET`:** Links (`GET`) can be triggered accidentally by browser prefetching or crawlers. Using `<form method="POST">` protects state-changing actions.
4. **Post / Redirect / Get (PRG) & Flash Messages:** Storing a message in `$_SESSION['success']` and redirecting via `header('Location: ...')` prevents duplicate form submissions when refreshing the browser.

---

## Part 4 — Assignment 04: PHP REST, Login & Payment APIs (`assignment-04-php-rest-payment-api/`)

Unlike Assignments 01–03 (which render full HTML pages), Assignment 04 builds **JSON REST APIs** that any frontend (JavaScript `fetch()`, mobile apps, or PHP `cURL`) can consume:

1. **Login / Bearer Token Auth (`api/auth.php`):** Instead of browser-only PHP sessions, `register` and `login` issue a random 64-character `Bearer` token stored in `api_tokens`. Protected endpoints call `require_auth_user($pdo)` to verify `Authorization: Bearer <token>`, and `logout` deletes the token.
2. **Payment Gateway API (`api/payments.php`):** Simulates real-world checkout gateways (like Stripe, PayPal, JazzCash, and EasyPaisa) with `POST` charges (`201 Created` or `402 Payment Required` when declined), `GET` transaction history, and `POST ?action=refund`.
3. **Useful Utility APIs (`api/tools.php`) & PHP `cURL` Client (`curl_client_example.php`):** Demonstrates public health checks, currency conversion, and how server-side PHP calls external REST APIs using `curl_init()`.

> For full endpoint tables, HTTP status codes, real-world API categories (Email, SMS/WhatsApp, Maps, AI, OAuth, Shipping), and `curl` examples, see **[assignment-04-php-rest-payment-api/API_GUIDE.md](assignment-04-php-rest-payment-api/API_GUIDE.md)**.

---

## Part 5 — Practice Exercises for Students

1. **Remember Me / Last Login (Assignment 01):** Add a `last_login TIMESTAMP NULL` column to `users` and update it inside `login.php` on successful login.
2. **Protect CRUD with Login (Assignments 01 + 02/03):** Combine Assignment 01's session check (`is_logged_in()`) with Assignment 02 or 03 so only logged-in users can view, add, edit, or delete students.
3. **Add Live Search (Assignments 02 & 03):** Add a search box on `index.php` (`GET ?q=...`) and filter students using `LIKE` inside a prepared statement.
4. **Add a New Column:** Add a `department` column to `students` and update `create.php`, `edit.php`, `update.php`, and `index.php`.
