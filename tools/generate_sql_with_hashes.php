<?php
// generate_sql_with_hashes.php
// Usage: php generate_sql_with_hashes.php
// Reads database/courier_db.sql and writes database/courier_db_updated.sql
// Replaces admin/agent/customer password hashes for the configured test accounts

$original = __DIR__ . '/../database/courier_db.sql';
$target = __DIR__ . '/../database/courier_db_updated.sql';

if (!file_exists($original)) {
    echo "Original SQL file not found: $original\n";
    exit(1);
}

$sql = file_get_contents($original);

// Define the usernames and plaintext passwords to inject
$updates = [
    'admin' => 'Admin!2025$k9',
    'testadmin' => 'TestAdmin#2025$R',
    'testagent' => 'Agent!2025#A7',
    'testcustomer' => 'Cust!2025#C3',
];

// Compute bcrypt hashes
$hashes = [];
foreach ($updates as $user => $pwd) {
    $hashes[$user] = password_hash($pwd, PASSWORD_BCRYPT);
}

// Helper to remove existing INSERT for a table (INSERT INTO `table` ...;)
function removeInsertForTable(string $sql, string $table): string {
    $pattern = '/INSERT INTO `'.preg_quote($table,'/').'`.*?;/is';
    return preg_replace($pattern, '', $sql);
}

// Remove admin, agent, customer INSERT statements
$sql = removeInsertForTable($sql, 'admin');
$sql = removeInsertForTable($sql, 'agent');
$sql = removeInsertForTable($sql, 'customer');

// Build new INSERTs with minimal columns matching original schema
// For admin table the schema in the dump is: (admin_id, username, password_hash, email, created_at, updated_at)
$now = date('Y-m-d H:i:s');
$adminRows = [];
if (isset($hashes['admin'])) {
    $adminRows[] = "(1,'admin','".addslashes($hashes['admin'])."','admin@example.com','$now','$now')";
}
if (isset($hashes['testadmin'])) {
    $adminRows[] = "(2,'testadmin','".addslashes($hashes['testadmin'])."','testadmin@courier.local','$now','$now')";
}
if (!empty($adminRows)) {
    $insertAdmin = "INSERT INTO `admin` VALUES " . implode(',', $adminRows) . ";\n\n";
    // Insert admin block near the top of file after any CREATE TABLE blocks
    $sql = preg_replace('/(\/\*!40101 SET character_set_client = @saved_cs_client \*\/;\s*)/i', '\\1' . $insertAdmin, $sql, 1);
}

// For agent table the dump shows multiple columns. We'll create a minimal row for testagent.
$agentRows = [];
$agentRows[] = "(4,'testagent','$".addslashes($hashes['testagent'])."','Test Agent','Test Branch','testagent@courier.local',NULL,'$now','$now')";
$insertAgent = "INSERT INTO `agent` VALUES " . implode(',', $agentRows) . ";\n\n";
// Append agents block near existing agent create table
$sql = preg_replace('/(CREATE TABLE `agent` .*?;\s*)/is', '\\1' . $insertAgent, $sql, 1);

// For customer table, add testcustomer
$customerRows = [];
$customerRows[] = "(2,'testcustomer','".addslashes($hashes['testcustomer'])."','Test Customer','testcustomer@courier.local','1234567890','123 Test St','$now','$now')";
$insertCustomer = "INSERT INTO `customer` VALUES " . implode(',', $customerRows) . ";\n\n";
$sql = preg_replace('/(CREATE TABLE `customer` .*?;\s*)/is', '\\1' . $insertCustomer, $sql, 1);

// Write updated SQL
file_put_contents($target, $sql);

echo "Wrote updated SQL to: $target\n";
echo "Note: This script computes bcrypt hashes using PHP's password_hash and injects them into the dump.\n";
echo "Run: php tools/generate_sql_with_hashes.php\n";

?>