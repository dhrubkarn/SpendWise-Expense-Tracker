<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

// Get the action and user_id from request
$input = json_decode(file_get_contents('php://input'), true);
$action = isset($input['action']) ? $input['action'] : (isset($_POST['action']) ? $_POST['action'] : 'get');
$user_id = isset($input['user_id']) ? $input['user_id'] : (isset($_POST['user_id']) ? $_POST['user_id'] : null);

// If no user_id in POST/JSON, check for session
if (!$user_id && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
}

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Get user profile
if ($action === 'get') {
    $stmt = $conn->prepare("SELECT user_id, name, email, profile_pic, bio, phone, created_at FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user) {
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
    $stmt->close();
}
// Update profile
elseif ($action === 'update') {
    $name = isset($input['name']) ? $input['name'] : '';
    $bio = isset($input['bio']) ? $input['bio'] : '';
    $phone = isset($input['phone']) ? $input['phone'] : '';
    
    $stmt = $conn->prepare("UPDATE users SET name = ?, bio = ?, phone = ? WHERE user_id = ?");
    $stmt->bind_param("sssi", $name, $bio, $phone, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . $stmt->error]);
    }
    $stmt->close();
}
// Update profile picture
elseif ($action === 'upload_pic') {
    // Debug: Log received data
    error_log("Upload action triggered for user_id: " . $user_id);
    error_log("Files: " . print_r($_FILES, true));
    
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
        $target_dir = "uploads/profiles/";
        
        // Create directory if it doesn't exist
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $imageFileType = strtolower(pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION));
        $target_file = $target_dir . $user_id . "_" . time() . "." . $imageFileType;
        
        // Check if image file is actual image
        $check = getimagesize($_FILES["profile_pic"]["tmp_name"]);
        if ($check !== false) {
            // Delete old profile picture if exists
            $stmt = $conn->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $old = $result->fetch_assoc();
            if ($old && $old['profile_pic'] && file_exists($old['profile_pic'])) {
                unlink($old['profile_pic']);
            }
            $stmt->close();
            
            // Upload new file
            if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
                $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE user_id = ?");
                $stmt->bind_param("si", $target_file, $user_id);
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'profile_pic' => $target_file, 'message' => 'Profile picture updated']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $stmt->error]);
                }
                $stmt->close();
            } else {
                echo json_encode(['success' => false, 'message' => 'Error moving uploaded file']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'File is not an image']);
        }
    } else {
        $error = isset($_FILES['profile_pic']['error']) ? $_FILES['profile_pic']['error'] : 'No file uploaded';
        echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error: ' . $error]);
    }
}
// Change password
elseif ($action === 'change_password') {
    $current_password = isset($input['current_password']) ? $input['current_password'] : '';
    $new_password = isset($input['new_password']) ? $input['new_password'] : '';
    
    // Verify current password
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user && $user['password'] === $current_password) {
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->bind_param("si", $new_password, $user_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Password update failed']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
    }
}
// Delete account
elseif ($action === 'delete_account') {
    $password = isset($input['password']) ? $input['password'] : '';
    
    // Verify password
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user && $user['password'] === $password) {
        // Delete user's transactions first
        $stmt = $conn->prepare("DELETE FROM transactions WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        // Delete profile picture if exists
        if ($user['profile_pic'] && file_exists($user['profile_pic'])) {
            unlink($user['profile_pic']);
        }
        
        // Delete user
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Account deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Account deletion failed']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Password is incorrect']);
    }
}

$conn->close();
?>