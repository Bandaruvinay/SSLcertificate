<?php
/**
 * SSL Certificate Update Notification - Email Handler
 * 
 * This script handles the form submission and sends email notifications
 * to clients about their SSL certificate updates.
 */

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Only set headers when called directly (not when included)
if (basename($_SERVER['PHP_SELF']) === 'send_mail.php') {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST');
    header('Access-Control-Allow-Headers: Content-Type');
}

// Configuration
$config = [
    'test_mode' => false, // Set to true to save emails to files instead of sending (for testing)
    'smtp_enabled' => true, // Set to true to use SMTP
    'smtp_host' => 'email-smtp.eu-west-1.amazonaws.com', 
    'smtp_port' => 587,
    'smtp_username' => 'AKIAX4AYFW4RFGSKIONS',
    'smtp_password' => 'BFjvPdnz1PWTOLYMHm003dM1HvgGwf2l3yHmxMZZRm7k',
    'from_email' => 'noreply@demos8.human-logic.com',
    'from_name' => 'Human Logic',
    'company_name' => 'Human Logic',
    'company_website' => 'https://www.human-logic.com'
];

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email address
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate URL
 */
function isValidURL($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Parse and validate website URLs
 */
function parseWebsiteURLs($urlsString) {
    $urls = array_filter(array_map('trim', explode("\n", $urlsString)));
    $validURLs = [];
    
    foreach ($urls as $url) {
        // Add https:// if no protocol specified
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'https://' . $url;
        }
        
        if (isValidURL($url)) {
            $validURLs[] = $url;
        }
    }
    
    return $validURLs;
}

/**
 * Generate HTML email template
 */
function generateEmailHTML($data, $config) {
    $clientName = $data['clientName'];
    $websiteURLs = $data['websiteURLs'];
    $certificateType = $data['certificateType'];
    $updateDate = $data['updateDate'];
    $expiryDate = $data['expiryDate'];
    $message = nl2br($data['message']);
    
    // Replace placeholder with actual client name
    $message = str_replace('[Client Name]', $clientName, $message);
    
    // Generate website list HTML
    $websiteListHTML = '';
    foreach ($websiteURLs as $url) {
        $websiteListHTML .= '<li style="margin-bottom: 8px;"><a href="' . $url . '" style="color: #2563eb; text-decoration: none;">' . $url . '</a></li>';
    }
    
    $html = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>SSL Certificate Expiry Notification</title>
    </head>
    <body style="margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; background-color: #f8fafc;">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f8fafc; padding: 40px 20px;">
            <tr>
                <td align="center">
                    <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 16px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); overflow: hidden;">
                        <!-- Header -->
                        <tr>
                            <td style="background: linear-gradient(135deg, #2563eb, #1d4ed8); padding: 40px; text-align: center;">
                                <div style="width: 80px; height: 80px; background-color: rgba(255,255,255,0.2); border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center;">
                                    <img src="https://img.icons8.com/ios-filled/50/ffffff/lock--v1.png" alt="SSL" style="width: 40px; height: 40px;">
                                </div>
                                <h1 style="color: #ffffff; margin: 0; font-size: 28px; font-weight: 700;">SSL Certificate Expiring Soon</h1>
                                <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0; font-size: 16px;">Action required to maintain website security</p>
                            </td>
                        </tr>
                        
                        <!-- Content -->
                        <tr>
                            <td style="padding: 40px;">
                                <div style="line-height: 1.8; color: #374151; font-size: 15px;">
                                    ' . $message . '
                                </div>
                                
                                <!-- Certificate Details Box -->
                                <div style="background-color: #f0f9ff; border: 1px solid #bae6fd; border-radius: 12px; padding: 25px; margin: 30px 0;">
                                    <h3 style="color: #0369a1; margin: 0 0 20px; font-size: 18px; display: flex; align-items: center;">
                                        <img src="https://img.icons8.com/ios-filled/24/0369a1/certificate.png" alt="" style="margin-right: 10px;">
                                        Certificate Details
                                    </h3>
                                    
                                    <table style="width: 100%; font-size: 14px;">
                                        <tr>
                                            <td style="padding: 8px 0; color: #64748b; width: 140px;">Certificate Type:</td>
                                            <td style="padding: 8px 0; color: #1e293b; font-weight: 600;">' . $certificateType . '</td>
                                        </tr>';
    
    if (!empty($updateDate)) {
        $html .= '
                                        <tr>
                                            <td style="padding: 8px 0; color: #64748b;">Notification Date:</td>
                                            <td style="padding: 8px 0; color: #1e293b; font-weight: 600;">' . date('F j, Y', strtotime($updateDate)) . '</td>
                                        </tr>';
    }
    
    if (!empty($expiryDate)) {
        $html .= '
                                        <tr>
                                            <td style="padding: 8px 0; color: #64748b;">Expires On:</td>
                                            <td style="padding: 8px 0; color: #ef4444; font-weight: 600;">' . date('F j, Y', strtotime($expiryDate)) . '</td>
                                        </tr>';
    }
    
    $html .= '
                                    </table>
                                </div>
                                
                                <!-- Website URLs -->
                                <div style="background-color: #f8fafc; border-radius: 12px; padding: 25px; margin: 30px 0;">
                                    <h3 style="color: #1e293b; margin: 0 0 15px; font-size: 16px;">
                                        <img src="https://img.icons8.com/ios-filled/20/1e293b/domain.png" alt="" style="margin-right: 8px; vertical-align: middle;">
                                        Protected Websites
                                    </h3>
                                    <ul style="margin: 0; padding-left: 20px; color: #374151;">
                                        ' . $websiteListHTML . '
                                    </ul>
                                </div>
                                
                                <!-- Warning Badge -->
                                <div style="text-align: center; margin: 30px 0;">
                                    <div style="display: inline-block; background-color: #fef3c7; border: 1px solid #fcd34d; border-radius: 50px; padding: 12px 24px;">
                                        <span style="color: #d97706; font-weight: 600; font-size: 14px;">
                                            ⚠ SSL Certificate Renewal Required
                                        </span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Footer -->
                        <tr>
                            <td style="background-color: #1e293b; padding: 30px; text-align: center;">
                                <p style="color: rgba(255,255,255,0.7); margin: 0 0 10px; font-size: 14px;">
                                    This notification was sent by ' . $config['company_name'] . '
                                </p>
                                <p style="color: rgba(255,255,255,0.5); margin: 0; font-size: 12px;">
                                    © ' . date('Y') . ' ' . $config['company_name'] . '. All rights reserved.
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <!-- Legal Footer -->
                    <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="margin-top: 20px;">
                        <tr>
                            <td style="text-align: center; padding: 20px;">
                                <p style="color: #94a3b8; font-size: 12px; margin: 0;">
                                    This email was sent regarding SSL certificate updates for the websites listed above.
                                    <br>If you did not expect this email, please contact your web administrator.
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>';
    
    return $html;
}

