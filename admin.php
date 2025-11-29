<?php
declare(strict_types=1);

// Admin Dashboard - Full featured courier management system
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_functions.php';

// Require admin role only
if (!auth_is_logged_in() || (auth_user()['role'] ?? '') !== 'admin') {
    header('Location: /courier_Db/auth/admin.php');
    exit;
}

$user = auth_user();

try {
    $conn = \Config\Database::getConnection();
    
    // Get statistics
    $adminCount = (int)$conn->query("SELECT COUNT(*) as count FROM admin")->fetch()['count'];
    $agentCount = (int)$conn->query("SELECT COUNT(*) as count FROM agent")->fetch()['count'];
    $customerCount = (int)$conn->query("SELECT COUNT(*) as count FROM customer")->fetch()['count'];
    $courierCount = (int)$conn->query("SELECT COUNT(*) as count FROM courier")->fetch()['count'];
    
    // Get shipment status counts
    $statusCounts = $conn->query("SELECT status, COUNT(*) as count FROM courier GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
    $pendingCount = (int)($statusCounts['Pending'] ?? 0);
    $inTransitCount = (int)($statusCounts['In Transit'] ?? 0);
    $deliveredCount = (int)($statusCounts['Delivered'] ?? 0);
    
} catch (Throwable $e) {
    die("Database Error: " . $e->getMessage());
}
// Preload agents server-side to ensure dropdowns are populated even if AJAX has issues
try {
    $agentsList = $conn->query("SELECT agent_id, full_name, username, branch FROM agent ORDER BY agent_id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $agentsList = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Courier Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary: #ef4444;
            --secondary: #dc2626;
            --accent: #f87171;
            --dark: #1e1b4b;
            --light: #ffffff;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --shadow: rgba(239, 68, 68, 0.1);
            --gradient-start: #f87171;
            --gradient-mid: #ef4444;
            --gradient-end: #dc2626;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            color: var(--text-dark);
            overflow-x: hidden;
        }

        .navbar {
            background: #0a1a3a;
            backdrop-filter: blur(20px);
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid rgba(239, 68, 68, 0.18);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar h1, .navbar .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0;
        }

        .navbar p { color: rgba(255,255,255,0.85); margin: 0; }

        .container { max-width: 1200px; margin: 0 auto; padding: 30px 20px; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-top: 4px solid var(--primary);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
        .stat-card h3 { color: var(--text-gray); font-size: 0.85em; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
        .stat-card .number { font-size: 2.5em; font-weight: bold; color: var(--primary); }

        .stat-card.pending { border-top-color: #ffc107; }
        .stat-card.pending .number { color: #ffc107; }
        .stat-card.transit { border-top-color: #17a2b8; }
        .stat-card.transit .number { color: #17a2b8; }
        .stat-card.delivered { border-top-color: #28a745; }
        .stat-card.delivered .number { color: #28a745; }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 10px 15px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-gray);
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }

        .tab-content { display: none; }
        .tab-content.active { display: block; }

        .section { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 30px; }

        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #f8f9fa; padding: 12px; text-align: left; font-weight: 700; color: var(--primary); border-bottom: 2px solid #e0e0e0; font-family: 'Playfair Display', serif; }
        td { padding: 12px; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }

        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; font-size: 1em; }

        .btn { display: inline-block; padding: 10px 20px; background: var(--primary); color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 0.95em; transition: all 0.3s ease; font-weight: 600; }
        .btn:hover { background: var(--secondary); transform: translateY(-2px); }
        .btn-small { padding: 6px 12px; font-size: 0.9em; }
        .btn-success { background: #28a745; }
        .btn-danger { background: #dc3545; }
        .btn-info { background: #17a2b8; }

        .badge { display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 600; }

        /* Modal base styles (ensure modals are hidden/shown correctly) */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal.show { display: flex; }

        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 720px;
            width: 100%;
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
        .close-btn { background:none; border:none; font-size:24px; cursor:pointer; }

        /* Status badge colors (match other panels) */
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-transit { background: #cfe2ff; color: #084298; }
        .badge-delivered { background: #d1e7dd; color: #0f5132; }
        .badge-cancelled { background: #f8d7da; color: #a71d2a; }

        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
            .navbar { flex-direction: column; text-align: center; gap: 10px; }
            .tabs { flex-direction: column; }
            table { font-size: 0.9em; }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Complete Courier Management System</p>
        </div>
        <div style="text-align: right;">
            <span style="color: white; margin-right: 15px;">Welcome, <?php echo htmlspecialchars($user['username']); ?></span>
            <a href="/courier_Db/auth/logout.php" style="color: white; text-decoration: none;">Logout</a>
            <p style="margin-top: 5px;"><?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
    </div>
    
    <div class="container">
        <!-- Key Statistics (professional KPI cards) -->
        <div class="stats-grid" aria-hidden="false">
            <div class="stat-card agents" title="Total agents">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg,#e6ffed,#d4f5df);display:flex;align-items:center;justify-content:center;color:#2f7a3e;font-weight:700">AG</div>
                    <div>
                        <div style="font-size:12px;color:#666;font-weight:600;letter-spacing:0.6px">Agents</div>
                        <div class="number"><?php echo $agentCount; ?></div>
                    </div>
                </div>
            </div>

            <div class="stat-card customers" title="Total customers">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg,#e6f7ff,#d6eef8);display:flex;align-items:center;justify-content:center;color:#0b7285;font-weight:700">CU</div>
                    <div>
                        <div style="font-size:12px;color:#666;font-weight:600;letter-spacing:0.6px">Customers</div>
                        <div class="number"><?php echo $customerCount; ?></div>
                    </div>
                </div>
            </div>

            <div class="stat-card couriers" title="Total couriers">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg,#fff8e6,#fff0cc);display:flex;align-items:center;justify-content:center;color:#a67c00;font-weight:700">CO</div>
                    <div>
                        <div style="font-size:12px;color:#666;font-weight:600;letter-spacing:0.6px">Couriers</div>
                        <div class="number"><?php echo $courierCount; ?></div>
                    </div>
                </div>
            </div>

            <div class="stat-card pending" title="Pending pickups">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg,#fff7ed,#fff0e0);display:flex;align-items:center;justify-content:center;color:#d97706;font-weight:700">P</div>
                    <div>
                        <div style="font-size:12px;color:#666;font-weight:600;letter-spacing:0.6px">Pending</div>
                        <div class="number"><?php echo $pendingCount; ?></div>
                    </div>
                </div>
            </div>

            <div class="stat-card transit" title="In-transit shipments">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg,#e8fbff,#d8f1fa);display:flex;align-items:center;justify-content:center;color:#0ea5c7;font-weight:700">T</div>
                    <div>
                        <div style="font-size:12px;color:#666;font-weight:600;letter-spacing:0.6px">In Transit</div>
                        <div class="number"><?php echo $inTransitCount; ?></div>
                    </div>
                </div>
            </div>

            <div class="stat-card delivered" title="Delivered shipments">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg,#e8f7ed,#d8efd8);display:flex;align-items:center;justify-content:center;color:#1f8a3b;font-weight:700">D</div>
                    <div>
                        <div style="font-size:12px;color:#666;font-weight:600;letter-spacing:0.6px">Delivered</div>
                        <div class="number"><?php echo $deliveredCount; ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main Tabs -->
        <div class="section">
            <div class="tabs">
                <button class="tab-btn active" onclick="switchTab(event, 'couriers-section')">Couriers</button>
                <button class="tab-btn" onclick="switchTab(event, 'assignment-section')">Assignments</button>
                <button class="tab-btn" onclick="switchTab(event, 'agents-section')">Agents</button>
                <button class="tab-btn" onclick="switchTab(event, 'customers-section')">Customers</button>
                <button class="tab-btn" onclick="switchTab(event, 'reports-section')">Reports</button>
                <button class="tab-btn" onclick="switchTab(event, 'sms-logs-section')">SMS Logs</button>
            </div>
            
            <!-- COURIERS SECTION -->
            <div id="couriers-section" class="tab-content active">
                <h2>Bill Management</h2>
                
                <!-- Add Bill Form -->
                <h3>Create New Bill</h3>
                <form onsubmit="addCourier(event)" class="grid-2">
                        <div style="display:flex; justify-content: flex-end; margin-bottom:8px;">
                            <button type="button" id="new-bill-btn" class="btn" onclick="resetBillForm()">+ New Bill</button>
                        </div>
                    <input type="hidden" name="courier_id" id="courier-id" value="">
                    <div class="form-group">
                        <label>Tracking Number *</label>
                        <input type="text" name="tracking_number" required>
                    </div>
                    <div class="form-group">
                        <label>Courier Type *</label>
                        <select name="courier_type" required>
                            <option value="">Select Type</option>
                            <option value="Document">Document</option>
                            <option value="Parcel">Parcel</option>
                            <option value="Package">Package</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Courier Company *</label>
                        <select name="courier_company" id="courier-company-select" required style="padding: 12px; font-size: 0.95em; background-image: url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23333%22 stroke-width=%222%22><polyline points=%226 9 12 15 18 9%22></polyline></svg>'); background-repeat: no-repeat; background-position: right 8px center; background-size: 20px; padding-right: 36px;">
                            <option value="">Select Courier Company</option>
                            <option value="DHL" data-icon="�">DHL Express</option>
                            <option value="FedEx" data-icon="�">FedEx</option>
                            <option value="UPS" data-icon="�">UPS</option>
                            <option value="Aramex" data-icon="🟠">Aramex</option>
                            <option value="BlueEx" data-icon="🔵">BlueEx</option>
                            <option value="Leopards" data-icon="�">Leopards Courier</option>
                            <option value="TCS" data-icon="�">TCS</option>
                            <option value="Local Courier" data-icon="🏠">Local Courier</option>
                            <option value="Other" data-icon="✚">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Customer (Sender) *</label>
                        <select name="customer_id" id="customer-select" required></select>
                    </div>
                    <div class="form-group">
                        <label>Assigned Agent</label>
                        <select name="agent_id" id="agent-select"></select>
                    </div>
                    <div class="form-group">
                        <label>Origin *</label>
                        <input type="text" name="origin" required>
                    </div>
                    <div class="form-group">
                        <label>Destination *</label>
                        <input type="text" name="destination" required>
                    </div>
                    <div class="form-group">
                        <label>Delivery Date *</label>
                        <input type="date" name="delivery_date" required>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Delivered">Delivered</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div style="grid-column: 1/-1; display:flex; gap:8px;">
                        <button type="submit" class="btn btn-success">Create Bill</button>
                        <button type="button" id="cancel-edit-btn" class="btn btn-secondary" style="display:none;" onclick="cancelEdit()">Cancel</button>
                    </div>
                </form>
                
                <!-- Couriers List -->
                <h3 style="margin-top: 40px;">All Couriers</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Type</th>
                            <th>Company</th>
                            <th>Customer</th>
                            <th>Agent</th>
                            <th>Origin → Destination</th>
                            <th>Status</th>
                            <th>Delivery Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="couriers-table">
                        <tr><td colspan="9" style="text-align: center;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
            
            <!-- COURIER ASSIGNMENT SECTION -->
            <div id="assignment-section" class="tab-content">
                <h2>Courier Assignment & Handover</h2>
                
                <!-- Assignment Form -->
                <h3>Assign Couriers to Agent</h3>
                <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Select Unassigned Courier(s) *</label>
                            <select id="unassigned-couriers" multiple style="min-height: 150px;">
                                <option disabled>Loading couriers...</option>
                            </select>
                            <small style="color: #999;">Hold Ctrl/Cmd to select multiple</small>
                        </div>
                        <div class="form-group">
                            <label>Select Agent *</label>
                            <select id="assign-to-agent" required>
                                <option value="">Select Agent</option>
                            </select>
                        </div>
                        <div class="form-group" style="grid-column: 1/-1;">
                            <label>Handover Notes (Optional)</label>
                            <textarea id="handover-notes" placeholder="Add any notes about this assignment..." rows="3"></textarea>
                        </div>
                        <div style="grid-column: 1/-1; display: flex; gap: 10px;">
                            <button type="button" class="btn btn-success" onclick="assignSelectedCouriers()">Assign Couriers</button>
                            <button type="button" class="btn btn-secondary" onclick="clearAssignmentForm()">Clear</button>
                        </div>
                    </div>
                </div>
                
                <!-- Assignment History -->
                <h3 style="margin-top: 40px;">Assignment History</h3>
                <div style="margin-bottom: 20px; background: #f9f9f9; padding: 15px; border-radius: 5px;">
                    <select id="assignment-status-filter" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="">All Status</option>
                        <option value="Assigned">Assigned</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Agent Name</th>
                            <th>Branch</th>
                            <th>Assigned At</th>
                            <th>Status</th>
                            <th>Courier Status</th>
                            <th>Origin → Destination</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="assignments-table">
                        <tr><td colspan="8" style="text-align: center;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
            
            <!-- AGENTS SECTION -->
            <div id="agents-section" class="tab-content">
                <h2>Agent Management</h2>
                
                <!-- Create Agent Form -->
                <h3>Create New Agent</h3>
                <form onsubmit="addAgent(event)" class="grid-2">
                    <input type="hidden" name="agent_id">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="tel" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label>Branch *</label>
                        <input type="text" name="branch" required>
                    </div>
                    <div class="form-group">
                        <label>Zones (From/Pickup Locations)</label>
                        <input type="text" name="zones_from" placeholder="e.g., New York, Boston">
                    </div>
                    <div class="form-group">
                        <label>Zones (To/Delivery Locations)</label>
                        <input type="text" name="zones_to" placeholder="e.g., Los Angeles, Miami">
                    </div>
                    <button type="submit" class="btn btn-success" style="grid-column: 1/-1;">Create Agent</button>
                </form>
                
                <!-- Agents List -->
                <h3 style="margin-top: 40px;">All Agents</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Branch</th>
                            <th>Zones (From)</th>
                            <th>Zones (To)</th>
                            <th>Couriers Assigned</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="agents-table">
                        <tr><td colspan="8" style="text-align: center;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
            
            <!-- CUSTOMERS SECTION -->
            <div id="customers-section" class="tab-content">
                <h2>Customer Management</h2>
                
                <!-- Create/Edit Customer Form -->
                <h3>Create New Customer</h3>
                <form onsubmit="addCustomer(event)" class="grid-2">
                    <input type="hidden" name="customer_id">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="text" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address" placeholder="Optional">
                    </div>
                    <div style="grid-column: 1 / -1; display: flex; gap: 10px;">
                        <button type="submit" class="btn">Create Customer</button>
                    </div>
                </form>
                
                <!-- Search & Quick Lookup -->
                <div style="margin-bottom:20px; background:#f9f9f9; padding:15px; border-radius:5px; margin-top: 40px;">
                    <input type="text" id="customer-search" placeholder="🔍 Search by name, email, phone, username..." 
                           style="width:100%; padding:10px; border:1px solid #ddd; border-radius:5px; font-size:0.95em;">
                    <small style="color:#999; display:block; margin-top:5px;">Real-time search across all customer data. Results limited to 200.</small>
                </div>
                
                <!-- Customers List -->
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="customers-table">
                        <tr><td colspan="8" style="text-align: center;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
            
            <!-- REPORTS SECTION -->
            <div id="reports-section" class="tab-content">
                <h2>Reports & Downloads</h2>
                
                <div class="grid-2" style="margin-bottom: 30px;">
                    <div class="form-group">
                        <label>Filter by Status</label>
                        <select id="report-status-filter">
                            <option value="">All Status</option>
                            <option value="Pending">Pending</option>
                            <option value="In Transit">In Transit</option>
                            <option value="Delivered">Delivered</option>
                        </select>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: flex-end;">
                        <button class="btn btn-info" onclick="downloadCSV()">Download CSV Report</button>
                        <button class="btn btn-info" onclick="generateSMSReport()">SMS Report</button>
                    </div>
                </div>
                
                <h3 style="margin-top: 30px;">Recent Activity</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Last Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="recent-activity">
                        <tr><td colspan="5" style="text-align: center;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- SMS LOGS SECTION -->
            <div id="sms-logs-section" class="tab-content">
                <h2>SMS Logs</h2>
                
                <div style="margin-bottom: 20px; display: flex; gap: 10px;">
                    <button class="btn btn-info" onclick="loadSMSLogs()">🔄 Refresh Logs</button>
                    <a href="/courier_Db/sms_management.php" class="btn btn-success" style="text-decoration: none; display: inline-flex; align-items: center;">📊 Advanced Management</a>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Sender Type</th>
                            <th>Sender ID</th>
                            <th>Recipient Phone</th>
                            <th>Message</th>
                            <th>Sent At</th>
                        </tr>
                    </thead>
                    <tbody id="sms-logs-table">
                        <tr><td colspan="6" style="text-align: center;">Loading SMS logs...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- SMS Modal -->
    <div id="sms-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Send SMS Notification</h2>
                <button class="close-btn" onclick="closeSMSModal()">&times;</button>
            </div>
            <form onsubmit="sendSMS(event)">
                <div class="form-group">
                    <label>Recipient Phone</label>
                    <input type="tel" id="sms-phone" required>
                </div>
                <div class="form-group">
                    <label>Message Type</label>
                    <select id="sms-type" required onchange="updateSMSTemplate()">
                        <option value="">Select Type</option>
                        <option value="status">Status Update</option>
                        <option value="delivery">Delivery Confirmation</option>
                        <option value="custom">Custom Message</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea id="sms-message" rows="5" required></textarea>
                </div>
                <button type="submit" class="btn btn-success">Send SMS</button>
            </form>
        </div>
    </div>
    
    <!-- Bulk SMS Modal for Reports -->
    <div id="bulk-sms-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Send Bulk SMS (Report)</h2>
                <button class="close-btn" onclick="closeBulkSMSModal()">&times;</button>
            </div>
            <div class="form-group">
                <label>Scope</label>
                <select id="bulk-sms-scope">
                    <option value="all">All Customers</option>
                    <option value="status">Customers by Courier Status</option>
                </select>
            </div>
            <div class="form-group" id="bulk-status-row" style="display:none;">
                <label>Select Status</label>
                <select id="bulk-sms-status">
                    <option value="">-- Any --</option>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Delivered">Delivered</option>
                </select>
            </div>
            <div class="form-group">
                <label>Message</label>
                <textarea id="bulk-sms-message" rows="5" placeholder="Enter message to send to selected customers"></textarea>
            </div>
            <div style="display:flex;gap:10px;align-items:center;">
                <button class="btn btn-success" onclick="sendBulkSMS()">Send Bulk SMS</button>
                <div id="bulk-sms-status" style="color:#333; font-size:0.95em; display:none;"></div>
            </div>
        </div>
    </div>
    
    <script>
        // Agents data injected server-side for reliable initial population
        const initialAgents = <?php echo json_encode($agentsList ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?> || [];
        let currentCourierId = null;
        let currentCustomerPhone = null;
        
        function switchTab(event, tabName) {
            event.preventDefault();
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
            
            if (tabName === 'couriers-section') loadCouriers();
            else if (tabName === 'agents-section') loadAgents();
            else if (tabName === 'customers-section') loadCustomers();
            else if (tabName === 'reports-section') loadRecentActivity();
            else if (tabName === 'sms-logs-section') loadSMSLogs();
        }
        
        function loadCustomers() {
            fetch('/courier_Db/management_api.php?action=get_customers')
                .then(r => r.json())
                .then(result => {
                    if (result.success && result.data) {
                        const html = result.data.map(c => `<tr>
                            <td>${c.customer_id}</td>
                            <td>${c.username}</td>
                            <td>${c.full_name}</td>
                            <td>${c.email}</td>
                            <td>${c.phone}</td>
                            <td><span id="cust-${c.customer_id}-count">0</span></td>
                            <td>${c.created_at}</td>
                            <td><button class="btn btn-small btn-danger" onclick="deleteCustomer(${c.customer_id})">Delete</button></td>
                        </tr>`).join('');
                        document.getElementById('customers-table').innerHTML = html;
                        
                        const select = document.getElementById('customer-select');
                        select.innerHTML = '<option value="">Select Customer</option>' + 
                            result.data.map(c => `<option value="${c.customer_id}">${c.full_name}</option>`).join('');
                    }
                });
        }
        
        function loadAgents() {
            fetch('/courier_Db/management_api.php?action=get_agents')
                .then(r => {
                    if (!r.ok) return r.text().then(t => Promise.reject(new Error(`Server ${r.status}: ${t.trim().slice(0,200)}`)));
                    const ct = r.headers.get('content-type') || '';
                    if (!ct.includes('application/json')) return r.text().then(t => Promise.reject(new Error(`Expected JSON response but received HTML/text: ${t.trim().slice(0,200)}`)));
                    return r.json();
                })
                .then(result => {
                    if (result.success && result.data) {
                        const html = result.data.map(a => `<tr>
                            <td>${a.agent_id}</td>
                            <td>${a.username}</td>
                            <td>${a.full_name}</td>
                            <td>${a.email}</td>
                            <td>${a.phone}</td>
                            <td>${a.branch}</td>
                            <td>${a.zones_from || '—'}</td>
                            <td>${a.zones_to || '—'}</td>
                            <td><span id="agent-${a.agent_id}-count">0</span></td>
                            <td><button class="btn btn-small" onclick="editAgent(${a.agent_id})">Edit</button>
                                <button class="btn btn-small btn-danger" onclick="deleteAgent(${a.agent_id})">Delete</button></td>
                        </tr>`).join('');
                        document.getElementById('agents-table').innerHTML = html;

                        const select = document.getElementById('agent-select');
                        if (select) select.innerHTML = '<option value="">Unassigned</option>' + 
                            result.data.map(a => `<option value="${a.agent_id}">${a.full_name}</option>`).join('');

                        // Also populate assignment form agent dropdown
                        const assignAgentSelect = document.getElementById('assign-to-agent');
                        if (assignAgentSelect) {
                            assignAgentSelect.innerHTML = '<option value="">Select Agent</option>' + 
                                result.data.map(a => `<option value="${a.agent_id}">${a.full_name} (${a.branch})</option>`).join('');
                        }
                    }
                })
                .catch(err => {
                    console.error('Error loading agents:', err);
                    const agentTable = document.getElementById('agents-table');
                    if (agentTable) agentTable.innerHTML = '<tr><td colspan="10" style="text-align:center; color: red;">Error loading agents: ' + err.message + '</td></tr>';
                    const select = document.getElementById('agent-select');
                    if (select) select.innerHTML = `<option disabled style="color:red;">Error: ${err.message}</option>`;
                    const assignAgentSelect = document.getElementById('assign-to-agent');
                    if (assignAgentSelect) assignAgentSelect.innerHTML = `<option disabled style="color:red;">Error: ${err.message}</option>`;
                });
        }
        
        // ===== COURIER ASSIGNMENT FUNCTIONS =====
        
        function loadUnassignedCouriers() {
            // Load all unassigned couriers (do not hard-filter by status here)
            fetch('/courier_Db/courier_assignment_api.php?action=get_unassigned_couriers')
                .then(r => {
                    const select = document.getElementById('unassigned-couriers');
                    if (!select) return Promise.reject(new Error('Select element not found'));
                    if (!r.ok) {
                        return r.text().then(t => Promise.reject(new Error(`Server ${r.status}: ${t.trim().slice(0,200)}`)));
                    }
                    const ct = r.headers.get('content-type') || '';
                    if (!ct.includes('application/json')) {
                        return r.text().then(t => Promise.reject(new Error(`Expected JSON response but received HTML/text: ${t.trim().slice(0,200)}`)));
                    }
                    return r.json();
                })
                .then(result => {
                    const select = document.getElementById('unassigned-couriers');
                    if (!select) return;
                    if (result.success && result.data && result.data.length > 0) {
                        select.innerHTML = result.data.map(c => 
                            `<option value="${c.courier_id}">${c.tracking_number} (${c.origin} → ${c.destination})</option>`
                        ).join('');
                    } else if (result.success && result.data && result.data.length === 0) {
                        select.innerHTML = '<option disabled>No unassigned couriers found</option>';
                    } else {
                        const err = result.error || 'Unable to load couriers';
                        select.innerHTML = `<option disabled style="color: red;">Error: ${err}</option>`;
                        console.error('get_unassigned_couriers error:', result);
                    }
                })
                .catch(err => {
                    const select = document.getElementById('unassigned-couriers');
                    if (select) select.innerHTML = `<option disabled style="color: red;">Error: ${err.message}</option>`;
                    console.error('Error loading unassigned couriers:', err);
                });
        }
        
        function assignSelectedCouriers() {
            const select = document.getElementById('unassigned-couriers');
            const selectedOptions = Array.from(select.selectedOptions).map(opt => parseInt(opt.value));
            const agent_id = document.getElementById('assign-to-agent').value;
            const notes = document.getElementById('handover-notes').value;
            
            if (selectedOptions.length === 0) {
                alert('Please select at least one courier');
                return;
            }
            if (!agent_id) {
                alert('Please select an agent');
                return;
            }
            
            fetch('/courier_Db/courier_assignment_api.php?action=assign_courier_to_agent', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    courier_ids: selectedOptions,
                    agent_id: agent_id,
                    notes: notes
                })
            })
            .then(r => {
                if (!r.ok) return r.text().then(t => Promise.reject(new Error(`Server ${r.status}: ${t.trim().slice(0,200)}`)));
                const ct = r.headers.get('content-type') || '';
                if (!ct.includes('application/json')) return r.text().then(t => Promise.reject(new Error(`Expected JSON response but received HTML/text: ${t.trim().slice(0,200)}`)));
                return r.json();
            })
            .then(res => {
                if (res.success) {
                    alert('✓ ' + res.message);
                    clearAssignmentForm();
                    loadUnassignedCouriers();
                    loadAssignments();
                } else {
                    alert('✗ Error: ' + (res.error || 'Unknown error'));
                }
            })
            .catch(err => {
                console.error('Assign couriers error:', err);
                alert('✗ Network or server error: ' + err.message);
            });
        }
        
        function clearAssignmentForm() {
            document.getElementById('unassigned-couriers').value = '';
            document.getElementById('assign-to-agent').value = '';
            document.getElementById('handover-notes').value = '';
        }
        
        function loadAssignments() {
            const statusFilter = document.getElementById('assignment-status-filter')?.value || '';
            const url = '/courier_Db/courier_assignment_api.php?action=get_assignments' + 
                        (statusFilter ? '&status=' + statusFilter : '');
            
            fetch(url)
                .then(r => {
                    if (!r.ok) return r.text().then(t => Promise.reject(new Error(`Server ${r.status}: ${t.trim().slice(0,200)}`)));
                    const ct = r.headers.get('content-type') || '';
                    if (!ct.includes('application/json')) return r.text().then(t => Promise.reject(new Error(`Expected JSON response but received HTML/text: ${t.trim().slice(0,200)}`)));
                    return r.json();
                })
                .then(result => {
                    if (result.success && result.data) {
                        const html = result.data.map(a => `<tr>
                            <td><strong>${a.tracking_number}</strong></td>
                            <td>${a.agent_name}</td>
                            <td>${a.branch}</td>
                            <td>${new Date(a.assigned_at).toLocaleString()}</td>
                            <td><span class="badge badge-${a.handover_status === 'Assigned' ? 'pending' : a.handover_status === 'In Progress' ? 'transit' : a.handover_status === 'Cancelled' ? 'cancelled' : 'delivered'}">${a.handover_status}</span></td>
                            <td><span class="badge badge-${a.courier_status === 'Pending' ? 'pending' : a.courier_status === 'In Progress' ? 'transit' : a.courier_status === 'Cancelled' ? 'cancelled' : 'delivered'}">${a.courier_status}</span></td>
                            <td>${a.origin} → ${a.destination}</td>
                            <td><button class="btn btn-small" onclick="viewAssignmentDetails(${a.assignment_id})">View</button></td>
                        </tr>`).join('');
                        document.getElementById('assignments-table').innerHTML = html;
                    } else {
                        document.getElementById('assignments-table').innerHTML = '<tr><td colspan="8" style="text-align: center; color: #999;">No assignments found</td></tr>';
                    }
                })
                .catch(err => {
                    document.getElementById('assignments-table').innerHTML = '<tr><td colspan="8" style="text-align: center; color: red;">Error loading assignments: ' + err.message + '</td></tr>';
                    console.error('Error loading assignments:', err);
                });
        }
        
        function viewAssignmentDetails(assignment_id) {
            fetch('/courier_Db/courier_assignment_api.php?action=get_assignment_details&id=' + assignment_id)
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        const a = res.data;
                        const details = `
Assignment ID: ${a.assignment_id}
Courier: ${a.tracking_number}
Agent: ${a.agent_name} (${a.branch})
Assigned: ${new Date(a.assigned_at).toLocaleString()}
Status: ${a.handover_status}
Customer: ${a.customer_name} (${a.customer_phone})
Route: ${a.origin} → ${a.destination}
Courier Status: ${a.courier_status}
Notes: ${a.handover_notes || 'None'}
                        `;
                        alert(details);
                    }
                });
        }
        
        // Get courier company color by name
        function getCourierCompanyColor(company) {
            const colors = {
                'DHL': '#c41e3a',
                'FedEx': '#6600cc',
                'UPS': '#8b6f47',
                'Aramex': '#ff6600',
                'BlueEx': '#0066cc',
                'Leopards': '#ff9900',
                'TCS': '#00aa00',
                'Local Courier': '#666666',
                'Other': '#999999'
            };
            return colors[company] || '#333333';
        }
        
        function loadCouriers() {
            fetch('/courier_Db/management_api.php?action=get_couriers')
                .then(r => r.json())
                .then(result => {
                    if (result.success && result.data) {
                        const html = result.data.map(c => `
                        <tr>
                            <td><strong>${c.tracking_number}</strong></td>
                            <td>${c.courier_type}</td>
                            <td><span style="color: ${getCourierCompanyColor(c.courier_company)}; font-weight: 600;">${c.courier_company}</span></td>
                            <td>${c.customer_name || 'N/A'}</td>
                            <td>${c.agent_name || 'Unassigned'}</td>
                            <td>${c.origin} → ${c.destination}</td>
                            <td><span class="badge badge-${c.status === 'Pending' ? 'pending' : c.status === 'In Progress' ? 'transit' : c.status === 'Cancelled' ? 'cancelled' : 'delivered'}">${c.status}</span></td>
                            <td>${c.delivery_date}</td>
                            <td><button class="btn btn-small" onclick="editCourier(${c.courier_id})">Edit</button>
                                <button class="btn btn-small btn-danger" onclick="deleteCourier(${c.courier_id})">Delete</button>
                                <button class="btn btn-small btn-info" onclick="openSMSModal(${c.courier_id}, '${c.customer_name}', '${c.customer_phone || ''}')">SMS</button></td>
                        </tr>
                        `).join('');
                        document.getElementById('couriers-table').innerHTML = html;
                    }
                });
        }
        
        function loadRecentActivity() {
            fetch('/courier_Db/management_api.php?action=get_couriers')
                .then(r => r.json())
                .then(result => {
                    if (result.success && result.data) {
                        const html = result.data.slice(0, 10).map(c => `<tr>
                            <td>${c.tracking_number}</td>
                            <td>${c.customer_name}</td>
                            <td><span class="badge badge-${c.status === 'Pending' ? 'pending' : c.status === 'In Transit' ? 'transit' : c.status === 'Cancelled' ? 'cancelled' : 'delivered'}">${c.status}</span></td>
                            <td>${c.updated_at || c.created_at}</td>
                            <td><button class="btn btn-small btn-info" onclick="openSMSModal(${c.courier_id}, '${c.customer_name}', '${c.customer_phone || ''}')">Send SMS</button></td>
                        </tr>`).join('');
                        document.getElementById('recent-activity').innerHTML = html;
                    }
                });
        }
        
        function addCourier(event) {
            event.preventDefault();
            const form = event.target;
            const data = new FormData(form);
            const obj = {};
            data.forEach((v, k) => obj[k] = v);
            
            // Validate required fields
            if (!obj.tracking_number || !obj.courier_type || !obj.courier_company || !obj.customer_id || !obj.origin || !obj.destination || !obj.delivery_date) {
                alert('⚠️ Please fill in all required fields (marked with *)');
                return;
            }
            
            console.log('Submitting bill:', obj);

            // Determine if we're creating or updating
            const isEdit = obj.courier_id && obj.courier_id !== '';
            const action = isEdit ? 'update_courier' : 'add_courier';

            fetch('/courier_Db/management_api.php?action=' + action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(obj)
            })
            .then(r => {
                console.log('Response status:', r.status);
                return r.json();
            })
            .then(res => {
                console.log('Response:', res);
                if (res.success) {
                    if (isEdit) {
                        alert('✓ Bill updated successfully!');
                    } else {
                        alert('✓ Bill created successfully! (ID: ' + res.courier_id + ')');
                    }
                    form.reset();
                    document.getElementById('courier-id').value = '';
                    // restore button text
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) submitBtn.textContent = 'Create Bill';
                    // hide cancel button
                    const cancelBtn = document.getElementById('cancel-edit-btn');
                    if (cancelBtn) cancelBtn.style.display = 'none';

                    // Reload the bills list
                    loadCouriers();
                    // Reload dropdowns
                    loadCustomers();
                    loadAgents();
                } else {
                    alert('✗ Error: ' + (res.error || 'Unknown error occurred'));
                }
            })
            .catch(err => {
                console.error('Fetch error:', err);
                alert('❌ Network error: ' + err.message);
            });
        }
        
        function addAgent(event) {
            event.preventDefault();
            const form = event.target;
            const data = new FormData(form);
            const obj = {};
            data.forEach((v, k) => obj[k] = v);
            
            // Determine if this is an edit or create based on agent_id field
            const isEdit = obj.agent_id && obj.agent_id.trim() !== '';
            const endpoint = isEdit ? 'update_agent' : 'add_agent';
            
            fetch('/courier_Db/management_api.php?action=' + endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(obj)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert(isEdit ? '✓ Agent updated!' : '✓ Agent created!');
                    form.reset();
                    document.querySelector('[name="agent_id"]').value = '';
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) submitBtn.textContent = 'Create Agent';
                    loadAgents();
                } else {
                    alert('✗ Error: ' + res.error);
                }
            });
        }
        
        function editCourier(id) {
            // Fetch courier details and populate the create form for editing
            fetch('/courier_Db/management_api.php?action=get_courier&id=' + encodeURIComponent(id))
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        const c = res.data;
                        // Populate form fields
                        document.getElementById('courier-id').value = c.courier_id;
                        document.querySelector('input[name="tracking_number"]').value = c.tracking_number || '';
                        document.querySelector('select[name="courier_type"]').value = c.courier_type || '';
                        document.querySelector('select[name="courier_company"]').value = c.courier_company || '';
                        document.getElementById('customer-select').value = c.customer_id || '';
                        document.getElementById('agent-select').value = c.agent_id || '';
                        document.querySelector('input[name="origin"]').value = c.origin || '';
                        document.querySelector('input[name="destination"]').value = c.destination || '';
                        document.querySelector('input[name="delivery_date"]').value = c.delivery_date || '';
                        document.querySelector('select[name="status"]').value = c.status || 'Pending';

                        // Change submit button text to indicate editing
                        const form = document.querySelector('form[onsubmit="addCourier(event)"]');
                        const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
                        if (submitBtn) submitBtn.textContent = 'Update Bill';
                        // Show cancel button
                        const cancelBtn = document.getElementById('cancel-edit-btn');
                        if (cancelBtn) cancelBtn.style.display = 'inline-block';

                        // Scroll to form
                        form && form.scrollIntoView({ behavior: 'smooth' });
                    } else {
                        alert('✗ Error loading courier: ' + (res.error || 'Not found'));
                    }
                })
                .catch(err => {
                    console.error('Fetch error:', err);
                    alert('❌ Network error: ' + err.message);
                });
        }
        
        function deleteCourier(id) {
            if (confirm('Delete this courier?')) {
                fetch('/courier_Db/management_api.php?action=delete_courier', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ courier_id: id })
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        alert('✓ Courier deleted!');
                        loadCouriers();
                    } else {
                        alert('✗ Error: ' + res.error);
                    }
                });
            }
        }
        
        function deleteAgent(id) {
            if (confirm('Delete this agent?')) {
                fetch('/courier_Db/management_api.php?action=delete_agent', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ agent_id: id })
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        alert('✓ Agent deleted!');
                        loadAgents();
                    } else {
                        alert('✗ Error: ' + res.error);
                    }
                });
            }
        }

        function editAgent(id) {
            fetch('/courier_Db/management_api.php?action=get_agent&id=' + id)
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        const agent = res.data;
                        const form = document.querySelector('form[onsubmit="addAgent(event)"]');
                        if (form) {
                            // Populate form fields
                            form.querySelector('[name="agent_id"]').value = agent.agent_id || '';
                            form.querySelector('[name="username"]').value = agent.username || '';
                            form.querySelector('[name="password"]').value = '';
                            form.querySelector('[name="full_name"]').value = agent.full_name || '';
                            form.querySelector('[name="email"]').value = agent.email || '';
                            form.querySelector('[name="phone"]').value = agent.phone || '';
                            form.querySelector('[name="branch"]').value = agent.branch || '';
                            form.querySelector('[name="zones_from"]').value = agent.zones_from || '';
                            form.querySelector('[name="zones_to"]').value = agent.zones_to || '';
                            
                            // Change button text and mode
                            const submitBtn = form.querySelector('button[type="submit"]');
                            if (submitBtn) submitBtn.textContent = 'Update Agent';
                            
                            // Scroll to form
                            form.scrollIntoView({ behavior: 'smooth' });
                        }
                    } else {
                        alert('✗ Error loading agent data');
                    }
                })
                .catch(err => alert('Network error: ' + err.message));
        }

        function addCustomer(event) {
            event.preventDefault();
            const form = event.target;
            const data = new FormData(form);
            const obj = {};
            data.forEach((v, k) => obj[k] = v);
            
            // Determine if this is an edit or create based on customer_id field
            const isEdit = obj.customer_id && obj.customer_id.trim() !== '';
            const endpoint = isEdit ? 'update_customer' : 'add_customer';
            
            fetch('/courier_Db/management_api.php?action=' + endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(obj)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert(isEdit ? '✓ Customer updated!' : '✓ Customer created!');
                    form.reset();
                    document.querySelector('[name="customer_id"]').value = '';
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) submitBtn.textContent = 'Create Customer';
                    loadCustomers();
                } else {
                    alert('✗ Error: ' + res.error);
                }
            });
        }
        
        function deleteCustomer(id) {
            if (confirm('Delete this customer?')) {
                fetch('/courier_Db/management_api.php?action=delete_customer', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ customer_id: id })
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        alert('✓ Customer deleted!');
                        loadCustomers();
                    } else {
                        alert('✗ Error: ' + res.error);
                    }
                });
            }
        }
        
        function openSMSModal(courierId, customerName, customerPhone) {
            currentCourierId = courierId;
            document.getElementById('sms-modal').classList.add('show');
            document.getElementById('sms-message').value = `Dear ${customerName}, your courier is on the way. Please check your account for updates.`;
            if (customerPhone) {
                document.getElementById('sms-phone').value = customerPhone;
            } else {
                document.getElementById('sms-phone').value = '';
            }
        }
        
        function closeSMSModal() {
            document.getElementById('sms-modal').classList.remove('show');
        }
        
        function updateSMSTemplate() {
            const type = document.getElementById('sms-type').value;
            let template = '';
            if (type === 'status') template = 'Your courier status has been updated. Please check your account for details.';
            else if (type === 'delivery') template = 'Your courier has been delivered! Thank you for using our service.';
            document.getElementById('sms-message').value = template;
        }

        function resetBillForm() {
            const form = document.querySelector('form[onsubmit="addCourier(event)"]');
            if (!form) return;
            form.reset();
            // clear hidden id
            const hid = document.getElementById('courier-id');
            if (hid) hid.value = '';
            // reset submit button text
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.textContent = 'Create Bill';
            // hide cancel button
            const cancelBtn = document.getElementById('cancel-edit-btn');
            if (cancelBtn) cancelBtn.style.display = 'none';
        }

        function cancelEdit() {
            resetBillForm();
            // scroll to top of form
            const form = document.querySelector('form[onsubmit="addCourier(event)"]');
            form && form.scrollIntoView({ behavior: 'smooth' });
        }
        
        function sendSMS(event) {
            event.preventDefault();
            const phone = document.getElementById('sms-phone').value;
            const message = document.getElementById('sms-message').value;
            
            fetch('/courier_Db/management_api.php?action=send_sms', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ phone, message, courier_id: currentCourierId })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert('✓ SMS logged! (SMS gateway integration pending)');
                    closeSMSModal();
                } else {
                    alert('✗ Error: ' + res.error);
                }
            });
        }
        
        function downloadCSV() {
            const status = document.getElementById('report-status-filter').value;
            const url = `/courier_Db/management_api.php?action=download_report${status ? '&status=' + status : ''}`;
            window.location.href = url;
        }
        
        function generateSMSReport() {
            // If the Reports page has a status filter, respect it and pre-select modal
            const reportFilter = document.getElementById('report-status-filter');
            if (reportFilter && reportFilter.value) {
                openBulkSMSModal();
                document.getElementById('bulk-sms-scope').value = 'status';
                document.getElementById('bulk-sms-status').value = reportFilter.value;
                document.getElementById('bulk-status-row').style.display = 'block';
                return;
            }

            // Default: open modal with 'all' scope
            openBulkSMSModal();
        }

        function openBulkSMSModal() {
            document.getElementById('bulk-sms-modal').classList.add('show');
            document.getElementById('bulk-sms-status').style.display = 'none';
            document.getElementById('bulk-sms-message').value = '';
            document.getElementById('bulk-sms-scope').value = 'all';
            document.getElementById('bulk-status-row').style.display = 'none';
        }

        function closeBulkSMSModal() {
            document.getElementById('bulk-sms-modal').classList.remove('show');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const scopeSelect = document.getElementById('bulk-sms-scope');
            if (scopeSelect) {
                scopeSelect.addEventListener('change', function() {
                    document.getElementById('bulk-status-row').style.display = this.value === 'status' ? 'block' : 'none';
                });
            }
        });

        async function sendBulkSMS() {
            const scope = document.getElementById('bulk-sms-scope').value;
            const status = document.getElementById('bulk-sms-status').value;
            const message = document.getElementById('bulk-sms-message').value.trim();
            const statusEl = document.getElementById('bulk-sms-status');

            if (!message) { alert('Please enter a message to send'); return; }

            // Fetch customers according to scope
            let customers = [];
            try {
                const res = await fetch('/courier_Db/management_api.php?action=get_customers');
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Failed to load customers');
                customers = json.data || [];
            } catch (err) {
                alert('Error loading customers: ' + err.message);
                return;
            }

            // If filtering by status, load couriers and map customer ids
            let customerPhones = [];
            if (scope === 'status' && status) {
                try {
                    const res2 = await fetch('/courier_Db/management_api.php?action=get_couriers');
                    const j2 = await res2.json();
                    if (!j2.success) throw new Error(j2.error || 'Failed to load couriers');
                    const couriers = j2.data || [];
                    const matchedCustIds = new Set(couriers.filter(c => c.status === status).map(c => String(c.customer_id)));
                    customerPhones = customers.filter(c => matchedCustIds.has(String(c.customer_id))).map(c => c.phone).filter(Boolean);
                } catch (err) {
                    alert('Error loading couriers: ' + err.message);
                    return;
                }
            } else {
                customerPhones = customers.map(c => c.phone).filter(Boolean);
            }

            if (customerPhones.length === 0) {
                alert('No customer phone numbers found for the selected scope');
                return;
            }

            // Confirm and send iteratively
            if (!confirm('Send this message to ' + customerPhones.length + ' customers?')) return;

            document.getElementById('bulk-sms-status').style.display = 'block';
            document.getElementById('bulk-sms-status').textContent = 'Sending 0 / ' + customerPhones.length;

            let sent = 0;
            for (let i = 0; i < customerPhones.length; i++) {
                const phone = customerPhones[i];
                try {
                    const r = await fetch('/courier_Db/management_api.php?action=send_sms', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ phone: phone, message: message })
                    });
                    const jr = await r.json();
                    if (jr.success) sent++;
                } catch (e) {
                    // ignore individual send errors, continue
                }
                document.getElementById('bulk-sms-status').textContent = 'Sending ' + (i+1) + ' / ' + customerPhones.length + ' (sent: ' + sent + ')';
                // small delay to avoid hammering
                await new Promise(res => setTimeout(res, 150));
            }

            alert('Bulk send complete. Sent to ' + sent + ' of ' + customerPhones.length + ' recipients.');
            document.getElementById('bulk-sms-status').style.display = 'none';
            closeBulkSMSModal();
        }
        
        function loadSMSLogs() {
            fetch('/courier_Db/management_api.php?action=get_sms_logs')
                .then(r => r.json())
                .then(result => {
                    if (result.success && result.data) {
                        if (result.data.length === 0) {
                            document.getElementById('sms-logs-table').innerHTML = '<tr><td colspan="6" style="text-align: center; color: #999;">No SMS logs found</td></tr>';
                            return;
                        }
                        const html = result.data.map(log => `<tr>
                            <td>${log.sms_id || 'N/A'}</td>
                            <td>${log.sender_type || 'N/A'}</td>
                            <td>${log.sender_id || 'N/A'}</td>
                            <td>${log.recipient_phone || 'N/A'}</td>
                            <td style="max-width: 300px; word-break: break-word;">${log.message || 'N/A'}</td>
                            <td>${log.sent_at || 'N/A'}</td>
                        </tr>`).join('');
                        document.getElementById('sms-logs-table').innerHTML = html;
                    } else {
                        document.getElementById('sms-logs-table').innerHTML = '<tr><td colspan="6" style="text-align: center; color: red;">Error loading SMS logs: ' + (result.error || 'Unknown error') + '</td></tr>';
                    }
                })
                .catch(err => {
                    document.getElementById('sms-logs-table').innerHTML = '<tr><td colspan="6" style="text-align: center; color: red;">Fetch error: ' + err.message + '</td></tr>';
                });
        }
        
        // Customer search handler
        function initializeCustomerSearch() {
            const searchInput = document.getElementById('customer-search');
            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    const q = this.value.trim();
                    if (q.length === 0) {
                        loadCustomers();
                        return;
                    }
                    searchTimeout = setTimeout(() => {
                        fetch('/courier_Db/management_api.php?action=search_customers&q=' + encodeURIComponent(q))
                            .then(r => r.json())
                            .then(result => {
                                if (result.success && result.data) {
                                    const tbody = document.getElementById('customers-table');
                                    if (result.data.length === 0) {
                                        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #999;">No customers found</td></tr>';
                                        return;
                                    }
                                    const html = result.data.map(c => `<tr>
                                        <td>${c.customer_id}</td>
                                        <td>${c.username}</td>
                                        <td>${c.full_name}</td>
                                        <td>${c.email}</td>
                                        <td>${c.phone}</td>
                                        <td>${c.address || '—'}</td>
                                        <td>${c.created_at ? new Date(c.created_at).toLocaleDateString() : '—'}</td>
                                        <td>
                                            <button class="btn btn-small" onclick="editCustomer(${c.customer_id})">Edit</button>
                                            <button class="btn btn-small btn-danger" onclick="deleteCustomer(${c.customer_id})">Delete</button>
                                        </td>
                                    </tr>`).join('');
                                    tbody.innerHTML = html;
                                } else {
                                    document.getElementById('customers-table').innerHTML = '<tr><td colspan="8" style="text-align: center; color: red;">Search error</td></tr>';
                                }
                            })
                            .catch(err => {
                                document.getElementById('customers-table').innerHTML = '<tr><td colspan="8" style="text-align: center; color: red;">Network error: ' + err.message + '</td></tr>';
                            });
                    }, 300);
                });
            }
        }

        function editCustomer(id) {
            fetch('/courier_Db/management_api.php?action=get_customer&id=' + id)
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        const customer = res.data;
                        const form = document.querySelector('form[onsubmit="addCustomer(event)"]');
                        if (form) {
                            form.querySelector('[name="customer_id"]').value = customer.customer_id || '';
                            form.querySelector('[name="username"]').value = customer.username || '';
                            form.querySelector('[name="password"]').value = '';
                            form.querySelector('[name="full_name"]').value = customer.full_name || '';
                            form.querySelector('[name="email"]').value = customer.email || '';
                            form.querySelector('[name="phone"]').value = customer.phone || '';
                            form.querySelector('[name="address"]').value = customer.address || '';
                            
                            const submitBtn = form.querySelector('button[type="submit"]');
                            if (submitBtn) submitBtn.textContent = 'Update Customer';
                            
                            form.scrollIntoView({ behavior: 'smooth' });
                        }
                    } else {
                        alert('✗ Error loading customer data');
                    }
                })
                .catch(err => alert('Network error: ' + err.message));
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize customer search
            initializeCustomerSearch();
            
            // Load all data on page init
            // Load customers and couriers, and separately load agents with robust handling
            Promise.all([
                fetch('/courier_Db/management_api.php?action=get_customers').then(r => r.json()),
                fetch('/courier_Db/management_api.php?action=get_couriers').then(r => r.json())
            ]).then(([customersRes, couriersRes]) => {
                // Populate customer dropdown for bill creation
                if (customersRes.success && customersRes.data) {
                    const customerSelect = document.getElementById('customer-select');
                    customerSelect.innerHTML = '<option value="">Select Customer</option>' + 
                        customersRes.data.map(c => `<option value="${c.customer_id}">${c.full_name}</option>`).join('');
                }

                // Load couriers list
                loadCouriers();

                // Load assignment data and unassigned couriers
                loadUnassignedCouriers();
                loadAssignments();

                // Setup assignment status filter listener
                const statusFilter = document.getElementById('assignment-status-filter');
                if (statusFilter) {
                    statusFilter.addEventListener('change', loadAssignments);
                }

                // Load agents (separately so we can detect auth / server errors and show messages)
                loadAgents();

                // If server-side injected agent list is available, populate selects/tables immediately
                try {
                    if (initialAgents && initialAgents.length > 0) {
                        const agentSelect = document.getElementById('agent-select');
                        if (agentSelect) {
                            agentSelect.innerHTML = '<option value="">Unassigned</option>' +
                                initialAgents.map(a => `<option value="${a.agent_id}">${a.full_name}</option>`).join('');
                        }

                        const assignAgentSelect = document.getElementById('assign-to-agent');
                        if (assignAgentSelect) {
                            assignAgentSelect.innerHTML = '<option value="">Select Agent</option>' +
                                initialAgents.map(a => `<option value="${a.agent_id}">${a.full_name} (${a.branch})</option>`).join('');
                        }

                        const agentsTable = document.getElementById('agents-table');
                        if (agentsTable) {
                            agentsTable.innerHTML = initialAgents.map(a => `<tr>
                                <td>${a.agent_id}</td>
                                <td>${a.username || ''}</td>
                                <td>${a.full_name}</td>
                                <td>${a.email || ''}</td>
                                <td>${a.phone || ''}</td>
                                <td>${a.branch || ''}</td>
                                <td>${a.zones_from || '—'}</td>
                                <td>${a.zones_to || '—'}</td>
                                <td><span id="agent-${a.agent_id}-count">0</span></td>
                                <td><button class="btn btn-small" onclick="editAgent(${a.agent_id})">Edit</button>
                                    <button class="btn btn-small btn-danger" onclick="deleteAgent(${a.agent_id})">Delete</button></td>
                            </tr>`).join('');
                        }
                    }
                } catch (e) {
                    console.error('Error populating initial agents:', e);
                }
            }).catch(err => {
                console.error('Error loading form data:', err);
                // Fallback to individual loads
                loadCustomers();
                loadAgents();
                loadCouriers();
                loadUnassignedCouriers();
                loadAssignments();
            });
        });
    </script>
</body>
</html>
