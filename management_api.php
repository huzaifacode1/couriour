<?php
/**
 * API for Agent and Courier Management
 * Handles CREATE, READ, UPDATE, DELETE operations
 */

header('Content-Type: application/json');

// Load environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

// Include the database connection class
require_once(__DIR__ . '/config/config.php');
// Include auth helpers (session + role helpers)
require_once(__DIR__ . '/includes/auth_functions.php');

try {
    $conn = \Config\Database::getConnection();
    
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Parse POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Route requests
    switch ($action) {
        // AGENT OPERATIONS
        case 'get_agents':
            getAgents($conn);
            break;
        case 'get_agent':
            getAgent($conn);
            break;
        case 'add_agent':
            // only admin can add agents
            if (!auth_is_admin()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied: admin only']);
                break;
            }
            addAgent($conn, $input);
            break;
        case 'update_agent':
            updateAgent($conn, $input);
            break;
        case 'delete_agent':
            // only admin can delete agents
            if (!auth_is_admin()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied: admin only']);
                break;
            }
            deleteAgent($conn, $input);
            break;
        
        // COURIER OPERATIONS (role-based access)
        case 'get_customer_couriers':
            // Only customers can fetch their own couriers
            if (!auth_is_logged_in() || (auth_user()['role'] ?? '') !== 'customer') {
                echo json_encode(['success' => false, 'error' => 'Permission denied']);
                break;
            }
            getCustomerCouriers($conn, auth_user()['id']);
            break;

        // Get SMS messages sent to the logged-in customer
        case 'get_user_sms':
            if (!auth_is_logged_in() || (auth_user()['role'] ?? '') !== 'customer') {
                echo json_encode(['success' => false, 'error' => 'Permission denied']);
                break;
            }
            getUserSMS($conn, auth_user()['phone']);
            break;
        
        case 'get_agent_couriers':
            // Only agents can fetch their assigned couriers
            if (!auth_is_logged_in() || (auth_user()['role'] ?? '') !== 'agent') {
                echo json_encode(['success' => false, 'error' => 'Permission denied']);
                break;
            }
            getAgentCouriers($conn, auth_user()['id']);
            break;
        
        case 'get_couriers':
            getCouriers($conn);
            break;
        case 'get_agent_dashboard_metrics':
            getAgentDashboardMetrics($conn);
            break;
        case 'get_shipment_trends':
            getShipmentTrends($conn);
            break;
        case 'get_top_agents':
            getTopAgents($conn);
            break;
        case 'get_courier':
            getCourier($conn);
            break;
        case 'add_courier':
            addCourier($conn, $input);
            break;
        case 'update_courier':
            updateCourier($conn, $input);
            break;
        case 'delete_courier':
            deleteCourier($conn, $input);
            break;
        
        // CUSTOMER OPERATIONS
        case 'get_customers':
            getCustomers($conn);
            break;
        case 'get_customer':
            getCustomer($conn);
            break;
        case 'search_customers':
            searchCustomers($conn);
            break;
        case 'add_customer':
            addCustomer($conn, $input);
            break;
        case 'update_customer':
            updateCustomer($conn, $input);
            break;
        case 'delete_customer':
            deleteCustomer($conn, $input);
            break;
        
        // SMS AND REPORTS
        case 'send_sms':
            sendSMS($conn, $input);
            break;
        
        case 'get_sms_logs':
            getSMSLogs($conn);
            break;
        
        case 'track_shipment':
            trackShipment($conn);
            break;
        
        // SMS MANAGEMENT ENDPOINTS
        case 'get_sms_logs_advanced':
            // Admin: all SMS, Agent: own SMS only
            if (!auth_is_logged_in()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied']);
                break;
            }
            getSMSLogsAdvanced($conn, $input);
            break;
        
        case 'get_sms_details':
            if (!auth_is_logged_in()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied']);
                break;
            }
            getSMSDetails($conn, $input);
            break;
        
        case 'resend_sms':
            if (!auth_is_admin()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied: admin only']);
                break;
            }
            resendSMS($conn, $input);
            break;
        
        case 'update_sms_status':
            if (!auth_is_admin()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied: admin only']);
                break;
            }
            updateSMSStatus($conn, $input);
            break;
        
        case 'get_sms_analytics':
            if (!auth_is_logged_in()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied']);
                break;
            }
            getSMSAnalytics($conn, $input);
            break;
        
        case 'export_sms_report':
            if (!auth_is_admin() && !auth_is_agent()) {
                echo json_encode(['success' => false, 'error' => 'Permission denied']);
                break;
            }
            exportSMSReport($conn, $input);
            break;
        
        case 'download_report':
            downloadReport($conn);
            break;
        
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
    
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// ===== AGENT FUNCTIONS =====

// Ensure audit table exists
function ensureAuditTable($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS audit_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            actor_id INT NULL,
            actor_role VARCHAR(50) NULL,
            action VARCHAR(100) NOT NULL,
            target_type VARCHAR(50) NULL,
            target_id VARCHAR(50) NULL,
            details TEXT NULL,
            ip VARCHAR(50) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (\Exception $e) {
        // ignore
    }
}

function logAudit($conn, $actor_id, $actor_role, $action, $target_type = null, $target_id = null, $details = null) {
    try {
        ensureAuditTable($conn);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        $sql = "INSERT INTO audit_log (actor_id, actor_role, action, target_type, target_id, details, ip, created_at)
                VALUES (:actor_id, :actor_role, :action, :target_type, :target_id, :details, :ip, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'actor_id' => $actor_id,
            'actor_role' => $actor_role,
            'action' => $action,
            'target_type' => $target_type,
            'target_id' => $target_id,
            'details' => $details,
            'ip' => $ip
        ]);
    } catch (\Exception $e) {
        // ignore logging failures
    }
}

function getAgents($conn) {
    try {
        // Branch-level access: admin sees all, agents see only their branch
        if (auth_is_admin()) {
            $sql = "SELECT * FROM agent ORDER BY agent_id DESC";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
        } else if (auth_is_agent()) {
            // find agent's branch from session or DB
            $user = auth_user();
            $branch = $user['branch'] ?? null;
            if (!$branch) {
                // try DB lookup
                $stmt = $conn->prepare('SELECT branch FROM agent WHERE agent_id = :id LIMIT 1');
                $stmt->execute(['id' => $user['id']]);
                $row = $stmt->fetch();
                $branch = $row['branch'] ?? null;
            }
            $sql = "SELECT * FROM agent WHERE branch = :branch ORDER BY agent_id DESC";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['branch' => $branch]);
        } else {
            // other roles (customers) have no access
            echo json_encode(['success' => false, 'error' => 'Permission denied']);
            return;
        }
        $agents = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $agents]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function getAgent($conn) {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Agent ID required']);
        return;
    }
    
    try {
        $sql = "SELECT * FROM agent WHERE agent_id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['id' => $id]);
        $agent = $stmt->fetch();
        
        if ($agent) {
            echo json_encode(['success' => true, 'data' => $agent]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Agent not found']);
        }
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function addAgent($conn, $input) {
    $required = ['username', 'password', 'full_name', 'branch', 'email', 'phone'];
    
    foreach ($required as $field) {
        if (empty($input[$field])) {
            echo json_encode(['success' => false, 'error' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        // Ensure agent table has zone columns (zones_from, zones_to)
        try {
            $conn->exec("ALTER TABLE agent ADD COLUMN IF NOT EXISTS zones_from VARCHAR(255) NULL, ADD COLUMN IF NOT EXISTS zones_to VARCHAR(255) NULL");
        } catch (\Exception $e) {
            // not all MySQL versions support IF NOT EXISTS for ALTER ADD COLUMN; ignore
        }

        $password_hash = password_hash($input['password'], PASSWORD_BCRYPT);
        
        $sql = "INSERT INTO agent (username, password_hash, full_name, branch, email, phone, zones_from, zones_to, created_at, updated_at) 
                VALUES (:username, :password_hash, :full_name, :branch, :email, :phone, :zones_from, :zones_to, NOW(), NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'username' => $input['username'],
            'password_hash' => $password_hash,
            'full_name' => $input['full_name'],
            'branch' => $input['branch'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'zones_from' => $input['zones_from'] ?? '',
            'zones_to' => $input['zones_to'] ?? ''
        ]);
        
        $agent_id = $conn->lastInsertId();
        // Log action
        $actor = auth_user();
        logAudit($conn, $actor['id'] ?? null, $actor['role'] ?? null, 'add_agent', 'agent', $agent_id, json_encode(['username'=>$input['username'],'branch'=>$input['branch']]));
        
        echo json_encode(['success' => true, 'message' => 'Agent added successfully', 'agent_id' => $agent_id]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get SMS messages sent to a specific phone (for customers)
 * @param PDO $conn
 * @param string $phone
 */
function getUserSMS($conn, $phone) {
    try {
        // If phone not provided from session, try to look it up from the customer table
        if (empty($phone) && !empty(auth_user()['id'])) {
            try {
                $stmt = $conn->prepare('SELECT phone FROM customer WHERE customer_id = :id LIMIT 1');
                $stmt->execute(['id' => auth_user()['id']]);
                $row = $stmt->fetch();
                $phone = $row['phone'] ?? '';
            } catch (\Exception $e) {
                // ignore lookup error and continue with empty phone
                $phone = '';
            }
        }

        if (empty($phone)) {
            echo json_encode(['success' => true, 'data' => []]);
            return;
        }

        // First try exact match
        $sql = "SELECT sms_id, sender_type, sender_id, recipient_phone, message, sent_at FROM sms_log WHERE recipient_phone = :phone ORDER BY sent_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['phone' => $phone]);
        $logs = $stmt->fetchAll();

        // If no exact matches, try a relaxed match by normalizing phone numbers and matching on last 8 digits
        if (empty($logs)) {
            // Normalize input phone: remove non-digits
            $input_digits = preg_replace('/\D+/', '', $phone);
            $suffix = '';
            if (strlen($input_digits) >= 8) {
                $suffix = substr($input_digits, -8);
            } else {
                $suffix = $input_digits;
            }

            // Get recent logs and filter in PHP (safer than complex SQL for portability)
            $sql2 = "SELECT sms_id, sender_type, sender_id, recipient_phone, message, sent_at FROM sms_log ORDER BY sent_at DESC LIMIT 500";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->execute();
            $all = $stmt2->fetchAll();

            $filtered = [];
            foreach ($all as $row) {
                $digits = preg_replace('/\D+/', '', $row['recipient_phone'] ?? '');
                if ($digits === '') continue;
                if ($suffix !== '' && substr($digits, -strlen($suffix)) === $suffix) {
                    $filtered[] = $row;
                }
            }

            $logs = $filtered;
        }

        echo json_encode(['success' => true, 'data' => $logs]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function updateAgent($conn, $input) {
    if (empty($input['agent_id'])) {
        echo json_encode(['success' => false, 'error' => 'Agent ID required']);
        return;
    }
    
    try {
        // ensure zone columns exist
        try {
            $conn->exec("ALTER TABLE agent ADD COLUMN IF NOT EXISTS zones_from VARCHAR(255) NULL, ADD COLUMN IF NOT EXISTS zones_to VARCHAR(255) NULL");
        } catch (\Exception $e) { }

        $updates = [];
        $params = ['agent_id' => $input['agent_id']];
        
        if (isset($input['username'])) {
            $updates[] = "username = :username";
            $params['username'] = $input['username'];
        }
        
        if (isset($input['password']) && $input['password'] !== '') {
            $updates[] = "password_hash = :password_hash";
            $params['password_hash'] = password_hash($input['password'], PASSWORD_BCRYPT);
        }
        
        if (isset($input['full_name'])) {
            $updates[] = "full_name = :full_name";
            $params['full_name'] = $input['full_name'];
        }
        
        if (isset($input['branch'])) {
            $updates[] = "branch = :branch";
            $params['branch'] = $input['branch'];
        }
        
        if (isset($input['email'])) {
            $updates[] = "email = :email";
            $params['email'] = $input['email'];
        }
        
        if (isset($input['phone'])) {
            $updates[] = "phone = :phone";
            $params['phone'] = $input['phone'];
        }
        
        if (isset($input['zones_from'])) {
            $updates[] = "zones_from = :zones_from";
            $params['zones_from'] = $input['zones_from'];
        }
        if (isset($input['zones_to'])) {
            $updates[] = "zones_to = :zones_to";
            $params['zones_to'] = $input['zones_to'];
        }
        
        if (empty($updates)) {
            echo json_encode(['success' => false, 'error' => 'No fields to update']);
            return;
        }
        
        $updates[] = "updated_at = NOW()";
        $updateStr = implode(", ", $updates);
        
        $sql = "UPDATE agent SET $updateStr WHERE agent_id = :agent_id";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        // Log action
        $actor = auth_user();
        logAudit($conn, $actor['id'] ?? null, $actor['role'] ?? null, 'update_agent', 'agent', $input['agent_id'], json_encode($params));
        
        echo json_encode(['success' => true, 'message' => 'Agent updated successfully']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function deleteAgent($conn, $input) {
    if (empty($input['agent_id'])) {
        echo json_encode(['success' => false, 'error' => 'Agent ID required']);
        return;
    }
    
    try {
        $sql = "DELETE FROM agent WHERE agent_id = :agent_id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['agent_id' => $input['agent_id']]);
        
        // Log action
        $actor = auth_user();
        logAudit($conn, $actor['id'] ?? null, $actor['role'] ?? null, 'delete_agent', 'agent', $input['agent_id'], null);
        
        echo json_encode(['success' => true, 'message' => 'Agent deleted successfully']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// ===== COURIER FUNCTIONS =====

function getCouriers($conn) {
    try {
    $sql = "SELECT c.*, a.full_name as agent_name, cu.full_name as customer_name, cu.phone as customer_phone 
                FROM courier c 
                LEFT JOIN agent a ON c.agent_id = a.agent_id 
                LEFT JOIN customer cu ON c.customer_id = cu.customer_id 
                ORDER BY c.courier_id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $couriers = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $couriers]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// Get couriers for a specific customer (customer dashboard)
function getCustomerCouriers($conn, $customer_id) {
    try {
        $sql = "SELECT * FROM courier WHERE customer_id = :cid ORDER BY courier_id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['cid' => $customer_id]);
        $couriers = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $couriers]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// Get couriers assigned to a specific agent (agent dashboard)
function getAgentCouriers($conn, $agent_id) {
    try {
        $sql = "SELECT c.*, cu.full_name as customer_name 
                FROM courier c 
                LEFT JOIN customer cu ON c.customer_id = cu.customer_id 
                WHERE c.agent_id = :aid 
                ORDER BY c.courier_id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['aid' => $agent_id]);
        $couriers = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $couriers]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function getCourier($conn) {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Courier ID required']);
        return;
    }
    
    try {
        $sql = "SELECT * FROM courier WHERE courier_id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['id' => $id]);
        $courier = $stmt->fetch();
        
        if ($courier) {
            echo json_encode(['success' => true, 'data' => $courier]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Courier not found']);
        }
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function addCourier($conn, $input) {
    $required = ['tracking_number', 'customer_id', 'courier_type', 'courier_company', 'origin', 'destination', 'delivery_date'];
    
    foreach ($required as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            echo json_encode(['success' => false, 'error' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        $sql = "INSERT INTO courier (tracking_number, customer_id, agent_id, courier_type, courier_company, origin, destination, delivery_date, status, created_at, updated_at) 
                VALUES (:tracking_number, :customer_id, :agent_id, :courier_type, :courier_company, :origin, :destination, :delivery_date, :status, NOW(), NOW())";
        
        $stmt = $conn->prepare($sql);
        
        // Convert empty string agent_id to NULL to satisfy foreign key constraint
        $agent_id = $input['agent_id'] ?? null;
        if ($agent_id === '') {
            $agent_id = null;
        }
        
        $stmt->execute([
            'tracking_number' => $input['tracking_number'],
            'customer_id' => $input['customer_id'],
            'agent_id' => $agent_id,
            'courier_type' => $input['courier_type'],
            'courier_company' => $input['courier_company'],
            'origin' => $input['origin'],
            'destination' => $input['destination'],
            'delivery_date' => $input['delivery_date'],
            'status' => $input['status'] ?? 'Pending'
        ]);
        
        $courier_id = $conn->lastInsertId();
        echo json_encode(['success' => true, 'message' => 'Courier added successfully', 'courier_id' => $courier_id]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Return dashboard metrics for the logged-in agent (or for admin if agent_id passed)
 */
function getAgentDashboardMetrics($conn) {
    if (!auth_is_logged_in()) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }

    // if admin provided agent_id via GET, allow viewing other agents
    $agent_id = null;
    if (auth_is_admin() && isset($_GET['agent_id'])) {
        $agent_id = intval($_GET['agent_id']);
    } else {
        $agent_id = auth_user()['id'] ?? null;
    }

    try {
        // Basic counts
        $params = ['aid' => $agent_id];
        $sql = "SELECT COUNT(*) as total FROM courier WHERE agent_id = :aid";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $total = intval($stmt->fetchColumn());

        // status counts
        $sql = "SELECT status, COUNT(*) as cnt FROM courier WHERE agent_id = :aid GROUP BY status";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $status = [];
        foreach ($rows as $r) $status[$r['status']] = intval($r['cnt']);

        $in_progress = $status['In Progress'] ?? ($status['In Transit'] ?? 0);
        $delivered = $status['Delivered'] ?? 0;
        $pending = $status['Pending'] ?? 0;
        $returned = ($status['Cancelled'] ?? 0) + ($status['Returned'] ?? 0);

        // Today's activity
        $sql = "SELECT COUNT(*) FROM courier WHERE agent_id = :aid AND DATE(created_at) = CURDATE()";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $created_today = intval($stmt->fetchColumn());

        $sql = "SELECT COUNT(*) FROM courier WHERE agent_id = :aid AND status = 'Delivered' AND DATE(updated_at) = CURDATE()";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $delivered_today = intval($stmt->fetchColumn());

        // Revenue today - check if price/cost column exists
        $revenue_today = null;
        try {
            $check = $conn->prepare("SHOW COLUMNS FROM courier LIKE 'price'");
            $check->execute();
            $hasPrice = $check->fetch();
            if ($hasPrice) {
                $sql = "SELECT COALESCE(SUM(price),0) FROM courier WHERE agent_id = :aid AND DATE(created_at) = CURDATE()";
                $stmt = $conn->prepare($sql);
                $stmt->execute($params);
                $revenue_today = floatval($stmt->fetchColumn());
            }
        } catch (\Exception $e) {
            // ignore
            $revenue_today = null;
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'total_shipments' => $total,
                'in_progress' => $in_progress,
                'delivered' => $delivered,
                'pending_pickup' => $pending,
                'returned_failed' => $returned,
                'shipments_created_today' => $created_today,
                'deliveries_completed_today' => $delivered_today,
                'revenue_today' => $revenue_today
            ]
        ]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Return shipment trends (last N days)
 */
function getShipmentTrends($conn) {
    if (!auth_is_logged_in()) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }

    $days = intval($_GET['days'] ?? 14);
    $agent_filter = '';
    $params = [];
    if ((auth_user()['role'] ?? '') === 'agent') {
        $agent_filter = ' AND agent_id = :aid';
        $params['aid'] = auth_user()['id'];
    } elseif (isset($_GET['agent_id']) && auth_is_admin()) {
        $agent_filter = ' AND agent_id = :aid';
        $params['aid'] = intval($_GET['agent_id']);
    }

    try {
        $labels = [];
        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = $date;
            $sql = "SELECT COUNT(*) FROM courier WHERE DATE(created_at) = :d" . $agent_filter;
            $p = $params;
            $p['d'] = $date;
            $stmt = $conn->prepare($sql);
            $stmt->execute($p);
            $data[] = intval($stmt->fetchColumn());
        }

        echo json_encode(['success' => true, 'data' => ['labels' => $labels, 'data' => $data]]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Return top agents by shipments (last 30 days)
 */
function getTopAgents($conn) {
    if (!auth_is_logged_in()) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        return;
    }

    try {
        $sql = "SELECT a.agent_id, a.full_name, COUNT(c.courier_id) as cnt
                FROM agent a
                LEFT JOIN courier c ON a.agent_id = c.agent_id AND DATE(c.created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY a.agent_id, a.full_name
                ORDER BY cnt DESC
                LIMIT 8";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        echo json_encode(['success' => true, 'data' => $rows]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function updateCourier($conn, $input) {
    if (empty($input['courier_id'])) {
        echo json_encode(['success' => false, 'error' => 'Courier ID required']);
        return;
    }
    
    try {
        $updates = [];
        $params = ['courier_id' => $input['courier_id']];
        
        // Use isset() to allow intentional clearing (e.g. agent_id => '')
        if (isset($input['tracking_number'])) {
            $updates[] = "tracking_number = :tracking_number";
            $params['tracking_number'] = $input['tracking_number'];
        }

        if (isset($input['courier_type'])) {
            $updates[] = "courier_type = :courier_type";
            $params['courier_type'] = $input['courier_type'];
        }

        if (isset($input['courier_company'])) {
            $updates[] = "courier_company = :courier_company";
            $params['courier_company'] = $input['courier_company'];
        }

        if (isset($input['customer_id'])) {
            $updates[] = "customer_id = :customer_id";
            $params['customer_id'] = $input['customer_id'];
        }

        if (isset($input['agent_id'])) {
            // allow clearing agent by sending empty string -> convert to NULL
            $agentVal = $input['agent_id'];
            if ($agentVal === '') {
                $agentVal = null;
            }
            $updates[] = "agent_id = :agent_id";
            $params['agent_id'] = $agentVal;
        }

        if (isset($input['origin'])) {
            $updates[] = "origin = :origin";
            $params['origin'] = $input['origin'];
        }

        if (isset($input['destination'])) {
            $updates[] = "destination = :destination";
            $params['destination'] = $input['destination'];
        }

        if (isset($input['delivery_date'])) {
            $updates[] = "delivery_date = :delivery_date";
            $params['delivery_date'] = $input['delivery_date'];
        }

        if (isset($input['status'])) {
            $updates[] = "status = :status";
            $params['status'] = $input['status'];
        }
        
        if (empty($updates)) {
            echo json_encode(['success' => false, 'error' => 'No fields to update']);
            return;
        }
        
        $updates[] = "updated_at = NOW()";
        $updateStr = implode(", ", $updates);
        
        $sql = "UPDATE courier SET $updateStr WHERE courier_id = :courier_id";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode(['success' => true, 'message' => 'Courier updated successfully']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function deleteCourier($conn, $input) {
    if (empty($input['courier_id'])) {
        echo json_encode(['success' => false, 'error' => 'Courier ID required']);
        return;
    }
    
    try {
        $sql = "DELETE FROM courier WHERE courier_id = :courier_id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['courier_id' => $input['courier_id']]);
        
        echo json_encode(['success' => true, 'message' => 'Courier deleted successfully']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// ===== CUSTOMER FUNCTIONS =====

function getCustomers($conn) {
    try {
        $sql = "SELECT * FROM customer ORDER BY customer_id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $customers = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $customers]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function getCustomer($conn) {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Customer ID required']);
        return;
    }
    
    try {
        $sql = "SELECT * FROM customer WHERE customer_id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['id' => $id]);
        $customer = $stmt->fetch();
        
        if ($customer) {
            echo json_encode(['success' => true, 'data' => $customer]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Customer not found']);
        }
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function searchCustomers($conn) {
    $q = $_GET['q'] ?? '';
    if ($q === '') {
        echo json_encode(['success' => true, 'data' => []]);
        return;
    }
    try {
        // search by name, email, or phone
        $term = '%' . str_replace('%', '\\%', $q) . '%';
        $sql = "SELECT customer_id, username, full_name, email, phone, created_at FROM customer 
                WHERE full_name LIKE :t OR email LIKE :t OR phone LIKE :t OR username LIKE :t 
                ORDER BY created_at DESC LIMIT 200";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['t' => $term]);
        $rows = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $rows]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function addCustomer($conn, $input) {
    // Log creation
    $actor = auth_user();
    try {
        // proceed with existing addCustomer implementation below
    } catch (\Exception $e) {
        // noop
    }
    $required = ['username', 'password', 'full_name', 'email', 'phone'];
    
    foreach ($required as $field) {
        if (empty($input[$field])) {
            echo json_encode(['success' => false, 'error' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        $password_hash = password_hash($input['password'], PASSWORD_BCRYPT);
        
        $sql = "INSERT INTO customer (username, password_hash, full_name, email, phone, address, created_at, updated_at) 
                VALUES (:username, :password_hash, :full_name, :email, :phone, :address, NOW(), NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'username' => $input['username'],
            'password_hash' => $password_hash,
            'full_name' => $input['full_name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'address' => $input['address'] ?? ''
        ]);
        
        $customer_id = $conn->lastInsertId();
        // Log action
        $actor = auth_user();
        logAudit($conn, $actor['id'] ?? null, $actor['role'] ?? null, 'add_customer', 'customer', $customer_id, json_encode(['username'=>$input['username'],'email'=>$input['email']]));

        echo json_encode(['success' => true, 'message' => 'Customer added successfully', 'customer_id' => $customer_id]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function updateCustomer($conn, $input) {
    if (empty($input['customer_id'])) {
        echo json_encode(['success' => false, 'error' => 'Customer ID required']);
        return;
    }
    
    try {
        $updates = [];
        $params = ['customer_id' => $input['customer_id']];
        
        if (!empty($input['username'])) {
            $updates[] = "username = :username";
            $params['username'] = $input['username'];
        }
        
        if (!empty($input['password'])) {
            $updates[] = "password_hash = :password_hash";
            $params['password_hash'] = password_hash($input['password'], PASSWORD_BCRYPT);
        }
        
        if (!empty($input['full_name'])) {
            $updates[] = "full_name = :full_name";
            $params['full_name'] = $input['full_name'];
        }
        
        if (!empty($input['email'])) {
            $updates[] = "email = :email";
            $params['email'] = $input['email'];
        }
        
        if (!empty($input['phone'])) {
            $updates[] = "phone = :phone";
            $params['phone'] = $input['phone'];
        }
        
        if (!empty($input['address'])) {
            $updates[] = "address = :address";
            $params['address'] = $input['address'];
        }
        
        if (empty($updates)) {
            echo json_encode(['success' => false, 'error' => 'No fields to update']);
            return;
        }
        
        $updates[] = "updated_at = NOW()";
        $updateStr = implode(", ", $updates);
        
        $sql = "UPDATE customer SET $updateStr WHERE customer_id = :customer_id";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        // Log action
        $actor = auth_user();
        logAudit($conn, $actor['id'] ?? null, $actor['role'] ?? null, 'update_customer', 'customer', $input['customer_id'], json_encode($params));
        
        echo json_encode(['success' => true, 'message' => 'Customer updated successfully']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function deleteCustomer($conn, $input) {
    if (empty($input['customer_id'])) {
        echo json_encode(['success' => false, 'error' => 'Customer ID required']);
        return;
    }
    
    try {
        $sql = "DELETE FROM customer WHERE customer_id = :customer_id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['customer_id' => $input['customer_id']]);
        
        // Log action
        $actor = auth_user();
        logAudit($conn, $actor['id'] ?? null, $actor['role'] ?? null, 'delete_customer', 'customer', $input['customer_id'], null);
        
        echo json_encode(['success' => true, 'message' => 'Customer deleted successfully']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// Send SMS notification (logs to sms_log table)
function sendSMS($conn, $input) {
    if (empty($input['phone']) || empty($input['message'])) {
        echo json_encode(['success' => false, 'error' => 'Phone and message required']);
        return;
    }
    
    try {
        // Determine sender information. To avoid foreign-key violations
        // when sender is an Admin (sms_log has FK to agent/admin on same column),
        // we only populate sender_id for Agent senders. Admin/System will store
        // sender_type but keep sender_id NULL.
        $sender_type = 'System';
        $sender_id = null;

        if (!empty($_SESSION['user'])) {
            $user = $_SESSION['user'];
            $role = $user['role'] ?? '';

            if ($role === 'agent') {
                $sender_type = 'Agent';
                $sender_id = $user['id'] ?? null;
            } elseif ($role === 'admin') {
                $sender_type = 'Admin';
                // Keep sender_id null for admin to avoid FK constraints on agent table
                $sender_id = null;
            } else {
                $sender_type = 'System';
                $sender_id = null;
            }
        }
        
        // Log SMS to database with correct column names
        $sql = "INSERT INTO sms_log (sender_type, sender_id, recipient_phone, message, sent_at) 
                VALUES (:sender_type, :sender_id, :phone, :message, NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'sender_type' => $sender_type,
            'sender_id' => $sender_id,
            'phone' => $input['phone'],
            'message' => $input['message']
        ]);
        
        // NOTE: Actual SMS sending would require integration with SMS gateway (Twilio, AWS SNS, etc.)
        // For now, we just log the SMS
        
        echo json_encode(['success' => true, 'message' => 'SMS logged successfully']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// Download courier report as CSV
function downloadReport($conn) {
    try {
        $status = $_GET['status'] ?? '';
        
        $sql = "SELECT c.*, cu.full_name as customer_name, cu.email, cu.phone,
                a.full_name as agent_name 
                FROM courier c 
                LEFT JOIN customer cu ON c.customer_id = cu.customer_id 
                LEFT JOIN agent a ON c.agent_id = a.agent_id";
        
        if ($status) {
            $sql .= " WHERE c.status = :status";
        }
        
        $sql .= " ORDER BY c.courier_id DESC";
        
        $stmt = $conn->prepare($sql);
        
        if ($status) {
            $stmt->execute(['status' => $status]);
        } else {
            $stmt->execute();
        }
        
        $couriers = $stmt->fetchAll();
        
        // Generate CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="couriers_report_' . date('Y-m-d_H-i-s') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // CSV Header
        fputcsv($output, ['Tracking #', 'Type', 'Customer', 'Email', 'Phone', 'Agent', 'Origin', 'Destination', 'Status', 'Delivery Date', 'Created', 'Updated']);
        
        // CSV Data
        foreach ($couriers as $courier) {
            fputcsv($output, [
                $courier['tracking_number'],
                $courier['courier_type'],
                $courier['customer_name'] ?? 'N/A',
                $courier['email'] ?? 'N/A',
                $courier['phone'] ?? 'N/A',
                $courier['agent_name'] ?? 'Unassigned',
                $courier['origin'],
                $courier['destination'],
                $courier['status'],
                $courier['delivery_date'],
                $courier['created_at'],
                $courier['updated_at']
            ]);
        }
        
        fclose($output);
        exit;
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Fetch all SMS logs from sms_log table (admin only)
 */
function getSMSLogs($conn) {
    // Check if user is admin
    if (!auth_is_logged_in() || (auth_user()['role'] ?? '') !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'Permission denied: admin only']);
        return;
    }
    
    try {
        // Optional date range filters
        $start_date = $_GET['start_date'] ?? null;
        $end_date = $_GET['end_date'] ?? null;
        
        $where = '';
        $params = [];
        
        if ($start_date && $end_date) {
            // Validate date format
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
                echo json_encode(['success' => false, 'error' => 'Invalid date format. Use YYYY-MM-DD.']);
                return;
            }
            $where = ' WHERE sent_at BETWEEN :start_date AND :end_at';
            $params['start_date'] = $start_date . ' 00:00:00';
            $params['end_date'] = $end_date . ' 23:59:59';
        }
        
        $sql = "SELECT * FROM sms_log{$where} ORDER BY sent_at DESC LIMIT 500";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'data' => $logs]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Track a shipment by tracking number (public, no auth required)
 */
function trackShipment($conn) {
    try {
        $tracking_number = $_GET['tracking_number'] ?? '';
        
        if (empty($tracking_number)) {
            echo json_encode(['success' => false, 'error' => 'Tracking number is required']);
            return;
        }
        
        // Sanitize tracking number
        $tracking_number = preg_replace('/[^a-zA-Z0-9-]/', '', $tracking_number);
        
        // Query courier with sender and receiver details
        $sql = "SELECT c.*, cu.full_name as customer_name, cu.email as customer_email, cu.phone as customer_phone, 
                        a.full_name as agent_name, a.phone as agent_phone 
                FROM courier c 
                LEFT JOIN customer cu ON c.customer_id = cu.customer_id 
                LEFT JOIN agent a ON c.agent_id = a.agent_id 
                WHERE c.tracking_number = :tracking_number LIMIT 1";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute(['tracking_number' => $tracking_number]);
        $shipment = $stmt->fetch();
        
        if (!$shipment) {
            echo json_encode(['success' => false, 'error' => 'Shipment not found. Please check your tracking number.']);
            return;
        }
        
        echo json_encode(['success' => true, 'data' => $shipment]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get SMS logs with advanced filtering
 */
function getSMSLogsAdvanced($conn, $input) {
    try {
        $user = auth_user();
        $filters = [];
        
        // Build filters from input
        if (!empty($input['status'])) $filters['message_status'] = $input['status'];
        if (!empty($input['phone'])) $filters['phone'] = $input['phone'];
        if (!empty($input['message'])) $filters['message'] = $input['message'];
        if (!empty($input['start_date'])) $filters['start_date'] = $input['start_date'];
        if (!empty($input['end_date'])) $filters['end_date'] = $input['end_date'];
        
        // Role-based filtering
        if ($user['role'] === 'agent') {
            $filters['sender_type'] = 'agent';
            $filters['sender_id'] = $user['id'];
        }
        
        $filters['limit'] = $input['limit'] ?? 500;
        
        // Use SMSLog model
        require_once(__DIR__ . '/models/SMSLog.php');
        $smsLog = new \Models\SMSLog();
        $logs = $smsLog->getSMSLogs($filters);
        
        echo json_encode(['success' => true, 'data' => $logs, 'count' => count($logs)]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get SMS details by ID
 */
function getSMSDetails($conn, $input) {
    try {
        if (empty($input['sms_id'])) {
            echo json_encode(['success' => false, 'error' => 'SMS ID required']);
            return;
        }
        
        require_once(__DIR__ . '/models/SMSLog.php');
        $smsLog = new \Models\SMSLog();
        $sms = $smsLog->getSMSById((int)$input['sms_id']);
        
        if (!$sms) {
            echo json_encode(['success' => false, 'error' => 'SMS not found']);
            return;
        }
        
        // Check authorization
        $user = auth_user();
        if ($user['role'] === 'agent' && ($sms['sender_type'] !== 'agent' || $sms['sender_id'] != $user['id'])) {
            echo json_encode(['success' => false, 'error' => 'Permission denied']);
            return;
        }
        
        echo json_encode(['success' => true, 'data' => $sms]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Resend failed SMS
 */
function resendSMS($conn, $input) {
    try {
        if (empty($input['sms_id'])) {
            echo json_encode(['success' => false, 'error' => 'SMS ID required']);
            return;
        }
        
        require_once(__DIR__ . '/models/SMSLog.php');
        $smsLog = new \Models\SMSLog();
        $sms = $smsLog->getSMSById((int)$input['sms_id']);
        
        if (!$sms) {
            echo json_encode(['success' => false, 'error' => 'SMS not found']);
            return;
        }
        
        // Update status and increment retry count
        $smsLog->updateSMSStatus((int)$input['sms_id'], 'sent', 'Resent by admin');
        $smsLog->incrementRetryCount((int)$input['sms_id']);
        
        echo json_encode(['success' => true, 'message' => 'SMS resent successfully']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Update SMS status
 */
function updateSMSStatus($conn, $input) {
    try {
        if (empty($input['sms_id']) || empty($input['status'])) {
            echo json_encode(['success' => false, 'error' => 'SMS ID and status required']);
            return;
        }
        
        require_once(__DIR__ . '/models/SMSLog.php');
        $smsLog = new \Models\SMSLog();
        $gateway_response = $input['gateway_response'] ?? '';
        $smsLog->updateSMSStatus((int)$input['sms_id'], $input['status'], $gateway_response);
        
        echo json_encode(['success' => true, 'message' => 'SMS status updated']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Get SMS analytics
 */
function getSMSAnalytics($conn, $input) {
    try {
        require_once(__DIR__ . '/models/SMSLog.php');
        $smsLog = new \Models\SMSLog();
        
        $user = auth_user();
        $filters = [];
        
        if (!empty($input['start_date'])) $filters['start_date'] = $input['start_date'];
        if (!empty($input['end_date'])) $filters['end_date'] = $input['end_date'];
        
        // Role-based filtering
        if ($user['role'] === 'agent') {
            $filters['sender_type'] = 'agent';
            $filters['sender_id'] = $user['id'];
        }
        
        $stats = $smsLog->getDeliveryStats($filters);
        
        echo json_encode(['success' => true, 'data' => $stats]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Export SMS report (CSV)
 */
function exportSMSReport($conn, $input) {
    try {
        require_once(__DIR__ . '/models/SMSLog.php');
        $smsLog = new \Models\SMSLog();
        
        $user = auth_user();
        $filters = [];
        
        if (!empty($input['start_date'])) $filters['start_date'] = $input['start_date'];
        if (!empty($input['end_date'])) $filters['end_date'] = $input['end_date'];
        
        // Role-based filtering
        if ($user['role'] === 'agent') {
            $filters['sender_type'] = 'agent';
            $filters['sender_id'] = $user['id'];
        }
        
        $logs = $smsLog->getSMSLogs($filters);
        $stats = $smsLog->getDeliveryStats($filters);
        
        // Create CSV content
        $csv = "SMS Report - " . date('Y-m-d H:i:s') . "\n\n";
        $csv .= "Summary,\n";
        $csv .= "Total SMS," . ($stats['total_sms'] ?? 0) . "\n";
        $csv .= "Delivered," . ($stats['delivered'] ?? 0) . "\n";
        $csv .= "Failed," . ($stats['failed'] ?? 0) . "\n";
        $csv .= "Pending," . ($stats['pending'] ?? 0) . "\n";
        $csv .= "Delivery Rate (%)," . ($stats['delivery_rate'] ?? 0) . "\n";
        $csv .= "Total Cost," . ($stats['total_cost'] ?? 0) . "\n\n";
        
        $csv .= "SMS Details,\n";
        $csv .= "SMS ID,Sender Type,Sender ID,Recipient Phone,Message,Status,Retry Count,Sent At\n";
        
        foreach ($logs as $log) {
            $message = str_replace('"', '""', $log['message']);
            $csv .= sprintf('"%d","%s","%d","%s","%s","%s","%d","%s"' . "\n",
                $log['sms_id'],
                $log['sender_type'],
                $log['sender_id'],
                $log['recipient_phone'],
                $message,
                $log['message_status'],
                $log['retry_count'],
                $log['sent_at']
            );
        }
        
        // Return as downloadable file
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="sms_report_' . date('Y-m-d_H-i-s') . '.csv"');
        echo $csv;
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>
