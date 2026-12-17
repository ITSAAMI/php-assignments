<?php
/**
 * db.php
 * Reusable database connection and session helpers using Procedural PHP & MySQLi.
 */

// Start session so login state and flash messages persist across requests
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Disable automatic MySQLi exceptions (PHP 8.1+) so procedural error checks work cleanly
mysqli_report(MYSQLI_REPORT_OFF);

// Default XAMPP MySQL database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'php_login_system';

// Create procedural MySQLi connection
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

// Set UTF-8 character encoding
mysqli_set_charset($conn, 'utf8mb4');

/**
 * Safely escape text before outputting it in HTML to prevent XSS attacks.
 *
 * @param string $value
 * @return string
 */
function escape_html($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Check whether a user is currently authenticated.
 *
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}
?>
