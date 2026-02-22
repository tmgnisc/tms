<?php
/**
 * Simple SMTP Mailer
 * Sends emails via SMTP without external dependencies
 */
class SMTPMailer {
    private $config;
    private $socket;
    
    public function __construct() {
        $this->config = require __DIR__ . '/../config/email.php';
    }
    
    /**
     * Send email via SMTP
     */
    public function send($to, $subject, $message, $isHTML = true) {
        try {
            $host = $this->config['smtp_host'];
            $port = $this->config['smtp_port'];
            $context = stream_context_create();
            
            // Connect to SMTP server
            if ($this->config['smtp_secure'] === 'ssl') {
                $host = 'ssl://' . $host;
            }
            
            $this->socket = @stream_socket_client(
                "$host:$port",
                $errno,
                $errstr,
                30,
                STREAM_CLIENT_CONNECT,
                $context
            );
            
            if (!$this->socket) {
                error_log("SMTP Connection failed: $errstr ($errno)");
                // Fallback to mail() function
                return $this->fallbackMail($to, $subject, $message, $isHTML);
            }
            
            // Read server greeting
            $this->getResponse();
            
            // Send EHLO
            $hostname = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $this->sendCommand("EHLO $hostname");
            $this->getResponse();
            
            // Start TLS if required
            if ($this->config['smtp_secure'] === 'tls') {
                $this->sendCommand("STARTTLS");
                $response = $this->getResponse();
                if (strpos($response, '220') === 0) {
                    if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                        error_log("TLS encryption failed");
                        fclose($this->socket);
                        return $this->fallbackMail($to, $subject, $message, $isHTML);
                    }
                    // Send EHLO again after TLS
                    $this->sendCommand("EHLO $hostname");
                    $this->getResponse();
                }
            }
            
            // Authenticate
            if ($this->config['smtp_auth']) {
                $this->sendCommand("AUTH LOGIN");
                $this->getResponse();
                $this->sendCommand(base64_encode($this->config['smtp_username']));
                $this->getResponse();
                $this->sendCommand(base64_encode($this->config['smtp_password']));
                $authResponse = $this->getResponse();
                if (strpos($authResponse, '235') !== 0) {
                    error_log("SMTP Authentication failed: $authResponse");
                    fclose($this->socket);
                    return false;
                }
            }
            
            // Send mail
            $this->sendCommand("MAIL FROM: <" . $this->config['from_email'] . ">");
            $this->getResponse();
            
            $this->sendCommand("RCPT TO: <$to>");
            $this->getResponse();
            
            $this->sendCommand("DATA");
            $this->getResponse();
            
            // Build email headers
            $headers = "From: " . $this->config['from_name'] . " <" . $this->config['from_email'] . ">\r\n";
            $headers .= "Reply-To: " . $this->config['reply_to_name'] . " <" . $this->config['reply_to'] . ">\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: " . ($isHTML ? "text/html" : "text/plain") . "; charset=UTF-8\r\n";
            $headers .= "Subject: $subject\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
            
            // Send email
            fwrite($this->socket, $headers . "\r\n" . $message . "\r\n.\r\n");
            $response = $this->getResponse();
            
            // Quit
            $this->sendCommand("QUIT");
            $this->getResponse();
            
            fclose($this->socket);
            
            return strpos($response, '250') === 0;
        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            if ($this->socket) {
                fclose($this->socket);
            }
            return false;
        }
    }
    
    private function sendCommand($command) {
        fwrite($this->socket, $command . "\r\n");
    }
    
    private function getResponse() {
        $response = '';
        while ($str = fgets($this->socket, 515)) {
            $response .= $str;
            if (substr($str, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }
    
    /**
     * Fallback to PHP mail() function if SMTP fails
     */
    private function fallbackMail($to, $subject, $message, $isHTML) {
        $headers = [];
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: " . ($isHTML ? "text/html" : "text/plain") . "; charset=UTF-8";
        $headers[] = "From: " . $this->config['from_name'] . " <" . $this->config['from_email'] . ">";
        $headers[] = "Reply-To: " . $this->config['reply_to_name'] . " <" . $this->config['reply_to'] . ">";
        $headers[] = "X-Mailer: PHP/" . phpversion();
        
        return mail($to, $subject, $message, implode("\r\n", $headers));
    }
}
