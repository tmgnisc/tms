// ============= VARIABLES =============
const adminApiUrl = 'api/admin.php';
let currentUser = window.__CURRENT_USER;
let users = [];
let tasks = [];
let allUsers = []; // For task user dropdown

// ============= DOM ELEMENTS =============
const userModalEl = document.getElementById('userModal');
const userModal = userModalEl ? new bootstrap.Modal(userModalEl) : null;
const userForm = document.getElementById('userForm');
const usersTableBody = document.querySelector('#usersTable tbody');

const taskModalEl = document.getElementById('taskModal');
const taskModal = taskModalEl ? new bootstrap.Modal(taskModalEl) : null;
const taskForm = document.getElementById('taskForm');
const tasksTableBody = document.querySelector('#tasksTable tbody');
const statsContainer = document.getElementById('stats');

const usersSection = document.getElementById('usersSection');
const tasksSection = document.getElementById('tasksSection');
const systemStatsSection = document.getElementById('systemStatsSection');
const usersTab = document.getElementById('usersTab');
const tasksTab = document.getElementById('tasksTab');
const systemStatsTab = document.getElementById('systemStatsTab');
const isSuperAdmin = window.__IS_SUPERADMIN || false;

// ============= FETCH USERS =============
async function fetchUsers(){
  try {
    Preloader.show('Loading users...');
    const res = await fetch(adminApiUrl + '?action=list_users');
    if(!res.ok) {
      const error = await res.json();
      Preloader.hide();
      Toast.error('Error: ' + (error.error || 'Unknown error'));
      return;
    }
    const data = await res.json();
    users = Array.isArray(data) ? data : [];
    allUsers = users;
    renderUsers();
    Preloader.hide();
  } catch(error) {
    Preloader.hide();
    Toast.error('Error fetching users: ' + error.message);
    console.error('Error fetching users:', error);
  }
}

// ============= FETCH TASKS =============
async function fetchTasks(){
  try {
    Preloader.show('Loading tasks...');
    const res = await fetch(adminApiUrl + '?action=list_tasks');
    if(!res.ok) {
      const error = await res.json();
      Preloader.hide();
      Toast.error('Error: ' + (error.error || 'Unknown error'));
      return;
    }
    const data = await res.json();
    tasks = Array.isArray(data) ? data : [];
    renderTasks();
    renderStats();
    populateUserDropdown();
    Preloader.hide();
  } catch(error) {
    Preloader.hide();
    Toast.error('Error fetching tasks: ' + error.message);
    console.error('Error fetching tasks:', error);
  }
}

// ============= RENDER USERS =============
function renderUsers(){
  if(!usersTableBody) return;
  usersTableBody.innerHTML = '';
  users.forEach(u => {
    const tr = document.createElement('tr');
    let roleBadge = '';
    if(u.role === 'superadmin') {
      roleBadge = '<span class="badge bg-danger"><i class="fa fa-crown me-1"></i>Super Admin</span>';
    } else if(u.role === 'admin') {
      roleBadge = '<span class="badge bg-warning text-dark">Admin</span>';
    } else {
      roleBadge = '<span class="badge bg-primary">User</span>';
    }
    
    const isActive = u.is_active !== undefined ? u.is_active : true;
    const activeBadge = isActive ? 
      '<span class="badge bg-success">Active</span>' : 
      '<span class="badge bg-secondary">Inactive</span>';
    
    const lastLogin = u.last_login ? new Date(u.last_login).toLocaleString() : 'Never';
    
    const deleteBtn = (u.id != currentUser.id && u.role !== 'superadmin') ? 
      `<button class="btn btn-sm btn-danger me-1" onclick="deleteUser(${u.id})" title="Delete"><i class="fa fa-trash"></i></button>` : '';
    
    const toggleStatusBtn = (isSuperAdmin && u.id != currentUser.id && u.role !== 'superadmin') ?
      `<button class="btn btn-sm ${isActive ? 'btn-warning' : 'btn-success'} me-1" onclick="toggleUserStatus(${u.id}, ${!isActive})" title="${isActive ? 'Deactivate' : 'Activate'}">
        <i class="fa fa-${isActive ? 'ban' : 'check'}"></i>
      </button>` : '';
    
    tr.innerHTML = `
      <td>${u.id}</td>
      <td>${u.name}</td>
      <td>${u.email}</td>
      <td>${roleBadge}</td>
      <td>${activeBadge}</td>
      <td><small>${lastLogin}</small></td>
      <td><small>${new Date(u.created_at).toLocaleDateString()}</small></td>
      <td>
        <button class="btn btn-sm btn-primary me-1" onclick="editUser(${u.id})" title="Edit"><i class="fa fa-edit"></i></button>
        ${toggleStatusBtn}
        ${deleteBtn}
      </td>
    `;
    usersTableBody.appendChild(tr);
  });
}

