<?php
/**
 * delete.php
 * Handles deleting a student record by ID (DELETE operation).
 */

require_once 'db.php';

// Only allow POST requests for delete actions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid delete request.';
    mysqli_close($conn);
    header('Location: index.php');
    exit;
}

// Validate student ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    $_SESSION['error'] = 'Invalid student ID.';
    mysqli_close($conn);
    header('Location: index.php');
    exit;
}

// Delete the student record using a procedural prepared statement
$sql = "DELETE FROM students WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $id);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['success'] = 'Student deleted successfully!';
        } else {
            $_SESSION['error'] = 'Student record not found or already deleted.';
        }
    } else {
        $_SESSION['error'] = 'Failed to delete student record. Please try again.';
    }

    mysqli_stmt_close($stmt);
} else {
    $_SESSION['error'] = 'Database error while preparing the delete statement.';
}

mysqli_close($conn);
header('Location: index.php');
exit;
?>
