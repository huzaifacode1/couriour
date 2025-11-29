<?php
/**
 * Courier Assignment & Handover System
 * Manages courier assignment to agents with logging and notifications
 */

include 'config/config.php';
include 'includes/auth_functions.php';
// Expect JSON responses
header('Content-Type: application/json; charset=utf-8');

include_once __DIR__ . '/config/config.php';

// Read action early so we can allow agent endpoints
$action = $_GET['action'] ?? null;

// Read input (JSON body preferred)
$input = json_decode(file_get_contents('php://input'), true) ?? $_GET;

// Create DB connection
try {
    // Provide sensible defaults for local development when env vars are not set
    if (getenv('DB_HOST') === false || getenv('DB_HOST') === '') putenv('DB_HOST=localhost');
    if (getenv('DB_NAME') === false || getenv('DB_NAME') === '') putenv('DB_NAME=courier_db');
    if (getenv('DB_USER') === false || getenv('DB_USER') === '') putenv('DB_USER=root');
    if (getenv('DB_PASS') === false) putenv('DB_PASS=');
    $conn = \Config\Database::getConnection();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB connection failed: ' . $e->getMessage()]);
    exit;
}

// Verify admin access for most operations
if (!auth_is_admin() && $action !== 'get_agent_couriers' && $action !== 'update_courier_status') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Permission denied']);
    exit;
}

// Ensure handover table exists
ensureHandoverTable($conn);

switch ($action) {
    // Admin: Get unassigned/pending couriers
    case 'get_unassigned_couriers':
        getUnassignedCouriers($conn);
        break;
    
    // Admin: Assign couriers to agent (single or bulk)
    case 'assign_courier_to_agent':
        assignCouriersToAgent($conn, $input);
        break;
    
    // Admin: Get all assignments (with filter options)
    case 'get_assignments':
        getAssignments($conn);
        break;
    
    // Admin: Get agent performance metrics
    case 'get_agent_performance':
        getAgentPerformance($conn);
        break;
    
    // Agent: Get couriers assigned to them
    case 'get_agent_couriers':
        if (!auth_is_agent()) {
            echo json_encode(['success' => false, 'error' => 'Permission denied']);
            exit;
        }
        getAgentCouriersAssigned($conn);
        break;
    
    // Agent: Update courier status with remarks
    case 'update_courier_status':
        if (!auth_is_agent()) {
            echo json_encode(['success' => false, 'error' => 'Permission denied']);
            exit;
        }
        updateCourierStatus($conn, $input);
        break;
    
    // Agent: Get assignment details
    case 'get_assignment_details':
        getAssignmentDetails($conn);
        break;
    
    // Admin: Delivery timeline for reports
    case 'get_delivery_timeline':
        getDeliveryTimeline($conn);
        break;
    
    default:
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
}

/**
 * Ensure courier_assignment table exists
 */
function ensureHandoverTable($conn) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS courier_assignment (
            assignment_id INT AUTO_INCREMENT PRIMARY KEY,
            courier_id INT NOT NULL,
            agent_id INT NOT NULL,
            assigned_by_admin_id INT,
            assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            handover_status ENUM('Assigned', 'Acknowledged', 'In Progress', 'Completed') DEFAULT 'Assigned',
            handover_notes TEXT,
            completed_at TIMESTAMP NULL,
            INDEX idx_courier (courier_id),
            INDEX idx_agent (agent_id),
            INDEX idx_status (handover_status),
            FOREIGN KEY (courier_id) REFERENCES courier(courier_id) ON DELETE CASCADE,
            FOREIGN KEY (agent_id) REFERENCES agent(agent_id) ON DELETE CASCADE
        )";
        $conn->exec($sql);
    } catch (Exception $e) {
        // Table might already exist, silently fail
    }
}

/**
 * Get unassigned or pending couriers (admin view)
 */
