# Task Management System - Folder Structure

## Overview
This document describes the organized folder structure of the Task Management System (TMS).

## Folder Structure

```
tms/
├── config/              # Configuration files
│   └── db.php          # Database connection configuration
│
├── public/              # Public-facing files (web root)
│   ├── index.php       # Landing page
│   ├── index.html      # Dashboard HTML
│   ├── login.php       # Login page
│   ├── register.php    # Registration page
│   ├── dashboard.php   # User dashboard
│   ├── admin.php       # Admin panel
│   ├── css/            # Stylesheets
│   │   └── style.css
│   ├── js/             # JavaScript files
│   │   ├── app.js      # Main application JS
│   │   └── admin.js    # Admin panel JS
│   └── img/            # Images
│       ├── bg.jpg
│       └── user.jpg
│
├── api/                 # API endpoints
│   ├── admin.php       # Admin API endpoints
│   ├── tasks.php       # Tasks API endpoints
│   └── session.php     # Session API endpoint
│
├── auth/                # Authentication endpoints
│   ├── login.php       # Login API endpoint
│   ├── register.php    # Registration API endpoint
│   └── logout.php      # Logout endpoint
│
├── sql/                 # SQL scripts
│   ├── create_db.sql   # Database creation script
│   ├── user_table.sql  # Users table script
│   └── add_userid_to_tasks.sql
│
├── scripts/             # Utility scripts
│   ├── create_users.php # Create default users
│   ├── seed.php        # Database seeder
│   ├── test-api.php    # API testing script
│   ├── debug.php       # Debug page
│   └── admin-test.php  # Admin panel test
│
├── includes/            # Shared includes (for future use)
│
└── README.md            # Project documentation
```

## Path Conventions

### Database Configuration
- Location: `config/db.php`
- Usage: `require_once __DIR__ . '/../config/db.php';` (from api/, auth/, scripts/)
- Usage: `require_once __DIR__ . '/../config/db.php';` (from public/)

### API Endpoints
- Base URL: `/tms/api/`
- Examples:
  - Tasks: `/tms/api/tasks.php`
  - Admin: `/tms/api/admin.php`
  - Session: `/tms/api/session.php`

### Authentication
- Base URL: `/tms/auth/`
- Examples:
  - Login: `/tms/auth/login.php`
  - Register: `/tms/auth/register.php`
  - Logout: `/tms/auth/logout.php`

### Public Pages
- Base URL: `/tms/public/`
- Examples:
  - Landing: `/tms/public/index.php`
  - Dashboard: `/tms/public/dashboard.php`
  - Admin: `/tms/public/admin.php`

### Assets
- CSS: `/tms/public/css/`
- JS: `/tms/public/js/`
- Images: `/tms/public/img/`

## Notes

1. All database connections use the config file in `config/db.php`
2. Public files are in the `public/` folder for better security
3. API endpoints are separated from public pages
4. SQL scripts are organized in the `sql/` folder
5. Utility scripts are in the `scripts/` folder
