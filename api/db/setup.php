<?php
/**
 * Database Setup Script
 * Run this once to initialize the database and tables
 * Access: http://localhost/SSLcertificate/api/db/setup.php
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
        .success { color: #22c55e; background: #f0fdf4; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .error { color: #ef4444; background: #fef2f2; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .info { color: #3b82f6; background: #eff6ff; padding: 15px; border-radius: 8px; margin: 10px 0; }
        a { color: #3b82f6; }
    </style>
</head>
<body>
    <h1>SSL Certificate Notification - Database Setup</h1>";

try {
    initializeDatabase();
    
    echo "<div class='success'>
        <strong>✓ Database setup completed successfully!</strong><br><br>
        The following were created:
        <ul>
            <li>Database: <code>" . DB_NAME . "</code></li>
            <li>Table: <code>clients</code></li>
            <li>Table: <code>tasks</code></li>
        </ul>
    </div>";
    
    // Test connection
    $db = getDB();
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<div class='info'>
        <strong>Tables in database:</strong><br>
        " . implode(', ', $tables) . "
    </div>";
    
    echo "<p><a href='../../index.html'>← Go to Application</a></p>";
    
} catch (Exception $e) {
    echo "<div class='error'>
        <strong>✗ Setup failed!</strong><br><br>
        Error: " . htmlspecialchars($e->getMessage()) . "
        <br><br>
        <strong>Please check:</strong>
        <ul>
            <li>MySQL/MariaDB is running in XAMPP</li>
            <li>Database credentials in config.php are correct</li>
        </ul>
    </div>";
}

echo "</body></html>";
