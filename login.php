<?php
include "db.php";

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

header('Content-Type: application/json');

if ($email == '' || $password == '') {
    echo json_encode(['success' => false, 'message' => 'Empty fields']);
    exit;
}

// Prepare statement to avoid SQL injection
$sql = "SELECT user_id, name, password, profile_pic FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$user = $result->fetch_assoc();

if ($user['password'] !== $password) {
    echo json_encode(['success' => false, 'message' => 'Wrong password']);
    exit;
}

// Success – return user_id, name, and profile_pic
echo json_encode([
    'success' => true,
    'user_id' => $user['user_id'],
    'name' => $user['name'],
    'profile_pic' => $user['profile_pic']
]);
?>