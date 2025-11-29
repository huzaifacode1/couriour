<?php
// Load environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');  // Update with your password if needed

// Include the database connection class
require_once(__DIR__ . '/config.php');

// Test the connection
try {
    $conn = \Config\Database::getConnection();
    echo "✓ Database connection successful!\n";
    echo "Database Host: " . getenv('DB_HOST') . "\n";
    echo "Database Name: " . getenv('DB_NAME') . "\n";
    echo "Database User: " . getenv('DB_USER') . "\n\n";
} catch (\Exception $e) {
    echo "✗ Database connection failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
