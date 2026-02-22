<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

// Redirect if already logged in
if(isset($_SESSION['user_id'])){
    header('Location: /tms/dashboard');
    exit;
}

$email = $password = "";
$email_err = $password_err = $login_err = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter your email.";
    } else {
        $email = trim($_POST["email"]);
    }

    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }

    if(empty($email_err) && empty($password_err)){
        $sql = "SELECT id, name, email, password_hash, role, is_active, profile_image FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($row = $result->fetch_assoc()){
            if(password_verify($password, $row['password_hash'])){
                // Check if account is active
                if(isset($row['is_active']) && !$row['is_active']){
                    $login_err = "Account is deactivated. Please contact administrator.";
                } else {
                    // Update last login
                    $update_stmt = $conn->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
                    $update_stmt->bind_param("i", $row['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['name'] = $row['name'];
                    $_SESSION['email'] = $row['email'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['profile_image'] = $row['profile_image'] ?? null;
                    $stmt->close();
                    $conn->close();
                    header('Location: /tms/dashboard');
                    exit;
                }
            } else {
                $login_err = "Invalid password.";
            }
        } else {
            $login_err = "No account found with that email.";
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Task Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/tms/public/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-sign-in-alt me-2"></i>Login</h1>
                <p>Welcome back! Please login to continue.</p>
            </div>

            <?php if($login_err): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($login_err); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="post" class="auth-form" id="loginForm">
                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope me-2"></i>Email Address
                    </label>
                    <input 
                        type="email" 
                        name="email" 
                        id="email"
                        class="form-control <?php echo $email_err ? 'is-invalid' : ''; ?>" 
                        value="<?php echo htmlspecialchars($email); ?>"
                        placeholder="Enter your email"
                        required
                    >
                    <?php if($email_err): ?>
                        <div class="invalid-feedback">
                            <i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($email_err); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock me-2"></i>Password
                    </label>
                    <div class="position-relative">
                        <input 
                            type="password" 
                            name="password" 
                            id="password"
                            class="form-control <?php echo $password_err ? 'is-invalid' : ''; ?>" 
                            placeholder="Enter your password"
                            required
                        >
                        <button 
                            type="button" 
                            class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" 
                            style="border: none; background: none; color: #6c757d;"
                            onclick="togglePassword('password')"
                        >
                            <i class="fas fa-eye" id="passwordToggle"></i>
                        </button>
                    </div>
                    <?php if($password_err): ?>
                        <div class="invalid-feedback">
                            <i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($password_err); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn auth-btn auth-btn-primary" id="submitBtn">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </button>
            </form>

            <div class="auth-footer">
                <p>Don't have an account? <a href="/tms/register">Register here</a></p>
                <p class="mt-2">
                    <a href="/tms/forgot-password" class="text-decoration-none">
                        <i class="fas fa-key me-1"></i>Forgot Password?
                    </a>
                </p>
                <p class="mt-2">
                    <a href="/tms/" class="text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i>Back to Home
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/tms/public/js/toast.js"></script>
    <script src="/tms/public/js/preloader.js"></script>
    <script>
        // Show toast on error
        <?php if($login_err): ?>
            Toast.error('<?php echo addslashes($login_err); ?>');
        <?php endif; ?>

        // Form submission with preloader
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Logging in...';
            Preloader.show('Logging in...');
        });

        // Toggle password visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const toggle = document.getElementById(inputId + 'Toggle');
            if (input.type === 'password') {
                input.type = 'text';
                toggle.classList.remove('fa-eye');
                toggle.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                toggle.classList.remove('fa-eye-slash');
                toggle.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
