<?php
/**
 * dashboard.php
 * Protected user dashboard accessible only after authentication.
 */

require_once 'db.php';

// Authentication guard: redirect unauthenticated visitors to login.php
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to access the dashboard.';
    mysqli_close($conn);
    header('Location: login.php');
    exit;
}

// Retrieve and clear any flash success message
$success_message = '';
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : '';
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';
$user_email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';
$user_created_at = isset($_SESSION['user_created_at']) ? $_SESSION['user_created_at'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - PHP Login System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="dashboard.php" class="nav-brand">PHP Login System</a>
            <div class="nav-links">
                <span class="nav-user">Signed in as <strong><?php echo escape_html($user_name); ?></strong></span>
                <form action="logout.php" method="POST" class="inline-form">
                    <button type="submit" class="btn btn-danger btn-sm">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container">
        <header class="page-header">
            <div>
                <h1 class="page-title">User Dashboard</h1>
                <p class="page-subtitle">You are securely authenticated via PHP sessions.</p>
            </div>
        </header>

        <?php if ($success_message !== ''): ?>
            <div class="alert alert-success" role="status">
                <?php echo escape_html($success_message); ?>
            </div>
        <?php endif; ?>

        <section class="dashboard-card">
            <h2>Account Information</h2>
            <div class="profile-grid">
                <div class="profile-item">
                    <span class="profile-label">User ID</span>
                    <span class="profile-value">#<?php echo escape_html($user_id); ?></span>
                </div>

                <div class="profile-item">
                    <span class="profile-label">Full Name</span>
                    <span class="profile-value"><?php echo escape_html($user_name); ?></span>
                </div>

                <div class="profile-item">
                    <span class="profile-label">Email Address</span>
                    <span class="profile-value"><?php echo escape_html($user_email); ?></span>
                </div>

                <div class="profile-item">
                    <span class="profile-label">Member Since</span>
                    <span class="profile-value"><?php echo escape_html($user_created_at); ?></span>
                </div>

                <div class="profile-item">
                    <span class="profile-label">Session Status</span>
                    <span class="status-badge">Active</span>
                </div>
            </div>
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
