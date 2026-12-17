<?php
/**
 * db.php
 * Reusable database connection and helpers using PHP Data Objects (PDO).
 */

// Start session so we can store temporary success/error flash messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Default XAMPP MySQL database configuration
$db_host = 'localhost';
$db_name = 'student_management';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

// Data Source Name (DSN) tells PDO which driver, host, database, and charset to use
$dsn = "mysql:host=$db_host;dbname=$db_name;charset=$db_charset";

// PDO options for security, clean error handling, and associative array results
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw PDOException on database errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch rows as associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Use real native prepared statements
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

/**
 * Safely escape text before outputting it in HTML to prevent XSS attacks.
 *
 * @param string $value
 * @return string
 */
function escape_html($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