// ============= RENDER TASKS =============
function renderTasks(){
  if(!tasksTableBody) return;
  tasksTableBody.innerHTML = '';
  tasks.forEach(t => {
    const tr = document.createElement('tr');
    const statusBadge = t.status === 'pending' ? '<span class="badge bg-warning text-dark">Pending</span>' : 
                        t.status === 'in_progress' ? '<span class="badge bg-info text-dark">In Progress</span>' : 
                        '<span class="badge bg-success">Completed</span>';
    const priorityBadge = t.priority === 'high' ? '<span class="badge badge-priority-high">High</span>' : 
                          t.priority === 'medium' ? '<span class="badge badge-priority-medium">Medium</span>' : 
                          '<span class="badge badge-priority-low">Low</span>';
    
    tr.innerHTML = `
      <td>${t.title}</td>
      <td>${t.user_name || 'Unassigned'}</td>
      <td>${statusBadge}</td>
      <td>${priorityBadge}</td>
      <td><small>${t.due_date || '-'}</small></td>
      <td>
        <button class="btn btn-sm btn-primary me-1" onclick="editTask(${t.id})" title="Edit"><i class="fa fa-edit"></i></button>
        <button class="btn btn-sm btn-danger" onclick="deleteTask(${t.id})" title="Delete"><i class="fa fa-trash"></i></button>
      </td>
    `;
    tasksTableBody.appendChild(tr);
  });
}

// ============= RENDER STATS =============
function renderStats(){
  if(!statsContainer) return;
  const total = tasks.length;
  const pending = tasks.filter(t=>t.status==='pending').length;
  const completed = tasks.filter(t=>t.status==='completed').length;
  const overdue = tasks.filter(t=>t.due_date && new Date(t.due_date) < new Date() && t.status!=='completed').length;

  statsContainer.innerHTML = `
    <div class="col-md-3">
      <div class="card text-white bg-primary">
        <div class="card-body">
          <h6>Total Tasks</h6>
          <h3>${total}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card text-dark bg-warning">
        <div class="card-body">
          <h6>Pending</h6>
          <h3>${pending}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card text-white bg-success">
        <div class="card-body">
          <h6>Completed</h6>
          <h3>${completed}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card text-white bg-danger">
        <div class="card-body">
          <h6>Overdue</h6>
          <h3>${overdue}</h3>
        </div>
      </div>
    </div>
  `;
}

// ============= POPULATE USER DROPDOWN =============
function populateUserDropdown(){
  const select = document.getElementById('taskUserId');
  if(!select) return;
  select.innerHTML = '<option value="">Select User</option>';
  users.forEach(u => {
    const opt = document.createElement('option');
    opt.value = u.id;
    opt.textContent = u.name + ' (' + u.email + ')';
    select.appendChild(opt);
  });
}

// ============= SHOW SECTION =============
function showSection(sectionName) {
  // Hide all sections
  if(usersSection) usersSection.style.display = 'none';
  if(tasksSection) tasksSection.style.display = 'none';
  if(systemStatsSection) systemStatsSection.style.display = 'none';
  
  // Remove active class from all tabs
  if(usersTab) usersTab.classList.remove('active');
  if(tasksTab) tasksTab.classList.remove('active');
  if(systemStatsTab) systemStatsTab.classList.remove('active');
  
  // Show requested section and activate corresponding tab
  switch(sectionName) {
    case 'users':
      if(usersSection) usersSection.style.display = 'block';
      if(usersTab) usersTab.classList.add('active');
      break;
    case 'tasks':
      if(tasksSection) tasksSection.style.display = 'block';
      if(tasksTab) tasksTab.classList.add('active');
      break;
    case 'systemStats':
      if(systemStatsSection) systemStatsSection.style.display = 'block';
      if(systemStatsTab) systemStatsTab.classList.add('active');
      break;
  }
}

