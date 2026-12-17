<?php
/**
 * delete.php
 * Handles deleting a student record by ID using a PDO prepared statement.
 */

require_once 'db.php';

// Only allow POST requests for delete actions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid delete request.';
    $pdo = null;
    header('Location: index.php');
    exit;
}

// Validate student ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    $_SESSION['error'] = 'Invalid student ID.';
    $pdo = null;
    header('Location: index.php');
    exit;
}

// Delete the student record using a PDO prepared statement
try {
    $sql = "DELETE FROM students WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['success'] = 'Student deleted successfully!';
    } else {
        $_SESSION['error'] = 'Student record not found or already deleted.';
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Failed to delete student record. Please try again.';
}

$pdo = null;
header('Location: index.php');
exit;
?>
