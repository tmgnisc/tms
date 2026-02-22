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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password - Task Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/tms/public/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-key me-2"></i>Forgot Password</h1>
                <p>Enter your email to receive an OTP code</p>
            </div>

            <!-- Step 1: Request OTP -->
            <div id="step1">
                <form id="requestOTPForm" class="auth-form">
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope me-2"></i>Email Address
                        </label>
                        <input 
                            type="email" 
                            name="email" 
                            id="email"
                            class="form-control" 
                            placeholder="Enter your email"
                            required
                        >
                        <div class="invalid-feedback"></div>
                    </div>

                    <button type="submit" class="btn auth-btn auth-btn-primary" id="requestOTPBtn">
                        <i class="fas fa-paper-plane me-2"></i>Send OTP
                    </button>
                </form>
            </div>

            <!-- Step 2: Verify OTP -->
            <div id="step2" style="display:none;">
                <form id="verifyOTPForm" class="auth-form">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        An OTP has been sent to your email. Please check your inbox.
                    </div>
                    
                    <div class="mb-3">
                        <label for="otp" class="form-label">
                            <i class="fas fa-shield-alt me-2"></i>Enter OTP Code
                        </label>
                        <input 
                            type="text" 
                            name="otp" 
                            id="otp"
                            class="form-control text-center" 
                            placeholder="000000"
                            maxlength="6"
                            pattern="[0-9]{6}"
                            required
                            style="font-size: 24px; letter-spacing: 10px;"
                            autocomplete="off"
                        >
                        <small class="text-muted">Enter the 6-digit code sent to your email</small>
                        <div class="invalid-feedback"></div>
                    </div>

                    <button type="submit" class="btn auth-btn auth-btn-primary" id="verifyOTPBtn">
                        <i class="fas fa-check me-2"></i>Verify OTP
                    </button>
                    
                    <button type="button" class="btn btn-link w-100 mt-2" id="resendOTPBtn">
                        <i class="fas fa-redo me-2"></i>Resend OTP
                    </button>
                </form>
            </div>

            <!-- Step 3: Reset Password -->
            <div id="step3" style="display:none;">
                <form id="resetPasswordForm" class="auth-form">
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        OTP verified successfully! Please enter your new password.
                    </div>
                    
                    <div class="mb-3">
                        <label for="newPassword" class="form-label">
                            <i class="fas fa-lock me-2"></i>New Password
                        </label>
                        <div class="position-relative">
                            <input 
                                type="password" 
                                name="password" 
                                id="newPassword"
                                class="form-control" 
                                placeholder="Enter new password (min. 6 characters)"
                                required
                                minlength="6"
                            >
                            <button 
                                type="button" 
                                class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" 
                                style="border: none; background: none; color: #6c757d;"
                                onclick="togglePassword('newPassword')"
                            >
                                <i class="fas fa-eye" id="newPasswordToggle"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="mb-3">
                        <label for="confirmPassword" class="form-label">
                            <i class="fas fa-lock me-2"></i>Confirm Password
                        </label>
                        <div class="position-relative">
                            <input 
                                type="password" 
                                name="confirm_password" 
                                id="confirmPassword"
                                class="form-control" 
                                placeholder="Confirm new password"
                                required
                                minlength="6"
                            >
                            <button 
                                type="button" 
                                class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" 
                                style="border: none; background: none; color: #6c757d;"
                                onclick="togglePassword('confirmPassword')"
                            >
                                <i class="fas fa-eye" id="confirmPasswordToggle"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback"></div>
                    </div>

                    <button type="submit" class="btn auth-btn auth-btn-primary" id="resetPasswordBtn">
                        <i class="fas fa-save me-2"></i>Reset Password
                    </button>
                </form>
            </div>

            <div class="auth-footer">
                <p>
                    <a href="/tms/login" class="text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i>Back to Login
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/tms/public/js/toast.js"></script>
    <script src="/tms/public/js/preloader.js"></script>
    <script>
        let resetToken = null;
        let userEmail = '';

        // Step 1: Request OTP
        document.getElementById('requestOTPForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const email = document.getElementById('email').value;
            userEmail = email;
            
            const btn = document.getElementById('requestOTPBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending OTP...';
            Preloader.show('Sending OTP...');
            
            try {
                const res = await fetch('/tms/api/forgot-password.php?action=request_otp', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({email})
                });
                const data = await res.json();
                Preloader.hide();
                
                if (data.success) {
                    Toast.success(data.message);
                    document.getElementById('step1').style.display = 'none';
                    document.getElementById('step2').style.display = 'block';
                    document.getElementById('otp').focus();
                } else {
                    Toast.error(data.error || 'Failed to send OTP');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Send OTP';
                }
            } catch(err) {
                Preloader.hide();
                Toast.error('Network error. Please try again.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Send OTP';
            }
        });

        // Step 2: Verify OTP
        document.getElementById('verifyOTPForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            let otp = document.getElementById('otp').value;
            
            // Normalize OTP - remove non-digits and pad to 6 digits with leading zeros
            otp = otp.replace(/\D/g, '').padStart(6, '0');
            
            if (otp.length !== 6) {
                Toast.error('Please enter a valid 6-digit OTP code');
                return;
            }
            
            const btn = document.getElementById('verifyOTPBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verifying...';
            Preloader.show('Verifying OTP...');
            
            try {
                const requestBody = {
                    email: userEmail.trim().toLowerCase(), 
                    otp: otp
                };
                
                console.log('Sending OTP verification:', requestBody);
                
                const res = await fetch('/tms/api/forgot-password.php?action=verify_otp', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(requestBody)
                });
                
                console.log('Response status:', res.status, res.statusText);
                
                let data;
                const responseText = await res.text();
                console.log('Response text:', responseText);
                
                try {
                    data = JSON.parse(responseText);
                } catch(parseErr) {
                    Preloader.hide();
                    Toast.error('Invalid response from server. Please try again.');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check me-2"></i>Verify OTP';
                    console.error('JSON parse error:', parseErr, 'Response:', responseText);
                    return;
                }
                
                Preloader.hide();
                
                if (res.ok && data.success) {
                    resetToken = data.reset_token;
                    Toast.success(data.message);
                    document.getElementById('step2').style.display = 'none';
                    document.getElementById('step3').style.display = 'block';
                } else {
                    const errorMsg = data.error || data.message || 'Invalid OTP';
                    Toast.error(errorMsg);
                    console.error('OTP verification failed:', data);
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check me-2"></i>Verify OTP';
                }
            } catch(err) {
                Preloader.hide();
                Toast.error('Network error. Please try again.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check me-2"></i>Verify OTP';
                console.error('OTP verification error:', err);
            }
        });

        // Resend OTP
        document.getElementById('resendOTPBtn').addEventListener('click', async function() {
            Preloader.show('Resending OTP...');
            try {
                const res = await fetch('/tms/api/forgot-password.php?action=request_otp', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({email: userEmail})
                });
                const data = await res.json();
                Preloader.hide();
                
                if (data.success) {
                    Toast.success('OTP has been resent to your email');
                    document.getElementById('otp').value = '';
                    document.getElementById('otp').focus();
                } else {
                    Toast.error(data.error || 'Failed to resend OTP');
                }
            } catch(err) {
                Preloader.hide();
                Toast.error('Network error. Please try again.');
            }
        });

        // Step 3: Reset Password
        document.getElementById('resetPasswordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const password = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (password !== confirmPassword) {
                Toast.error('Passwords do not match!');
                return;
            }
            
            if (password.length < 6) {
                Toast.error('Password must be at least 6 characters!');
                return;
            }
            
            if (!resetToken) {
                Toast.error('Invalid reset session. Please start over.');
                return;
            }
            
            const btn = document.getElementById('resetPasswordBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Resetting...';
            Preloader.show('Resetting password...');
            
            try {
                const res = await fetch('/tms/api/forgot-password.php?action=reset_password', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({reset_token: resetToken, password})
                });
                const data = await res.json();
                Preloader.hide();
                
                if (data.success) {
                    Toast.success('Password reset successfully! Redirecting to login...');
                    setTimeout(() => {
                        window.location.href = '/tms/login';
                    }, 2000);
                } else {
                    Toast.error(data.error || 'Failed to reset password');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-save me-2"></i>Reset Password';
                }
            } catch(err) {
                Preloader.hide();
                Toast.error('Network error. Please try again.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-save me-2"></i>Reset Password';
            }
        });

        // Auto-format OTP input - only allow digits
        document.getElementById('otp')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '').slice(0, 6);
            e.target.value = value;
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
