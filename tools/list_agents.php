<?php
// CLI helper: list agents
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');
require_once __DIR__ . '/../config/config.php';
try {
    $conn = \Config\Database::getConnection();
    $stmt = $conn->query('SELECT agent_id, full_name, username, branch FROM agent LIMIT 50');
    $rows = $stmt->fetchAll();
    echo json_encode($rows, JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