function getUnassignedCouriers($conn) {
    try {
        // If status provided, filter by it; otherwise return all unassigned couriers regardless of status
        $status = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : null;
        $sql = "SELECT c.courier_id, c.tracking_number, c.customer_id, c.courier_type, 
               c.courier_company, c.origin, c.destination, c.status, c.created_at,
               cust.full_name as customer_name, cust.phone as customer_phone
        FROM courier c
        LEFT JOIN customer cust ON c.customer_id = cust.customer_id
        WHERE (c.agent_id IS NULL OR c.agent_id = 0)";

        $params = [];
        if ($status !== null) {
            $sql .= " AND c.status = :status";
            $params['status'] = $status;
        }

        $sql .= "\n        ORDER BY c.created_at DESC\n        LIMIT 500";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $couriers = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $couriers]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Assign one or multiple couriers to an agent
 */
function assignCouriersToAgent($conn, $input) {
    try {
        $agent_id = $input['agent_id'] ?? null;
        $courier_ids = $input['courier_ids'] ?? [];
        $notes = $input['notes'] ?? '';
        $user = auth_user();
        $admin_id = $user['agent_id'] ?? $user['user_id'] ?? null; // Get admin ID
        
        if (!$agent_id || empty($courier_ids)) {
            echo json_encode(['success' => false, 'error' => 'Agent ID and courier IDs required']);
            return;
        }
        
        $conn->beginTransaction();
        
        // Assign each courier
        foreach ($courier_ids as $courier_id) {
            // Update courier with agent assignment
            $sql = "UPDATE courier SET agent_id = :agent_id, updated_at = NOW() WHERE courier_id = :courier_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['agent_id' => $agent_id, 'courier_id' => $courier_id]);
            
            // Create assignment record (handover log)
            $sql = "INSERT INTO courier_assignment (courier_id, agent_id, assigned_by_admin_id, handover_notes) 
                    VALUES (:courier_id, :agent_id, :admin_id, :notes)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'courier_id' => $courier_id,
                'agent_id' => $agent_id,
                'admin_id' => $admin_id,
                'notes' => $notes
            ]);
        }
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => count($courier_ids) . ' courier(s) assigned successfully',
            'count' => count($courier_ids)
        ]);
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get all assignments (admin view)
 */
