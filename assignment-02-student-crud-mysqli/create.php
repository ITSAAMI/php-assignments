<?php
/**
 * create.php
 * Displays the Add Student form and handles inserting a new student (CREATE operation).
 */

require_once 'db.php';

// Initialize form fields and error list
$name = '';
$email = '';
$phone = '';
$address = '';
$errors = [];

// Process form submission when POST request is received
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';

    // Validate Name
    if ($name === '') {
        $errors[] = 'Student name is required.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Student name must be between 2 and 100 characters.';
    }

    // Validate Email
    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strlen($email) > 150) {
        $errors[] = 'Email address cannot exceed 150 characters.';
    }

    // Validate Phone
    if ($phone === '') {
        $errors[] = 'Phone number is required.';
    } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors[] = 'Phone number must be 7 to 20 characters and contain only digits, spaces, +, -, or parentheses.';
    }

    // Validate Address
    if ($address === '') {
        $errors[] = 'Address is required.';
    } elseif (strlen($address) > 255) {
        $errors[] = 'Address cannot exceed 255 characters.';
    }

    // Insert into database if all validations pass
    if (empty($errors)) {
        $sql = "INSERT INTO students (name, email, phone, address) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssss', $name, $email, $phone, $address);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($conn);

                $_SESSION['success'] = 'Student added successfully!';
                header('Location: index.php');
                exit;
            } else {
                // Error code 1062 indicates a duplicate entry for the UNIQUE email column
                if (mysqli_errno($conn) === 1062) {
                    $errors[] = 'A student with this email address already exists.';
                } else {
                    $errors[] = 'Failed to save student record. Please try again.';
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $errors[] = 'Database error while preparing the insert statement.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">Student Management System</a>
            <div class="nav-links">
                <a href="index.php" class="nav-link">Dashboard</a>
                <a href="create.php" class="nav-link active">+ Add Student</a>
            </div>
        </div>
    </nav>

    <main class="container">
        <header class="page-header">
            <div>
                <h1 class="page-title">Add New Student</h1>
                <p class="page-subtitle">Fill in the details below to register a new student.</p>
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

        <!-- Add Student Form -->
        <section class="card form-card">
            <form action="create.php" method="POST">
                <div class="form-group">
                    <label for="name">Full Name <span class="required-star">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="100"
                        placeholder="e.g. Ayesha Khan"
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
                        placeholder="e.g. ayesha.khan@example.com"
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
                        placeholder="e.g. +1 555-0101"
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
                        placeholder="Enter street address, city, etc."
                        required
                    ><?php echo escape_html($address); ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Student</button>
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
