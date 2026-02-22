<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/EmailSender.php';
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Send task notification email
 */
function sendTaskNotification($pdo, $userId, $task, $action) {
    try {
        // Get user email
        $stmt = $pdo->prepare('SELECT name, email FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user && $user['email']) {
            $emailSender = new EmailSender();
            $emailSender->sendTaskNotification($user['email'], $task, $action, $user['name']);
        }
    } catch (Exception $e) {
        // Don't fail the request if email fails
        error_log("Task notification email failed: " . $e->getMessage());
    }
}

$action = $_GET['action'] ?? 'list';

function getInput(){
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if(!$data) $data = $_POST;
    return $data;
}

try {
    if($action === 'list'){
        // If admin and no specific user requested, return all tasks
        $sessionUser = $_SESSION['user_id'] ?? null;
        $sessionRole = $_SESSION['role'] ?? null;
        if(isset($_GET['user_id'])){
            $stmt = $pdo->prepare('SELECT * FROM tasks WHERE user_id = ? ORDER BY due_date IS NULL, due_date ASC, created_at DESC');
            $stmt->execute([$_GET['user_id']]);
            $tasks = $stmt->fetchAll();
        } else if($sessionUser && $sessionRole !== 'admin'){
            // non-admin: only their tasks
            $stmt = $pdo->prepare('SELECT * FROM tasks WHERE user_id = ? ORDER BY due_date IS NULL, due_date ASC, created_at DESC');
            $stmt->execute([$sessionUser]);
            $tasks = $stmt->fetchAll();
        } else {
            // admin or anonymous: return all tasks
            $stmt = $pdo->query('SELECT * FROM tasks ORDER BY due_date IS NULL, due_date ASC, created_at DESC');
            $tasks = $stmt->fetchAll();
        }
        echo json_encode($tasks);
        exit;
    }

    $data = getInput();

    if($action === 'add'){
        $sessionUser = $_SESSION['user_id'] ?? null;
        if(!$sessionUser){
            http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit;
        }
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id,title, description, status, priority, due_date, created_at) VALUES (?,?,?,?,?,?,NOW())');
        $stmt->execute([$sessionUser,$data['title'],$data['description'] ?? null,$data['status'] ?? 'pending',$data['priority'] ?? 'low',$data['due_date'] ?? null]);
        $id = $pdo->lastInsertId();
        $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?'); $stmt->execute([$id]);
        $task = $stmt->fetch();
        
        // Send notification email
        sendTaskNotification($pdo, $sessionUser, $task, 'created');
        
        echo json_encode($task);
        exit;
    }

    if($action === 'update'){
        $sessionUser = $_SESSION['user_id'] ?? null;
        if(!$sessionUser){ http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit; }
        // Only admin can change user_id; otherwise user_id stays the session user
        $sessionRole = $_SESSION['role'] ?? null;
        $userIdToSet = ($sessionRole === 'admin' && isset($data['user_id'])) ? $data['user_id'] : $sessionUser;
        // Handle due_date - convert to proper format if provided
        $dueDate = null;
        if (!empty($data['due_date'])) {
            $dueDate = date('Y-m-d H:i:s', strtotime($data['due_date']));
        }
        
        $stmt = $pdo->prepare('UPDATE tasks SET user_id=?, title=?, description=?, status=?, priority=?, due_date=?, updated_at=NOW() WHERE id=?');
        $stmt->execute([$userIdToSet,$data['title'],$data['description'] ?? null,$data['status'],$data['priority'],$dueDate,$data['id']]);
        
        // Get updated task for notification
        $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?');
        $stmt->execute([$data['id']]);
        $task = $stmt->fetch();
        
        // Send notification email
        if ($task) {
            sendTaskNotification($pdo, $userIdToSet, $task, 'updated');
        }
        
        echo json_encode(['success'=>true]); exit;
    }

    if($action === 'delete'){
        $sessionUser = $_SESSION['user_id'] ?? null;
        if(!$sessionUser){ http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit; }
        // Only allow delete if user owns the task or is admin
        $stmt = $pdo->prepare('SELECT user_id FROM tasks WHERE id = ?'); $stmt->execute([$data['id']]); $row = $stmt->fetch();
        $owner = $row['user_id'] ?? null;
        $sessionRole = $_SESSION['role'] ?? null;
        if($sessionRole !== 'admin' && $owner != $sessionUser){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id=?'); $stmt->execute([$data['id']]);
        echo json_encode(['success'=>true]); exit;
    }

    if($action === 'complete'){
        $sessionUser = $_SESSION['user_id'] ?? null;
        if(!$sessionUser){ http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit; }
        $stmt = $pdo->prepare('SELECT user_id FROM tasks WHERE id = ?'); $stmt->execute([$data['id']]); $row = $stmt->fetch();
        $owner = $row['user_id'] ?? null;
        $sessionRole = $_SESSION['role'] ?? null;
        if($sessionRole !== 'admin' && $owner != $sessionUser){ http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }
        $stmt = $pdo->prepare('UPDATE tasks SET status = "completed", updated_at=NOW() WHERE id=?'); 
        $stmt->execute([$data['id']]);
        
        // Get completed task for notification
        $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?');
        $stmt->execute([$data['id']]);
        $task = $stmt->fetch();
        
        // Send notification email
        if ($task && $owner) {
            sendTaskNotification($pdo, $owner, $task, 'completed');
        }
        
        echo json_encode(['success'=>true]); exit;
    }

    http_response_code(400);
    echo json_encode(['error'=>'Unknown action']);
} catch(Exception $e){
    http_response_code(500);
    echo json_encode(['error'=>$e->getMessage()]);
}
