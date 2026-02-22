# Email Setup Guide

## Configuration

Email configuration is stored in `config/email.php` with the following Gmail SMTP settings:

- **SMTP Host:** smtp.gmail.com
- **SMTP Port:** 587
- **Security:** TLS
- **From Email:** nirvixtech@gmail.com

## Features Implemented

### 1. Forgot Password with OTP
- **URL:** `/tms/forgot-password`
- **Flow:**
  1. User enters email address
  2. System generates 6-digit OTP
  3. OTP sent via email (valid for 10 minutes)
  4. User verifies OTP
  5. User sets new password
  6. Confirmation email sent

### 2. Email Notifications
- **Task Created:** Email sent when a new task is created
- **Task Updated:** Email sent when a task is updated
- **Task Completed:** Email sent when a task is marked as completed

## Database Tables

### OTPs Table
Automatically created with the following structure:
- `id` - Primary key
- `user_id` - Foreign key to users
- `email` - Email address
- `otp_code` - 6-digit OTP code
- `purpose` - ENUM('password_reset','email_verification')
- `expires_at` - Expiration datetime
- `is_used` - Whether OTP has been used
- `created_at` - Creation timestamp

## Email Templates

All emails use HTML templates with:
- Professional styling
- Responsive design
- Brand colors
- Clear call-to-action

## Security Features

1. **OTP Expiration:** OTPs expire after 10 minutes
2. **One-time Use:** OTPs can only be used once
3. **Auto-invalidation:** Previous OTPs are invalidated when new one is requested
4. **Session-based Reset:** Password reset uses secure session tokens

## Testing

To test email functionality:
1. Go to `/tms/forgot-password`
2. Enter a registered email
3. Check email inbox for OTP
4. Complete the password reset flow

## Troubleshooting

If emails are not being sent:
1. Check Gmail app password is correct
2. Verify SMTP settings in `config/email.php`
3. Check server logs for SMTP errors
4. Ensure port 587 is not blocked by firewall
