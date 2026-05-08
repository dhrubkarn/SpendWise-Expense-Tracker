<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$user_id = $input['user_id'] ?? null;
$action = $input['action'] ?? '';

if (!$user_id && $action !== 'get_average') {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Get average rating for all users
if ($action === 'get_average') {
    $result = $conn->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings FROM ratings");
    $data = $result->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'average_rating' => round($data['avg_rating'] ?? 0, 1),
        'total_ratings' => $data['total_ratings'] ?? 0
    ]);
    $conn->close();
    exit;
}

// Get user's existing rating
if ($action === 'get_user_rating') {
    $stmt = $conn->prepare("SELECT rating, review FROM ratings WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rating = $result->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'rating' => $rating ? $rating['rating'] : null,
        'review' => $rating ? $rating['review'] : null
    ]);
    $stmt->close();
    $conn->close();
    exit;
}

// Submit or update rating
if ($action === 'submit') {
    $rating = $input['rating'] ?? 0;
    $review = $input['review'] ?? '';
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid rating. Please select 1-5 stars']);
        exit;
    }
    
    // Check if user already has a rating
    $check_stmt = $conn->prepare("SELECT rating_id FROM ratings WHERE user_id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing rating
        $stmt = $conn->prepare("UPDATE ratings SET rating = ?, review = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ?");
        $stmt->bind_param("isi", $rating, $review, $user_id);
        $message = "Rating updated successfully!";
    } else {
        // Insert new rating
        $stmt = $conn->prepare("INSERT INTO ratings (user_id, rating, review) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $rating, $review);
        $message = "Thank you for your rating!";
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => $message]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save rating: ' . $conn->error]);
    }
    
    $stmt->close();
    $check_stmt->close();
    $conn->close();
    exit;
}

// If no valid action
echo json_encode(['success' => false, 'message' => 'Invalid action']);
$conn->close();
?>