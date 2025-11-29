<?php
declare(strict_types=1);

namespace Models;

use Core\Model;

class ShipmentStatus extends Model {
    public int $id;
    public string $status_name;
    public string $description;

    public function __construct() {
        parent::__construct();
    }

    /**
     * Get all shipment statuses
     * @return array
     */
    public function getAllStatuses(): array {
        $sql = 'SELECT id, status_name, description FROM shipment_statuses ORDER BY id ASC';
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get shipment status by ID
     * @param int $id
     * @return array|null
     */
    public function getStatusById(int $id): ?array {
        $sql = 'SELECT id, status_name, description FROM shipment_statuses WHERE id = :id LIMIT 1';
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $status = $stmt->fetch();
        return $status ?: null;
    }
}