/**
 * Generate plain text email
 */
function generateEmailText($data, $config) {
    $clientName = $data['clientName'];
    $websiteURLs = $data['websiteURLs'];
    $certificateType = $data['certificateType'];
    $updateDate = $data['updateDate'];
    $expiryDate = $data['expiryDate'];
    $message = $data['message'];
    
    // Replace placeholder
    $message = str_replace('[Client Name]', $clientName, $message);
    
    $text = "SSL CERTIFICATE EXPIRY NOTIFICATION\n";
    $text .= "===================================\n\n";
    $text .= $message . "\n\n";
    $text .= "-----------------------------------\n";
    $text .= "CERTIFICATE DETAILS\n";
    $text .= "-----------------------------------\n";
    $text .= "Certificate Type: " . $certificateType . "\n";
    
    if (!empty($updateDate)) {
        $text .= "Notification Date: " . date('F j, Y', strtotime($updateDate)) . "\n";
    }
    
    if (!empty($expiryDate)) {
        $text .= "Expires On: " . date('F j, Y', strtotime($expiryDate)) . "\n";
    }
    
    $text .= "\n-----------------------------------\n";
    $text .= "PROTECTED WEBSITES\n";
    $text .= "-----------------------------------\n";
    
    foreach ($websiteURLs as $url) {
        $text .= "• " . $url . "\n";
    }
    
    $text .= "\n-----------------------------------\n";
    $text .= "© " . date('Y') . " " . $config['company_name'] . "\n";
    
    return $text;
}

/**
 * Send email using SMTP
 */
