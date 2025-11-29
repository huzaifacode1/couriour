<?php
/**
 * Agent Courier Status Update & Management
 * Agents can view assigned couriers and update their status with remarks
 */

include 'config/config.php';
include 'includes/auth_functions.php';

// Require agent login
if (!auth_is_agent()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Permission denied']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_GET;
$action = $_GET['action'] ?? null;

switch ($action) {
    // Get all couriers assigned to this agent
    case 'get_assigned_couriers':
        getAssignedCouriers($conn);
        break;
    
    // Update status of a courier
    case 'update_status':
        updateCourierStatusAndNotify($conn, $input);
        break;
    
    // Get detailed courier info
    case 'get_courier_details':
        getCourierDetails($conn);
        break;
    
    // Get agent's performance
    case 'get_my_performance':
        getMyPerformance($conn);
        break;
    
    default:
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
}

/**
 * Get all active couriers assigned to agent
 */
function getAssignedCouriers($conn) {
    try {
        $user = auth_user();
        $agent_id = $user['agent_id'] ?? $user['id'] ?? null;
        
        if (!$agent_id) {
            echo json_encode(['success' => false, 'error' => 'Agent ID not found']);
            return;
        }
        
        $sql = "SELECT 
                    c.courier_id,
                    c.tracking_number,
                    c.customer_id,
                    c.courier_type,
                    c.courier_company,
                    c.origin,
                    c.destination,
                    c.delivery_date,
                    c.status,
                    c.created_at,
                    ca.assignment_id,
                    ca.assigned_at,
                    ca.handover_status,
                    cust.full_name as customer_name,
                    cust.phone as customer_phone,
                    cust.email as customer_email,
                    cust.address as customer_address
                FROM courier c
                JOIN courier_assignment ca ON c.courier_id = ca.courier_id
                LEFT JOIN customer cust ON c.customer_id = cust.customer_id
                WHERE ca.agent_id = :agent_id
                AND ca.handover_status != 'Completed'
                ORDER BY ca.assigned_at DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute(['agent_id' => $agent_id]);
        $couriers = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'data' => $couriers, 'count' => count($couriers)]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Update courier status and send notification
 */
function updateCourierStatusAndNotify($conn, $input) {
    try {
        $courier_id = $input['courier_id'] ?? null;
        $status = $input['status'] ?? null;
        $remarks = $input['remarks'] ?? '';
        $user = auth_user();
        $agent_id = $user['agent_id'] ?? $user['id'] ?? null;
        
        if (!$courier_id || !$status) {
            echo json_encode(['success' => false, 'error' => 'Courier ID and status required']);
            return;
        }
        
        // Verify this agent is assigned to this courier
        $sql = "SELECT ca.assignment_id, c.customer_id, cust.phone, cust.email 
                FROM courier_assignment ca
                JOIN courier c ON ca.courier_id = c.courier_id
                LEFT JOIN customer cust ON c.customer_id = cust.customer_id
                WHERE ca.courier_id = :courier_id 
                AND ca.agent_id = :agent_id 
                AND ca.handover_status != 'Completed'";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['courier_id' => $courier_id, 'agent_id' => $agent_id]);
        $assignment = $stmt->fetch();
        
        if (!$assignment) {
            echo json_encode(['success' => false, 'error' => 'Courier not assigned to you or already completed']);
            return;
        }
        
        $conn->beginTransaction();
        try {
            // Update courier status
            $sql = "UPDATE courier SET status = :status, updated_at = NOW() WHERE courier_id = :courier_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['status' => $status, 'courier_id' => $courier_id]);
            
            // Determine handover status based on courier status
            $handover_status = match($status) {
                'Pending' => 'Assigned',
                'In Progress', 'In Transit', 'Out for Delivery' => 'In Progress',
                'Delivered' => 'Completed',
                'Cancelled' => 'Completed',
                default => 'In Progress'
            };
            
            $sql = "UPDATE courier_assignment 
                    SET handover_status = :handover_status, handover_notes = :notes, 
                        completed_at = " . ($handover_status === 'Completed' ? 'NOW()' : 'NULL') . "
                    WHERE assignment_id = :assignment_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'handover_status' => $handover_status,
                'notes' => $remarks,
                'assignment_id' => $assignment['assignment_id']
            ]);
            
            // Send SMS notification to customer
            if ($assignment['phone'] && $status !== 'Pending') {
                sendCustomerNotification($conn, $courier_id, $status, $remarks, $assignment['phone']);
            }
            
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Status updated and customer notified',
                'status' => $status
            ]);
        } catch (Exception $e) {
            $conn->rollBack();
            throw $e;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get detailed courier information
 */
function getCourierDetails($conn) {
    try {
        $courier_id = $_GET['id'] ?? null;
        
        if (!$courier_id) {
            echo json_encode(['success' => false, 'error' => 'Courier ID required']);
            return;
        }
        
        $sql = "SELECT 
                    c.*,
                    ca.assignment_id,
                    ca.assigned_at,
                    ca.handover_status,
                    ca.handover_notes,
                    cust.full_name as customer_name,
                    cust.phone as customer_phone,
                    cust.email as customer_email,
                    cust.address as customer_address,
                    a.full_name as agent_name,
                    a.phone as agent_phone
                FROM courier c
                LEFT JOIN courier_assignment ca ON c.courier_id = ca.courier_id
                LEFT JOIN customer cust ON c.customer_id = cust.customer_id
                LEFT JOIN agent a ON ca.agent_id = a.agent_id
                WHERE c.courier_id = :id";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute(['id' => $courier_id]);
        $courier = $stmt->fetch();
        
        if ($courier) {
            echo json_encode(['success' => true, 'data' => $courier]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Courier not found']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get agent's performance metrics
 */
function getMyPerformance($conn) {
    try {
        $user = auth_user();
        $agent_id = $user['agent_id'] ?? $user['id'] ?? null;
        
        if (!$agent_id) {
            echo json_encode(['success' => false, 'error' => 'Agent ID not found']);
            return;
        }
        
        $sql = "SELECT 
                    COUNT(DISTINCT ca.courier_id) as total_assigned,
                    SUM(CASE WHEN c.status = 'Delivered' THEN 1 ELSE 0 END) as delivered,
                    SUM(CASE WHEN c.status IN ('In Progress', 'In Transit', 'Out for Delivery') THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN c.status = 'Pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN c.status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
                    ROUND(100.0 * SUM(CASE WHEN c.status = 'Delivered' THEN 1 ELSE 0 END) / NULLIF(COUNT(DISTINCT ca.courier_id), 0), 2) as delivery_rate,
                    AVG(TIMESTAMPDIFF(HOUR, ca.assigned_at, ca.completed_at)) as avg_completion_hours
                FROM courier_assignment ca
                LEFT JOIN courier c ON ca.courier_id = c.courier_id
                WHERE ca.agent_id = :agent_id";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute(['agent_id' => $agent_id]);
        $performance = $stmt->fetch();
        
        echo json_encode(['success' => true, 'data' => $performance]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Send SMS notification to customer
 */
function sendCustomerNotification($conn, $courier_id, $status, $remarks, $phone) {
    try {
        // Get courier tracking number
        $sql = "SELECT tracking_number FROM courier WHERE courier_id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['id' => $courier_id]);
        $courier = $stmt->fetch();
        
        if (!$courier) return;
        
        // Build notification message
        $statusMessages = [
            'Pending' => 'Your shipment has been assigned to an agent.',
            'In Progress' => 'Your shipment is being processed and will be out for delivery soon.',
            'In Transit' => 'Your shipment is in transit.',
            'Out for Delivery' => 'Your shipment is out for delivery today.',
            'Delivered' => 'Your shipment has been delivered successfully. Thank you!',
            'Cancelled' => 'Your shipment has been cancelled. Please contact support.'
        ];
        
        $message = ($statusMessages[$status] ?? 'Shipment status updated') . 
                   ' | Tracking: ' . $courier['tracking_number'];
        
        if ($remarks) {
            $message .= ' | Notes: ' . substr($remarks, 0, 50);
        }
        
        // Log SMS (integration point for actual SMS service)
        $sql = "INSERT INTO sms_log (sender_type, sender_id, recipient_phone, message, sent_at) 
                VALUES (:sender_type, :sender_id, :phone, :message, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'sender_type' => 'Agent',
            'sender_id' => auth_user()['agent_id'] ?? auth_user()['id'],
            'phone' => $phone,
            'message' => $message
        ]);
    } catch (Exception $e) {
        error_log('SMS notification failed: ' . $e->getMessage());
    }
}
?>
