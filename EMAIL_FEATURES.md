# Email Features - Task Management System

## Overview
The system now includes complete email functionality for OTP-based password reset and task notifications.

## Email Configuration
- **File:** `config/email.php`
- **SMTP Server:** smtp.gmail.com
- **Port:** 587 (TLS)
- **From:** nirvixtech@gmail.com

## Features Implemented

### 1. Forgot Password with OTP
**URL:** `/tms/forgot-password`

**Flow:**
1. User enters email address
2. System generates 6-digit OTP
3. OTP sent via email (valid for 10 minutes)
4. User enters OTP code
5. System verifies OTP
6. User sets new password
7. Confirmation email sent

**Security:**
- OTP expires after 10 minutes
- OTP can only be used once
- Previous OTPs are invalidated when new one is requested
- Session-based password reset tokens

### 2. Email Notifications

**Task Created:**
- Email sent to task owner when a new task is created
- Includes task details (title, description, status, priority, due date)

**Task Updated:**
- Email sent to task owner when task is updated
- Includes updated task information

**Task Completed:**
- Email sent to task owner when task is marked as completed
- Includes completion confirmation

### 3. Email Templates

All emails use professional HTML templates with:
- Responsive design
- Brand colors (#2b3a67)
- Clear formatting
- Mobile-friendly layout

## Database

### OTPs Table
Automatically created with:
- `id` - Primary key
- `user_id` - Foreign key to users
- `email` - Email address
- `otp_code` - 6-digit OTP
- `purpose` - ENUM('password_reset','email_verification')
- `expires_at` - Expiration datetime
- `is_used` - Usage flag
- `created_at` - Timestamp

## Files Created

1. **config/email.php** - Email configuration
2. **includes/EmailSender.php** - Email sending class
3. **includes/SMTPMailer.php** - SMTP implementation
4. **api/forgot-password.php** - Forgot password API
5. **public/forgot-password.php** - Forgot password UI

## Usage

### Forgot Password
1. Go to `/tms/login`
2. Click "Forgot Password?"
3. Enter email address
4. Check email for OTP
5. Enter OTP code
6. Set new password

### Email Notifications
- Automatically sent when:
  - Task is created
  - Task is updated
  - Task is completed

## Testing

To test email functionality:
1. Ensure Gmail app password is correct in `config/email.php`
2. Test forgot password flow
3. Create/update/complete tasks to trigger notifications
4. Check email inbox for messages

## Troubleshooting

If emails are not sending:
1. Verify Gmail app password is correct
2. Check SMTP settings in `config/email.php`
3. Ensure port 587 is not blocked
4. Check server error logs
5. Verify Gmail account has "Less secure app access" enabled or use app password
