<?php
declare(strict_types=1);

namespace Models;

use Core\Model;

class Agent extends Model {
    public int $id;
    public string $username;
    public string $password_hash;
    public int $assigned_branch_id;

    public function __construct() {
        parent::__construct();
    }

    /**
     * Get agent by ID
     * @param int $id
     * @return array|null
     */
    public function getAgentById(int $id): ?array {
        $sql = 'SELECT id, username, assigned_branch_id, full_name, email, phone FROM agents WHERE id = :id LIMIT 1';
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $agent = $stmt->fetch();
        return $agent ?: null;
    }

    /**
     * Login agent by username and password
     * @param string $username
     * @param string $password
     * @return array|null Agent data or null if invalid
     */
    public function login(string $username, string $password): ?array {
        $sql = 'SELECT id, username, password_hash, assigned_branch_id FROM agents WHERE username = :username LIMIT 1';
        $stmt = $this->executeQuery($sql, ['username' => $username]);
        $agent = $stmt->fetch();
        if ($agent && password_verify($password, $agent['password_hash'])) {
            unset($agent['password_hash']);
            return $agent;
        }
        return null;
    }

    /**
     * Get couriers assigned to agent
     * @param int $agent_id
     * @return array
     */
    public function getAssignedCouriers(int $agent_id): array {
        $sql = 'SELECT * FROM couriers WHERE agent_id = :agent_id ORDER BY created_at DESC';
        $stmt = $this->executeQuery($sql, ['agent_id' => $agent_id]);
        return $stmt->fetchAll();
    }

    /**
     * Update shipment status by courier ID
     * @param int $courier_id
     * @param int $status_id
     * @return bool
     */
    public function updateShipmentStatus(int $courier_id, int $status_id): bool {
        $sql = 'UPDATE couriers SET status_id = :status_id, updated_at = NOW() WHERE id = :courier_id';
        $this->executeQuery($sql, ['status_id' => $status_id, 'courier_id' => $courier_id]);
        return true;
    }

    /**
     * Send SMS related to a courier shipment
     * @param int $courier_id
     * @param string $message
     * @return bool
     */
    public function sendSMS(int $courier_id, string $message): bool {
        // Log SMS in sms_log table with sender_type='agent' and sender_id as agent_id
        $sql = 'INSERT INTO sms_log (sender_type, sender_id, recipient_phone, message, sent_at) VALUES (:sender_type, :sender_id, :recipient_phone, :message, NOW())';
        $this->executeQuery($sql, [
            'sender_type' => 'agent',
            'sender_id' => $this->id,
            'recipient_phone' => '',
            'message' => $message
        ]);
        return true;
    }

    /**
     * Download branch report for date range
     * @param int $branch_id
     * @param string $start_date Format YYYY-MM-DD
     * @param string $end_date Format YYYY-MM-DD
     * @return array Report data or empty array
     */
    public function downloadBranchReport(int $branch_id, string $start_date, string $end_date): array {
        // Assuming report_log table contains file_path and generated_at, filtering by branch and date.

        $sql = 'SELECT * FROM report_logs WHERE branch_id = :branch_id AND generated_at BETWEEN :start_date AND :end_date ORDER BY generated_at DESC';
        $stmt = $this->executeQuery($sql, [
            'branch_id' => $branch_id,
            'start_date' => $start_date . ' 00:00:00',
            'end_date' => $end_date . ' 23:59:59'
        ]);
        return $stmt->fetchAll();
    }
}
