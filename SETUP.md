# Task Management System - Setup Guide

## Quick Start

1. **Access the application:**
   - URL: `http://localhost/tms/`
   - The system will automatically create the database and tables on first access

2. **Default Superadmin Credentials:**
   - Email: `superadmin@tms.com`
   - Password: `superadmin123`

3. **Auto-Created Features:**
   - Database `tms` is created automatically
   - Tables (`users`, `tasks`) are created automatically
   - Superadmin user is created automatically on first run

## User Roles

### Superadmin
- Full system access
- Can view system statistics
- Can create/edit/delete all users (including admins)
- Can activate/deactivate users
- Can view all tasks
- Can manage all tasks

### Admin
- Can manage regular users
- Can view and manage all tasks
- Cannot access superadmin features
- Cannot manage other admins or superadmins

### User
- Can manage their own tasks
- Can view their own dashboard
- Limited access

## Features

### Superadmin Features
1. **System Statistics Dashboard**
   - Total users count
   - Active/inactive users
   - Total tasks count
   - Pending/completed/overdue tasks
   - User role distribution

2. **User Management**
   - View all users with status
   - Activate/deactivate users
   - Create admin and superadmin users
   - View last login information
   - Edit user details

3. **Task Management**
   - View all tasks across all users
   - Create/edit/delete any task
   - Assign tasks to any user

### Admin Features
1. **User Management**
   - View all regular users
   - Create/edit/delete regular users
   - Cannot manage admins or superadmins

2. **Task Management**
   - View all tasks
   - Create/edit/delete tasks
   - Assign tasks to users

## Database Structure

### Users Table
- `id` - Primary key
- `name` - User full name
- `email` - Unique email address
- `password_hash` - Hashed password
- `role` - ENUM('superadmin','admin','user')
- `is_active` - TINYINT(1) - Account status
- `last_login` - DATETIME - Last login timestamp
- `created_at` - DATETIME - Account creation date
- `updated_at` - DATETIME - Last update timestamp

### Tasks Table
- `id` - Primary key
- `user_id` - Foreign key to users
- `title` - Task title
- `description` - Task description
- `status` - ENUM('pending','in_progress','completed')
- `priority` - ENUM('low','medium','high')
- `due_date` - DATE - Task due date
- `created_at` - DATETIME - Task creation date
- `updated_at` - DATETIME - Last update timestamp

## Routing

The system uses a root `index.php` file that routes requests:
- `/tms/` → Landing page
- `/tms/login` → Login page
- `/tms/register` → Registration page
- `/tms/dashboard` → User dashboard
- `/tms/admin` → Admin panel
- `/tms/api/*` → API endpoints
- `/tms/auth/*` → Authentication endpoints

## Security Features

1. **Password Hashing:** All passwords are hashed using PHP's `password_hash()`
2. **Session Management:** Secure session handling
3. **Role-Based Access Control:** Different access levels for different roles
4. **Account Activation:** Users can be activated/deactivated
5. **Last Login Tracking:** Track user activity

## File Structure

```
tms/
├── index.php              # Root router
├── .htaccess             # URL rewriting rules
├── config/
│   └── db.php            # Database config (auto-creates DB & tables)
├── public/               # Public pages
├── api/                  # API endpoints
├── auth/                 # Auth endpoints
└── ...
```

## Notes

- The database and tables are created automatically on first access
- Superadmin user is created automatically
- All paths use `/tms/` prefix
- Mobile-responsive design
- Toast notifications for user feedback
- Preloader for async operations
