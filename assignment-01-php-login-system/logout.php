<?php
/**
 * logout.php
 * Destroys the active user session and redirects back to the login page.
 */

require_once 'db.php';

// Clear all session variables
$_SESSION = [];

// Destroy the old session on the server
session_destroy();

// Start a fresh session with a new session ID to carry the logout flash message
session_start();
session_regenerate_id(true);
$_SESSION['success'] = 'You have been logged out successfully.';

mysqli_close($conn);
header('Location: login.php');
exit;
?>
