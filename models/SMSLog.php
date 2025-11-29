<?php
declare(strict_types=1);

namespace Models;

use Core\Model;

class SMSLog extends Model {
    public int $sms_id;
    public string $sender_type;
    public int $sender_id;
    public string $recipient_phone;
    public string $message;
    public string $message_status;
    public string $gateway_response;
    public float $sms_cost;
    public int $retry_count;
    public string $sent_at;

    public function __construct() {
        parent::__construct();
    }

    /**
     * Log SMS with full metadata
     * @param array $data
     * @return int SMS ID
     */
    public function logSMSWithMetadata(array $data): int {
        $sql = 'INSERT INTO sms_log (sender_type, sender_id, recipient_phone, message, message_status, gateway_response, sms_cost, retry_count, sent_at) 
                VALUES (:sender_type, :sender_id, :recipient_phone, :message, :message_status, :gateway_response, :sms_cost, :retry_count, NOW())';
        
        $this->executeQuery($sql, [
            'sender_type' => $data['sender_type'] ?? 'agent',
            'sender_id' => $data['sender_id'],
            'recipient_phone' => $data['recipient_phone'],
            'message' => $data['message'],
            'message_status' => $data['message_status'] ?? 'pending',
            'gateway_response' => $data['gateway_response'] ?? '',
            'sms_cost' => $data['sms_cost'] ?? 0,
            'retry_count' => $data['retry_count'] ?? 0
        ]);
        
        return (int)$this->db->lastInsertId();
    }

    /**
     * Update SMS status with gateway response
     * @param int $sms_id
     * @param string $status
     * @param string $gateway_response
     * @return bool
     */
    public function updateSMSStatus(int $sms_id, string $status, string $gateway_response = ''): bool {
        $sql = 'UPDATE sms_log SET message_status = :status, gateway_response = :response WHERE sms_id = :sms_id';
        $this->executeQuery($sql, [
            'sms_id' => $sms_id,
            'status' => $status,
            'response' => $gateway_response
        ]);
        return true;
    }

    /**
     * Get SMS logs with advanced filtering
     * @param array $filters
     * @return array
     */
    public function getSMSLogs(array $filters = []): array {
        $sql = 'SELECT * FROM sms_log WHERE 1=1';
        $params = [];
        
        if (!empty($filters['sender_type'])) {
            $sql .= ' AND sender_type = :sender_type';
            $params['sender_type'] = $filters['sender_type'];
        }
        
        if (!empty($filters['sender_id'])) {
            $sql .= ' AND sender_id = :sender_id';
            $params['sender_id'] = $filters['sender_id'];
        }
        
        if (!empty($filters['message_status'])) {
            $sql .= ' AND message_status = :message_status';
            $params['message_status'] = $filters['message_status'];
        }
        
        if (!empty($filters['start_date'])) {
            $sql .= ' AND DATE(sent_at) >= :start_date';
            $params['start_date'] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $sql .= ' AND DATE(sent_at) <= :end_date';
            $params['end_date'] = $filters['end_date'];
        }
        
        if (!empty($filters['phone'])) {
            $sql .= ' AND recipient_phone LIKE :phone';
            $params['phone'] = '%' . $filters['phone'] . '%';
        }
        
        if (!empty($filters['message'])) {
            $sql .= ' AND message LIKE :message';
            $params['message'] = '%' . $filters['message'] . '%';
        }
        
        $sql .= ' ORDER BY sent_at DESC';
        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT :limit';
            $params['limit'] = (int)$filters['limit'];
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Get failed SMS for retry
     * @param int $max_retries
     * @return array
     */
    public function getFailedSMS(int $max_retries = 3): array {
        $sql = 'SELECT * FROM sms_log WHERE message_status = :status AND retry_count < :max_retries ORDER BY sent_at ASC LIMIT 10';
        $stmt = $this->executeQuery($sql, [
            'status' => 'failed',
            'max_retries' => $max_retries
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Get delivery statistics
     * @param array $filters
     * @return array
     */
    public function getDeliveryStats(array $filters = []): array {
        $whereClauses = ['1=1'];
        $params = [];
        
        if (!empty($filters['start_date'])) {
            $whereClauses[] = 'DATE(sent_at) >= :start_date';
            $params['start_date'] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $whereClauses[] = 'DATE(sent_at) <= :end_date';
            $params['end_date'] = $filters['end_date'];
        }
        
        if (!empty($filters['sender_type'])) {
            $whereClauses[] = 'sender_type = :sender_type';
            $params['sender_type'] = $filters['sender_type'];
        }
        
        if (!empty($filters['sender_id'])) {
            $whereClauses[] = 'sender_id = :sender_id';
            $params['sender_id'] = $filters['sender_id'];
        }
        
        $where = implode(' AND ', $whereClauses);
        
        $sql = "SELECT 
                    COUNT(*) as total_sms,
                    SUM(CASE WHEN message_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                    SUM(CASE WHEN message_status = 'failed' THEN 1 ELSE 0 END) as failed,
                    SUM(CASE WHEN message_status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN message_status = 'sent' THEN 1 ELSE 0 END) as sent,
                    ROUND(SUM(CASE WHEN message_status = 'delivered' THEN 1 ELSE 0 END) / COUNT(*) * 100, 2) as delivery_rate,
                    SUM(sms_cost) as total_cost
                FROM sms_log
                WHERE $where";
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetch() ?: [];
    }

    /**
     * Get SMS by ID
     * @param int $sms_id
     * @return array|null
     */
    public function getSMSById(int $sms_id): ?array {
        $sql = 'SELECT * FROM sms_log WHERE sms_id = :sms_id LIMIT 1';
        $stmt = $this->executeQuery($sql, ['sms_id' => $sms_id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Increment retry count
     * @param int $sms_id
     * @return bool
     */
    public function incrementRetryCount(int $sms_id): bool {
        $sql = 'UPDATE sms_log SET retry_count = retry_count + 1 WHERE sms_id = :sms_id';
        $this->executeQuery($sql, ['sms_id' => $sms_id]);
        return true;
    }

    /**
     * Get SMS by agent ID (legacy support)
     * @param int $agent_id
     * @return array
     */
    public function getLogsByAgent(int $agent_id): array {
        return $this->getSMSLogs(['sender_type' => 'agent', 'sender_id' => $agent_id]);
    }

    /**
     * Get SMS logs by date range (legacy support)
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    public function getLogsByDateRange(string $start_date, string $end_date): array {
        return $this->getSMSLogs(['start_date' => $start_date, 'end_date' => $end_date]);
    }

    /**
     * Log SMS (legacy support)
     * @param int $courier_id
     * @param int $agent_id
     * @param string $message
     * @return bool
     */
    public function logSMS(int $courier_id, int $agent_id, string $message): bool {
        return $this->logSMSWithMetadata([
            'sender_type' => 'agent',
            'sender_id' => $agent_id,
            'recipient_phone' => '',
            'message' => $message
        ]) > 0;
    }
}
