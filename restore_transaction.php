<?php
header('Content-Type: application/json');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

$id = $data['id'] ?? null;
$user_id = $data['user_id'] ?? null;

if (!$id || !$user_id) {
    echo json_encode(['success' => false, 'message' => 'Missing data']);
    exit;
}

/* ================================
   STEP 1: FETCH TRANSACTION
================================ */
$stmt = $conn->prepare("
    SELECT trans_id, type, amount, date, deleted_at 
    FROM transactions 
    WHERE trans_id = ? AND user_id = ?
");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();

if (!$transaction) {
    echo json_encode(['success' => false, 'message' => 'Transaction not found']);
    exit;
}

/* ================================
   STEP 2: 30-DAY TIME VALIDATION
================================ */
$deletedTime = strtotime($transaction['deleted_at']);

if (!$deletedTime) {
    echo json_encode(['success' => false, 'message' => 'Invalid deleted time']);
    exit;
}

if (time() - $deletedTime > (30 * 24 * 60 * 60)) {
    echo json_encode([
        'success' => false,
        'message' => '❌ Cannot restore. Transaction expired (30 days limit)'
    ]);
    exit;
}

/* ================================
   STEP 3: TIMELINE VALIDATION
================================ */
$stmt2 = $conn->prepare("
    SELECT trans_id, type, amount, date, deleted 
    FROM transactions 
    WHERE user_id = ?
    ORDER BY date ASC, trans_id ASC
");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$res2 = $stmt2->get_result();

$balance = 0;

while ($row = $res2->fetch_assoc()) {

    // Include the restoring transaction
    if ($row['trans_id'] == $id) {
        $row['type'] = $transaction['type'];
        $row['amount'] = $transaction['amount'];
    }

    // Skip other deleted transactions
    if ($row['trans_id'] != $id && $row['deleted'] == 1) {
        continue;
    }

    if ($row['type'] === 'income') {
        $balance += $row['amount'];
    } else {
        $balance -= $row['amount'];
    }

    // ❌ If balance becomes negative → block restore
    if ($balance < 0) {
        echo json_encode([
            'success' => false,
            'message' => '❌ Cannot restore. It will break balance on ' . $row['date']
        ]);
        exit;
    }
}

/* ================================
   STEP 4: RESTORE TRANSACTION
================================ */
$stmt3 = $conn->prepare("
    UPDATE transactions 
    SET deleted = 0, deleted_at = NULL 
    WHERE trans_id = ? AND user_id = ?
");
$stmt3->bind_param("ii", $id, $user_id);

if ($stmt3->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Transaction restored successfully'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Restore failed: ' . $stmt3->error
    ]);
}

$stmt->close();
$stmt2->close();
$stmt3->close();
$conn->close();
?>