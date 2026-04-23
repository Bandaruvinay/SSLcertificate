<?php
/**
 * Send Emails Helper
 * Handles sending emails to clients for tasks
 */

// Include main mail configuration
require_once __DIR__ . '/../send_mail.php';

// Include database configuration
require_once __DIR__ . '/db/config.php';

/**
 * Execute a scheduled task - send email to the task's client
 */
function executeTask($task) {
    global $config;
    
    $results = [
        'success' => false,
        'message' => ''
    ];
    
    // Check if task has embedded client info (new format) or client ID (old format)
    if (!empty($task['clientEmail'])) {
        // New format - client info embedded in task
        $emailData = [
            'clientName' => $task['clientName'],
            'clientEmail' => $task['clientEmail'],
            'websiteURLs' => $task['websites'] ?? [],
            'certificateType' => $task['certificateType'] ?? 'Standard SSL',
            'updateDate' => date('Y-m-d'),
            'expiryDate' => $task['expiryDate'],
            'message' => $task['message'] ?? getDefaultMessage()
        ];
        
        // Generate email content
        $emailHTML = generateEmailHTML($emailData, $config);
        $emailText = generateEmailText($emailData, $config);
        
        // Subject
        $subject = "SSL Certificate Expiring Soon - Action Required";
        
        // Send email
        $sent = sendEmail($task['clientEmail'], $subject, $emailHTML, $emailText, $config);
        
        if ($sent) {
            $results['success'] = true;
            $results['message'] = 'Email sent successfully to ' . $task['clientEmail'];
        } else {
            $results['success'] = false;
            $results['message'] = 'Failed to send email to ' . $task['clientEmail'];
        }
    } else if (!empty($task['clientIds'])) {
        // Old format - has array of client IDs
        $results = executeTaskOldFormat($task);
    } else {
        $results['message'] = 'No client information found in task';
    }
    
    return $results;
}

/**
 * Execute task with old format (clientIds array)
 */
function executeTaskOldFormat($task) {
    global $config;
    
    $results = [
        'total' => 0,
        'success' => 0,
        'failed' => 0,
        'details' => []
    ];
    
    if (empty($task['clientIds'])) {
        return $results;
    }
    
    try {
        $db = getDB();
        
        // Get clients by IDs
        $placeholders = str_repeat('?,', count($task['clientIds']) - 1) . '?';
        $stmt = $db->prepare("SELECT * FROM clients WHERE id IN ($placeholders)");
        $stmt->execute($task['clientIds']);
        $taskClients = $stmt->fetchAll();
        
        $results['total'] = count($taskClients);
        
        foreach ($taskClients as $client) {
            // Skip inactive clients
            if ($client['status'] !== 'active') {
                $results['details'][] = [
                    'clientId' => $client['id'],
                    'email' => $client['email'],
                    'status' => 'skipped',
                    'message' => 'Client is inactive'
                ];
                continue;
            }
            
            // Prepare client data for email
            $emailData = [
                'clientName' => $client['name'],
                'clientEmail' => $client['email'],
                'websiteURLs' => json_decode($client['websites'], true) ?: [],
                'certificateType' => $client['certificate_type'],
                'updateDate' => date('Y-m-d'),
                'expiryDate' => $client['expiry_date'],
                'message' => $task['message'] ?? getDefaultMessage()
            ];
            
            // Generate email content
            $emailHTML = generateEmailHTML($emailData, $config);
            $emailText = generateEmailText($emailData, $config);
            
            // Subject
            $subject = "SSL Certificate Expiring Soon - Action Required";
            
            // Send email
            $sent = sendEmail($client['email'], $subject, $emailHTML, $emailText, $config);
            
            if ($sent) {
                $results['success']++;
                $results['details'][] = [
                    'clientId' => $client['id'],
                    'email' => $client['email'],
                    'status' => 'success',
                    'message' => 'Email sent successfully'
                ];
            } else {
                $results['failed']++;
                $results['details'][] = [
                    'clientId' => $client['id'],
                    'email' => $client['email'],
                    'status' => 'failed',
                    'message' => 'Failed to send email'
                ];
            }
            
            // Small delay between emails to avoid rate limiting
            usleep(500000); // 0.5 second
        }
    } catch (Exception $e) {
        $results['details'][] = [
            'status' => 'error',
            'message' => 'Database error: ' . $e->getMessage()
        ];
    }
    
    return $results;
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

/**
 * Send email to a single client directly
 */
function sendToClient($clientId, $message = null) {
    global $config;
    
    try {
        $db = getDB();
        
        // Get client from database
        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch();
        
        if (!$client) {
            return ['success' => false, 'message' => 'Client not found'];
        }
        
        // Default message if not provided
        if (!$message) {
            $message = getDefaultMessage();
        }
        
        // Prepare client data for email
        $emailData = [
            'clientName' => $client['name'],
            'clientEmail' => $client['email'],
            'websiteURLs' => json_decode($client['websites'], true) ?: [],
            'certificateType' => $client['certificate_type'],
            'updateDate' => date('Y-m-d'),
            'expiryDate' => $client['expiry_date'],
            'message' => $message
        ];
        
        // Generate email content
        $emailHTML = generateEmailHTML($emailData, $config);
        $emailText = generateEmailText($emailData, $config);
        
        // Subject
        $subject = "SSL Certificate Expiring Soon - Action Required";
        
        // Send email
        $sent = sendEmail($client['email'], $subject, $emailHTML, $emailText, $config);
        
        if ($sent) {
            return ['success' => true, 'message' => 'Email sent successfully to ' . $client['email']];
        } else {
            return ['success' => false, 'message' => 'Failed to send email to ' . $client['email']];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Handle direct API calls
if (basename($_SERVER['PHP_SELF']) === 'send_emails.php') {
    header('Content-Type: application/json');
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'sendToClient':
            if (empty($input['clientId'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Client ID is required']);
                exit;
            }
            $result = sendToClient($input['clientId'], $input['message'] ?? null);
            echo json_encode($result);
            break;
        
        case 'sendForTask':
            if (empty($input['task'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Task data is required']);
                exit;
            }
            $task = $input['task'];
            if (empty($task['clientEmail'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Client email is required']);
                exit;
            }
            $result = executeTask($task);
            echo json_encode($result);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
}
