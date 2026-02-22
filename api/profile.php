<?php
/**
 * User Profile API
 * Handles profile updates, image upload, password change
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cloudinary.php';
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$action = $_GET['action'] ?? 'get';

function getInput() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!$data) $data = $_POST;
    return $data;
}

try {
    // Get user profile
    if ($action === 'get') {
        $stmt = $pdo->prepare('SELECT id, name, email, role, profile_image, created_at, last_login FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo json_encode($user);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
        }
        exit;
    }
    
    // Update profile (name, email)
    if ($action === 'update') {
        $data = getInput();
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['error' => 'Name is required']);
            exit;
        }
        
        // Check if email is being changed and if it's already taken
        $stmt = $pdo->prepare('SELECT email FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $currentUser = $stmt->fetch();
        
        if ($email && $email !== $currentUser['email']) {
            // Validate email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid email format']);
                exit;
            }
            
            // Check if email is already taken
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $stmt->execute([$email, $_SESSION['user_id']]);
            if ($stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['error' => 'Email is already taken']);
                exit;
            }
        } else {
            $email = $currentUser['email'];
        }
        
        // Update user
        $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$name, $email, $_SESSION['user_id']]);
        
        // Update session
        $_SESSION['name'] = $name;
        $_SESSION['email'] = $email;
        
        // Get updated user
        $stmt = $pdo->prepare('SELECT id, name, email, role, profile_image, created_at, last_login FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        echo json_encode(['success' => true, 'user' => $user]);
        exit;
    }
    
    // Update profile image
    if ($action === 'update_image') {
        $data = getInput();
        $imageUrl = trim($data['image_url'] ?? '');
        
        if (empty($imageUrl)) {
            http_response_code(400);
            echo json_encode(['error' => 'Image URL is required']);
            exit;
        }
        
        // Validate Cloudinary URL
        if (strpos($imageUrl, 'cloudinary.com') === false && strpos($imageUrl, 'res.cloudinary.com') === false) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid image URL']);
            exit;
        }
        
        // Update profile image
        $stmt = $pdo->prepare('UPDATE users SET profile_image = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$imageUrl, $_SESSION['user_id']]);
        
        // Get updated user
        $stmt = $pdo->prepare('SELECT id, name, email, role, profile_image, created_at, last_login FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        echo json_encode(['success' => true, 'user' => $user]);
        exit;
    }
    
    // Change password
    if ($action === 'change_password') {
        $data = getInput();
        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            http_response_code(400);
            echo json_encode(['error' => 'All password fields are required']);
            exit;
        }
        
        if ($newPassword !== $confirmPassword) {
            http_response_code(400);
            echo json_encode(['error' => 'New passwords do not match']);
            exit;
        }
        
        if (strlen($newPassword) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'Password must be at least 6 characters']);
            exit;
        }
        
        // Verify current password
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if (!password_verify($currentPassword, $user['password_hash'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Current password is incorrect']);
            exit;
        }
        
        // Update password
        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$newPasswordHash, $_SESSION['user_id']]);
        
        echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
        exit;
    }
    
    // Get Cloudinary upload signature (for client-side upload)
    if ($action === 'get_upload_config') {
        $cloudinaryConfig = require __DIR__ . '/../config/cloudinary.php';
        
        echo json_encode([
            'cloud_name' => $cloudinaryConfig['cloud_name'],
            'upload_preset' => $cloudinaryConfig['upload_preset'],
            'folder' => $cloudinaryConfig['asset_folder'],
            'api_key' => $cloudinaryConfig['api_key']
        ]);
        exit;
    }
    
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
