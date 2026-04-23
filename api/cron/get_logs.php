<?php
/**
 * Get Cron Logs
 */
header('Content-Type: application/json');

$logFile = __DIR__ . '/../../logs/cron_' . date('Y-m-d') . '.log';

if (file_exists($logFile)) {
    $logs = file_get_contents($logFile);
    // Get last 50 lines
    $lines = explode("\n", $logs);
    $lines = array_slice($lines, -50);
    echo json_encode(['success' => true, 'logs' => implode("\n", $lines)]);
} else {
    echo json_encode(['success' => true, 'logs' => 'No logs for today yet. Run the scheduler to generate logs.']);
}
