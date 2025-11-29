<?php
declare(strict_types=1);

namespace Models;

use Core\Model;

class Customer extends Model {
    public int $id;
    public string $username;
    public string $password_hash;
    public string $email;
    public string $phone;

    public function __construct() {
        parent::__construct();
    }

    /**
     * Register new customer
     * @param array $data
     * @return int New customer ID
     */
    public function register(array $data): int {
        $sql = 'INSERT INTO customers (username, password_hash, email, phone, created_at) VALUES (:username, :password_hash, :email, :phone, NOW())';
        $this->executeQuery($sql, [
            'username' => $data['username'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'email' => $data['email'],
            'phone' => $data['phone']
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Login customer with username and password
     * @param string $username
     * @param string $password
     * @return array|null Customer data or null on failure
     */
    public function login(string $username, string $password): ?array {
        $sql = 'SELECT id, username, password_hash, email, phone FROM customers WHERE username = :username LIMIT 1';
        $stmt = $this->executeQuery($sql, ['username' => $username]);
        $customer = $stmt->fetch();
        if ($customer && password_verify($password, $customer['password_hash'])) {
            unset($customer['password_hash']);
            return $customer;
        }
        return null;
    }

    /**
     * Track shipment by tracking number (courier id assumed)
     * @param string $tracking_number
     * @return bool True if shipment exists
     */
    public function trackShipment(string $tracking_number): bool {
        $sql = 'SELECT COUNT(*) FROM couriers WHERE id = :tracking_number';
        $stmt = $this->executeQuery($sql, ['tracking_number' => $tracking_number]);
        $count = (int)$stmt->fetchColumn();
        return $count > 0;
    }

    /**
     * Get shipment details by tracking number
     * @param string $tracking_number
     * @return array|null
     */
    public function getShipmentDetails(string $tracking_number): ?array {
        $sql = 'SELECT c.*, s.status_name FROM couriers c LEFT JOIN shipment_statuses s ON c.status_id = s.id WHERE c.id = :tracking_number LIMIT 1';
        $stmt = $this->executeQuery($sql, ['tracking_number' => $tracking_number]);
        $shipment = $stmt->fetch();
        return $shipment ?: null;
    }
}