function sendEmail($to, $subject, $htmlContent, $textContent, $config) {
    // TEST MODE: Save email to file instead of sending
    if (!empty($config['test_mode']) && $config['test_mode'] === true) {
        $testDir = __DIR__ . '/test_emails';
        if (!is_dir($testDir)) {
            mkdir($testDir, 0755, true);
        }
        
        $filename = $testDir . '/email_' . date('Y-m-d_H-i-s') . '_' . substr(md5($to), 0, 6) . '.html';
        
        $testContent = "<!DOCTYPE html><html><head><title>Test Email</title></head><body>";
        $testContent .= "<div style='background:#f0f9ff;padding:20px;margin-bottom:20px;border-radius:8px;'>";
        $testContent .= "<h2 style='color:#0369a1;margin:0 0 15px;'>📧 TEST EMAIL - Not Actually Sent</h2>";
        $testContent .= "<p><strong>To:</strong> " . htmlspecialchars($to) . "</p>";
        $testContent .= "<p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>";
        $testContent .= "<p><strong>From:</strong> " . $config['from_name'] . " &lt;" . $config['from_email'] . "&gt;</p>";
        $testContent .= "<p><strong>Date:</strong> " . date('F j, Y g:i:s A') . "</p>";
        $testContent .= "</div>";
        $testContent .= "<hr style='border:1px solid #e2e8f0;margin:20px 0;'>";
        $testContent .= "<h3>Email Content Preview:</h3>";
        $testContent .= $htmlContent;
        $testContent .= "</body></html>";
        
        file_put_contents($filename, $testContent);
        return true; // Simulate success
    }
    
    // Build email message
    $boundary = md5(time());
    
    $headers = "From: " . $config['from_name'] . " <" . $config['from_email'] . ">\r\n";
    $headers .= "To: " . $to . "\r\n";
    $headers .= "Subject: " . $subject . "\r\n";
    $headers .= "Reply-To: " . $config['from_email'] . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"" . $boundary . "\"\r\n";
    $headers .= "X-Mailer: SSL Notify/1.0\r\n";
    
    $body = "--" . $boundary . "\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $textContent . "\r\n\r\n";
    
    $body .= "--" . $boundary . "\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $htmlContent . "\r\n\r\n";
    
    $body .= "--" . $boundary . "--";
    
    $message = $headers . "\r\n" . $body;
    
    // Use SMTP if enabled
    if ($config['smtp_enabled']) {
        return sendSMTP($to, $config['from_email'], $message, $config);
    }
    
    // Fallback to PHP mail()
    return mail($to, $subject, $body, $headers);
}

/**
 * Send email via SMTP with TLS support
 */
function sendSMTP($to, $from, $message, $config) {
    $host = $config['smtp_host'];
    $port = $config['smtp_port'];
    $username = $config['smtp_username'];
    $password = $config['smtp_password'];
    
    // Remove port from host if included
    if (strpos($host, ':') !== false) {
        list($host, $port) = explode(':', $host);
    }
    
    $errorLog = __DIR__ . '/logs/smtp_debug.log';
    $logDir = dirname($errorLog);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $log = function($msg) use ($errorLog) {
        file_put_contents($errorLog, "[" . date('Y-m-d H:i:s') . "] " . $msg . "\n", FILE_APPEND);
    };
    
    $log("Connecting to $host:$port");
    
    // Connect to SMTP server
    $socket = @fsockopen($host, $port, $errno, $errstr, 30);
    
    if (!$socket) {
        $log("Connection failed: $errstr ($errno)");
        return false;
    }
    
    // Helper function to send command and get response
    $sendCmd = function($cmd = null) use ($socket, $log) {
        if ($cmd !== null) {
            $log("SEND: " . trim($cmd));
            fwrite($socket, $cmd . "\r\n");
        }
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') break;
        }
        $log("RECV: " . trim($response));
        return $response;
    };
    
    try {
        // Get greeting
        $response = $sendCmd();
        if (substr($response, 0, 3) != '220') {
            throw new Exception("Bad greeting: $response");
        }
        
        // EHLO
        $response = $sendCmd("EHLO localhost");
        if (substr($response, 0, 3) != '250') {
            throw new Exception("EHLO failed: $response");
        }
        
        // STARTTLS for port 587
        if ($port == 587) {
            $response = $sendCmd("STARTTLS");
            if (substr($response, 0, 3) != '220') {
                throw new Exception("STARTTLS failed: $response");
            }
            
            // Enable TLS
            $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if (!$crypto) {
                throw new Exception("TLS encryption failed");
            }
            $log("TLS enabled");
            
            // EHLO again after TLS
            $response = $sendCmd("EHLO localhost");
            if (substr($response, 0, 3) != '250') {
                throw new Exception("EHLO after TLS failed: $response");
            }
        }
        
        // AUTH LOGIN
        $response = $sendCmd("AUTH LOGIN");
        if (substr($response, 0, 3) != '334') {
            throw new Exception("AUTH LOGIN failed: $response");
        }
        
        // Username
        $response = $sendCmd(base64_encode($username));
        if (substr($response, 0, 3) != '334') {
            throw new Exception("Username rejected: $response");
        }
        
        // Password
        $response = $sendCmd(base64_encode($password));
        if (substr($response, 0, 3) != '235') {
            throw new Exception("Authentication failed: $response");
        }
        $log("Authentication successful");
        
        // MAIL FROM
        $response = $sendCmd("MAIL FROM:<$from>");
        if (substr($response, 0, 3) != '250') {
            throw new Exception("MAIL FROM failed: $response");
        }
        
        // RCPT TO
        $response = $sendCmd("RCPT TO:<$to>");
        if (substr($response, 0, 3) != '250') {
            throw new Exception("RCPT TO failed: $response");
        }
        
        // DATA
        $response = $sendCmd("DATA");
        if (substr($response, 0, 3) != '354') {
            throw new Exception("DATA failed: $response");
        }
        
        // Send message
        fwrite($socket, $message . "\r\n.\r\n");
        $response = $sendCmd();
        if (substr($response, 0, 3) != '250') {
            throw new Exception("Message rejected: $response");
        }
        
        // QUIT
        $sendCmd("QUIT");
        fclose($socket);
        
        $log("Email sent successfully to $to");
        return true;
        
    } catch (Exception $e) {
        $log("Error: " . $e->getMessage());
        if ($socket) {
            fclose($socket);
        }
        return false;
    }
}