// ============= TAB SWITCHING =============
usersTab?.addEventListener('click', (e) => {
  e.preventDefault();
  Preloader.show('Loading users...');
  showSection('users');
  fetchUsers();
});

tasksTab?.addEventListener('click', (e) => {
  e.preventDefault();
  Preloader.show('Loading tasks...');
  showSection('tasks');
  fetchTasks();
});

systemStatsTab?.addEventListener('click', (e) => {
  e.preventDefault();
  Preloader.show('Loading statistics...');
  showSection('systemStats');
  loadSystemStats();
});

// ============= ADD USER BUTTON =============
document.getElementById('addUserBtn')?.addEventListener('click', () => {
  document.querySelector('#userForm .modal-title').textContent = 'Add User';
  userForm.reset();
  document.getElementById('userId').value = '';
  document.getElementById('userPassword').required = true;
  if(userModal) userModal.show();
});

// ============= USER FORM SUBMIT =============
userForm?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('userId').value;
  const action = id ? 'update_user' : 'add_user';
  
  const payload = {
    name: document.getElementById('userName').value,
    email: document.getElementById('userEmail').value,
    password: document.getElementById('userPassword').value,
    role: document.getElementById('userRole').value
  };
  if(id) payload.id = id;
  
  try {
    Preloader.show(id ? 'Updating user...' : 'Creating user...');
    const res = await fetch(adminApiUrl + '?action=' + action, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    Preloader.hide();
    if(!res.ok || data.error) {
      Toast.error('Error: ' + (data.error || 'Unknown error'));
      return;
    }
    Toast.success('User ' + (id ? 'updated' : 'created') + ' successfully!');
    if(userModal) userModal.hide();
    // Keep preloader while refreshing
    Preloader.show('Refreshing users...');
    await fetchUsers();
    Preloader.hide();
  } catch(err) {
    Preloader.hide();
    Toast.error('Error saving user');
    console.error(err);
  }
});

// ============= EDIT USER =============
window.editUser = function(id){
  const u = users.find(x => x.id == id);
  if(!u) return;
  
  document.querySelector('#userForm .modal-title').textContent = 'Edit User';
  document.getElementById('userId').value = u.id;
  document.getElementById('userName').value = u.name;
  document.getElementById('userEmail').value = u.email;
  document.getElementById('userRole').value = u.role;
  document.getElementById('userPassword').value = '';
  document.getElementById('userPassword').required = false;
  
  if(userModal) userModal.show();
}

// ============= DELETE USER =============
window.deleteUser = async function(id){
  if(!confirm('Are you sure? This user will be deleted.')) return;
  
  try {
    Preloader.show('Deleting user...');
    const res = await fetch(adminApiUrl + '?action=delete_user', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({id})
    });
    const data = await res.json();
    Preloader.hide();
    if(!res.ok || data.error) {
      Toast.error('Error: ' + (data.error || 'Unknown error'));
      return;
    }
    Toast.success('User deleted successfully!');
    // Keep preloader while refreshing
    Preloader.show('Refreshing users...');
    await fetchUsers();
    Preloader.hide();
  } catch(err) {
    Preloader.hide();
    Toast.error('Error deleting user');
    console.error(err);
  }
}

// ============= ADD TASK BUTTON =============
document.getElementById('addTaskBtn')?.addEventListener('click', () => {
  document.querySelector('#taskForm .modal-title').textContent = 'Add Task';
  taskForm.reset();
  document.getElementById('taskId').value = '';
  if(taskModal) taskModal.show();
});

