<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_id'])){
    header('Location: /tms/');
    exit;
}

// Redirect admins and superadmins to admin panel for profile
if(in_array($_SESSION['role'], ['admin', 'superadmin'])){
    // Allow them to access profile from dashboard
}

require_once __DIR__ . '/../config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile - Task Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/tms/public/css/style.css">
    <script src="https://widget.cloudinary.com/v2.0/global/all.js" type="text/javascript"></script>
</head>
<body>
    <header class="topbar shadow-sm fixed-top">
        <div class="container-fluid d-flex align-items-center justify-content-between px-3">
            <div class="d-flex align-items-center gap-3">
                <button id="toggleSidebar" class="btn btn-sm btn-outline-light d-md-none"><i class="fa fa-bars"></i></button>
                <h5 class="m-0 text-white">My Profile</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php 
                $userName = htmlspecialchars($_SESSION['name'] ?? ''); 
                $userEmail = htmlspecialchars($_SESSION['email'] ?? ''); 
                $userId = $_SESSION['user_id'] ?? null; 
                $userRole = htmlspecialchars($_SESSION['role'] ?? ''); 
                ?>
                <span id="greeting" class="text-white">Hello, <?php echo $userName ?: 'User'; ?></span>
                <?php if($userRole === 'admin' || $userRole === 'superadmin'): ?>
                <a href="/tms/admin" class="btn btn-sm btn-warning"><i class="fa fa-shield me-1"></i>Admin</a>
                <?php endif; ?>
                <a href="auth/logout.php" id="logoutBtn" class="btn btn-sm btn-outline-light ms-2">Logout</a>
            </div>
        </div>
    </header>

    <div class="container-fluid" style="padding-top:70px">
        <div class="row">
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <?php if(in_array($userRole, ['admin', 'superadmin'])): ?>
                            <?php if($userRole === 'superadmin'): ?>
                            <li class="nav-item"><a class="nav-link text-white" href="/tms/admin" id="systemStatsLink"><i class="fa fa-chart-bar me-2"></i>System Stats</a></li>
                            <?php endif; ?>
                            <li class="nav-item"><a class="nav-link text-white" href="/tms/admin"><i class="fa fa-users me-2"></i>Users</a></li>
                            <li class="nav-item"><a class="nav-link text-white" href="/tms/admin"><i class="fa fa-tasks me-2"></i>All Tasks</a></li>
                            <li class="nav-item"><a class="nav-link active text-white" href="/tms/profile"><i class="fa fa-user me-2"></i>My Profile</a></li>
                            <li class="nav-item"><a class="nav-link text-white" href="/tms/dashboard"><i class="fa fa-home me-2"></i>Go to Dashboard</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link text-white" href="/tms/dashboard"><i class="fa fa-home me-2"></i>Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link active text-white" href="/tms/profile"><i class="fa fa-user me-2"></i>My Profile</a></li>
                            <li class="nav-item mt-3 px-3 text-muted">Filters</li>
                            <li class="nav-item"><a class="nav-link text-white filter" href="/tms/dashboard" data-status="all"><i class="fa fa-list me-2"></i>All Tasks</a></li>
                            <li class="nav-item"><a class="nav-link text-white filter" href="/tms/dashboard" data-status="pending"><i class="fa fa-clock me-2"></i>Pending</a></li>
                            <li class="nav-item"><a class="nav-link text-white filter" href="/tms/dashboard" data-status="in_progress"><i class="fa fa-spinner me-2"></i>In Progress</a></li>
                            <li class="nav-item"><a class="nav-link text-white filter" href="/tms/dashboard" data-status="completed"><i class="fa fa-check me-2"></i>Completed</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h2><i class="fa fa-user me-2"></i>My Profile</h2>
                </div>

                <div class="row">
                    <!-- Profile Image Section -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <img 
                                        id="profileImage" 
                                        src="<?php echo htmlspecialchars($_SESSION['profile_image'] ?? '/tms/public/img/user.jpg'); ?>" 
                                        alt="Profile Image" 
                                        class="rounded-circle border border-3 border-primary"
                                        style="width: 150px; height: 150px; object-fit: cover; cursor: pointer;"
                                        onclick="openImageUpload()"
                                    >
                                </div>
                                <button class="btn btn-primary btn-sm" onclick="openImageUpload()">
                                    <i class="fa fa-camera me-2"></i>Change Photo
                                </button>
                                <input type="file" id="imageInput" accept="image/*" style="display:none;" onchange="handleImageSelect(event)">
                            </div>
                        </div>
                    </div>

                    <!-- Profile Information -->
                    <div class="col-md-8">
                        <!-- Personal Information Card -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fa fa-user-edit me-2"></i>Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <form id="profileForm">
                                    <div class="mb-3">
                                        <label for="profileName" class="form-label">
                                            <i class="fa fa-user me-2"></i>Full Name
                                        </label>
                                        <input 
                                            type="text" 
                                            class="form-control" 
                                            id="profileName" 
                                            name="name"
                                            required
                                        >
                                    </div>
                                    <div class="mb-3">
                                        <label for="profileEmail" class="form-label">
                                            <i class="fa fa-envelope me-2"></i>Email Address
                                        </label>
                                        <input 
                                            type="email" 
                                            class="form-control" 
                                            id="profileEmail" 
                                            name="email"
                                            required
                                        >
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fa fa-shield me-2"></i>Role
                                        </label>
                                        <input 
                                            type="text" 
                                            class="form-control" 
                                            value="<?php echo ucfirst($userRole); ?>" 
                                            disabled
                                        >
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fa fa-calendar me-2"></i>Member Since
                                        </label>
                                        <input 
                                            type="text" 
                                            class="form-control" 
                                            id="memberSince" 
                                            disabled
                                        >
                                    </div>
                                    <button type="submit" class="btn btn-primary" id="updateProfileBtn">
                                        <i class="fa fa-save me-2"></i>Update Profile
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Change Password Card -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fa fa-lock me-2"></i>Change Password</h5>
                            </div>
                            <div class="card-body">
                                <form id="passwordForm">
                                    <div class="mb-3">
                                        <label for="currentPassword" class="form-label">
                                            <i class="fa fa-key me-2"></i>Current Password
                                        </label>
                                        <div class="position-relative">
                                            <input 
                                                type="password" 
                                                class="form-control" 
                                                id="currentPassword" 
                                                name="current_password"
                                                required
                                            >
                                            <button 
                                                type="button" 
                                                class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" 
                                                style="border: none; background: none; color: #6c757d;"
                                                onclick="togglePassword('currentPassword')"
                                            >
                                                <i class="fas fa-eye" id="currentPasswordToggle"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="newPassword" class="form-label">
                                            <i class="fa fa-lock me-2"></i>New Password
                                        </label>
                                        <div class="position-relative">
                                            <input 
                                                type="password" 
                                                class="form-control" 
                                                id="newPassword" 
                                                name="new_password"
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
                                    </div>
                                    <div class="mb-3">
                                        <label for="confirmPassword" class="form-label">
                                            <i class="fa fa-lock me-2"></i>Confirm New Password
                                        </label>
                                        <div class="position-relative">
                                            <input 
                                                type="password" 
                                                class="form-control" 
                                                id="confirmPassword" 
                                                name="confirm_password"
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
                                    </div>
                                    <button type="submit" class="btn btn-warning" id="changePasswordBtn">
                                        <i class="fa fa-key me-2"></i>Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/tms/public/js/toast.js"></script>
    <script src="/tms/public/js/preloader.js"></script>
    <script>
        let cloudinaryConfig = null;
        let currentUser = null;

        // Load profile data
        async function loadProfile() {
            try {
                Preloader.show('Loading profile...');
                const res = await fetch('/tms/api/profile.php?action=get');
                const data = await res.json();
                Preloader.hide();
                
                if (data.id) {
                    currentUser = data;
                    document.getElementById('profileName').value = data.name || '';
                    document.getElementById('profileEmail').value = data.email || '';
                    
                    if (data.profile_image) {
                        document.getElementById('profileImage').src = data.profile_image;
                    }
                    
                    if (data.created_at) {
                        const date = new Date(data.created_at);
                        document.getElementById('memberSince').value = date.toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                    }
                } else {
                    Toast.error('Failed to load profile');
                }
            } catch(err) {
                Preloader.hide();
                Toast.error('Error loading profile');
                console.error(err);
            }
        }

        // Load Cloudinary config
        async function loadCloudinaryConfig() {
            try {
                const res = await fetch('/tms/api/profile.php?action=get_upload_config');
                cloudinaryConfig = await res.json();
            } catch(err) {
                console.error('Failed to load Cloudinary config:', err);
            }
        }

        // Open image upload
        function openImageUpload() {
            document.getElementById('imageInput').click();
        }

        // Handle image selection
        async function handleImageSelect(event) {
            const file = event.target.files[0];
            if (!file) return;

            // Validate file type
            if (!file.type.startsWith('image/')) {
                Toast.error('Please select an image file');
                return;
            }

            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                Toast.error('Image size must be less than 5MB');
                return;
            }

            try {
                Preloader.show('Uploading image...');
                
                // Upload to Cloudinary
                const formData = new FormData();
                formData.append('file', file);
                formData.append('upload_preset', cloudinaryConfig.upload_preset);
                formData.append('folder', cloudinaryConfig.asset_folder);
                
                const uploadUrl = `https://api.cloudinary.com/v1_1/${cloudinaryConfig.cloud_name}/image/upload`;
                
                const uploadRes = await fetch(uploadUrl, {
                    method: 'POST',
                    body: formData
                });
                
                const uploadData = await uploadRes.json();
                
                if (uploadData.secure_url) {
                    // Keep preloader while updating database
                    Preloader.show('Saving image...');
                    
                    // Update profile image in database
                    const updateRes = await fetch('/tms/api/profile.php?action=update_image', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({image_url: uploadData.secure_url})
                    });
                    
                    const updateData = await updateRes.json();
                    Preloader.hide();
                    
                    if (updateData.success) {
                        document.getElementById('profileImage').src = uploadData.secure_url;
                        // Update header image if exists
                        const headerImg = document.querySelector('header img[alt="Profile"]');
                        if (headerImg) {
                            headerImg.src = uploadData.secure_url;
                        }
                        Toast.success('Profile image updated successfully!');
                    } else {
                        Toast.error(updateData.error || 'Failed to update profile image');
                    }
                } else {
                    Preloader.hide();
                    Toast.error('Failed to upload image to Cloudinary');
                }
            } catch(err) {
                Preloader.hide();
                Toast.error('Error uploading image');
                console.error(err);
            }
        }

        // Update profile form
        document.getElementById('profileForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const name = document.getElementById('profileName').value.trim();
            const email = document.getElementById('profileEmail').value.trim();
            
            if (!name) {
                Toast.error('Name is required');
                return;
            }
            
            const btn = document.getElementById('updateProfileBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
            Preloader.show('Updating profile...');
            
            try {
                const res = await fetch('/tms/api/profile.php?action=update', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({name, email})
                });
                const data = await res.json();
                Preloader.hide();
                
                if (data.success) {
                    Toast.success('Profile updated successfully!');
                    // Update session info in page
                    if (data.user) {
                        document.getElementById('greeting').textContent = 'Hello, ' + data.user.name;
                    }
                } else {
                    Toast.error(data.error || 'Failed to update profile');
                }
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-save me-2"></i>Update Profile';
            } catch(err) {
                Preloader.hide();
                Toast.error('Error updating profile');
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-save me-2"></i>Update Profile';
                console.error(err);
            }
        });

        // Change password form
        document.getElementById('passwordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (newPassword !== confirmPassword) {
                Toast.error('New passwords do not match!');
                return;
            }
            
            if (newPassword.length < 6) {
                Toast.error('Password must be at least 6 characters!');
                return;
            }
            
            const btn = document.getElementById('changePasswordBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Changing...';
            Preloader.show('Changing password...');
            
            try {
                const res = await fetch('/tms/api/profile.php?action=change_password', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        current_password: currentPassword,
                        new_password: newPassword,
                        confirm_password: confirmPassword
                    })
                });
                const data = await res.json();
                Preloader.hide();
                
                if (data.success) {
                    Toast.success('Password changed successfully!');
                    document.getElementById('passwordForm').reset();
                } else {
                    Toast.error(data.error || 'Failed to change password');
                }
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-key me-2"></i>Change Password';
            } catch(err) {
                Preloader.hide();
                Toast.error('Error changing password');
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-key me-2"></i>Change Password';
                console.error(err);
            }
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

        // Logout
        document.getElementById('logoutBtn')?.addEventListener('click', async (e) => {
            e.preventDefault();
            Preloader.show('Logging out...');
            try {
                await fetch('/tms/auth/logout.php');
                Toast.success('Logged out successfully!');
                setTimeout(() => {
                    window.location.href = '/tms/';
                }, 500);
            } catch(err) {
                Preloader.hide();
                Toast.error('Error logging out');
            }
        });

        // Initialize
        loadCloudinaryConfig().then(() => {
            loadProfile();
        });
    </script>
</body>
</html>
