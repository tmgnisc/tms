<?php
/**
 * Email Sender Class
 * Handles sending emails via SMTP (Gmail)
 */

class EmailSender {
    private $config;
    
    public function __construct() {
        $this->config = require __DIR__ . '/../config/email.php';
    }
    
    /**
     * Send email using PHP mail() function with SMTP settings
     */
    public function sendEmail($to, $subject, $message, $isHTML = true) {
        $headers = [];
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: " . ($isHTML ? "text/html" : "text/plain") . "; charset=UTF-8";
        $headers[] = "From: " . $this->config['from_name'] . " <" . $this->config['from_email'] . ">";
        $headers[] = "Reply-To: " . $this->config['reply_to_name'] . " <" . $this->config['reply_to'] . ">";
        $headers[] = "X-Mailer: PHP/" . phpversion();
        
        $headers_string = implode("\r\n", $headers);
        
        // Use ini_set for SMTP if available, otherwise use mail()
        ini_set('SMTP', $this->config['smtp_host']);
        ini_set('smtp_port', $this->config['smtp_port']);
        ini_set('sendmail_from', $this->config['from_email']);
        
        return mail($to, $subject, $message, $headers_string);
    }
    
    /**
     * Send email using SMTP
     */
    public function sendSMTPEmail($to, $subject, $message, $isHTML = true) {
        try {
            // Try SMTP first
            require_once __DIR__ . '/SMTPMailer.php';
            $smtp = new SMTPMailer();
            $result = $smtp->send($to, $subject, $message, $isHTML);
            
            if ($result) {
                return true;
            }
            
            // Fallback to simple mail() function if SMTP fails
            return $this->sendEmail($to, $subject, $message, $isHTML);
        } catch (Exception $e) {
            error_log("Email sending failed: " . $e->getMessage());
            // Fallback to simple mail()
            return $this->sendEmail($to, $subject, $message, $isHTML);
        }
    }
    
    /**
     * Send OTP email
     */
    public function sendOTP($to, $otp, $userName = 'User') {
        $subject = "Password Reset OTP - Task Management System";
        $message = $this->getOTPEmailTemplate($otp, $userName);
        return $this->sendSMTPEmail($to, $subject, $message, true);
    }
    
    /**
     * Send password reset success email
     */
    public function sendPasswordResetSuccess($to, $userName = 'User') {
        $subject = "Password Reset Successful - Task Management System";
        $message = $this->getPasswordResetSuccessTemplate($userName);
        return $this->sendSMTPEmail($to, $subject, $message, true);
    }
    
    /**
     * Send task notification email
     */
    public function sendTaskNotification($to, $task, $notificationType, $userName = 'User') {
        $subject = "Task " . ucfirst($notificationType) . " - " . $task['title'];
        $message = $this->getTaskNotificationTemplate($task, $notificationType, $userName);
        return $this->sendSMTPEmail($to, $subject, $message, true);
    }
    
    /**
     * Get OTP email template
     */
    private function getOTPEmailTemplate($otp, $userName) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2b3a67; color: white; padding: 20px; text-align: center; }
                .content { background: #f8f9fa; padding: 30px; }
                .otp-box { background: white; border: 2px dashed #2b3a67; padding: 20px; text-align: center; margin: 20px 0; }
                .otp-code { font-size: 32px; font-weight: bold; color: #2b3a67; letter-spacing: 5px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Task Management System</h2>
                </div>
                <div class='content'>
                    <h3>Hello {$userName},</h3>
                    <p>You have requested to reset your password. Use the following OTP code to proceed:</p>
                    <div class='otp-box'>
                        <div class='otp-code'>{$otp}</div>
                    </div>
                    <p><strong>This OTP will expire in 10 minutes.</strong></p>
                    <p>If you didn't request this password reset, please ignore this email.</p>
                </div>
                <div class='footer'>
                    <p>This is an automated email. Please do not reply.</p>
                    <p>&copy; " . date('Y') . " Task Management System. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Get password reset success template
     */
    private function getPasswordResetSuccessTemplate($userName) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #28a745; color: white; padding: 20px; text-align: center; }
                .content { background: #f8f9fa; padding: 30px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Password Reset Successful</h2>
                </div>
                <div class='content'>
                    <h3>Hello {$userName},</h3>
                    <p>Your password has been successfully reset.</p>
                    <p>If you didn't make this change, please contact support immediately.</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " Task Management System. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Get task notification template
     */
    private function getTaskNotificationTemplate($task, $notificationType, $userName) {
        $statusLabels = [
            'pending' => 'Pending',
            'in_progress' => 'In Progress',
            'completed' => 'Completed'
        ];
        
        $priorityLabels = [
            'low' => 'Low',
            'medium' => 'Medium',
            'high' => 'High'
        ];
        
        $status = $statusLabels[$task['status']] ?? $task['status'];
        $priority = $priorityLabels[$task['priority']] ?? $task['priority'];
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2b3a67; color: white; padding: 20px; text-align: center; }
                .content { background: #f8f9fa; padding: 30px; }
                .task-info { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #2b3a67; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Task " . ucfirst($notificationType) . "</h2>
                </div>
                <div class='content'>
                    <h3>Hello {$userName},</h3>
                    <p>A task has been " . $notificationType . ":</p>
                    <div class='task-info'>
                        <p><strong>Title:</strong> {$task['title']}</p>
                        <p><strong>Description:</strong> " . ($task['description'] ?? 'N/A') . "</p>
                        <p><strong>Status:</strong> {$status}</p>
                        <p><strong>Priority:</strong> {$priority}</p>
                        <p><strong>Due Date:</strong> " . ($task['due_date'] ?? 'Not set') . "</p>
                    </div>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " Task Management System. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}
