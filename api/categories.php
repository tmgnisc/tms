<?php
/**
 * Categories API
 * Handles category CRUD operations
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$action = $_GET['action'] ?? 'list';

function getInput() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!$data) $data = $_POST;
    return $data;
}

try {
    // List categories (user's own + system categories)
    if ($action === 'list') {
        $stmt = $pdo->prepare("
            SELECT * FROM categories 
            WHERE user_id = ? OR is_system = 1 
            ORDER BY is_system DESC, name ASC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $categories = $stmt->fetchAll();
        echo json_encode($categories);
        exit;
    }
    
    // Get single category
    if ($action === 'get') {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Category ID required']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? AND (user_id = ? OR is_system = 1)");
        $stmt->execute([$id, $_SESSION['user_id']]);
        $category = $stmt->fetch();
        if ($category) {
            echo json_encode($category);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Category not found']);
        }
        exit;
    }
    
    // Create category
    if ($action === 'create') {
        $data = getInput();
        $name = trim($data['name'] ?? '');
        $color = trim($data['color'] ?? '#0d6efd');
        $icon = trim($data['icon'] ?? '');
        
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(['error' => 'Category name is required']);
            exit;
        }
        
        // Check if user already has a category with this name
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND user_id = ?");
        $stmt->execute([$name, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['error' => 'Category with this name already exists']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO categories (user_id, name, color, icon) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$_SESSION['user_id'], $name, $color, $icon]);
        $id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $category = $stmt->fetch();
        
        echo json_encode($category);
        exit;
    }
    
    // Update category
    if ($action === 'update') {
        $data = getInput();
        $id = $data['id'] ?? null;
        $name = trim($data['name'] ?? '');
        $color = trim($data['color'] ?? '#0d6efd');
        $icon = trim($data['icon'] ?? '');
        
        if (!$id || empty($name)) {
            http_response_code(400);
            echo json_encode(['error' => 'Category ID and name are required']);
            exit;
        }
        
        // Check if category belongs to user (can't edit system categories)
        $stmt = $pdo->prepare("SELECT user_id, is_system FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $category = $stmt->fetch();
        
        if (!$category) {
            http_response_code(404);
            echo json_encode(['error' => 'Category not found']);
            exit;
        }
        
        if ($category['is_system'] == 1) {
            http_response_code(403);
            echo json_encode(['error' => 'Cannot edit system categories']);
            exit;
        }
        
        if ($category['user_id'] != $_SESSION['user_id']) {
            http_response_code(403);
            echo json_encode(['error' => 'Not authorized']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            UPDATE categories 
            SET name = ?, color = ?, icon = ? 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$name, $color, $icon, $id, $_SESSION['user_id']]);
        
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $category = $stmt->fetch();
        
        echo json_encode($category);
        exit;
    }
    
    // Delete category
    if ($action === 'delete') {
        $data = getInput();
        $id = $data['id'] ?? null;
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Category ID required']);
            exit;
        }
        
        // Check if category belongs to user (can't delete system categories)
        $stmt = $pdo->prepare("SELECT user_id, is_system FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $category = $stmt->fetch();
        
        if (!$category) {
            http_response_code(404);
            echo json_encode(['error' => 'Category not found']);
            exit;
        }
        
        if ($category['is_system'] == 1) {
            http_response_code(403);
            echo json_encode(['error' => 'Cannot delete system categories']);
            exit;
        }
        
        if ($category['user_id'] != $_SESSION['user_id']) {
            http_response_code(403);
            echo json_encode(['error' => 'Not authorized']);
            exit;
        }
        
        // Remove category from tasks (set to NULL)
        $stmt = $pdo->prepare("UPDATE tasks SET category_id = NULL WHERE category_id = ?");
        $stmt->execute([$id]);
        
        // Delete category
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
