<?php
include "db.php";

header('Content-Type: text/plain');

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';
$confirm = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';

if ($name == '' || $email == '' || $password == '' || $confirm == '') {
    echo "empty";
    exit;
}

if ($password !== $confirm) {
    echo "mismatch";
    exit;
}

// Check if email already exists
$checkStmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    echo "duplicate";
    exit;
}
$checkStmt->close();

// Insert new user
$stmt = $conn->prepare("INSERT INTO users (name, email, password, created_at) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("sss", $name, $email, $password);

if ($stmt->execute()) {
    echo "success";
} else {
    error_log("Signup error: " . $stmt->error);
    echo "error: Could not create account. Please try again.";
}

$stmt->close();
$conn->close();
?>