function getAssignments($conn) {
    try {
        $status = $_GET['status'] ?? null;
        $agent_id = $_GET['agent_id'] ?? null;
        
        $sql = "SELECT 
                    ca.assignment_id,
                    ca.courier_id,
                    ca.agent_id,
                    ca.assigned_at,
                    ca.handover_status,
                    ca.completed_at,
                    c.tracking_number,
                    c.status as courier_status,
                    c.origin,
                    c.destination,
                    a.full_name as agent_name,
                    a.branch,
                    cust.full_name as customer_name
                FROM courier_assignment ca
                JOIN courier c ON ca.courier_id = c.courier_id
                JOIN agent a ON ca.agent_id = a.agent_id
                LEFT JOIN customer cust ON c.customer_id = cust.customer_id
                WHERE 1=1";
        
        $params = [];
        if ($status) {
            $sql .= " AND ca.handover_status = :status";
            $params['status'] = $status;
        }
        if ($agent_id) {
            $sql .= " AND ca.agent_id = :agent_id";
            $params['agent_id'] = $agent_id;
        }
        
        $sql .= " ORDER BY ca.assigned_at DESC LIMIT 500";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $assignments = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'data' => $assignments]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get couriers assigned to the current agent
 */
function getAgentCouriersAssigned($conn) {
    try {
        $user = auth_user();
        $agent_id = $user['agent_id'] ?? null;
        
        if (!$agent_id) {
            echo json_encode(['success' => false, 'error' => 'Agent ID not found']);
            return;
        }
        
        $sql = "SELECT 
                    ca.assignment_id,
                    ca.courier_id,
                    ca.assigned_at,
                    ca.handover_status,
                    c.tracking_number,
                    c.customer_id,
                    c.courier_type,
                    c.courier_company,
                    c.origin,
                    c.destination,
                    c.delivery_date,
                    c.status,
                    c.created_at,
                    cust.full_name as customer_name,
                    cust.phone as customer_phone,
                    cust.email as customer_email
                FROM courier_assignment ca
                JOIN courier c ON ca.courier_id = c.courier_id
                LEFT JOIN customer cust ON c.customer_id = cust.customer_id
                WHERE ca.agent_id = :agent_id
                AND ca.handover_status != 'Completed'
                ORDER BY ca.assigned_at DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute(['agent_id' => $agent_id]);
        $couriers = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'data' => $couriers]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Update courier status with remarks (agent operation)
 */
function updateCourierStatus($conn, $input) {
    try {
        $courier_id = $input['courier_id'] ?? null;
        $status = $input['status'] ?? null;
        $remarks = $input['remarks'] ?? '';
        $user = auth_user();
        $agent_id = $user['agent_id'] ?? null;
        
        if (!$courier_id || !$status) {
            echo json_encode(['success' => false, 'error' => 'Courier ID and status required']);
            return;
        }
        
        // Verify this agent is assigned to this courier
        $sql = "SELECT ca.assignment_id FROM courier_assignment ca 
                WHERE ca.courier_id = :courier_id AND ca.agent_id = :agent_id 
                AND ca.handover_status != 'Completed'";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['courier_id' => $courier_id, 'agent_id' => $agent_id]);
        $assignment = $stmt->fetch();
        
        if (!$assignment) {
            echo json_encode(['success' => false, 'error' => 'Courier not assigned to you']);
            return;
        }
        
        $conn->beginTransaction();
        
        try {
            // Update courier status
            $sql = "UPDATE courier SET status = :status, updated_at = NOW() WHERE courier_id = :courier_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['status' => $status, 'courier_id' => $courier_id]);
            
            // Update assignment status
            $handover_status = 'In Progress';
            if ($status === 'Delivered') {
                $handover_status = 'Completed';
            }
            
            $sql = "UPDATE courier_assignment 
                    SET handover_status = :handover_status, handover_notes = :notes, 
                        completed_at = " . ($status === 'Delivered' ? 'NOW()' : 'NULL') . "
                    WHERE assignment_id = :assignment_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'handover_status' => $handover_status,
                'notes' => $remarks,
                'assignment_id' => $assignment['assignment_id']
            ]);
            
            // Create notification record
            createNotification($conn, $courier_id, $status, $remarks);
            
            $conn->commit();
            
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        } catch (Exception $e) {
            $conn->rollBack();
            throw $e;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get assignment details
 */
function getAssignmentDetails($conn) {
    try {
        $assignment_id = $_GET['id'] ?? null;
        
        if (!$assignment_id) {
            echo json_encode(['success' => false, 'error' => 'Assignment ID required']);
            return;
        }
        
        $sql = "SELECT 
                    ca.*,
                    c.tracking_number,
                    c.courier_type,
                    c.courier_company,
                    c.origin,
                    c.destination,
                    c.delivery_date,
                    c.status as courier_status,
                    a.full_name as agent_name,
                    a.email as agent_email,
                    a.phone as agent_phone,
                    cust.full_name as customer_name,
                    cust.phone as customer_phone,
                    cust.email as customer_email
                FROM courier_assignment ca
                JOIN courier c ON ca.courier_id = c.courier_id
                JOIN agent a ON ca.agent_id = a.agent_id
                LEFT JOIN customer cust ON c.customer_id = cust.customer_id
                WHERE ca.assignment_id = :id";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute(['id' => $assignment_id]);
        $assignment = $stmt->fetch();
        
        if ($assignment) {
            echo json_encode(['success' => true, 'data' => $assignment]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Assignment not found']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get agent performance metrics
 */
function getAgentPerformance($conn) {
    try {
        $sql = "SELECT 
                    a.agent_id,
                    a.full_name,
                    a.branch,
                    COUNT(DISTINCT ca.courier_id) as total_assigned,
                    SUM(CASE WHEN c.status = 'Delivered' THEN 1 ELSE 0 END) as delivered,
                    SUM(CASE WHEN c.status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN c.status = 'Pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN c.status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
                    ROUND(100.0 * SUM(CASE WHEN c.status = 'Delivered' THEN 1 ELSE 0 END) / NULLIF(COUNT(DISTINCT ca.courier_id), 0), 2) as delivery_rate,
                    AVG(TIMESTAMPDIFF(HOUR, ca.assigned_at, ca.completed_at)) as avg_completion_hours
                FROM agent a
                LEFT JOIN courier_assignment ca ON a.agent_id = ca.agent_id
                LEFT JOIN courier c ON ca.courier_id = c.courier_id
                GROUP BY a.agent_id, a.full_name, a.branch
                ORDER BY delivered DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $performance = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'data' => $performance]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Create notification for customer (SMS/Email integration point)
 */
function getDeliveryTimeline($conn) {
    try {
        $days = 30;
        $sql = "SELECT DATE(ca.assigned_at) as date,
                       COUNT(DISTINCT ca.courier_id) as assigned_count,
                       SUM(CASE WHEN c.status = 'Delivered' THEN 1 ELSE 0 END) as delivered_count
                FROM courier_assignment ca
                LEFT JOIN courier c ON ca.courier_id = c.courier_id
                WHERE ca.assigned_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                GROUP BY DATE(ca.assigned_at)
                ORDER BY DATE(ca.assigned_at) ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['days' => $days]);
        $rows = $stmt->fetchAll();
        
        // Fill missing dates with zeros
        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $data[$d] = ['date' => $d, 'assigned_count' => 0, 'delivered_count' => 0];
        }
        foreach ($rows as $r) {
            $d = $r['date'];
            if (isset($data[$d])) {
                $data[$d]['assigned_count'] = (int)$r['assigned_count'];
                $data[$d]['delivered_count'] = (int)$r['delivered_count'];
            }
        }

        echo json_encode(['success' => true, 'data' => array_values($data)]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Create notification for customer (SMS/Email integration point)
 */
function createNotification($conn, $courier_id, $status, $remarks) {
    try {
        // Get courier and customer details
        $sql = "SELECT c.*, cust.phone, cust.email 
                FROM courier c
                LEFT JOIN customer cust ON c.customer_id = cust.customer_id
                WHERE c.courier_id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['id' => $courier_id]);
        $courier = $stmt->fetch();
        
        if (!$courier) return;
        
        // Create message
        $statusMessages = [
            'In Progress' => 'Your courier is now in transit',
            'Out for Delivery' => 'Your courier is out for delivery today',
            'Delivered' => 'Your courier has been delivered successfully',
            'Cancelled' => 'Your courier shipment has been cancelled'
        ];
        
        $message = ($statusMessages[$status] ?? 'Courier status updated') . '. Tracking: ' . $courier['tracking_number'];
        if ($remarks) {
            $message .= '. Notes: ' . $remarks;
        }
        
        // Log notification (integration point for SMS/Email). Use NULL sender_id
        // for system messages to avoid FK constraints on the sms_log table.
        $sql = "INSERT INTO sms_log (sender_type, sender_id, recipient_phone, message, sent_at) 
            VALUES (:sender_type, :sender_id, :phone, :message, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'sender_type' => 'System',
            'sender_id' => null,
            'phone' => $courier['phone'] ?? '',
            'message' => $message
        ]);
    } catch (Exception $e) {
        // Silently fail - notification should not block courier update
        error_log('Notification creation failed: ' . $e->getMessage());
    }
}
?>
