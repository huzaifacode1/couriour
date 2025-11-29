<?php
declare(strict_types=1);

namespace Core;

use Config\Database;
use PDO;
use PDOException;

abstract class Model {
    protected PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Execute a prepared statement with parameters, return PDOStatement
     * Throws exception on error
     * @param string $sql
     * @param array $params
     * @return \PDOStatement
     */
    protected function executeQuery(string $sql, array $params = []): \PDOStatement {
        try {
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                if (is_bool($value)) {
                    $paramType = PDO::PARAM_BOOL;
                }
                $stmt->bindValue(is_int($key) ? $key + 1 : ':' . $key, $value, $paramType);
            }
            $stmt->execute();
            return $stmt;
        } catch (PDOException $e) {
            throw new \RuntimeException('Database query error: ' . $e->getMessage());
        }
    }
}
