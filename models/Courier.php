<?php
declare(strict_types=1);

namespace Models;

use Core\Model;

class Courier extends Model {
    public int $id;
    public int $sender_id;
    public int $receiver_id;
    public int $agent_id;
    public int $status_id;
    public string $created_at;
    public string $updated_at;

    public function __construct() {
        parent::__construct();
    }

    /**
     * Create courier shipment
     * @param array $data
     * @return int Inserted ID
     */
    public function create(array $data): int {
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
     * Create courier bill with all details
     * @param array $data (tracking_number, customer_id, agent_id, courier_type, courier_company, origin, destination, delivery_date, status)
     * @return int Inserted ID
     */
    public function createBill(array $data): int {
        $sql = 'INSERT INTO courier (tracking_number, customer_id, agent_id, courier_type, courier_company, origin, destination, delivery_date, status, created_at, updated_at) 
                VALUES (:tracking_number, :customer_id, :agent_id, :courier_type, :courier_company, :origin, :destination, :delivery_date, :status, NOW(), NOW())';
        $this->executeQuery($sql, [
            'tracking_number' => $data['tracking_number'],
            'customer_id' => $data['customer_id'],
            'agent_id' => $data['agent_id'] ?? null,
            'courier_type' => $data['courier_type'],
            'courier_company' => $data['courier_company'],
            'origin' => $data['origin'],
            'destination' => $data['destination'],
            'delivery_date' => $data['delivery_date'],
            'status' => $data['status'] ?? 'Pending'
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Update courier by ID
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update(int $id, array $data): bool {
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
     * Update courier bill by courier_id
     * @param int $courier_id
     * @param array $data
     * @return bool
     */
    public function updateBill(int $courier_id, array $data): bool {
        $fields = [];
        $params = ['courier_id' => $courier_id];
        $allowedFields = ['tracking_number', 'customer_id', 'agent_id', 'courier_type', 'courier_company', 'origin', 'destination', 'delivery_date', 'status'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $sql = 'UPDATE courier SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE courier_id = :courier_id';
        $this->executeQuery($sql, $params);
        return true;
    }

    /**
     * Delete courier by ID
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool {
        $sql = 'DELETE FROM couriers WHERE id = :id';
        $this->executeQuery($sql, ['id' => $id]);
        return true;
    }

    /**
     * Delete bill by courier_id
     * @param int $courier_id
     * @return bool
     */
    public function deleteBill(int $courier_id): bool {
        $sql = 'DELETE FROM courier WHERE courier_id = :courier_id';
        $this->executeQuery($sql, ['courier_id' => $courier_id]);
        return true;
    }

    /**
     * Get bill by courier_id
     * @param int $courier_id
     * @return array|null
     */
    public function getBill(int $courier_id): ?array {
        $sql = 'SELECT * FROM courier WHERE courier_id = :courier_id LIMIT 1';
        $stmt = $this->executeQuery($sql, ['courier_id' => $courier_id]);
        $courier = $stmt->fetch();
        return $courier ?: null;
    }

    /**
     * List all bills
     * @return array
     */
    public function listBills(): array {
        $sql = 'SELECT * FROM courier ORDER BY created_at DESC';
        $stmt = $this->executeQuery($sql, []);
        return $stmt->fetchAll();
    }

    /**
     * List bills by agent ID
     * @param int $agent_id
     * @return array
     */
    public function listBillsByAgent(int $agent_id): array {
        $sql = 'SELECT * FROM courier WHERE agent_id = :agent_id ORDER BY created_at DESC';
        $stmt = $this->executeQuery($sql, ['agent_id' => $agent_id]);
        return $stmt->fetchAll();
    }

    /**
     * List bills by customer ID
     * @param int $customer_id
     * @return array
     */
    public function listBillsByCustomer(int $customer_id): array {
        $sql = 'SELECT * FROM courier WHERE customer_id = :customer_id ORDER BY created_at DESC';
        $stmt = $this->executeQuery($sql, ['customer_id' => $customer_id]);
        return $stmt->fetchAll();
    }
