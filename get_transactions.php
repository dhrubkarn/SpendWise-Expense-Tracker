<?php
header('Content-Type: application/json');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? null;
$filter = $data['filter'] ?? 'all';
$deleted = $data['deleted'] ?? 0;

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User ID required']);
    exit;
}

$dateCondition = '';
switch ($filter) {
    case 'today':
        $dateCondition = "AND date = CURDATE()";
        break;
    case 'week':
        $dateCondition = "AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case 'month':
        $dateCondition = "AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        break;
     case 'custom':
        $start = $data['start_date'] ?? '';
        $end   = $data['end_date'] ?? '';

        if (!empty($start) && !empty($end)) {
            $dateCondition = "AND date BETWEEN '$start' AND '$end'";
        }
        break;
    default:
        $dateCondition = "";
}

$deleted = $data['deleted'] ?? 0;

$sql = "SELECT trans_id as id, type, amount, category, date, remarks 
FROM transactions 
WHERE user_id = ? AND deleted = ? $dateCondition 
ORDER BY date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $deleted);
$stmt->execute();
$result = $stmt->get_result();

$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}

echo json_encode(['success' => true, 'transactions' => $transactions]);

$stmt->close();
$conn->close();
?>