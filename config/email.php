<?php
/**
 * Email Configuration
 * Gmail SMTP settings for sending OTP and notifications
 */

return [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_secure' => 'tls', // tls or ssl
    'smtp_auth' => true,
    'smtp_username' => 'nirvixtech@gmail.com',
    'smtp_password' => 'siaj fjwg yoyy brwc', // App-specific password
    'from_email' => 'nirvixtech@gmail.com',
    'from_name' => 'Task Management System',
    'reply_to' => 'nirvixtech@gmail.com',
    'reply_to_name' => 'TMS Support'
];