// ============= TASK FORM SUBMIT =============
taskForm?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('taskId').value;
  const action = id ? 'update_task' : 'add_task';
  
  const payload = {
    user_id: document.getElementById('taskUserId').value,
    title: document.getElementById('taskTitle').value,
    description: document.getElementById('taskDescription').value,
    status: document.getElementById('taskStatus').value,
    priority: document.getElementById('taskPriority').value,
    due_date: document.getElementById('taskDueDate').value || null
  };
  if(id) payload.id = id;
  
  try {
    Preloader.show(id ? 'Updating task...' : 'Creating task...');
    const res = await fetch(adminApiUrl + '?action=' + action, {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    Preloader.hide();
    if(!res.ok || data.error) {
      Toast.error('Error: ' + (data.error || 'Unknown error'));
      return;
    }
    Toast.success('Task ' + (id ? 'updated' : 'created') + ' successfully!');
    if(taskModal) taskModal.hide();
    // Keep preloader while refreshing
    Preloader.show('Refreshing tasks...');
    await fetchTasks();
    Preloader.hide();
  } catch(err) {
    Preloader.hide();
    Toast.error('Error saving task');
    console.error(err);
  }
});

// ============= EDIT TASK =============
window.editTask = function(id){
  const t = tasks.find(x => x.id == id);
  if(!t) return;
  
  document.querySelector('#taskForm .modal-title').textContent = 'Edit Task';
  document.getElementById('taskId').value = t.id;
  document.getElementById('taskUserId').value = t.user_id || '';
  document.getElementById('taskTitle').value = t.title;
  document.getElementById('taskDescription').value = t.description || '';
  document.getElementById('taskStatus').value = t.status;
  document.getElementById('taskPriority').value = t.priority;
  document.getElementById('taskDueDate').value = t.due_date || '';
  
  if(taskModal) taskModal.show();
}

// ============= DELETE TASK =============
window.deleteTask = async function(id){
  if(!confirm('Are you sure you want to delete this task?')) return;
  
  try {
    Preloader.show('Deleting task...');
    const res = await fetch(adminApiUrl + '?action=delete_task', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({id})
    });
    const data = await res.json();
    Preloader.hide();
    if(!res.ok || data.error) {
      Toast.error('Error: ' + (data.error || 'Unknown error'));
      return;
    }
    Toast.success('Task deleted successfully!');
    // Keep preloader while refreshing
    Preloader.show('Refreshing tasks...');
    await fetchTasks();
    Preloader.hide();
  } catch(err) {
    Preloader.hide();
    Toast.error('Error deleting task');
    console.error(err);
  }
}

// ============= LOGOUT =============
document.getElementById('logoutBtn')?.addEventListener('click', async (e) => {
  e.preventDefault();
  Preloader.show('Logging out...');
  try {
    await fetch('auth/logout.php');
    Toast.success('Logged out successfully!');
    setTimeout(() => {
      window.location.href = '/tms/';
    }, 500);
  } catch(err) {
    Preloader.hide();
    Toast.error('Error logging out');
  }
});

// ============= TOGGLE USER STATUS =============
window.toggleUserStatus = async function(id, isActive){
  try {
    Preloader.show(isActive ? 'Activating user...' : 'Deactivating user...');
    const res = await fetch(adminApiUrl + '?action=toggle_user_status', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({id, is_active: isActive})
    });
    const data = await res.json();
    
    if(res.ok && !data.error) {
      Toast.success(`User ${isActive ? 'activated' : 'deactivated'} successfully!`);
      // Keep preloader while refreshing
      Preloader.show('Refreshing users...');
      await fetchUsers();
      Preloader.hide();
    } else {
      Preloader.hide();
      Toast.error('Error: ' + (data.error || 'Unknown error'));
    }
  } catch(err) {
    Preloader.hide();
    Toast.error('Error updating user status');
    console.error(err);
  }
}

// ============= GO TO DASHBOARD =============
document.getElementById('dashboardLink')?.addEventListener('click', (e) => {
  e.preventDefault();
  Preloader.show('Loading dashboard...');
  window.location.href = '/tms/dashboard';
});

// ============= LOAD SYSTEM STATS =============
let systemStatsCharts = {};

