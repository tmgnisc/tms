<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tms";

// Try to connect to existing database first
// If database doesn't exist, create it
try {
    $dsn = "mysql:host={$servername};charset=utf8mb4";
    $pdo_temp = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    
    // Check if database exists
    $stmt = $pdo_temp->query("SHOW DATABASES LIKE '{$dbname}'");
    $db_exists = $stmt->rowCount() > 0;
    
    // Create database only if it doesn't exist
    if (!$db_exists) {
        $pdo_temp->exec("CREATE DATABASE {$dbname} CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    }
    $pdo_temp = null;
} catch (PDOException $e) {
    // If connection fails, try to continue - database might already exist
    // We'll catch the error when trying to connect to the specific database
}

// Create mysqli connection (kept for compatibility)
// Use @ to suppress errors if database doesn't exist yet
$conn = @new mysqli($servername, $username, $password, $dbname);
if ($conn && $conn->connect_error) {
    // If mysqli fails, set to null - we'll use PDO
    $conn = null;
}

// Create PDO connection
try {
    $dsn = "mysql:host={$servername};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    // Auto-create tables if they don't exist
    createTablesIfNotExist($pdo);
    
    // Create superadmin if doesn't exist
    createSuperAdminIfNotExist($pdo);
    
    // Reconnect mysqli after tables are created
    if (!$conn) {
        $conn = @new mysqli($servername, $username, $password, $dbname);
    }
    
} catch (Exception $e) {
    // Return JSON error if included by API
    if (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]);
        exit;
    }
    die("Database connection failed: " . $e->getMessage());
}

/**
 * Create database tables if they don't exist
 */
function createTablesIfNotExist($pdo) {
    // Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(200) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('superadmin','admin','user') DEFAULT 'user',
            is_active TINYINT(1) DEFAULT 1,
            profile_image VARCHAR(500) NULL,
            last_login DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_role (role),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
    
    // Add is_active and last_login columns if they don't exist (for existing installations)
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'is_active'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) DEFAULT 1 AFTER role");
        }
    } catch (PDOException $e) {
        // Column might already exist or table doesn't exist yet, ignore
    }
    
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_image'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN profile_image VARCHAR(500) NULL AFTER is_active");
        }
    } catch (PDOException $e) {
        // Column might already exist or table doesn't exist yet, ignore
    }
    
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN last_login DATETIME NULL AFTER profile_image");
        }
    } catch (PDOException $e) {
        // Column might already exist or table doesn't exist yet, ignore
    }
    
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'updated_at'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
        }
    } catch (PDOException $e) {
        // Column might already exist or table doesn't exist yet, ignore
    }
    
    // Update role enum to include superadmin if needed
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM users WHERE Field = 'role'");
        $column = $stmt->fetch();
        if ($column && strpos($column['Type'], 'superadmin') === false) {
            $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin','admin','user') DEFAULT 'user'");
        }
    } catch (PDOException $e) {
        // Might fail if already updated or table doesn't exist yet, ignore
    }
    
    // Create tasks table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            status ENUM('pending','in_progress','completed') DEFAULT 'pending',
            priority ENUM('low','medium','high') DEFAULT 'low',
            due_date DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_user_id (user_id),
            INDEX idx_status (status),
            INDEX idx_priority (priority),
            INDEX idx_due_date (due_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
    
    // Update due_date column to DATETIME if it's currently DATE
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM tasks WHERE Field = 'due_date'");
        $column = $stmt->fetch();
        if ($column && strtolower($column['Type']) === 'date') {
            $pdo->exec("ALTER TABLE tasks MODIFY COLUMN due_date DATETIME NULL");
        }
    } catch (PDOException $e) {
        // Column might not exist yet or already updated, ignore
    }
    
    // Create OTP table for password reset
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS otps (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            email VARCHAR(200) NOT NULL,
            otp_code VARCHAR(6) NOT NULL,
            purpose ENUM('password_reset','email_verification') DEFAULT 'password_reset',
            expires_at DATETIME NOT NULL,
            is_used TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_email (email),
            INDEX idx_otp_code (otp_code),
            INDEX idx_expires_at (expires_at),
            INDEX idx_is_used (is_used)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
}

/**
 * Create superadmin user if it doesn't exist
 */
function createSuperAdminIfNotExist($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute(['superadmin@tms.com']);
        $superadmin = $stmt->fetch();
        
        if (!$superadmin) {
            $password_hash = password_hash('superadmin123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password_hash, role, is_active) 
                VALUES (?, ?, ?, 'superadmin', 1)
            ");
            $stmt->execute([
                'Super Admin',
                'superadmin@tms.com',
                $password_hash
            ]);
        }
    } catch (PDOException $e) {
        // Ignore errors - might be table doesn't exist yet
    }
}

// Ready: $pdo (PDO) and $conn (mysqli) are available
?>
