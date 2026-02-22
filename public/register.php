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

$name = $email = $password = $confirm_password = "";
$name_err = $email_err = $password_err = $confirm_password_err = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Name validation
    if(empty(trim($_POST["name"]))){
        $name_err = "Please enter your name.";
    } else {
        $name = trim($_POST["name"]);
    }

    // Email validation
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter an email.";
    } else {
        $email = trim($_POST["email"]);
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $email_err = "Please enter a valid email address.";
        } else {
            $sql = "SELECT id FROM users WHERE email = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if($stmt->num_rows > 0){
                $email_err = "This email is already registered.";
            }
            $stmt->close();
        }
    }

    // Password validation
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter a password.";
    } elseif(strlen(trim($_POST["password"])) < 6){
        $password_err = "Password must be at least 6 characters.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Confirm password
    if(empty(trim($_POST["confirm_password"]))){
        $confirm_password_err = "Please confirm your password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if($password != $confirm_password){
            $confirm_password_err = "Passwords do not match.";
        }
    }

    // Insert
    if(empty($name_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err)){
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'user')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $name, $email, $hashed_password);
        if($stmt->execute()){
            $stmt->close();
            $conn->close();
            $_SESSION['registration_success'] = true;
            header('Location: /tms/login?registered=1');
            exit;
        } else {
            $email_err = "Something went wrong. Please try again.";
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
    <title>Register - Task Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/tms/public/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-user-plus me-2"></i>Register</h1>
                <p>Create your account to get started</p>
            </div>

            <form method="post" class="auth-form" id="registerForm">
                <div class="mb-3">
                    <label for="name" class="form-label">
                        <i class="fas fa-user me-2"></i>Full Name
                    </label>
                    <input 
                        type="text" 
                        name="name" 
                        id="name"
                        class="form-control <?php echo $name_err ? 'is-invalid' : ''; ?>" 
                        value="<?php echo htmlspecialchars($name); ?>"
                        placeholder="Enter your full name"
                        required
                    >
                    <?php if($name_err): ?>
                        <div class="invalid-feedback">
                            <i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($name_err); ?>
                        </div>
                    <?php endif; ?>
                </div>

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
                            placeholder="Enter your password (min. 6 characters)"
                            required
                            minlength="6"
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

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">
                        <i class="fas fa-lock me-2"></i>Confirm Password
                    </label>
                    <div class="position-relative">
                        <input 
                            type="password" 
                            name="confirm_password" 
                            id="confirm_password"
                            class="form-control <?php echo $confirm_password_err ? 'is-invalid' : ''; ?>" 
                            placeholder="Confirm your password"
                            required
                        >
                        <button 
                            type="button" 
                            class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" 
                            style="border: none; background: none; color: #6c757d;"
                            onclick="togglePassword('confirm_password')"
                        >
                            <i class="fas fa-eye" id="confirm_passwordToggle"></i>
                        </button>
                    </div>
                    <?php if($confirm_password_err): ?>
                        <div class="invalid-feedback">
                            <i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($confirm_password_err); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn auth-btn auth-btn-primary" id="submitBtn">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </button>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="/tms/login">Login here</a></p>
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
        // Show success toast if redirected from registration
        <?php if(isset($_GET['registered'])): ?>
            Toast.success('Registration successful! Please login to continue.');
        <?php endif; ?>

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                Toast.error('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                Toast.error('Password must be at least 6 characters!');
                return false;
            }
            
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating Account...';
            Preloader.show('Creating your account...');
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
