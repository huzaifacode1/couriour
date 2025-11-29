<?php
/**
 * Database API for the Dashboard
 * Handles all data requests
 */

header('Content-Type: application/json');

// Load environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

// Include the database connection class
require_once(__DIR__ . '/config/config.php');

try {
    $conn = \Config\Database::getConnection();
    
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_tables':
            getTables($conn);
            break;
        case 'get_table':
            getTable($conn);
            break;
        case 'search':
            searchTable($conn);
            break;
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
    
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/**
 * Get all tables with record count
 */
function getTables($conn) {
    $sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = :db_name ORDER BY TABLE_NAME";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['db_name' => getenv('DB_NAME')]);
    $tables = $stmt->fetchAll();
    
    $result = [];
    foreach ($tables as $table) {
        $tableName = $table['TABLE_NAME'];
        
        // Get row count
        $countSql = "SELECT COUNT(*) as count FROM `{$tableName}`";
        $countStmt = $conn->prepare($countSql);
        $countStmt->execute();
        $countResult = $countStmt->fetch();
        
        // Get columns count
        $colSql = "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db_name AND TABLE_NAME = :table_name";
        $colStmt = $conn->prepare($colSql);
        $colStmt->execute(['db_name' => getenv('DB_NAME'), 'table_name' => $tableName]);
        $colResult = $colStmt->fetch();
        
        $result[] = [
            'name' => $tableName,
            'count' => $countResult['count'],
            'columns' => $colResult['count']
        ];
    }
    
    echo json_encode(['success' => true, 'tables' => $result]);
}

/**
 * Get table data with structure
 */
function getTable($conn) {
    $tableName = $_GET['table'] ?? '';
    
    if (empty($tableName) || !preg_match('/^[a-zA-Z0-9_]+$/', $tableName)) {
        echo json_encode(['success' => false, 'error' => 'Invalid table name']);
        return;
    }
    
    try {
        // Get columns
        $colSql = "SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db_name AND TABLE_NAME = :table_name";
        $colStmt = $conn->prepare($colSql);
        $colStmt->execute(['db_name' => getenv('DB_NAME'), 'table_name' => $tableName]);
        $columns = $colStmt->fetchAll();
        
        // Get rows (limit to 100)
        $dataSql = "SELECT * FROM `{$tableName}` LIMIT 100";
        $dataStmt = $conn->prepare($dataSql);
        $dataStmt->execute();
        $rows = $dataStmt->fetchAll();
        
        echo json_encode(['success' => true, 'columns' => $columns, 'rows' => $rows]);
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Search table data
 */
function searchTable($conn) {
    $tableName = $_GET['table'] ?? '';
    $search = $_GET['q'] ?? '';
    
    if (empty($tableName) || !preg_match('/^[a-zA-Z0-9_]+$/', $tableName)) {
        echo json_encode(['success' => false, 'error' => 'Invalid table name']);
        return;
    }
    
    try {
        // Get columns
        $colSql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db_name AND TABLE_NAME = :table_name";
        $colStmt = $conn->prepare($colSql);
        $colStmt->execute(['db_name' => getenv('DB_NAME'), 'table_name' => $tableName]);
        $columns = $colStmt->fetchAll();
        
        // Build search query
        if (!empty($search) && count($columns) > 0) {
            $conditions = [];
            foreach ($columns as $col) {
                $conditions[] = "`{$col['COLUMN_NAME']}` LIKE :search";
            }
            $whereSql = implode(' OR ', $conditions);
            $dataSql = "SELECT * FROM `{$tableName}` WHERE {$whereSql} LIMIT 100";
            
            $dataStmt = $conn->prepare($dataSql);
            $dataStmt->execute(['search' => "%{$search}%"]);
        } else {
            $dataSql = "SELECT * FROM `{$tableName}` LIMIT 100";
            $dataStmt = $conn->prepare($dataSql);
            $dataStmt->execute();
        }
        
        $rows = $dataStmt->fetchAll();
        
        echo json_encode(['success' => true, 'columns' => $columns, 'rows' => $rows]);
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>
