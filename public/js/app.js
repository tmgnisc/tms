// ============= VARIABLES =============
const apiUrl = '/tms/api/tasks.php';
let currentUser = null;
let tasks = [];
let currentFilter = { status: null, priority: null };
let viewMode = 'grid'; // 'grid' or 'list'
let timers = {}; // Store timer intervals

// ============= DOM ELEMENTS =============
const taskModalEl = document.getElementById('taskModal');
const taskModal = taskModalEl ? new bootstrap.Modal(taskModalEl) : null;
const taskForm = document.getElementById('taskForm');
const tasksGrid = document.getElementById('tasksGrid');
const tasksList = document.getElementById('tasksList');
const tasksTableBody = document.querySelector('#tasksTable tbody');
const statsContainer = document.getElementById('stats');
const emptyState = document.getElementById('emptyState');
const taskCount = document.getElementById('taskCount');

// ============= UTILITY FUNCTIONS =============
function escapeHtml(text){ 
    return String(text || '')
        .replaceAll('&','&amp;')
        .replaceAll('<','&lt;')
        .replaceAll('>','&gt;'); 
}

function formatDate(dateString) {
    if (!dateString) return 'No due date';
    const date = new Date(dateString);
    const now = new Date();
    const diffTime = date - now;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    
    if (diffDays < 0) {
        return `<span class="text-danger"><i class="fa fa-exclamation-triangle me-1"></i>Overdue: ${date.toLocaleDateString('en-US', options)}</span>`;
    } else if (diffDays === 0) {
        return `<span class="text-warning"><i class="fa fa-clock me-1"></i>Today: ${date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })}</span>`;
    } else if (diffDays === 1) {
        return `<span class="text-info">Tomorrow: ${date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })}</span>`;
    } else {
        return date.toLocaleDateString('en-US', options);
    }
}

