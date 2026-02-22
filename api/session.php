<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(isset($_SESSION['user_id'])){
    // Get profile image from database
    require_once __DIR__ . '/../config/db.php';
    try {
        $stmt = $pdo->prepare('SELECT profile_image FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        $profileImage = $user['profile_image'] ?? null;
    } catch(Exception $e) {
        $profileImage = null;
    }
    
    echo json_encode([
        'logged_in'=>true,
        'user'=>[
            'id'=>$_SESSION['user_id'],
            'name'=>$_SESSION['name'],
            'email'=>$_SESSION['email'],
            'role'=>$_SESSION['role'],
            'profile_image'=>$profileImage
        ]
    ]);
} else {
    echo json_encode(['logged_in'=>false]);
}
