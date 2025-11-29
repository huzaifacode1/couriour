<?php
declare(strict_types=1);

namespace Models;

use Core\Model;

class Admin extends Model {
    public int $id;
    public string $username;
    public string $password_hash;
    public string $created_at;

    public function __construct() {
        parent::__construct();
    }

    /**
     * Attempt to login admin with username and password
     * @param string $username
     * @param string $password Plain password
     * @return array|null Return admin data or null if invalid
     */
    public function login(string $username, string $password): ?array {
        $sql = 'SELECT id, username, password_hash, created_at FROM admins WHERE username = :username LIMIT 1';
        $stmt = $this->executeQuery($sql, ['username' => $username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            unset($admin['password_hash']);
            return $admin;
        }
        return null;
    }

    /**
     * Create a new courier record
     * @param array $data Validated courier data
     * @return int Inserted courier ID
     */
    public function createCourier(array $data): int {
        $sql = 'INSERT INTO couriers (sender_id, receiver_id, agent_id, status_id, created_at, updated_at) VALUES (:sender_id, :receiver_id, :agent_id, :status_id, NOW(), NOW())';
        $this->executeQuery($sql, [
            'sender_id' => $data['sender_id'],
            'receiver_id' => $data['receiver_id'],
            'agent_id' => $data['agent_id'],
            'status_id' => $data['status_id']
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Update courier record by ID
     * @param int $id
     * @param array $data
     * @return bool True if updated
     */
    public function updateCourier(int $id, array $data): bool {
        $fields = [];
        $params = ['id' => $id];
        foreach (['sender_id', 'receiver_id', 'agent_id', 'status_id'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }
        if (empty($fields)) {
            return false;
        }
        $sql = 'UPDATE couriers SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE id = :id';
        $this->executeQuery($sql, $params);
        return true;
    }

    /**
     * Delete courier by ID
     * @param int $id
     * @return bool True if deleted
     */
    public function deleteCourier(int $id): bool {
        $sql = 'DELETE FROM couriers WHERE id = :id';
        $this->executeQuery($sql, ['id' => $id]);
        return true;
    }

    /**
     * Get courier by ID
     * @param int $id
     * @return array|null
     */
    public function getCourier(int $id): ?array {
        $sql = 'SELECT * FROM couriers WHERE id = :id LIMIT 1';
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $courier = $stmt->fetch();
        return $courier ?: null;
    }

    /**
     * List all couriers
     * @return array
     */
    public function listCouriers(): array {
        $sql = 'SELECT * FROM couriers ORDER BY created_at DESC';
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }

    /**
     * Generate a courier report for a given date range and optional branch filter.
     * Returns both list of couriers and summary counts grouped by status.
     * @param string|null $start_date Format YYYY-MM-DD or null
     * @param string|null $end_date Format YYYY-MM-DD or null
     * @param int|null $branch_id
     * @return array ['couriers'=>array, 'summary'=>array]
     */
    public function generateReport(?string $start_date, ?string $end_date, ?int $branch_id = null): array {
        $where = [];
        $params = [];

        if ($start_date !== null && $end_date !== null) {
            $where[] = 'c.created_at BETWEEN :start_date AND :end_date';
            $params['start_date'] = $start_date . ' 00:00:00';
            $params['end_date'] = $end_date . ' 23:59:59';
        }

        if ($branch_id !== null) {
            $where[] = 'a.assigned_branch_id = :branch_id';
            $params['branch_id'] = $branch_id;
        }

        $whereSql = '';
        if (!empty($where)) {
            $whereSql = 'WHERE ' . implode(' AND ', $where);
        }

        // Return list of couriers with agent and status info
        $sql = "SELECT c.*, a.assigned_branch_id, a.username AS agent_username FROM couriers c LEFT JOIN agents a ON c.agent_id = a.id $whereSql ORDER BY c.created_at DESC";
        $stmt = $this->executeQuery($sql, $params);
        $couriers = $stmt->fetchAll();

        // Summary counts by status
        $summarySql = "SELECT c.status_id, COUNT(*) AS cnt FROM couriers c LEFT JOIN agents a ON c.agent_id = a.id $whereSql GROUP BY c.status_id";
        $stmt2 = $this->executeQuery($summarySql, $params);
        $byStatus = [];
        foreach ($stmt2->fetchAll() as $row) {
            $byStatus[(string)$row['status_id']] = (int)$row['cnt'];
        }

        return [
            'couriers' => $couriers,
            'summary' => [
                'total' => count($couriers),
                'by_status' => $byStatus
            ]
        ];
    }

    // Similarly for Agents CRUD

    public function createAgent(array $data): int {
        $sql = 'INSERT INTO agents (username, password_hash, assigned_branch_id, created_at) VALUES (:username, :password_hash, :assigned_branch_id, NOW())';
        $this->executeQuery($sql, [
            'username' => $data['username'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'assigned_branch_id' => $data['assigned_branch_id']
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateAgent(int $id, array $data): bool {
        $fields = [];
        $params = ['id' => $id];
        if (isset($data['username'])) {
            $fields[] = 'username = :username';
            $params['username'] = $data['username'];
        }
        if (isset($data['password'])) {
            $fields[] = 'password_hash = :password_hash';
            $params['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (isset($data['assigned_branch_id'])) {
            $fields[] = 'assigned_branch_id = :assigned_branch_id';
            $params['assigned_branch_id'] = $data['assigned_branch_id'];
        }
        if (empty($fields)) {
            return false;
        }
        $sql = 'UPDATE agents SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $this->executeQuery($sql, $params);
        return true;
    }

    public function deleteAgent(int $id): bool {
        $sql = 'DELETE FROM agents WHERE id = :id';
        $this->executeQuery($sql, ['id' => $id]);
        return true;
    }

    public function getAgent(int $id): ?array {
        $sql = 'SELECT id, username, assigned_branch_id, created_at FROM agents WHERE id = :id LIMIT 1';
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $agent = $stmt->fetch();
        return $agent ?: null;
    }

    public function listAgents(): array {
        $sql = 'SELECT id, username, assigned_branch_id, created_at FROM agents ORDER BY created_at DESC';
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }

    // Similarly for Customers CRUD

    public function createCustomer(array $data): int {
        $sql = 'INSERT INTO customers (username, password_hash, email, phone, created_at) VALUES (:username, :password_hash, :email, :phone, NOW())';
        $this->executeQuery($sql, [
            'username' => $data['username'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'email' => $data['email'],
            'phone' => $data['phone']
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateCustomer(int $id, array $data): bool {
        $fields = [];
        $params = ['id' => $id];
        if (isset($data['username'])) {
            $fields[] = 'username = :username';
            $params['username'] = $data['username'];
        }
        if (isset($data['password'])) {
            $fields[] = 'password_hash = :password_hash';
            $params['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (isset($data['email'])) {
            $fields[] = 'email = :email';
            $params['email'] = $data['email'];
        }
        if (isset($data['phone'])) {
            $fields[] = 'phone = :phone';
            $params['phone'] = $data['phone'];
        }
        if (empty($fields)) {
            return false;
        }
        $sql = 'UPDATE customers SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $this->executeQuery($sql, $params);
        return true;
    }

    public function deleteCustomer(int $id): bool {
        $sql = 'DELETE FROM customers WHERE id = :id';
        $this->executeQuery($sql, ['id' => $id]);
        return true;
    }

    public function getCustomer(int $id): ?array {
        $sql = 'SELECT id, username, email, phone, created_at FROM customers WHERE id = :id LIMIT 1';
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $customer = $stmt->fetch();
        return $customer ?: null;
    }

    public function listCustomers(): array {
        $sql = 'SELECT id, username, email, phone, created_at FROM customers ORDER BY created_at DESC';
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }

    // SMS Logs

    public function listSMSLogs(): array {
        // Fetch all SMS logs from the sms_log table
        $sql = 'SELECT * FROM sms_log ORDER BY sent_at DESC LIMIT 500';
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get SMS logs by date range
     * @param string $start_date YYYY-MM-DD
     * @param string $end_date YYYY-MM-DD
     * @return array
     */
    public function getSMSLogsByDateRange(string $start_date, string $end_date): array {
        $sql = 'SELECT * FROM sms_log WHERE sent_at BETWEEN :start_date AND :end_date ORDER BY sent_at DESC';
        $stmt = $this->executeQuery($sql, [
            'start_date' => $start_date . ' 00:00:00',
            'end_date' => $end_date . ' 23:59:59'
        ]);
        return $stmt->fetchAll();
    }

    // Reports generation and retrieval placeholder methods can be added here as per requirements.
}
