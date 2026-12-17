<?php
/**
 * update.php
 * Handles form submission from edit.php to update an existing student (UPDATE operation).
 */

require_once 'db.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

// Retrieve and trim submitted form fields
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$address = isset($_POST['address']) ? trim($_POST['address']) : '';

$errors = [];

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

// If validation failed, redirect back to edit.php with errors and submitted values
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
    ];
    mysqli_close($conn);
    header('Location: edit.php?id=' . $id);
    exit;
}

// Update the student record using a procedural prepared statement
$sql = "UPDATE students SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'ssssi', $name, $email, $phone, $address, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        $_SESSION['success'] = 'Student updated successfully!';
        header('Location: index.php');
        exit;
    } else {
        if (mysqli_errno($conn) === 1062) {
            $errors[] = 'Another student with this email address already exists.';
        } else {
            $errors[] = 'Failed to update student record. Please try again.';
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $errors[] = 'Database error while preparing the update statement.';
}

// Redirect back to edit.php if the database update failed
$_SESSION['errors'] = $errors;
$_SESSION['old'] = [
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'address' => $address,
];
mysqli_close($conn);
header('Location: edit.php?id=' . $id);
exit;
?>
