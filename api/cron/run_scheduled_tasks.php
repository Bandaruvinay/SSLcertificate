<?php
/**
 * Automatic Task Runner
 * This script checks for pending tasks that are due and sends emails automatically.
 * 
 * Set up Windows Task Scheduler to run this every 5 minutes:
 * Command: c:\xampp\php\php.exe c:\xampp\htdocs\SSLcertificate\api\cron\run_scheduled_tasks.php
 * 
 * Or access via browser: http://localhost/SSLcertificate/api/cron/run_scheduled_tasks.php
 */

// Allow running from command line or web
if (php_sapi_name() !== 'cli') {
    header('Content-Type: application/json');
}

// Include required files
require_once __DIR__ . '/../db/config.php';
require_once __DIR__ . '/../../send_mail.php';

// Log function
function logMessage($message) {
    $logFile = __DIR__ . '/../../logs/cron_' . date('Y-m-d') . '.log';
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND | LOCK_EX);
}

try {
    $db = getDB();
    
    // Get all pending tasks that are due (scheduled_date <= NOW)
    $stmt = $db->prepare("
        SELECT * FROM tasks 
        WHERE status = 'pending' 
        AND scheduled_date <= NOW()
        ORDER BY scheduled_date ASC
    ");
    $stmt->execute();
    $pendingTasks = $stmt->fetchAll();
    
    $results = [
        'success' => true,
        'checked_at' => date('Y-m-d H:i:s'),
        'pending_count' => count($pendingTasks),
        'processed' => 0,
        'sent' => 0,
        'failed' => 0,
        'details' => []
    ];
    
    logMessage("Cron started - Found " . count($pendingTasks) . " pending tasks");
    
    if (count($pendingTasks) === 0) {
        logMessage("No pending tasks to process");
        echo json_encode($results, JSON_PRETTY_PRINT);
        exit;
    }
    
    foreach ($pendingTasks as $row) {
        $results['processed']++;
        
        $task = [
            'id' => $row['id'],
            'organization' => $row['organization'],
            'clientName' => $row['client_name'],
            'clientEmail' => $row['client_email'],
            'websites' => json_decode($row['websites'], true) ?: [],
            'certificateType' => $row['certificate_type'],
            'expiryDate' => $row['expiry_date'],
            'message' => $row['message']
        ];
        
        logMessage("Processing task {$task['id']} for {$task['clientEmail']}");
        
        // Prepare email data
        $emailData = [
            'clientName' => $task['clientName'],
            'clientEmail' => $task['clientEmail'],
            'websiteURLs' => $task['websites'],
            'certificateType' => $task['certificateType'] ?? 'Standard SSL',
            'updateDate' => date('Y-m-d'),
            'expiryDate' => $task['expiryDate'],
            'message' => $task['message'] ?: getDefaultMessage()
        ];
        
        // Generate email content
        $emailHTML = generateEmailHTML($emailData, $config);
        $emailText = generateEmailText($emailData, $config);
        
        // Subject
        $subject = "SSL Certificate Expiring Soon - Action Required";
        
        // Send email
        $sent = sendEmail($task['clientEmail'], $subject, $emailHTML, $emailText, $config);
        
        if ($sent) {
            // Update task status to completed
            $updateStmt = $db->prepare("
                UPDATE tasks 
                SET status = 'completed', executed_at = NOW() 
                WHERE id = ?
            ");
            $updateStmt->execute([$task['id']]);
            
            $results['sent']++;
            $results['details'][] = [
                'task_id' => $task['id'],
                'email' => $task['clientEmail'],
                'status' => 'sent'
            ];
            
            logMessage("✓ Email sent to {$task['clientEmail']} - Task {$task['id']} marked complete");
        } else {
            // Update task status to failed
            $updateStmt = $db->prepare("
                UPDATE tasks 
                SET status = 'failed' 
                WHERE id = ?
            ");
            $updateStmt->execute([$task['id']]);
            
            $results['failed']++;
            $results['details'][] = [
                'task_id' => $task['id'],
                'email' => $task['clientEmail'],
                'status' => 'failed'
            ];
            
            logMessage("✗ Failed to send email to {$task['clientEmail']} - Task {$task['id']}");
        }
        
        // Small delay between emails
        usleep(500000); // 0.5 second
    }
    
    logMessage("Cron completed - Sent: {$results['sent']}, Failed: {$results['failed']}");
    
    echo json_encode($results, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    $error = [
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ];
    logMessage("ERROR: " . $e->getMessage());
    echo json_encode($error, JSON_PRETTY_PRINT);
}

/**
 * Get default message template
 */
function getDefaultMessage() {
    return "Dear [Client Name],

This is to inform you that the SSL certificate for your website(s) is expiring soon and needs to be renewed.

To ensure uninterrupted security and avoid browser warnings for your visitors, please update your SSL certificate at your earliest convenience.

If you would like us to handle the renewal for you, please contact us and we will be happy to assist.

Best regards,
Your Web Hosting Team";
}
