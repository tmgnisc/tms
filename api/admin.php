<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check admin or superadmin privilege
if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'superadmin'])){
    http_response_code(403);
    echo json_encode(['error' => 'Admin access required']);
    exit;
}

$isSuperAdmin = $_SESSION['role'] === 'superadmin';

$action = $_GET['action'] ?? 'list';

function getInput(){
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if(!$data) $data = $_POST;
    return $data;
}

try {
    // ============ USERS MANAGEMENT ============
    
    if($action === 'list_users'){
        // Superadmin can see all users, admin sees all except superadmin
        if($isSuperAdmin){
            $stmt = $pdo->query('SELECT id, name, email, role, is_active, last_login, created_at FROM users ORDER BY created_at DESC');
        } else {
            $stmt = $pdo->query("SELECT id, name, email, role, is_active, last_login, created_at FROM users WHERE role != 'superadmin' ORDER BY created_at DESC");
        }
        echo json_encode($stmt->fetchAll());
        exit;
    }
    
    // Superadmin only: Get active users count
    if($action === 'get_user_stats' && $isSuperAdmin){
        $stats = [];
        $stats['total'] = $pdo->query('SELECT COUNT(*) as cnt FROM users')->fetch()['cnt'];
        $stats['active'] = $pdo->query('SELECT COUNT(*) as cnt FROM users WHERE is_active = 1')->fetch()['cnt'];
        $stats['inactive'] = $stats['total'] - $stats['active'];
        $stats['superadmin'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'superadmin'")->fetch()['cnt'];
        $stats['admin'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'admin'")->fetch()['cnt'];
        $stats['user'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'user'")->fetch()['cnt'];
        echo json_encode($stats);
        exit;
    }
    
    // Superadmin only: Get system statistics
    if($action === 'get_system_stats' && $isSuperAdmin){
        $stats = [];
        
        // User statistics
        $stats['total_users'] = $pdo->query('SELECT COUNT(*) as cnt FROM users')->fetch()['cnt'];
        $stats['active_users'] = $pdo->query('SELECT COUNT(*) as cnt FROM users WHERE is_active = 1')->fetch()['cnt'];
        $stats['inactive_users'] = $stats['total_users'] - $stats['active_users'];
        $stats['superadmin_count'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'superadmin'")->fetch()['cnt'];
        $stats['admin_count'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'admin'")->fetch()['cnt'];
        $stats['user_count'] = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'user'")->fetch()['cnt'];
        
        // Task statistics
        $stats['total_tasks'] = $pdo->query('SELECT COUNT(*) as cnt FROM tasks')->fetch()['cnt'];
        $stats['pending_tasks'] = $pdo->query("SELECT COUNT(*) as cnt FROM tasks WHERE status = 'pending'")->fetch()['cnt'];
        $stats['in_progress_tasks'] = $pdo->query("SELECT COUNT(*) as cnt FROM tasks WHERE status = 'in_progress'")->fetch()['cnt'];
        $stats['completed_tasks'] = $pdo->query("SELECT COUNT(*) as cnt FROM tasks WHERE status = 'completed'")->fetch()['cnt'];
        $stats['overdue_tasks'] = $pdo->query("SELECT COUNT(*) as cnt FROM tasks WHERE due_date < NOW() AND status != 'completed'")->fetch()['cnt'];
        
        // Priority statistics
        $stats['high_priority_tasks'] = $pdo->query("SELECT COUNT(*) as cnt FROM tasks WHERE priority = 'high'")->fetch()['cnt'];
        $stats['medium_priority_tasks'] = $pdo->query("SELECT COUNT(*) as cnt FROM tasks WHERE priority = 'medium'")->fetch()['cnt'];
        $stats['low_priority_tasks'] = $pdo->query("SELECT COUNT(*) as cnt FROM tasks WHERE priority = 'low'")->fetch()['cnt'];
        
        // User registration over time (last 7 days)
        $stats['users_last_7_days'] = [];
        for($i = 6; $i >= 0; $i--){
            $date = date('Y-m-d', strtotime("-$i days"));
            $count = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE DATE(created_at) = '$date'")->fetch()['cnt'];
            $stats['users_last_7_days'][] = ['date' => $date, 'count' => (int)$count];
        }
        
        // Tasks created over time (last 7 days)
        $stats['tasks_last_7_days'] = [];
        for($i = 6; $i >= 0; $i--){
            $date = date('Y-m-d', strtotime("-$i days"));
            $count = $pdo->query("SELECT COUNT(*) as cnt FROM tasks WHERE DATE(created_at) = '$date'")->fetch()['cnt'];
            $stats['tasks_last_7_days'][] = ['date' => $date, 'count' => (int)$count];
        }
        
        echo json_encode($stats);
        exit;
    }
    
    // Superadmin only: Toggle user active status
    if($action === 'toggle_user_status' && $isSuperAdmin){
        $data = getInput();
        
        // Don't allow deactivating self
        if($data['id'] == $_SESSION['user_id']){
            http_response_code(400);
            echo json_encode(['error' => 'Cannot deactivate your own account']);
            exit;
        }
        
        // Don't allow deactivating other superadmins
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([$data['id']]);
        $user = $stmt->fetch();
        if($user && $user['role'] === 'superadmin'){
            http_response_code(400);
            echo json_encode(['error' => 'Cannot deactivate superadmin accounts']);
            exit;
        }
        
        $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $stmt->execute([$data['is_active'] ? 1 : 0, $data['id']]);
        echo json_encode(['success' => true]);
        exit;
    }

    if($action === 'add_user'){
        $data = getInput();
        
        // Only superadmin can create admin/superadmin users
        $role = $data['role'] ?? 'user';
        if(!$isSuperAdmin && in_array($role, ['admin', 'superadmin'])){
            http_response_code(403);
            echo json_encode(['error' => 'Only superadmin can create admin users']);
            exit;
        }
        
        $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$data['name'], $data['email'], $password_hash, $role]);
        $id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare('SELECT id, name, email, role, is_active, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch());
        exit;
    }

    if($action === 'update_user'){
        $data = getInput();
        
        // Check if trying to change role to admin/superadmin
        if(isset($data['role']) && in_array($data['role'], ['admin', 'superadmin']) && !$isSuperAdmin){
            http_response_code(403);
            echo json_encode(['error' => 'Only superadmin can assign admin roles']);
            exit;
        }
        
        // Don't allow changing superadmin role
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([$data['id']]);
        $user = $stmt->fetch();
        if($user && $user['role'] === 'superadmin' && isset($data['role']) && $data['role'] !== 'superadmin'){
            http_response_code(400);
            echo json_encode(['error' => 'Cannot change superadmin role']);
            exit;
        }
        
        if($data['password']){
            $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, password_hash = ?, role = ? WHERE id = ?');
            $stmt->execute([$data['name'], $data['email'], $password_hash, $data['role'], $data['id']]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
            $stmt->execute([$data['name'], $data['email'], $data['role'], $data['id']]);
        }
        
        echo json_encode(['success' => true]);
        exit;
    }

    if($action === 'delete_user'){
        $data = getInput();
        
        // Don't allow deleting self
        if($data['id'] == $_SESSION['user_id']){
            http_response_code(400);
            echo json_encode(['error' => 'Cannot delete your own account']);
            exit;
        }
        
        // Don't allow deleting superadmin (only superadmin can delete, but not other superadmins)
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([$data['id']]);
        $user = $stmt->fetch();
        if($user && $user['role'] === 'superadmin'){
            http_response_code(400);
            echo json_encode(['error' => 'Cannot delete superadmin accounts']);
            exit;
        }
        
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true]);
        exit;
    }

    // ============ TASKS MANAGEMENT ============

    if($action === 'list_tasks'){
        $stmt = $pdo->query('
            SELECT t.*, u.name as user_name 
            FROM tasks t 
            LEFT JOIN users u ON t.user_id = u.id 
            ORDER BY t.created_at DESC
        ');
        echo json_encode($stmt->fetchAll());
        exit;
    }

    if($action === 'add_task'){
        $data = getInput();
        
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id, title, description, status, priority, due_date, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$data['user_id'], $data['title'], $data['description'] ?? null, $data['status'] ?? 'pending', $data['priority'] ?? 'low', $data['due_date'] ?? null]);
        $id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch());
        exit;
    }

    if($action === 'update_task'){
        $data = getInput();
        
        $stmt = $pdo->prepare('UPDATE tasks SET user_id = ?, title = ?, description = ?, status = ?, priority = ?, due_date = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$data['user_id'], $data['title'], $data['description'] ?? null, $data['status'], $data['priority'], $data['due_date'] ?? null, $data['id']]);
        
        echo json_encode(['success' => true]);
        exit;
    }

    if($action === 'delete_task'){
        $data = getInput();
        
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ?');
        $stmt->execute([$data['id']]);
        echo json_encode(['success' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
} catch(Exception $e){
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
