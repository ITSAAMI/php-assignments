# Student Guide: Procedural MySQLi vs PHP PDO (CRUD Explained)

Welcome! This repository contains **two complete versions** of the exact same **Student Management System** so you can learn and compare the two standard ways PHP connects to a MySQL database:

1. **`student-management/`** — Built with **Core Procedural PHP + MySQLi** (indigo theme).
2. **`student-management-pdo/`** — Built with **PHP PDO (PHP Data Objects)** (teal theme).

Both projects share the same database (`student_management`), table (`students`), HTML forms, validation rules, and features.

---

## 1. What is CRUD?

Every database-driven web application revolves around four core operations called **CRUD**:

| Letter | Operation | HTTP / Form Action | SQL Command | File in Project |
| :--- | :--- | :--- | :--- | :--- |
| **C** | **Create** | `POST` form submission | `INSERT INTO students ...` | `create.php` |
| **R** | **Read** | `GET` page load | `SELECT ... FROM students` | `index.php` |
| **U** | **Update** | `GET` (`edit.php`) + `POST` (`update.php`) | `UPDATE students SET ... WHERE id = ?` | `edit.php`, `update.php` |
| **D** | **Delete** | `POST` form with JS confirm | `DELETE FROM students WHERE id = ?` | `delete.php` |

---

## 2. Procedural MySQLi vs PHP PDO — Key Differences

| Feature | Procedural MySQLi (`student-management/`) | PHP PDO (`student-management-pdo/`) |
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

---

## 3. File-by-File Side-by-Side Walkthrough

### A. Database Connection (`db.php`)

**Procedural MySQLi (`student-management/db.php`):**
```php
mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect('localhost', 'root', '', 'student_management');
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');
```
- Uses `mysqli_connect()` and checks `if (!$conn)` manually.
- `mysqli_report(MYSQLI_REPORT_OFF)` prevents PHP 8.1+ from throwing unhandled exceptions so `if (!$conn)` and `mysqli_errno()` work cleanly.

**PHP PDO (`student-management-pdo/db.php`):**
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
- Uses a **DSN** string (`mysql:host=...;dbname=...;charset=utf8mb4`).
- `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` makes PDO throw a `PDOException` whenever a query fails, which we catch with `try / catch`.
- `PDO::ATTR_EMULATE_PREPARES => false` ensures MySQL runs true native prepared statements.

---

### B. Reading Records (`index.php`)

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
- Both queries contain no user input, so running `mysqli_query()` / `$pdo->query()` directly is safe.

---

### C. Creating a Student (`create.php`)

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
- Notice how PDO's named placeholders (`:name`, `:email`, etc.) remove the need to count `?` marks or track `'ssss'` type letters!

---

### D. Editing & Updating (`edit.php` and `update.php`)

Why are `edit.php` and `update.php` two separate files?
1. **`edit.php` (`GET`)** validates `?id=...`, fetches the existing student from MySQL using a prepared statement (`WHERE id = ?` / `WHERE id = :id`), and displays the pre-filled HTML form.
2. **`update.php` (`POST`)** receives the submitted form, validates all fields, executes `UPDATE students SET ... WHERE id = ...`, and redirects.
   - If validation fails or the email already exists, `update.php` stores the error messages in `$_SESSION['errors']` and the typed form values in `$_SESSION['old']`, then redirects back to `edit.php?id=...` so the user does not lose what they typed.

---

### E. Deleting a Student (`delete.php`)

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

## 4. Essential Security & Architecture Concepts

1. **Prepared Statements (Preventing SQL Injection)**
   - Never put `$_POST['name']` or `$_GET['id']` directly inside a SQL string (like `"WHERE id = $id"`).
   - Prepared statements send the SQL structure and user data separately, so malicious input like `' OR '1'='1` is treated strictly as plain text, never executable SQL.

2. **Output Escaping (Preventing XSS)**
   - Whenever printing database data or user input into HTML, wrap it in `escape_html($value)`:
     ```php
     htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
     ```
   - This converts `<script>` into harmless text `&lt;script&gt;` so attackers cannot inject JavaScript into your dashboard.

3. **Why Delete Uses `POST` Instead of `GET`**
   - Using `<a href="delete.php?id=5">` (a `GET` link) is dangerous because browser prefetchers, search bots, or accidental link clicks could delete data.
   - Instead, both projects use a `<form action="delete.php" method="POST">` with a JavaScript confirmation prompt (`onsubmit="return confirm(...);"`), and `delete.php` rejects non-`POST` requests.

4. **Post / Redirect / Get (PRG) & Session Flash Messages**
   - After a successful `INSERT`, `UPDATE`, or `DELETE`, we save a message in `$_SESSION['success']`, call `header('Location: index.php')`, and `exit`.
   - `index.php` reads and `unset()`s the session message once. This prevents the browser's *"Confirm Form Resubmission"* popup when you refresh the page.

---

## 5. Common XAMPP Troubleshooting

- **Database connection failed / MySQL refused connection:** Make sure **MySQL** is started in the XAMPP Control Panel.
- **Unknown database `'student_management'`:** Open `http://localhost/phpmyadmin` and import `database.sql` from either project folder.
- **Duplicate email error (`1062` / `23000`):** The `email` column has a `UNIQUE` constraint, so two students cannot share the same email address.
- **Port 80 already in use:** Stop conflicting services (like IIS or another web server) or check Apache's port in XAMPP `httpd.conf`.

---

## 6. Practice Exercises for Students

Try these small challenges to test your understanding in both projects:

1. **Add a New Field (`department` or `roll_number`):**
   - Add the column in `database.sql` / phpMyAdmin (`ALTER TABLE students ADD ...`).
   - Add the input field in `create.php` and `edit.php`, validate it in `create.php` and `update.php`, and display it in `index.php`.
2. **Add Live Search:**
   - Add a search input on `index.php` (`GET ?q=...`) and filter students with `WHERE name LIKE ? OR email LIKE ?` using a prepared statement.
3. **Add Pagination:**
   - Show 5 students per page using `LIMIT` and `OFFSET` in `index.php`.
4. **Compare Error Handling:**
   - Temporarily misspell a column name in `index.php` in both projects to see how `mysqli_query()` returns `false` while PDO throws a `PDOException`.
