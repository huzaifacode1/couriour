<?php
declare(strict_types=1);

use Composer\Autoload\ClassLoader;

require_once __DIR__ . '/../vendor/autoload.php';

// Load environment variables for test
$envPath = __DIR__ . '/../config/env.example';
if (file_exists(__DIR__ . '/../.env')) {
    $envPath = __DIR__ . '/../.env';
}

if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        putenv($line);
    }
}

error_reporting(E_ALL);
ini_set('display_errors', '1');