async function loadSystemStats() {
  try {
    const res = await fetch(adminApiUrl + '?action=get_system_stats');
    if(!res.ok) {
      Preloader.hide();
      Toast.error('Error loading system statistics');
      return;
    }
    const stats = await res.json();
    
    // Render stat cards
    renderSystemStatsCards(stats);
    
    // Render charts
    renderSystemStatsCharts(stats);
    
    // Render detailed stats
    renderDetailedStats(stats);
    
    Preloader.hide();
  } catch(error) {
    Preloader.hide();
    Toast.error('Error loading system statistics: ' + error.message);
    console.error('Error loading system stats:', error);
  }
}

function renderSystemStatsCards(stats) {
  const container = document.getElementById('systemStatsCards');
  if(!container) return;
  
  container.innerHTML = `
    <div class="col-md-3 col-6">
      <div class="card text-white bg-primary">
        <div class="card-body">
          <h6><i class="fa fa-users me-2"></i>Total Users</h6>
          <h3>${stats.total_users || 0}</h3>
          <small>Active: ${stats.active_users || 0} | Inactive: ${stats.inactive_users || 0}</small>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card text-white bg-info">
        <div class="card-body">
          <h6><i class="fa fa-tasks me-2"></i>Total Tasks</h6>
          <h3>${stats.total_tasks || 0}</h3>
          <small>Pending: ${stats.pending_tasks || 0} | Completed: ${stats.completed_tasks || 0}</small>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card text-dark bg-warning">
        <div class="card-body">
          <h6><i class="fa fa-exclamation-triangle me-2"></i>Overdue Tasks</h6>
          <h3>${stats.overdue_tasks || 0}</h3>
          <small>Requires attention</small>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card text-white bg-success">
        <div class="card-body">
          <h6><i class="fa fa-check-circle me-2"></i>Completed</h6>
          <h3>${stats.completed_tasks || 0}</h3>
          <small>${stats.total_tasks > 0 ? Math.round((stats.completed_tasks / stats.total_tasks) * 100) : 0}% completion rate</small>
        </div>
      </div>
    </div>
  `;
}

