<?php
/**
 * register.php
 * Handles new user registration with validation, password hashing, and procedural MySQLi.
 */

require_once 'db.php';

// Redirect already-authenticated users to the dashboard
if (is_logged_in()) {
    mysqli_close($conn);
    header('Location: dashboard.php');
    exit;
}

$full_name = '';
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // Validate Full Name
    if ($full_name === '') {
        $errors[] = 'Full name is required.';
    } elseif (strlen($full_name) < 2 || strlen($full_name) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }

    // Validate Email
    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strlen($email) > 150) {
        $errors[] = 'Email address cannot exceed 150 characters.';
    }

    // Validate Password
    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    // Validate Confirm Password
    if ($confirm_password === '') {
        $errors[] = 'Please confirm your password.';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    // Insert new user if all validations pass
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sss', $full_name, $email, $hashed_password);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($conn);

                $_SESSION['success'] = 'Account created successfully! Please log in.';
                header('Location: login.php');
                exit;
            } else {
                if (mysqli_errno($conn) === 1062) {
                    $errors[] = 'An account with this email address already exists.';
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $errors[] = 'Database error while preparing registration statement.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - PHP Login System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">PHP Login System</a>
            <div class="nav-links">
                <a href="login.php" class="nav-link">Login</a>
                <a href="register.php" class="nav-link active">Register</a>
            </div>
        </div>
    </nav>

    <main class="auth-wrapper">
        <section class="auth-card">
            <header class="auth-header">
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Register a new user account to access the dashboard.</p>
            </header>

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

            <form action="register.php" method="POST">
                <div class="form-group">
                    <label for="full_name">Full Name <span class="required-star">*</span></label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        maxlength="100"
                        placeholder="e.g. Ayesha Khan"
                        value="<?php echo escape_html($full_name); ?>"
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
                        placeholder="e.g. ayesha@example.com"
                        value="<?php echo escape_html($email); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required-star">*</span></label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="6"
                        placeholder="Minimum 6 characters"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required-star">*</span></label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="6"
                        placeholder="Re-enter your password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Create Account</button>
            </form>

            <p class="auth-footer">
                Already have an account? <a href="login.php">Log in here</a>
            </p>
        </section>
    </main>

    <footer class="footer">
        Assignment 01 &bull; Procedural PHP &amp; MySQLi Login System
    </footer>
</body>
</html>
<?php
mysqli_close($conn);
?>
