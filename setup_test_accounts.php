<?php
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=courier_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Define distinct secure passwords for test accounts
    $adminPassword = 'Admin!2025$k9';
    $testAdminPassword = 'TestAdmin#2025$R';
    $testAgentPassword = 'Agent!2025#A7';
    $testCustomerPassword = 'Cust!2025#C3';

    $adminHash = password_hash($adminPassword, PASSWORD_BCRYPT);
    $testAdminHash = password_hash($testAdminPassword, PASSWORD_BCRYPT);
    $testAgentHash = password_hash($testAgentPassword, PASSWORD_BCRYPT);
    $testCustomerHash = password_hash($testCustomerPassword, PASSWORD_BCRYPT);

    echo "=== CREATING/UPDATING TEST ACCOUNTS ===\n\n";
    
    // Create/Update Admin accounts
    echo "=== ADMIN ACCOUNTS ===\n";
    // Ensure primary 'admin' account password is set
    $adminCheck = $pdo->query('SELECT admin_id FROM admin WHERE username = "admin" LIMIT 1');
    if ($adminCheck->rowCount() === 0) {
        $pdo->prepare('INSERT INTO admin (username, password_hash, email) VALUES (?, ?, ?)')
            ->execute(['admin', $adminHash, 'admin@example.com']);
        echo "✓ Created primary admin account\n";
    } else {
        $pdo->prepare('UPDATE admin SET password_hash = ? WHERE username = "admin"')
            ->execute([$adminHash]);
        echo "✓ Updated primary admin account\n";
    }
    echo "  Username: admin\n";
    echo "  Password: " . $adminPassword . "\n";
    echo "  Login URL: http://localhost/courier_Db/auth/admin.php\n\n";

    // Ensure 'testadmin' account is present and updated
    $testAdminCheck = $pdo->query('SELECT admin_id FROM admin WHERE username = "testadmin" LIMIT 1');
    if ($testAdminCheck->rowCount() === 0) {
        $pdo->prepare('INSERT INTO admin (username, password_hash, email) VALUES (?, ?, ?)')
            ->execute(['testadmin', $testAdminHash, 'testadmin@courier.local']);
        echo "✓ Created testadmin account\n";
    } else {
        $pdo->prepare('UPDATE admin SET password_hash = ? WHERE username = "testadmin"')
            ->execute([$testAdminHash]);
        echo "✓ Updated testadmin account\n";
    }
    echo "  Username: testadmin\n";
    echo "  Password: " . $testAdminPassword . "\n";
    echo "  Login URL: http://localhost/courier_Db/auth/admin.php\n\n";

    // If the DB has a must_reset_password column, mark these accounts to require reset
    try {
        $pdo->exec("UPDATE admin SET must_reset_password = 1 WHERE username IN ('admin','testadmin')");
        $pdo->exec("UPDATE agent SET must_reset_password = 1 WHERE username = 'testagent'");
        $pdo->exec("UPDATE customer SET must_reset_password = 1 WHERE username = 'testcustomer'");
        echo "Marked test accounts to require password reset (if column exists).\n\n";
    } catch (Exception $e) {
        // Ignore if column doesn't exist
    }
    
    // Create/Update Agent Test Account
    echo "=== AGENT ACCOUNT ===\n";
    $agentCheck = $pdo->query('SELECT agent_id FROM agent WHERE username = "testagent" LIMIT 1');
    if ($agentCheck->rowCount() === 0) {
        $pdo->prepare('INSERT INTO agent (username, password_hash, full_name, branch, email) VALUES (?, ?, ?, ?, ?)')
            ->execute(['testagent', $testAgentHash, 'Test Agent', 'Test Branch', 'testagent@courier.local']);
        echo "✓ Created agent account\n";
    } else {
        $pdo->prepare('UPDATE agent SET password_hash = ?, full_name = ?, branch = ? WHERE username = "testagent"')
            ->execute([$testAgentHash, 'Test Agent', 'Test Branch']);
        echo "✓ Updated agent account\n";
    }
    echo "  Username: testagent\n";
    echo "  Password: " . $testAgentPassword . "\n";
    echo "  Branch: Test Branch\n";
    echo "  Login URL: http://localhost/courier_Db/auth/agent.php\n\n";
    
    // Create/Update Customer Test Account
    echo "=== CUSTOMER ACCOUNT ===\n";
    $customerCheck = $pdo->query('SELECT customer_id FROM customer WHERE username = "testcustomer" LIMIT 1');
    if ($customerCheck->rowCount() === 0) {
        $pdo->prepare('INSERT INTO customer (username, password_hash, full_name, email, phone, address) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute(['testcustomer', $testCustomerHash, 'Test Customer', 'testcustomer@courier.local', '1234567890', '123 Test St']);
        echo "✓ Created customer account\n";
    } else {
        $pdo->prepare('UPDATE customer SET password_hash = ?, full_name = ?, phone = ? WHERE username = "testcustomer"')
            ->execute([$testCustomerHash, 'Test Customer', '1234567890']);
        echo "✓ Updated customer account\n";
    }
    echo "  Username: testcustomer\n";
    echo "  Password: " . $testCustomerPassword . "\n";
    echo "  Login URL: http://localhost/courier_Db/auth/publiclogin.php\n\n";
    
    // Display existing accounts
    echo "=== EXISTING ACCOUNTS ===\n\n";
    
    echo "Admin Accounts:\n";
    $result = $pdo->query('SELECT admin_id, username, email FROM admin');
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "  • " . $row['username'] . " (" . $row['email'] . ")\n";
    }
    
    echo "\nAgent Accounts:\n";
    $result = $pdo->query('SELECT agent_id, username, email, branch, full_name FROM agent');
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "  • " . $row['username'] . " - " . $row['full_name'] . " (" . $row['branch'] . ")\n";
    }
    
    echo "\nCustomer Accounts:\n";
    $result = $pdo->query('SELECT customer_id, username, email, full_name FROM customer');
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "  • " . $row['username'] . " - " . $row['full_name'] . "\n";
    }
    
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
