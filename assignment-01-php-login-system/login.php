<?php
/**
 * login.php
 * Handles user login authentication with prepared statements and password_verify().
 */

require_once 'db.php';

// Redirect already-authenticated users to the dashboard
if (is_logged_in()) {
    mysqli_close($conn);
    header('Location: dashboard.php');
    exit;
}

// Retrieve and clear any temporary flash messages
$success_message = '';
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}

$errors = [];
if (isset($_SESSION['error'])) {
    $errors[] = $_SESSION['error'];
    unset($_SESSION['error']);
}

$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (empty($errors)) {
        $sql = "SELECT id, full_name, email, password, created_at FROM users WHERE email = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);

            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                $user = $result ? mysqli_fetch_assoc($result) : null;

                if ($result) {
                    mysqli_free_result($result);
                }

                if ($user && password_verify($password, $user['password'])) {
                    // Regenerate session ID to prevent session fixation attacks
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_created_at'] = $user['created_at'];
                    $_SESSION['success'] = 'Welcome back, ' . $user['full_name'] . '!';

                    mysqli_stmt_close($stmt);
                    mysqli_close($conn);

                    header('Location: dashboard.php');
                    exit;
                } else {
                    $errors[] = 'Invalid email or password.';
                }
            } else {
                $errors[] = 'Unable to verify credentials right now. Please try again.';
            }

            mysqli_stmt_close($stmt);
        } else {
            $errors[] = 'Database error while preparing login statement.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PHP Login System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">PHP Login System</a>
            <div class="nav-links">
                <a href="login.php" class="nav-link active">Login</a>
                <a href="register.php" class="nav-link">Register</a>
            </div>
        </div>
    </nav>

    <main class="auth-wrapper">
        <section class="auth-card">
            <header class="auth-header">
                <h1 class="auth-title">Welcome Back</h1>
                <p class="auth-subtitle">Sign in with your email and password to continue.</p>
            </header>

            <?php if ($success_message !== ''): ?>
                <div class="alert alert-success" role="status">
                    <?php echo escape_html($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" role="alert">
                    <?php if (count($errors) === 1): ?>
                        <?php echo escape_html($errors[0]); ?>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo escape_html($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="email">Email Address <span class="required-star">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="150"
                        placeholder="you@example.com"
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
                        placeholder="Enter your password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Log In</button>
            </form>

            <p class="auth-footer">
                Don't have an account? <a href="register.php">Create one here</a>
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
