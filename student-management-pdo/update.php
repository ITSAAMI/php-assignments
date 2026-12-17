<?php
/**
 * update.php
 * Handles form submission from edit.php to update an existing student using PDO.
 */

require_once 'db.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
        'name'    => $name,
        'email'   => $email,
        'phone'   => $phone,
        'address' => $address,
    ];
    $pdo = null;
    header('Location: edit.php?id=' . $id);
    exit;
}

// Update the student record using a PDO prepared statement with named placeholders
try {
    $sql = "UPDATE students SET name = :name, email = :email, phone = :phone, address = :address WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':name'    => $name,
        ':email'   => $email,
        ':phone'   => $phone,
        ':address' => $address,
        ':id'      => $id,
    ]);

    $pdo = null;
    $_SESSION['success'] = 'Student updated successfully!';
    header('Location: index.php');
    exit;
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        $errors[] = 'Another student with this email address already exists.';
    } else {
        $errors[] = 'Failed to update student record. Please try again.';
    }
}

// Redirect back to edit.php if the database update failed
$_SESSION['errors'] = $errors;
$_SESSION['old'] = [
    'name'    => $name,
    'email'   => $email,
    'phone'   => $phone,
    'address' => $address,
];
$pdo = null;
header('Location: edit.php?id=' . $id);
exit;
?>
