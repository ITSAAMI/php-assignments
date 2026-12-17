<?php
/**
 * edit.php
 * Fetches an existing student by ID and displays a pre-filled form to edit their details.
 */

require_once 'db.php';

// Validate the student ID passed in the URL query string (?id=...)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    $_SESSION['error'] = 'Invalid student ID.';
    mysqli_close($conn);
    header('Location: index.php');
    exit;
}

// Fetch the existing student record using a procedural prepared statement
$sql = "SELECT id, name, email, phone, address FROM students WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
$student = null;

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $id);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            $student = mysqli_fetch_assoc($result);
            mysqli_free_result($result);
        }
    }
    mysqli_stmt_close($stmt);
}

// Redirect back if the student record does not exist
if (!$student) {
    $_SESSION['error'] = 'Student record not found.';
    mysqli_close($conn);
    header('Location: index.php');
    exit;
}

// Check if update.php redirected back with validation errors or old input
$errors = [];
if (isset($_SESSION['errors'])) {
    $errors = $_SESSION['errors'];
    unset($_SESSION['errors']);
}

$old = null;
if (isset($_SESSION['old'])) {
    $old = $_SESSION['old'];
    unset($_SESSION['old']);
}

$name = ($old !== null && isset($old['name'])) ? $old['name'] : $student['name'];
$email = ($old !== null && isset($old['email'])) ? $old['email'] : $student['email'];
$phone = ($old !== null && isset($old['phone'])) ? $old['phone'] : $student['phone'];
$address = ($old !== null && isset($old['address'])) ? $old['address'] : $student['address'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">Student Management System</a>
            <div class="nav-links">
                <a href="index.php" class="nav-link">Dashboard</a>
                <a href="create.php" class="nav-link">+ Add Student</a>
            </div>
        </div>
    </nav>

    <main class="container">
        <header class="page-header">
            <div>
                <h1 class="page-title">Edit Student</h1>
                <p class="page-subtitle">Update details for student ID #<?php echo escape_html($student['id']); ?>.</p>
            </div>
            <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
        </header>

        <!-- Validation Errors -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <strong>Please fix the following errors:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo escape_html($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Edit Student Form (submits to update.php) -->
        <section class="card form-card">
            <form action="update.php" method="POST">
                <input type="hidden" name="id" value="<?php echo escape_html($student['id']); ?>">

                <div class="form-group">
                    <label for="name">Full Name <span class="required-star">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="100"
                        value="<?php echo escape_html($name); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address <span class="required-star">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="150"
                        value="<?php echo escape_html($email); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number <span class="required-star">*</span></label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        maxlength="20"
                        value="<?php echo escape_html($phone); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="address">Address <span class="required-star">*</span></label>
                    <textarea
                        id="address"
                        name="address"
                        maxlength="255"
                        required
                    ><?php echo escape_html($address); ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Student</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </section>
    </main>

    <footer class="footer">
        Student Management System &bull; Procedural PHP &amp; MySQLi CRUD
    </footer>
</body>
</html>
<?php
mysqli_close($conn);
?>
