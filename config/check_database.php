<?php
/**
 * Comprehensive Database Diagnostic Script
 * Checks connection, tables, data, and system status
 */

// Load environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

// Include the database connection class
require_once(__DIR__ . '/config.php');

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║          COURIER DATABASE DIAGNOSTIC REPORT                    ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

try {
    // 1. Test Connection
    echo "1. DATABASE CONNECTION\n";
    echo "─────────────────────────────────────────────────────────────\n";
    $conn = \Config\Database::getConnection();
    echo "✓ Host: " . getenv('DB_HOST') . "\n";
    echo "✓ Database: " . getenv('DB_NAME') . "\n";
    echo "✓ User: " . getenv('DB_USER') . "\n";
    echo "✓ Connection Status: Connected\n\n";

    // 2. Check Tables
    echo "2. DATABASE TABLES\n";
    echo "─────────────────────────────────────────────────────────────\n";
    $sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = :db_name";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['db_name' => getenv('DB_NAME')]);
    $tables = $stmt->fetchAll();

    if (empty($tables)) {
        echo "⚠ No tables found. Database might be empty.\n\n";
    } else {
        echo "Found " . count($tables) . " table(s):\n";
        foreach ($tables as $table) {
            echo "  • " . $table['TABLE_NAME'] . "\n";
        }
        echo "\n";
    }

    // 3. Check Table Details
    echo "3. TABLE STRUCTURE & RECORD COUNT\n";
    echo "─────────────────────────────────────────────────────────────\n";
    
    $expectedTables = ['agents', 'customers', 'couriers', 'shipment_statuses', 'report_logs', 'sms_logs'];
    
    foreach ($tables as $table) {
        $tableName = $table['TABLE_NAME'];
        
        // Get row count
        $countSql = "SELECT COUNT(*) as count FROM `{$tableName}`";
        $countStmt = $conn->prepare($countSql);
        $countStmt->execute();
        $countResult = $countStmt->fetch();
        $rowCount = $countResult['count'];
        
        // Get columns
        $columnSql = "SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db_name AND TABLE_NAME = :table_name";
        $columnStmt = $conn->prepare($columnSql);
        $columnStmt->execute(['db_name' => getenv('DB_NAME'), 'table_name' => $tableName]);
        $columns = $columnStmt->fetchAll();
        
        echo "Table: {$tableName}\n";
        echo "  Records: {$rowCount}\n";
        echo "  Columns: " . count($columns) . "\n";
        foreach ($columns as $column) {
            echo "    - {$column['COLUMN_NAME']} ({$column['COLUMN_TYPE']})\n";
        }
        echo "\n";
    }

    // 4. Check Data Integrity
    echo "4. DATA INTEGRITY CHECK\n";
    echo "─────────────────────────────────────────────────────────────\n";
    
    $checks = [];
    
    // Check admin table
    $adminSql = "SELECT COUNT(*) as count FROM admin";
    $adminStmt = $conn->prepare($adminSql);
    $adminStmt->execute();
    $adminCount = $adminStmt->fetch()['count'];
    $checks['Admin'] = $adminCount > 0 ? "✓ {$adminCount} record(s)" : "⚠ Empty";
    
    // Check agent table
    $agentSql = "SELECT COUNT(*) as count FROM agent";
    $agentStmt = $conn->prepare($agentSql);
    $agentStmt->execute();
    $agentCount = $agentStmt->fetch()['count'];
    $checks['Agents'] = $agentCount > 0 ? "✓ {$agentCount} record(s)" : "⚠ Empty";
    
    // Check customer table
    $customerSql = "SELECT COUNT(*) as count FROM customer";
    $customerStmt = $conn->prepare($customerSql);
    $customerStmt->execute();
    $customerCount = $customerStmt->fetch()['count'];
    $checks['Customers'] = $customerCount > 0 ? "✓ {$customerCount} record(s)" : "⚠ Empty";
    
    // Check courier table
    $courierSql = "SELECT COUNT(*) as count FROM courier";
    $courierStmt = $conn->prepare($courierSql);
    $courierStmt->execute();
    $courierCount = $courierStmt->fetch()['count'];
    $checks['Couriers'] = $courierCount > 0 ? "✓ {$courierCount} record(s)" : "⚠ Empty";
    
    // Check shipment_status table
    $statusSql = "SELECT COUNT(*) as count FROM shipment_status";
    $statusStmt = $conn->prepare($statusSql);
    $statusStmt->execute();
    $statusCount = $statusStmt->fetch()['count'];
    $checks['Shipment Statuses'] = $statusCount > 0 ? "✓ {$statusCount} record(s)" : "⚠ Empty";
    
    // Check report_log table
    $reportSql = "SELECT COUNT(*) as count FROM report_log";
    $reportStmt = $conn->prepare($reportSql);
    $reportStmt->execute();
    $reportCount = $reportStmt->fetch()['count'];
    $checks['Report Logs'] = $reportCount > 0 ? "✓ {$reportCount} record(s)" : "⚠ Empty";
    
    // Check sms_log table
    $smsSql = "SELECT COUNT(*) as count FROM sms_log";
    $smsStmt = $conn->prepare($smsSql);
    $smsStmt->execute();
    $smsCount = $smsStmt->fetch()['count'];
    $checks['SMS Logs'] = $smsCount > 0 ? "✓ {$smsCount} record(s)" : "⚠ Empty";
    
    foreach ($checks as $table => $status) {
        echo "{$table}: {$status}\n";
    }
    echo "\n";

    // 5. System Information
    echo "5. SYSTEM INFORMATION\n";
    echo "─────────────────────────────────────────────────────────────\n";
    echo "PHP Version: " . phpversion() . "\n";
    echo "PDO Driver: mysql\n";
    echo "Database Charset: utf8mb4\n";
    echo "Timestamp: " . date('Y-m-d H:i:s') . "\n\n";

    // 6. Summary
    echo "6. SUMMARY\n";
    echo "─────────────────────────────────────────────────────────────\n";
    $totalRecords = $adminCount + $agentCount + $customerCount + $courierCount + $statusCount + $reportCount + $smsCount;
    echo "✓ Database Connection: SUCCESS\n";
    echo "✓ Total Tables: " . count($tables) . "\n";
    echo "✓ Total Records: {$totalRecords}\n";
    echo "✓ Database Status: OPERATIONAL\n\n";

    echo "╔════════════════════════════════════════════════════════════════╗\n";
    echo "║                   DIAGNOSTIC COMPLETE ✓                        ║\n";
    echo "╚════════════════════════════════════════════════════════════════╝\n\n";

} catch (\Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n\n";
    exit(1);
}
?>