function renderSystemStatsCharts(stats) {
  // Destroy existing charts if they exist
  Object.values(systemStatsCharts).forEach(chart => {
    if(chart) chart.destroy();
  });
  systemStatsCharts = {};
  
  // User Distribution Chart (Pie)
  const userDistCtx = document.getElementById('userDistributionChart');
  if(userDistCtx) {
    systemStatsCharts.userDistribution = new Chart(userDistCtx, {
      type: 'doughnut',
      data: {
        labels: ['Super Admin', 'Admin', 'User'],
        datasets: [{
          data: [
            stats.superadmin_count || 0,
            stats.admin_count || 0,
            stats.user_count || 0
          ],
          backgroundColor: ['#dc3545', '#ffc107', '#0d6efd'],
          borderWidth: 2,
          borderColor: '#fff'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
          legend: {
            position: 'bottom'
          }
        }
      }
    });
  }
  
  // Task Status Chart (Pie)
  const taskStatusCtx = document.getElementById('taskStatusChart');
  if(taskStatusCtx) {
    systemStatsCharts.taskStatus = new Chart(taskStatusCtx, {
      type: 'pie',
      data: {
        labels: ['Pending', 'In Progress', 'Completed'],
        datasets: [{
          data: [
            stats.pending_tasks || 0,
            stats.in_progress_tasks || 0,
            stats.completed_tasks || 0
          ],
          backgroundColor: ['#ffc107', '#0dcaf0', '#198754'],
          borderWidth: 2,
          borderColor: '#fff'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
          legend: {
            position: 'bottom'
          }
        }
      }
    });
  }
  
  // Task Priority Chart (Bar)
  const taskPriorityCtx = document.getElementById('taskPriorityChart');
  if(taskPriorityCtx) {
    systemStatsCharts.taskPriority = new Chart(taskPriorityCtx, {
      type: 'bar',
      data: {
        labels: ['High', 'Medium', 'Low'],
        datasets: [{
          label: 'Tasks',
          data: [
            stats.high_priority_tasks || 0,
            stats.medium_priority_tasks || 0,
            stats.low_priority_tasks || 0
          ],
          backgroundColor: ['#dc3545', '#ffc107', '#198754'],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
          y: {
            beginAtZero: true
          }
        },
        plugins: {
          legend: {
            display: false
          }
        }
      }
    });
  }
  
  // User Activity Chart (Line)
  const userActivityCtx = document.getElementById('userActivityChart');
  if(userActivityCtx && stats.users_last_7_days) {
    const dates = stats.users_last_7_days.map(d => new Date(d.date).toLocaleDateString('en-US', {month: 'short', day: 'numeric'}));
    const counts = stats.users_last_7_days.map(d => d.count);
    
    systemStatsCharts.userActivity = new Chart(userActivityCtx, {
      type: 'line',
      data: {
        labels: dates,
        datasets: [{
          label: 'New Users',
          data: counts,
          borderColor: '#198754',
          backgroundColor: 'rgba(25, 135, 84, 0.1)',
          tension: 0.4,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              stepSize: 1
            }
          }
        }
      }
    });
  }
  
  // Task Activity Chart (Line)
  const taskActivityCtx = document.getElementById('taskActivityChart');
  if(taskActivityCtx && stats.tasks_last_7_days) {
    const dates = stats.tasks_last_7_days.map(d => new Date(d.date).toLocaleDateString('en-US', {month: 'short', day: 'numeric'}));
    const counts = stats.tasks_last_7_days.map(d => d.count);
    
    systemStatsCharts.taskActivity = new Chart(taskActivityCtx, {
      type: 'line',
      data: {
        labels: dates,
        datasets: [{
          label: 'Tasks Created',
          data: counts,
          borderColor: '#6c757d',
          backgroundColor: 'rgba(108, 117, 125, 0.1)',
          tension: 0.4,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              stepSize: 1
            }
          }
        }
      }
    });
  }
}

function renderDetailedStats(stats) {
  const container = document.getElementById('userStatsContent');
  if(!container) return;
  
  container.innerHTML = `
    <div class="row">
      <div class="col-md-6">
        <h6><i class="fa fa-users me-2"></i>User Statistics</h6>
        <table class="table table-sm">
          <tr><td>Total Users:</td><td><strong>${stats.total_users || 0}</strong></td></tr>
          <tr><td>Active Users:</td><td><span class="badge bg-success">${stats.active_users || 0}</span></td></tr>
          <tr><td>Inactive Users:</td><td><span class="badge bg-secondary">${stats.inactive_users || 0}</span></td></tr>
          <tr><td>Super Admins:</td><td><span class="badge bg-danger">${stats.superadmin_count || 0}</span></td></tr>
          <tr><td>Admins:</td><td><span class="badge bg-warning text-dark">${stats.admin_count || 0}</span></td></tr>
          <tr><td>Regular Users:</td><td><span class="badge bg-primary">${stats.user_count || 0}</span></td></tr>
        </table>
      </div>
      <div class="col-md-6">
        <h6><i class="fa fa-tasks me-2"></i>Task Statistics</h6>
        <table class="table table-sm">
          <tr><td>Total Tasks:</td><td><strong>${stats.total_tasks || 0}</strong></td></tr>
          <tr><td>Pending:</td><td><span class="badge bg-warning text-dark">${stats.pending_tasks || 0}</span></td></tr>
          <tr><td>In Progress:</td><td><span class="badge bg-info text-dark">${stats.in_progress_tasks || 0}</span></td></tr>
          <tr><td>Completed:</td><td><span class="badge bg-success">${stats.completed_tasks || 0}</span></td></tr>
          <tr><td>Overdue:</td><td><span class="badge bg-danger">${stats.overdue_tasks || 0}</span></td></tr>
          <tr><td>High Priority:</td><td><span class="badge bg-danger">${stats.high_priority_tasks || 0}</span></td></tr>
          <tr><td>Medium Priority:</td><td><span class="badge bg-warning text-dark">${stats.medium_priority_tasks || 0}</span></td></tr>
          <tr><td>Low Priority:</td><td><span class="badge bg-success">${stats.low_priority_tasks || 0}</span></td></tr>
        </table>
      </div>
    </div>
  `;
}

// ============= INITIAL LOAD =============
console.log('Admin panel loading...');
Preloader.show('Loading admin panel...');
// Show users section by default
showSection('users');
fetchUsers();
