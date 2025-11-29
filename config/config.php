<?php
declare(strict_types=1);

namespace Config;

use PDO;
use PDOException;

class Database {
    private static ?PDO $connection = null;

    private function __construct() {}

    public static function getConnection(): PDO {
        if (self::$connection === null) {
            $host = getenv('DB_HOST');
            $db   = getenv('DB_NAME');
            $user = getenv('DB_USER');
            $pass = getenv('DB_PASS');

            if (!$host || !$db || !$user || $pass === false) {
                throw new \RuntimeException('Database environment variables are not fully set.');
            }

            $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";

            try {
                self::$connection = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $e) {
                throw new \RuntimeException('Database connection failed: ' . $e->getMessage());
            }
        }
        return self::$connection;
    }
}
