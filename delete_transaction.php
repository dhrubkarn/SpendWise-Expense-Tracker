<?php
header('Content-Type: application/json');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

$id = $data['id'] ?? null;
$user_id = $data['user_id'] ?? null;
$password = $data['password'] ?? null;

if (!$id || !$user_id || !$password) {
    echo json_encode(['success' => false, 'message' => 'Missing id, user_id, or password']);
    exit;
}

// Verify the user's password
$stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || $user['password'] !== $password) {
    echo json_encode(['success' => false, 'message' => 'Incorrect password']);
    exit;
}

// Get the transaction details before deleting
$stmt = $conn->prepare("SELECT type, amount, category, date, remarks FROM transactions WHERE trans_id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();
// 🚨 TIMELINE VALIDATION FOR DELETE (INCOME ONLY)
if ($transaction && $transaction['type'] === 'income') {

    $stmt2 = $conn->prepare("
        SELECT trans_id, type, amount, date 
        FROM transactions 
        WHERE user_id = ? AND deleted = 0
        ORDER BY date ASC, trans_id ASC
    ");
    $stmt2->bind_param("i", $user_id);
    $stmt2->execute();
    $res2 = $stmt2->get_result();

    $balance = 0;

    while ($row = $res2->fetch_assoc()) {

        // Skip the income being deleted
        if ($row['trans_id'] == $id) continue;

        if ($row['type'] === 'income') {
            $balance += $row['amount'];
        } else {
            $balance -= $row['amount'];
        }

        if ($balance < 0) {
            echo json_encode([
                'success' => false,
                'message' => '❌ Cannot delete income. It will break balance on ' . $row['date']
            ]);
            exit;
        }
    }
}

if ($transaction) {
    // Store in deleted transactions (this would be saved to a separate table in production)
    // For now, we'll store in localStorage via JavaScript response
    $deleted_data = [
        'id' => $id,
        'type' => $transaction['type'],
        'amount' => $transaction['amount'],
        'category' => $transaction['category'],
        'date' => $transaction['date'],
        'remarks' => $transaction['remarks'],
        'deleted_at' => date('Y-m-d H:i:s')
    ];
}

// SOFT DELETE instead of permanent delete
$stmt = $conn->prepare("
    UPDATE transactions 
    SET deleted = 1, deleted_at = NOW() 
    WHERE trans_id = ? AND user_id = ?
");
$stmt->bind_param("ii", $id, $user_id);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'deleted_transaction' => $deleted_data ?? null
    ]);
} else {
    echo json_encode(['success' => false, 'message' => $stmt->error]);
}

$stmt->close();
$conn->close();
?>