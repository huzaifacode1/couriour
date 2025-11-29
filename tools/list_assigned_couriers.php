<?php
// CLI helper: list assigned couriers and their agent_id
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');
require_once __DIR__ . '/../config/config.php';
try {
    $conn = \Config\Database::getConnection();
    $stmt = $conn->query('SELECT courier_id, tracking_number, agent_id, status, origin, destination FROM courier WHERE agent_id IS NOT NULL AND agent_id != 0 ORDER BY courier_id DESC LIMIT 200');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows, JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()], JSON_PRETTY_PRINT);
}
