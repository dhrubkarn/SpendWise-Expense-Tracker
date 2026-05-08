<?php
header('Content-Type: application/json');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

$user_id = $data['user_id'] ?? null;
$type = $data['type'] ?? null;
$amount = $data['amount'] ?? null;
$category = $data['category'] ?? null;
$date = $data['date'] ?? date('Y-m-d');
$remarks = $data['remarks'] ?? null; // optional

if (!$user_id || !$type || !$amount || !$category) {
    echo json_encode(['success' => false, 'message' => 'Missing fields']);
    exit;
}
// (1) Get balance till selected date
$balanceQuery = $conn->prepare("
    SELECT 
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) as expense
    FROM transactions 
    WHERE user_id = ? AND date <= ? AND deleted = 0
");

$balanceQuery->bind_param("is", $user_id, $date);
$balanceQuery->execute();
$result = $balanceQuery->get_result();
$row = $result->fetch_assoc();

$income = $row['income'] ?? 0;
$expense = $row['expense'] ?? 0;

$balance_on_date = $income - $expense;

// (2) Restrict only expense
if ($type === 'expense' && $amount > $balance_on_date) {
    echo json_encode([
        'success' => false,
        'message' => "Transaction Denied: Exceeds balance on selected date (₹$balance_on_date)"
    ]);
    exit;
}
$stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, category, date, remarks) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isdsss", $user_id, $type, $amount, $category, $date, $remarks);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => $stmt->error]);
}

$stmt->close();
$conn->close();
?>