/**
 * Log email sending activity
 */
function logEmailActivity($data, $success, $config) {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/email_log_' . date('Y-m') . '.txt';
    
    $logEntry = "[" . date('Y-m-d H:i:s') . "] ";
    $logEntry .= "To: " . $data['clientEmail'] . " | ";
    $logEntry .= "Client: " . $data['clientName'] . " | ";
    $logEntry .= "Status: " . ($success ? 'SUCCESS' : 'FAILED') . "\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

// ==================== MAIN PROCESSING ====================
// Only run when send_mail.php is called directly
if (basename($_SERVER['PHP_SELF']) !== 'send_mail.php') {
    return; // Stop here when included as a module
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Please use POST request.'
    ]);
    exit;
}

// Get POST data (supports both form data and JSON)
$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';

if (strpos($contentType, 'application/json') !== false) {
    $jsonData = json_decode(file_get_contents('php://input'), true);
    $postData = $jsonData ?: [];
} else {
    $postData = $_POST;
}

// Validate required fields
$requiredFields = ['clientName', 'clientEmail', 'websiteURLs', 'message'];
$errors = [];

foreach ($requiredFields as $field) {
    if (empty($postData[$field])) {
        $errors[$field] = ucfirst($field) . ' is required.';
    }
}

// Validate email
if (!empty($postData['clientEmail']) && !isValidEmail($postData['clientEmail'])) {
    $errors['clientEmail'] = 'Please enter a valid email address.';
}

// Validate sender email if copy requested
if (!empty($postData['sendCopy']) && $postData['sendCopy'] === 'yes') {
    if (empty($postData['senderEmail'])) {
        $errors['senderEmail'] = 'Please enter your email to receive a copy.';
    } elseif (!isValidEmail($postData['senderEmail'])) {
        $errors['senderEmail'] = 'Please enter a valid sender email address.';
    }
}

// Return errors if any
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please correct the errors below.',
        'errors' => $errors
    ]);
    exit;
}

// Sanitize and prepare data
$data = [
    'clientName' => sanitizeInput($postData['clientName']),
    'clientEmail' => sanitizeInput($postData['clientEmail']),
    'websiteURLs' => parseWebsiteURLs($postData['websiteURLs']),
    'certificateType' => sanitizeInput($postData['certificateType'] ?? 'Standard SSL'),
    'updateDate' => sanitizeInput($postData['updateDate'] ?? ''),
    'expiryDate' => sanitizeInput($postData['expiryDate'] ?? ''),
    'message' => $postData['message'], // Keep original for email
    'sendCopy' => $postData['sendCopy'] ?? 'no',
    'senderEmail' => sanitizeInput($postData['senderEmail'] ?? '')
];

// Validate at least one URL
if (empty($data['websiteURLs'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter at least one valid website URL.',
        'errors' => ['websiteURLs' => 'Please enter valid website URLs.']
    ]);
    exit;
}

// Generate email content
$emailHTML = generateEmailHTML($data, $config);
$emailText = generateEmailText($data, $config);

// Email subject
$subject = "SSL Certificate Expiring Soon - Action Required";

// Send email to client
$emailSent = sendEmail($data['clientEmail'], $subject, $emailHTML, $emailText, $config);

// Send copy if requested
$copySent = true;
if ($data['sendCopy'] === 'yes' && !empty($data['senderEmail'])) {
    $copySent = sendEmail($data['senderEmail'], "[Copy] " . $subject, $emailHTML, $emailText, $config);
}

// Log activity
logEmailActivity($data, $emailSent, $config);

// Return response
if ($emailSent) {
    $message = 'Email notification sent successfully to ' . $data['clientEmail'];
    if ($data['sendCopy'] === 'yes' && $copySent) {
        $message .= '. A copy has been sent to ' . $data['senderEmail'];
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send email. Please check your server email configuration.'
    ]);
}
