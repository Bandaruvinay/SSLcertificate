<?php
/**
 * Task Management API
 * Handles CRUD operations for scheduled tasks using MySQL
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Include database configuration
require_once __DIR__ . '/db/config.php';

/**
 * Generate unique ID
 */
function generateId() {
    return 'task_' . time() . '_' . bin2hex(random_bytes(4));
}

/**
 * Sanitize input
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Convert database row to task array format
 */
function rowToTask($row) {
    return [
        'id' => $row['id'],
        'organization' => $row['organization'],
        'clientName' => $row['client_name'],
        'clientEmail' => $row['client_email'],
        'websites' => json_decode($row['websites'], true) ?: [],
        'certificateType' => $row['certificate_type'],
        'expiryDate' => $row['expiry_date'],
        'scheduledDate' => $row['scheduled_date'],
        'message' => $row['message'],
        'status' => $row['status'],
        'activeStatus' => $row['active_status'] ?? 'active',
        'createdAt' => $row['created_at'],
        'updatedAt' => $row['updated_at'],
        'executedAt' => $row['executed_at']
    ];
}

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Handle preflight requests
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    $db = getDB();
    
    switch ($method) {
        case 'GET':
            if (!empty($_GET['id'])) {
                // Get single task
                $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $row = $stmt->fetch();
                
                if ($row) {
                    echo json_encode(['success' => true, 'task' => rowToTask($row)]);
                } else {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Task not found']);
                }
            } else {
                // Get all tasks
                $status = $_GET['status'] ?? 'all';
                
                if ($status !== 'all') {
                    $stmt = $db->prepare("SELECT * FROM tasks WHERE status = ? ORDER BY scheduled_date ASC");
                    $stmt->execute([$status]);
                } else {
                    $stmt = $db->query("SELECT * FROM tasks ORDER BY scheduled_date ASC");
                }
                
                $tasks = array_map('rowToTask', $stmt->fetchAll());
                echo json_encode(['success' => true, 'tasks' => $tasks]);
            }
            break;
            
        case 'POST':
            // Add new client/task
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                $input = $_POST;
            }
            
            // Validate required fields
            if (empty($input['scheduledDate'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Scheduled date is required']);
                exit;
            }
            
            if (empty($input['clientEmail'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Client email is required']);
                exit;
            }
            
            // Parse websites from form (newline separated) or array
            $websites = [];
            if (!empty($input['websiteURLs'])) {
                $websites = array_filter(array_map('trim', explode("\n", $input['websiteURLs'])));
            } elseif (is_array($input['websites'] ?? null)) {
                $websites = $input['websites'];
            }
            
            // Create new task
            $taskId = generateId();
            $activeStatus = ($input['activeStatus'] ?? 'active') === 'active' ? 'active' : 'inactive';
            
            $stmt = $db->prepare("
                INSERT INTO tasks (id, organization, client_name, client_email, websites, certificate_type, expiry_date, scheduled_date, message, status, active_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
            ");
            
            $stmt->execute([
                $taskId,
                sanitize($input['organization'] ?? ''),
                sanitize($input['clientName'] ?? ''),
                sanitize($input['clientEmail']),
                json_encode($websites),
                sanitize($input['certificateType'] ?? 'Standard SSL'),
                $input['expiryDate'] ?? null,
                $input['scheduledDate'],
                $input['message'] ?? '',
                $activeStatus
            ]);
            
            // Get created task
            $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
            $stmt->execute([$taskId]);
            $newTask = rowToTask($stmt->fetch());
            
            echo json_encode(['success' => true, 'message' => 'Client added successfully', 'task' => $newTask]);
            break;
            
        case 'PUT':
            // Update task or execute task
            $input = json_decode(file_get_contents('php://input'), true);
            $action = $_GET['action'] ?? 'update';
            
            if ($action === 'execute') {
                // Execute task immediately
                $taskId = $input['id'] ?? $_GET['id'] ?? '';
                
                if (empty($taskId)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Task ID is required']);
                    exit;
                }
                
                // Get task
                $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
                $stmt->execute([$taskId]);
                $row = $stmt->fetch();
                
                if (!$row) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Task not found']);
                    exit;
                }
                
                $task = rowToTask($row);
                
                // Execute the task - send emails
                require_once __DIR__ . '/send_emails.php';
                $results = executeTask($task);
                
                // Update task status
                $stmt = $db->prepare("UPDATE tasks SET status = 'completed', executed_at = NOW() WHERE id = ?");
                $stmt->execute([$taskId]);
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Task executed successfully',
                    'results' => $results
                ]);
                exit;
            }
            
            // Regular update
            if (empty($input['id'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Client ID is required']);
                exit;
            }
            
            // Check if client exists
            $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
            $stmt->execute([$input['id']]);
            $existing = $stmt->fetch();
            
            if (!$existing) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Client not found']);
                exit;
            }
            
            // Build update query
            $updates = [];
            $params = [];
            
            if (isset($input['organization'])) {
                $updates[] = "organization = ?";
                $params[] = sanitize($input['organization']);
            }
            if (isset($input['clientName'])) {
                $updates[] = "client_name = ?";
                $params[] = sanitize($input['clientName']);
            }
            if (isset($input['clientEmail'])) {
                $updates[] = "client_email = ?";
                $params[] = sanitize($input['clientEmail']);
            }
            if (isset($input['websites'])) {
                $websites = is_array($input['websites']) ? $input['websites'] : [];
                $updates[] = "websites = ?";
                $params[] = json_encode($websites);
            }
            if (isset($input['certificateType'])) {
                $updates[] = "certificate_type = ?";
                $params[] = sanitize($input['certificateType']);
            }
            if (isset($input['expiryDate'])) {
                $updates[] = "expiry_date = ?";
                $params[] = $input['expiryDate'];
            }
            if (isset($input['scheduledDate'])) {
                $updates[] = "scheduled_date = ?";
                $params[] = $input['scheduledDate'];
            }
            if (isset($input['message'])) {
                $updates[] = "message = ?";
                $params[] = $input['message'];
            }
            if (isset($input['status'])) {
                $updates[] = "status = ?";
                $params[] = $input['status'];
            }
            if (isset($input['activeStatus'])) {
                $updates[] = "active_status = ?";
                $params[] = ($input['activeStatus'] === 'active' ? 'active' : 'inactive');
            }
            if (isset($input['executedAt'])) {
                $updates[] = "executed_at = ?";
                $params[] = $input['executedAt'];
            }
            
            if (empty($updates)) {
                echo json_encode(['success' => true, 'message' => 'No updates provided']);
                exit;
            }
            
            $params[] = $input['id'];
            $sql = "UPDATE tasks SET " . implode(", ", $updates) . " WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            
            // Get updated client
            $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ?");
            $stmt->execute([$input['id']]);
            $updatedTask = rowToTask($stmt->fetch());
            
            echo json_encode(['success' => true, 'message' => 'Client updated successfully', 'task' => $updatedTask]);
            break;
            
        case 'DELETE':
            // Delete task
            $id = $_GET['id'] ?? '';
            
            if (empty($id)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Task ID is required']);
                exit;
            }
            
            // Check if task exists
            $stmt = $db->prepare("SELECT id FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
            
            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Task not found']);
                exit;
            }
            
            $stmt = $db->prepare("DELETE FROM tasks WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Task deleted successfully']);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
