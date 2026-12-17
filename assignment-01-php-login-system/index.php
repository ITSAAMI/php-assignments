<?php
/**
 * index.php
 * Entry point that redirects users to the dashboard if logged in, or to login.php otherwise.
 */

require_once 'db.php';

$redirect_target = is_logged_in() ? 'dashboard.php' : 'login.php';
mysqli_close($conn);
header('Location: ' . $redirect_target);
exit;
?>
