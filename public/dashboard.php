<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_id'])){
    header('Location: /tms/');
    exit;
}
// Redirect admins and superadmins to admin panel
if(in_array($_SESSION['role'], ['admin', 'superadmin'])){
    header('Location: /tms/admin');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Task Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/tms/public/css/style.css">
    <link rel="stylesheet" href="/tms/public/css/dashboard.css">
</head>
<body>
    <header class="topbar shadow-sm fixed-top">
        <div class="container-fluid d-flex align-items-center justify-content-between px-3">
            <div class="d-flex align-items-center gap-3">
                <button id="toggleSidebar" class="btn btn-sm btn-outline-light d-md-none"><i class="fa fa-bars"></i></button>
                <h5 class="m-0 text-white"><i class="fa fa-tasks me-2"></i>Task Management</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <input id="searchInput" class="form-control form-control-sm d-none d-md-block" placeholder="Search tasks..." style="max-width: 250px;">
                <?php $userName = htmlspecialchars($_SESSION['name'] ?? ''); $userEmail = htmlspecialchars($_SESSION['email'] ?? ''); $userId = $_SESSION['user_id'] ?? null; $userRole = htmlspecialchars($_SESSION['role'] ?? ''); ?>
                <div class="d-flex align-items-center gap-2">
                    <?php if(isset($_SESSION['profile_image']) && $_SESSION['profile_image']): ?>
                    <img src="<?php echo htmlspecialchars($_SESSION['profile_image']); ?>" 
                         alt="Profile" 
                         class="rounded-circle" 
                         style="width: 32px; height: 32px; object-fit: cover; border: 2px solid white;">
                    <?php endif; ?>
                    <span id="greeting" class="text-white d-none d-md-inline">Hello, <?php echo $userName ?: 'User'; ?></span>
                </div>
                <?php if($userRole === 'admin'): ?>
                <a href="/tms/admin" class="btn btn-sm btn-warning"><i class="fa fa-shield me-1"></i>Admin</a>
                <?php endif; ?>
                <a href="/tms/profile" class="btn btn-sm btn-outline-light"><i class="fa fa-user me-1"></i>Profile</a>
                <a href="auth/logout.php" id="logoutBtn" class="btn btn-sm btn-outline-light">Logout</a>
            </div>
        </div>
    </header>

    <div class="container-fluid" style="padding-top:70px">
        <div class="row">
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item"><a class="nav-link active text-white" href="#" id="dashboardLink"><i class="fa fa-home me-2"></i>Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link text-white" href="/tms/profile"><i class="fa fa-user me-2"></i>My Profile</a></li>
                        <li class="nav-item mt-3 px-3 text-muted small">FILTERS</li>
                        <li class="nav-item"><a class="nav-link text-white filter" href="#" data-status="all"><i class="fa fa-list me-2"></i>All Tasks</a></li>
                        <li class="nav-item"><a class="nav-link text-white filter" href="#" data-status="pending"><i class="fa fa-clock me-2"></i>Pending</a></li>
                        <li class="nav-item"><a class="nav-link text-white filter" href="#" data-status="in_progress"><i class="fa fa-spinner me-2"></i>In Progress</a></li>
                        <li class="nav-item"><a class="nav-link text-white filter" href="#" data-status="completed"><i class="fa fa-check me-2"></i>Completed</a></li>
                        <li class="nav-item mt-3 px-3 text-muted small">PRIORITY</li>
                        <li class="nav-item"><a class="nav-link text-white filter" href="#" data-priority="high"><i class="fa fa-bolt text-danger me-2"></i>High</a></li>
                        <li class="nav-item"><a class="nav-link text-white filter" href="#" data-priority="medium"><i class="fa fa-exclamation-triangle text-warning me-2"></i>Medium</a></li>
                        <li class="nav-item"><a class="nav-link text-white filter" href="#" data-priority="low"><i class="fa fa-leaf text-success me-2"></i>Low</a></li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 pb-2 mb-3">
                    <h2 id="pageHeading" class="fw-bold"><i class="fa fa-tasks me-2"></i>Dashboard</h2>
                    <button id="addTaskBtn" class="btn btn-primary btn-lg shadow-sm">
                        <i class="fa fa-plus me-2"></i>Add New Task
                    </button>
                </div>

                <!-- Stats Cards -->
                <div id="stats" class="row g-3 mb-4">
                    <!-- Stats will be inserted here by JS -->
                </div>

                <!-- View Toggle -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="btn-group" role="group">
                        <input type="radio" class="btn-check" name="viewMode" id="viewGrid" checked>
                        <label class="btn btn-outline-primary" for="viewGrid"><i class="fa fa-th me-1"></i>Grid</label>
                        <input type="radio" class="btn-check" name="viewMode" id="viewList">
                        <label class="btn btn-outline-primary" for="viewList"><i class="fa fa-list me-1"></i>List</label>
                    </div>
                    <div class="text-muted small">
                        <span id="taskCount">0</span> tasks
                    </div>
                </div>

                <!-- Tasks Grid View -->
                <div id="tasksGrid" class="row g-3 mb-4">
                    <!-- Tasks will be inserted here by JS -->
                </div>

                <!-- Tasks List View -->
                <div id="tasksList" class="card shadow-sm" style="display: none;">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="tasksTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Task</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Due Date</th>
                                        <th>Time</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Tasks populated by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div id="emptyState" class="text-center py-5" style="display: none;">
                    <i class="fa fa-tasks fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">No tasks found</h4>
                    <p class="text-muted">Get started by creating your first task!</p>
                    <button id="addTaskBtnEmpty" class="btn btn-primary mt-3">
                        <i class="fa fa-plus me-2"></i>Add Your First Task
                    </button>
                </div>
            </main>
        </div>
    </div>

    <!-- Task Modal -->
    <div class="modal fade" id="taskModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form id="taskForm" class="modal-content shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalTitle"><i class="fa fa-plus me-2"></i>Add New Task</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="taskId">
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fa fa-heading me-2"></i>Title <span class="text-danger">*</span></label>
                        <input id="title" class="form-control form-control-lg" placeholder="Enter task title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fa fa-align-left me-2"></i>Description</label>
                        <textarea id="description" class="form-control" rows="4" placeholder="Enter task description"></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><i class="fa fa-tasks me-2"></i>Status</label>
                            <select id="status" class="form-select">
                                <option value="pending">Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><i class="fa fa-flag me-2"></i>Priority</label>
                            <select id="priority" class="form-select">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label fw-bold"><i class="fa fa-calendar me-2"></i>Due Date</label>
                        <input id="due_date" type="datetime-local" class="form-control">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fa fa-save me-2"></i>Save Task
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/tms/public/js/toast.js"></script>
    <script src="/tms/public/js/preloader.js"></script>
    <script>
        window.__CURRENT_USER = {
            id: <?php echo $userId ? json_encode((int)$userId) : 'null'; ?>,
            name: <?php echo json_encode($userName); ?>,
            email: <?php echo json_encode($userEmail); ?>,
            role: <?php echo json_encode($userRole); ?>
        };
    </script>
    <script src="/tms/public/js/app.js"></script>
</body>
</html>
