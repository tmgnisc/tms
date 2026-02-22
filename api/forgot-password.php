<?php
/**
 * Forgot Password API
 * Handles OTP generation and sending
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/EmailSender.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_GET['action'] ?? '';

function getInput() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    
    // If JSON decode failed, try POST data
    if (!$data || json_last_error() !== JSON_ERROR_NONE) {
        $data = $_POST;
    }
    
    // Log for debugging
    error_log("getInput() - Raw input: " . substr($raw, 0, 200));
    error_log("getInput() - Decoded data: " . print_r($data, true));
    
    return $data ?: [];
}

try {
    // Request OTP
    if ($action === 'request_otp') {
        $data = getInput();
        $email = trim($data['email'] ?? '');
        
        if (empty($email)) {
            http_response_code(400);
            echo json_encode(['error' => 'Email is required']);
            exit;
        }
        
        // Normalize email to lowercase for consistent storage
        $email = strtolower($email);
        
        // Check if user exists - use case-insensitive comparison
        $stmt = $pdo->prepare("SELECT id, name, email, is_active FROM users WHERE LOWER(email) = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            // Don't reveal if email exists for security
            echo json_encode(['success' => true, 'message' => 'If the email exists, an OTP has been sent.']);
            exit;
        }
        
        if (!$user['is_active']) {
            http_response_code(403);
            echo json_encode(['error' => 'Account is deactivated. Please contact administrator.']);
            exit;
        }
        
        // Generate 6-digit OTP
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Set expiration (10 minutes)
        $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        // Normalize email to lowercase for storage
        $email = strtolower($email);
        
        // Invalidate previous OTPs for this user
        $stmt = $pdo->prepare("UPDATE otps SET is_used = 1 WHERE user_id = ? AND purpose = 'password_reset' AND is_used = 0");
        $stmt->execute([$user['id']]);
        
        // Insert new OTP - store email in lowercase
        $stmt = $pdo->prepare("
            INSERT INTO otps (user_id, email, otp_code, purpose, expires_at) 
            VALUES (?, ?, ?, 'password_reset', ?)
        ");
        $stmt->execute([$user['id'], $email, $otp, $expires_at]);
        
        // Log for debugging
        error_log("OTP generated - User ID: {$user['id']}, Email: $email, OTP: $otp, Expires: $expires_at");
        
        // Send OTP email
        $emailSender = new EmailSender();
        $emailSent = $emailSender->sendOTP($email, $otp, $user['name']);
        
        if ($emailSent) {
            echo json_encode([
                'success' => true, 
                'message' => 'OTP has been sent to your email address.',
                'otp_id' => $pdo->lastInsertId()
            ]);
        } else {
            // Still return success to not reveal email issues, but log it
            error_log("Failed to send OTP email to: " . $email);
            echo json_encode([
                'success' => true, 
                'message' => 'If the email exists, an OTP has been sent.',
                'otp_id' => $pdo->lastInsertId()
            ]);
        }
        exit;
    }
    
    // Verify OTP
    if ($action === 'verify_otp') {
        $data = getInput();
        
        // Debug logging
        error_log("OTP Verification - Raw input: " . print_r($data, true));
        error_log("OTP Verification - Action: " . $action);
        
        $email = trim($data['email'] ?? '');
        $otp = trim($data['otp'] ?? '');
        
        error_log("OTP Verification - Email: '$email', OTP: '$otp'");
        
        if (empty($email) || empty($otp)) {
            http_response_code(400);
            echo json_encode(['error' => 'Email and OTP are required', 'debug' => ['email' => $email, 'otp' => $otp]]);
            exit;
        }
        
        // Normalize OTP - ensure it's 6 digits with leading zeros
        // Remove any non-numeric characters first
        $otp = preg_replace('/[^0-9]/', '', $otp);
        $otp = str_pad($otp, 6, '0', STR_PAD_LEFT);
        
        // Normalize email - lowercase for comparison
        $email = strtolower($email);
        
        error_log("OTP Verification - Normalized Email: '$email', Normalized OTP: '$otp'");
        
        // First, find the user by email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid email address']);
            exit;
        }
        
        // Find the most recent OTP for this user (don't filter by OTP code yet)
        $stmt = $pdo->prepare("
            SELECT o.* 
            FROM otps o
            WHERE o.user_id = ? 
            AND o.purpose = 'password_reset'
            ORDER BY o.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$user['id']]);
        $otpRecord = $stmt->fetch();
        
        if (!$otpRecord) {
            error_log("OTP Verification - No OTP found for user ID: {$user['id']}");
            http_response_code(400);
            echo json_encode(['error' => 'No OTP found. Please request a new OTP code.']);
            exit;
        }
        
        error_log("OTP Verification - Found OTP: Stored='{$otpRecord['otp_code']}', Provided='$otp', is_used={$otpRecord['is_used']}, expires_at={$otpRecord['expires_at']}");
        
        // Check if OTP code matches exactly
        if ($otpRecord['otp_code'] !== $otp) {
            error_log("OTP Verification - OTP code mismatch: Stored='{$otpRecord['otp_code']}', Provided='$otp'");
            http_response_code(400);
            echo json_encode(['error' => 'Invalid OTP code. Please check and try again.']);
            exit;
        }
        
        // Check if OTP is already used
        if ($otpRecord['is_used'] == 1) {
            error_log("OTP Verification - OTP already used");
            http_response_code(400);
            echo json_encode(['error' => 'This OTP has already been used. Please request a new one.']);
            exit;
        }
        
        // Check if OTP is expired
        $expiresAt = strtotime($otpRecord['expires_at']);
        $now = time();
        if ($expiresAt < $now) {
            error_log("OTP Verification - OTP expired: expires_at=$expiresAt, now=$now");
            http_response_code(400);
            echo json_encode(['error' => 'This OTP has expired. Please request a new one.']);
            exit;
        }
        
        // OTP is valid! Mark as used
        $stmt = $pdo->prepare("UPDATE otps SET is_used = 1 WHERE id = ?");
        $stmt->execute([$otpRecord['id']]);
        
        // Create a temporary token for password reset (store in session)
        $resetToken = bin2hex(random_bytes(32));
        $_SESSION['password_reset_token'] = $resetToken;
        $_SESSION['password_reset_user_id'] = $user['id'];
        $_SESSION['password_reset_expires'] = time() + 600; // 10 minutes
        
        error_log("OTP Verification - OTP verified successfully for user ID: {$user['id']}");
        
        echo json_encode([
            'success' => true,
            'message' => 'OTP verified successfully',
            'reset_token' => $resetToken
        ]);
        exit;
    }
    
    // Reset password
    if ($action === 'reset_password') {
        $data = getInput();
        $resetToken = $data['reset_token'] ?? '';
        $newPassword = $data['password'] ?? '';
        
        if (empty($resetToken) || empty($newPassword)) {
            http_response_code(400);
            echo json_encode(['error' => 'Reset token and password are required']);
            exit;
        }
        
        // Verify reset token
        if (!isset($_SESSION['password_reset_token']) || 
            $_SESSION['password_reset_token'] !== $resetToken ||
            !isset($_SESSION['password_reset_expires']) ||
            $_SESSION['password_reset_expires'] < time()) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid or expired reset token']);
            exit;
        }
        
        $userId = $_SESSION['password_reset_user_id'] ?? null;
        if (!$userId) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid reset session']);
            exit;
        }
        
        // Validate password
        if (strlen($newPassword) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'Password must be at least 6 characters']);
            exit;
        }
        
        // Update password
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$passwordHash, $userId]);
        
        // Get user info for email
        $stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        // Send success email
        $emailSender = new EmailSender();
        $emailSender->sendPasswordResetSuccess($user['email'], $user['name']);
        
        // Clear reset session
        unset($_SESSION['password_reset_token']);
        unset($_SESSION['password_reset_user_id']);
        unset($_SESSION['password_reset_expires']);
        
        echo json_encode(['success' => true, 'message' => 'Password has been reset successfully']);
        exit;
    }
    
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
