<?php
/**
 * index.php
 * Main dashboard page (READ operation) displaying all student records.
 */

require_once 'db.php';

// Retrieve and clear any temporary flash messages from the session
$success_message = '';
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}

$error_message = '';
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Fetch all students from the database (newest first) using procedural mysqli_query()
$sql = "SELECT id, name, email, phone, address, created_at FROM students ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    $error_message = 'Failed to load student records from the database.';
    $total_students = 0;
} else {
    $total_students = mysqli_num_rows($result);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">Student Management System</a>
            <div class="nav-links">
                <a href="index.php" class="nav-link active">Dashboard</a>
                <a href="create.php" class="nav-link">+ Add Student</a>
            </div>
        </div>
    </nav>

    <!-- Main Dashboard Content -->
    <main class="container">
        <header class="page-header">
            <div>
                <h1 class="page-title">Student Dashboard</h1>
                <p class="page-subtitle">View, add, update, and manage student records.</p>
            </div>
            <a href="create.php" class="btn btn-primary">+ Add Student</a>
        </header>

        <!-- Summary Stats -->
        <section class="stats-row" aria-label="Overview statistics">
            <div class="stat-card">
                <span class="stat-label">Total Students</span>
                <span class="stat-value"><?php echo escape_html($total_students); ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Database Status</span>
                <span class="stat-badge">Connected (MySQLi)</span>
            </div>
        </section>

        <!-- Success & Error Messages -->
        <?php if ($success_message !== ''): ?>
            <div class="alert alert-success" role="status">
                <?php echo escape_html($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message !== ''): ?>
            <div class="alert alert-error" role="alert">
                <?php echo escape_html($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Student Records Table -->
        <section class="card">
            <?php if ($result && $total_students > 0): ?>
                <div class="table-responsive">
                    <table class="student-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($student = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td>#<?php echo escape_html($student['id']); ?></td>
                                    <td class="student-name"><?php echo escape_html($student['name']); ?></td>
                                    <td><?php echo escape_html($student['email']); ?></td>
                                    <td><?php echo escape_html($student['phone']); ?></td>
                                    <td><?php echo escape_html($student['address']); ?></td>
                                    <td>
                                        <div class="actions">
                                            <a href="edit.php?id=<?php echo escape_html($student['id']); ?>" class="btn btn-edit btn-sm">Edit</a>
                                            <form action="delete.php" method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this student?');">
                                                <input type="hidden" name="id" value="<?php echo escape_html($student['id']); ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No Students Found</h3>
                    <p>There are currently no student records in the database.</p>
                    <a href="create.php" class="btn btn-primary">+ Add Your First Student</a>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="footer">
        Student Management System &bull; Procedural PHP &amp; MySQLi CRUD
    </footer>
</body>
</html>
<?php
if ($result) {
    mysqli_free_result($result);
}
mysqli_close($conn);
?>
