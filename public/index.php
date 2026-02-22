<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(isset($_SESSION['user_id'])){
    header('Location: /tms/dashboard');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Task Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/tms/public/css/style.css">
</head>
<body>
    <div class="landing-hero">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <h1>
                        <i class="fas fa-tasks me-3"></i>
                       Task Tracking System
                    </h1>
                    <p class="lead">
                        Organize your tasks efficiently. Stay productive and never miss a deadline.
                    </p>
                    <div class="landing-actions">
                        <a href="/tms/login" class="landing-btn landing-btn-primary">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a>
                        <a href="/tms/register" class="landing-btn landing-btn-outline">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </a>
                    </div>
                    <div class="mt-5">
                        <div class="row g-4 text-start">
                            <div class="col-md-4">
                                <div class="text-center text-md-start">
                                    <i class="fas fa-check-circle fa-2x mb-3" style="opacity: 0.8;"></i>
                                    <h5>Easy to Use</h5>
                                    <p style="opacity: 0.8;">Simple and intuitive interface for managing your tasks</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center text-md-start">
                                    <i class="fas fa-clock fa-2x mb-3" style="opacity: 0.8;"></i>
                                    <h5>Track Deadlines</h5>
                                    <p style="opacity: 0.8;">Never miss important deadlines with our reminder system</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center text-md-start">
                                    <i class="fas fa-chart-line fa-2x mb-3" style="opacity: 0.8;"></i>
                                    <h5>Stay Organized</h5>
                                    <p style="opacity: 0.8;">Prioritize tasks and track your productivity</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/tms/public/js/toast.js"></script>
</body>
</html>