function formatDateTime(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function calculateElapsedTime(startTime) {
    if (!startTime) return '00:00:00';
    const start = new Date(startTime);
    const now = new Date();
    const diff = Math.floor((now - start) / 1000); // seconds
    
    const hours = Math.floor(diff / 3600);
    const minutes = Math.floor((diff % 3600) / 60);
    const seconds = diff % 60;
    
    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
}

function startTimer(taskId, startTime) {
    if (timers[taskId]) {
        clearInterval(timers[taskId]);
    }
    
    const updateTimer = () => {
        const timerEl = document.getElementById(`timer-${taskId}`);
        if (timerEl) {
            timerEl.textContent = calculateElapsedTime(startTime);
        }
    };
    
    updateTimer();
    timers[taskId] = setInterval(updateTimer, 1000);
}

function stopTimer(taskId) {
    if (timers[taskId]) {
        clearInterval(timers[taskId]);
        delete timers[taskId];
    }
}

function statusLabel(s){
    const labels = {
        'pending': '<span class="status-badge pending"><i class="fa fa-clock"></i>Pending</span>',
        'in_progress': '<span class="status-badge in_progress"><i class="fa fa-spinner fa-spin"></i>In Progress</span>',
        'completed': '<span class="status-badge completed"><i class="fa fa-check"></i>Completed</span>'
    };
    return labels[s] || labels.pending;
}

function priorityBadge(p){
    const badges = {
        'high': '<span class="priority-badge high"><i class="fa fa-bolt"></i>High</span>',
        'medium': '<span class="priority-badge medium"><i class="fa fa-exclamation-triangle"></i>Medium</span>',
        'low': '<span class="priority-badge low"><i class="fa fa-leaf"></i>Low</span>'
    };
    return badges[p] || badges.low;
}

// ============= FETCH TASKS =============
async function fetchTasks(){
    try {
        Preloader.show('Loading tasks...');
        const res = await fetch(apiUrl + '?action=list');
        if(!res.ok) {
            Preloader.hide();
            Toast.error('Failed to load tasks. Please try again.');
            return;
        }
        const data = await res.json();
        tasks = Array.isArray(data) ? data : [];
        
        // Stop all timers
        Object.keys(timers).forEach(id => stopTimer(id));
        
        // Small delay to ensure smooth rendering
        setTimeout(() => {
            renderTasks();
            renderStats();
            Preloader.hide();
        }, 50);
    } catch(error) {
        Preloader.hide();
        Toast.error('Error loading tasks: ' + error.message);
        console.error('Error fetching tasks:', error);
    }
}

// ============= LOAD SESSION =============
async function loadSession(){
    try{
        if(window.__CURRENT_USER && window.__CURRENT_USER.id){
            currentUser = window.__CURRENT_USER;
            console.log('Current user:', currentUser);
        }
    }catch(e){ 
        console.error('Session error:', e); 
    }
}

// ============= RENDER STATS =============
function renderStats(){
    if(!statsContainer) return;
    const filtered = getFilteredTasks();
    const total = filtered.length;
    const pending = filtered.filter(t=>t.status==='pending').length;
    const inProgress = filtered.filter(t=>t.status==='in_progress').length;
    const completed = filtered.filter(t=>t.status==='completed').length;
    const overdue = filtered.filter(t=>{
        if (!t.due_date || t.status==='completed') return false;
        return new Date(t.due_date) < new Date();
    }).length;

    statsContainer.innerHTML = `
        <div class="col-md-3 col-6">
            <div class="card text-white bg-primary stat-card" onclick="applyFilter({status: 'all', priority: null})">
                <div class="card-body position-relative">
                    <div class="stat-icon"><i class="fa fa-tasks"></i></div>
                    <div class="stat-label">Total Tasks</div>
                    <div class="stat-value">${total}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-dark bg-warning stat-card" onclick="applyFilter({status: 'pending', priority: null})">
                <div class="card-body position-relative">
                    <div class="stat-icon"><i class="fa fa-clock"></i></div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-value">${pending}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-white bg-info stat-card" onclick="applyFilter({status: 'in_progress', priority: null})">
                <div class="card-body position-relative">
                    <div class="stat-icon"><i class="fa fa-spinner"></i></div>
                    <div class="stat-label">In Progress</div>
                    <div class="stat-value">${inProgress}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-white bg-success stat-card" onclick="applyFilter({status: 'completed', priority: null})">
                <div class="card-body position-relative">
                    <div class="stat-icon"><i class="fa fa-check"></i></div>
                    <div class="stat-label">Completed</div>
                    <div class="stat-value">${completed}</div>
                </div>
            </div>
        </div>
    `;
    
    if (overdue > 0) {
        statsContainer.innerHTML += `
            <div class="col-12 mt-3">
                <div class="alert alert-danger d-flex align-items-center" onclick="filterOverdue()" style="cursor: pointer;">
                    <i class="fa fa-exclamation-triangle fa-2x me-3"></i>
                    <div>
                        <strong>${overdue} Overdue Task${overdue > 1 ? 's' : ''}</strong>
                        <div class="small">Click to view overdue tasks</div>
                    </div>
                </div>
            </div>
        `;
    }
}

function getFilteredTasks() {
    let filtered = tasks.slice();
    
    if(currentFilter.status && currentFilter.status !== 'all') {
        filtered = filtered.filter(t=>t.status===currentFilter.status);
    }
    if(currentFilter.priority) {
        filtered = filtered.filter(t=>t.priority===currentFilter.priority);
    }
    
    return filtered;
}

// ============= RENDER TASKS =============
function renderTasks(){
    const filtered = getFilteredTasks();
    
    if (taskCount) {
        taskCount.textContent = filtered.length;
    }
    
    if (filtered.length === 0) {
        if (emptyState) emptyState.style.display = 'block';
        if (tasksGrid) tasksGrid.style.display = 'none';
        if (tasksList) tasksList.style.display = 'none';
        return;
    }
    
    if (emptyState) emptyState.style.display = 'none';
    
    if (viewMode === 'grid') {
        renderGridTasks(filtered);
    } else {
        renderListTasks(filtered);
    }
    
    // Start timers for in-progress tasks
    filtered.filter(t => t.status === 'in_progress').forEach(task => {
        startTimer(task.id, task.created_at);
    });
}

function renderGridTasks(filteredTasks) {
    if (!tasksGrid) return;
    
    if (tasksList) tasksList.style.display = 'none';
    tasksGrid.style.display = 'flex';
    tasksGrid.innerHTML = '';
    
    filteredTasks.forEach(task => {
        const isOverdue = task.due_date && new Date(task.due_date) < new Date() && task.status !== 'completed';
        const cardClasses = `task-card priority-${task.priority} status-${task.status} ${isOverdue ? 'overdue' : ''}`;
        
        const timerHtml = task.status === 'in_progress' 
            ? `<div class="task-timer"><i class="fa fa-clock"></i><span id="timer-${task.id}">${calculateElapsedTime(task.created_at)}</span></div>`
            : '';
        
        const card = document.createElement('div');
        card.className = 'col-md-6 col-lg-4 col-xl-3';
        card.innerHTML = `
            <div class="${cardClasses}">
                <div class="task-card-header">
                    <h6 class="task-card-title">${escapeHtml(task.title)}</h6>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">
                            <i class="fa fa-ellipsis-v"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" onclick="editTask(${task.id}); return false;"><i class="fa fa-edit me-2"></i>Edit</a></li>
                            <li><a class="dropdown-item text-danger" href="#" onclick="deleteTask(${task.id}); return false;"><i class="fa fa-trash me-2"></i>Delete</a></li>
                        </ul>
                    </div>
                </div>
                ${task.description ? `<div class="task-card-description">${escapeHtml(task.description)}</div>` : ''}
                <div class="task-card-meta">
                    ${statusLabel(task.status)}
                    ${priorityBadge(task.priority)}
                </div>
                ${timerHtml}
                <div class="task-card-footer">
                    <div class="task-date ${isOverdue ? 'overdue' : ''}">
                        <i class="fa fa-calendar me-1"></i>
                        ${formatDate(task.due_date)}
                    </div>
                    <div class="task-actions">
                        ${getStatusButtons(task)}
                    </div>
                </div>
                <div class="small text-muted mt-2">
                    <i class="fa fa-clock me-1"></i>Created: ${formatDateTime(task.created_at)}
                </div>
            </div>
        `;
        tasksGrid.appendChild(card);
    });
}

function renderListTasks(filteredTasks) {
    if (!tasksTableBody) return;
    
    if (tasksGrid) tasksGrid.style.display = 'none';
    if (tasksList) tasksList.style.display = 'block';
    
    tasksTableBody.innerHTML = '';
    
    filteredTasks.forEach(task => {
        const isOverdue = task.due_date && new Date(task.due_date) < new Date() && task.status !== 'completed';
        const tr = document.createElement('tr');
        if (isOverdue) tr.classList.add('table-danger');
        
        const timerHtml = task.status === 'in_progress' 
            ? `<div class="task-timer"><i class="fa fa-clock"></i><span id="timer-${task.id}">${calculateElapsedTime(task.created_at)}</span></div>`
            : '';
        
        tr.innerHTML = `
            <td class="task-title-cell">
                <div class="task-title">${escapeHtml(task.title)}</div>
                ${task.description ? `<div class="task-description">${escapeHtml(task.description)}</div>` : ''}
                <div class="small text-muted mt-1">
                    <i class="fa fa-clock me-1"></i>Created: ${formatDateTime(task.created_at)}
                </div>
            </td>
            <td>${statusLabel(task.status)}</td>
            <td>${priorityBadge(task.priority)}</td>
            <td class="${isOverdue ? 'text-danger fw-bold' : ''}">${formatDate(task.due_date)}</td>
            <td>${timerHtml}</td>
            <td>
                <div class="task-actions">
                    ${getStatusButtons(task)}
                    <button class="btn btn-sm btn-primary" onclick="editTask(${task.id})" title="Edit">
                        <i class="fa fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteTask(${task.id})" title="Delete">
                        <i class="fa fa-trash"></i>
                    </button>
                </div>
            </td>
        `;
        tasksTableBody.appendChild(tr);
    });
}

function getStatusButtons(task) {
    const isCompleted = task.status === 'completed';
    const isOverdue = task.due_date && new Date(task.due_date) < new Date() && task.status !== 'completed';
    
    if (isCompleted) {
        return '<span class="badge bg-success"><i class="fa fa-check"></i> Completed</span>';
    }
    
    if (isOverdue) {
        return '<button class="btn btn-sm btn-success" onclick="updateStatus(' + task.id + ', \'completed\')" title="Mark Complete"><i class="fa fa-check"></i></button>';
    }
    
    let buttons = '';
    if (task.status === 'pending') {
        buttons += `<button class="btn btn-sm btn-info" onclick="updateStatus(${task.id}, 'in_progress')" title="Start Task"><i class="fa fa-play"></i></button>`;
    } else if (task.status === 'in_progress') {
        buttons += `<button class="btn btn-sm btn-warning" onclick="updateStatus(${task.id}, 'pending')" title="Pause"><i class="fa fa-pause"></i></button>`;
    }
    buttons += `<button class="btn btn-sm btn-success" onclick="updateStatus(${task.id}, 'completed')" title="Complete"><i class="fa fa-check"></i></button>`;
    
    return buttons;
}

// ============= VIEW MODE TOGGLE =============
document.querySelectorAll('input[name="viewMode"]').forEach(radio => {
    radio.addEventListener('change', (e) => {
        Preloader.show('Switching view...');
        viewMode = e.target.id === 'viewGrid' ? 'grid' : 'list';
        setTimeout(() => {
            renderTasks();
            Preloader.hide();
        }, 100);
    });
});

// ============= FILTERS =============
function applyFilter({status=null, priority=null}){
    Preloader.show('Applying filter...');
    
    // Small delay to show preloader for better UX
    setTimeout(() => {
        currentFilter = { status, priority };
        renderTasks();
        renderStats();
        
        // Update page heading
        const headingEl = document.getElementById('pageHeading');
        if(headingEl){
            const headings = {
                'all': 'Dashboard',
                'pending': 'Pending Tasks',
                'in_progress': 'In Progress Tasks',
                'completed': 'Completed Tasks',
                'high': 'High Priority Tasks',
                'medium': 'Medium Priority Tasks',
                'low': 'Low Priority Tasks'
            };
            headingEl.innerHTML = `<i class="fa fa-tasks me-2"></i>${headings[status || priority] || 'Filtered Tasks'}`;
        }
        
        // Update sidebar active state
        document.querySelectorAll('.filter, #dashboardLink').forEach(x=>x.classList.remove('active'));
        if(status === 'all' || (!status && !priority)){
            document.getElementById('dashboardLink')?.classList.add('active');
        } else {
            const filterBtn = document.querySelector(`.filter[data-status="${status}"]`) || 
                              document.querySelector(`.filter[data-priority="${priority}"]`);
            if(filterBtn) filterBtn.classList.add('active');
        }
        
        Preloader.hide();
    }, 100);
}

window.filterOverdue = function(){
    Preloader.show('Loading overdue tasks...');
    
    setTimeout(() => {
        const overdueTasks = tasks.filter(t=>t.due_date && new Date(t.due_date) < new Date() && t.status!=='completed');
        currentFilter = { status: null, priority: null };
        renderTasksFromArray(overdueTasks);
        renderFilteredStats(overdueTasks);
        
        const headingEl = document.getElementById('pageHeading');
        if(headingEl){
            headingEl.innerHTML = '<i class="fa fa-exclamation-triangle me-2"></i>Overdue Tasks';
        }
        
        document.querySelectorAll('.filter, #dashboardLink').forEach(x=>x.classList.remove('active'));
        Preloader.hide();
    }, 100);
}

function renderTasksFromArray(arr){
    tasks = arr;
    renderTasks();
}

function renderFilteredStats(filteredTasks){
    if(!statsContainer) return;
    const total = filteredTasks.length;
    const pending = filteredTasks.filter(t=>t.status==='pending').length;
    const inProgress = filteredTasks.filter(t=>t.status==='in_progress').length;
    const completed = filteredTasks.filter(t=>t.status==='completed').length;
    const overdue = filteredTasks.filter(t=>t.due_date && new Date(t.due_date) < new Date() && t.status!=='completed').length;

    statsContainer.innerHTML = `
        <div class="col-md-3 col-6">
            <div class="card text-white bg-primary stat-card">
                <div class="card-body position-relative">
                    <div class="stat-icon"><i class="fa fa-tasks"></i></div>
                    <div class="stat-label">Total</div>
                    <div class="stat-value">${total}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-dark bg-warning stat-card">
                <div class="card-body position-relative">
                    <div class="stat-icon"><i class="fa fa-clock"></i></div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-value">${pending}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-white bg-info stat-card">
                <div class="card-body position-relative">
                    <div class="stat-icon"><i class="fa fa-spinner"></i></div>
                    <div class="stat-label">In Progress</div>
                    <div class="stat-value">${inProgress}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-white bg-success stat-card">
                <div class="card-body position-relative">
                    <div class="stat-icon"><i class="fa fa-check"></i></div>
                    <div class="stat-label">Completed</div>
                    <div class="stat-value">${completed}</div>
                </div>
            </div>
        </div>
    `;
}

document.querySelectorAll('.filter').forEach(el=>{
    el.addEventListener('click', (e)=>{
        e.preventDefault();
        const status = el.dataset.status;
        const priority = el.dataset.priority;
        applyFilter({status, priority});
    });
});

// ============= ADD TASK BUTTON =============
const addTaskBtn = document.getElementById('addTaskBtn');
const addTaskBtnEmpty = document.getElementById('addTaskBtnEmpty');

function openAddTaskModal() {
    const titleEl = document.getElementById('modalTitle');
    if(titleEl) titleEl.innerHTML = '<i class="fa fa-plus me-2"></i>Add New Task';
    if(taskForm) taskForm.reset(); 
    document.getElementById('taskId').value = '';
    document.getElementById('status').value = 'pending';
    document.getElementById('priority').value = 'low';
    if(taskModal) taskModal.show();
}

if(addTaskBtn){
    addTaskBtn.addEventListener('click', openAddTaskModal);
}

if(addTaskBtnEmpty){
    addTaskBtnEmpty.addEventListener('click', openAddTaskModal);
}

// ============= TASK FORM SUBMIT =============
if(taskForm){
    taskForm.addEventListener('submit', async (e)=>{
        e.preventDefault();
        
        // Disable submit button to prevent double submission
        const submitBtn = taskForm.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
        if(submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
        }
        
        const id = document.getElementById('taskId').value;
        const dueDate = document.getElementById('due_date').value;
        
        const payload = {
            title: document.getElementById('title').value.trim(),
            description: document.getElementById('description').value.trim(),
            status: document.getElementById('status').value,
            priority: document.getElementById('priority').value,
            due_date: dueDate ? new Date(dueDate).toISOString().split('T')[0] + ' ' + new Date(dueDate).toTimeString().split(' ')[0] : null
        };
        
        const action = id ? 'update' : 'add';
        if(id) payload.id = parseInt(id);
        
        try{
            // Show preloader immediately
            Preloader.show(id ? 'Updating task...' : 'Creating task...');
            
            // Small delay to ensure preloader is visible
            await new Promise(resolve => setTimeout(resolve, 150));
            
            const res = await fetch(apiUrl + '?action=' + action, { 
                method: 'POST', 
                headers:{'Content-Type':'application/json'}, 
                body: JSON.stringify(payload) 
            });
            
            const data = await res.json();
            
            if(!res.ok || data.error){
                Preloader.hide();
                if(submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                Toast.error('Error saving task: ' + (data.error || 'Unknown error'));
                return;
            }
            
            // Update preloader message
            Preloader.show('Saving task...');
            
            Toast.success(action === 'add' ? 'Task created successfully!' : 'Task updated successfully!');
            
            // Hide modal first
            if(taskModal) taskModal.hide();
            
            // Keep preloader while refreshing tasks
            Preloader.show('Refreshing tasks...');
            await fetchTasks();
            Preloader.hide();
            
            // Re-enable button
            if(submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        } catch(err){
            Preloader.hide();
            if(submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
            Toast.error('Network error saving task');
            console.error('Error:', err);
        }
    });
}

// ============= EDIT TASK =============
window.editTask = function(id){
    const t = tasks.find(x=>x.id==id); 
    if(!t) return;
    
    const titleEl = document.getElementById('modalTitle');
    if(titleEl) titleEl.innerHTML = '<i class="fa fa-edit me-2"></i>Edit Task';
    
    document.getElementById('taskId').value = t.id;
    document.getElementById('title').value = t.title;
    document.getElementById('description').value = t.description || '';
    document.getElementById('status').value = t.status;
    document.getElementById('priority').value = t.priority;
    
    // Format datetime-local input
    if (t.due_date) {
        const date = new Date(t.due_date);
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        document.getElementById('due_date').value = `${year}-${month}-${day}T${hours}:${minutes}`;
    } else {
        document.getElementById('due_date').value = '';
    }
    
    if(taskModal) taskModal.show();
}

// ============= DELETE TASK =============
window.deleteTask = async function(id){
    const task = tasks.find(t => t.id == id);
    if(!confirm(`Are you sure you want to delete "${task?.title || 'this task'}"?`)) return;
    
    try {
        Preloader.show('Deleting task...');
        const res = await fetch(apiUrl + '?action=delete', { 
            method:'POST', 
            headers:{'Content-Type':'application/json'}, 
            body: JSON.stringify({id}) 
        });
        const data = await res.json();
        if(res.ok && !data.error) {
            Toast.success('Task deleted successfully!');
            stopTimer(id);
            // Keep preloader while refreshing tasks
            Preloader.show('Refreshing tasks...');
            await fetchTasks();
            Preloader.hide();
        } else {
            Preloader.hide();
            Toast.error('Error deleting task: ' + (data.error || 'Unknown error'));
        }
    } catch(err) {
        Preloader.hide();
        Toast.error('Error deleting task');
        console.error('Delete error:', err);
    }
}

// ============= UPDATE STATUS =============
window.updateStatus = async function(id, newStatus){
    const task = tasks.find(t=>t.id==id);
    if(!task) return;
    
    try {
        Preloader.show('Updating task status...');
        const res = await fetch(apiUrl + '?action=update', { 
            method:'POST', 
            headers:{'Content-Type':'application/json'}, 
            body: JSON.stringify({
                id: id,
                title: task.title,
                description: task.description || '',
                status: newStatus,
                priority: task.priority,
                due_date: task.due_date || null
            })
        });
        const data = await res.json();
        
        if(res.ok && !data.error) {
            const statusLabels = {
                'pending': 'Pending',
                'in_progress': 'In Progress',
                'completed': 'Completed'
            };
            Toast.success(`Task marked as ${statusLabels[newStatus] || newStatus}!`);
            
            // Stop timer if completed or paused
            if (newStatus !== 'in_progress') {
                stopTimer(id);
            }
            
            // Keep preloader while refreshing tasks
            Preloader.show('Refreshing tasks...');
            await fetchTasks();
            Preloader.hide();
        } else {
            Preloader.hide();
            Toast.error('Error updating task status');
        }
    } catch(err) {
        Preloader.hide();
        Toast.error('Error updating task status');
        console.error('Status update error:', err);
    }
}

// ============= SEARCH =============
const searchInput = document.getElementById('searchInput');
if(searchInput){
    let searchTimeout;
    searchInput.addEventListener('input',(e)=>{
        clearTimeout(searchTimeout);
        const q = e.target.value.toLowerCase().trim();
        
        if(!q) {
            Preloader.show('Loading tasks...');
            setTimeout(() => {
                renderTasks();
                Preloader.hide();
            }, 100);
            return;
        }
        
        searchTimeout = setTimeout(() => {
            Preloader.show('Searching tasks...');
            
            setTimeout(() => {
                let filtered = tasks.filter(t => 
                    (t.title||'').toLowerCase().includes(q) || 
                    (t.description||'').toLowerCase().includes(q)
                );
                
                if(currentFilter.status && currentFilter.status !== 'all') {
                    filtered = filtered.filter(t=>t.status===currentFilter.status);
                }
                if(currentFilter.priority) {
                    filtered = filtered.filter(t=>t.priority===currentFilter.priority);
                }
                
                if (viewMode === 'grid') {
                    renderGridTasks(filtered);
                } else {
                    renderListTasks(filtered);
                }
                
                if (taskCount) {
                    taskCount.textContent = filtered.length;
                }
                
                Preloader.hide();
            }, 150);
        }, 300);
    });
}

// ============= DASHBOARD LINK =============
const dashboardLink = document.getElementById('dashboardLink');
if(dashboardLink){
    dashboardLink.addEventListener('click', (e)=>{
        e.preventDefault();
        Preloader.show('Loading dashboard...');
        currentFilter = { status: null, priority: null };
        applyFilter({status: 'all', priority: null});
        fetchTasks();
    });
}

// ============= LOGOUT =============
const logoutBtn = document.getElementById('logoutBtn');
if(logoutBtn){
    logoutBtn.addEventListener('click', async (e)=>{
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
}

// ============= SIDEBAR TOGGLE =============
const toggleSidebar = document.getElementById('toggleSidebar');
if(toggleSidebar){
    toggleSidebar.addEventListener('click', () => {
        const sidebar = document.getElementById('sidebar');
        if(sidebar) {
            sidebar.classList.toggle('show');
        }
    });
}

// ============= INITIAL LOAD =============
console.log('App script starting...');
loadSession().then(()=>{
    console.log('Session loaded, fetching tasks...');
    fetchTasks();
});
