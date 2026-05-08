<?php
header('Content-Type: application/json');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

$user_id = $data['user_id'] ?? null;
$limit = $data['limit'] ?? null;

if (!$user_id || !$limit) {
    echo json_encode(['success' => false, 'message' => 'Missing data']);
    exit;
}

// insert or update
$stmt = $conn->prepare("
    INSERT INTO user_limits (user_id, monthly_limit)
    VALUES (?, ?)
    ON DUPLICATE KEY UPDATE monthly_limit = ?
");

$stmt->bind_param("idd", $user_id, $limit, $limit);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>