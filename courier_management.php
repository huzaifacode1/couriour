<?php
/**
 * Courier Management System
 * Add, view, update, and delete couriers
 */

// Load environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

// Include the database connection class
require_once(__DIR__ . '/config/config.php');
// auth helpers
require_once(__DIR__ . '/includes/auth_functions.php');

try {
    $conn = \Config\Database::getConnection();
    
    // Get agents for dropdown
    $agentsSql = "SELECT agent_id, full_name FROM agent ORDER BY full_name";
    $agentsStmt = $conn->prepare($agentsSql);
    $agentsStmt->execute();
    $agents = $agentsStmt->fetchAll();
    
    // Get customers for dropdown
    $customersSql = "SELECT customer_id, full_name FROM customer ORDER BY full_name";
    $customersStmt = $conn->prepare($customersSql);
    $customersStmt->execute();
    $customers = $customersStmt->fetchAll();
    
} catch (\Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Management - Courier DB</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h1 {
            font-size: 1.8em;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .tab-btn {
            padding: 12px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1em;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
            font-size: 1em;
            transition: border-color 0.3s ease;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.2);
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            background: #764ba2;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 0.9em;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #667eea;
            border-bottom: 2px solid #e0e0e0;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .badge-pending {
            background: #ffc107;
            color: #000;
        }
        
        .badge-in-progress {
            background: #17a2b8;
            color: white;
        }
        
        .badge-delivered {
            background: #28a745;
            color: white;
        }
        
        .badge-cancelled {
            background: #dc3545;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #999;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <h1>📮 Courier Management</h1>
        </div>
        <div style="color:white">
            <?php if (auth_is_logged_in()): $u = auth_user(); ?>
                <span style="margin-right:12px">Welcome, <?php echo htmlspecialchars($u['full_name'] ?? $u['username']); ?></span>
                <a href="/courier_Db/auth/logout.php" style="color:white;margin-right:8px">Logout</a>
            <?php else: ?>
                <a href="/courier_Db/auth/login.php" style="color:white;margin-right:8px">Login</a>
            <?php endif; ?>
            <span>🕐 <?php echo date('Y-m-d H:i:s'); ?></span>
        </div>
    </div>
    
    <div class="container">
        <div class="section">
            <h2>📦 Manage Couriers</h2>
            
            <div class="tabs">
                <button class="tab-btn active" onclick="switchTab(event, 'couriers-list')">View Couriers</button>
                <button class="tab-btn" onclick="switchTab(event, 'courier-add')">Add New Courier</button>
            </div>
            
            <!-- View Couriers -->
            <div id="couriers-list" class="tab-content active">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tracking #</th>
                            <th>Customer</th>
                            <th>Agent</th>
                            <th>Type</th>
                            <th>From → To</th>
                            <th>Status</th>
                            <th>Delivery Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="couriers-table">
                        <tr>
                            <td colspan="9" style="text-align: center; color: #999;">No couriers found</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Add Courier -->
            <div id="courier-add" class="tab-content">
                <form onsubmit="addCourier(event)">
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Tracking Number</label>
                            <input type="text" name="tracking_number" placeholder="e.g., TRK-2025-001" required>
                        </div>
                        <div class="form-group">
                            <label>Customer</label>
                            <select name="customer_id" required>
                                <option value="">-- Select Customer --</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['customer_id']; ?>">
                                        <?php echo htmlspecialchars($customer['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Agent (Optional)</label>
                            <select name="agent_id">
                                <option value="">-- Select Agent --</option>
                                <?php foreach ($agents as $agent): ?>
                                    <option value="<?php echo $agent['agent_id']; ?>">
                                        <?php echo htmlspecialchars($agent['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Courier Type</label>
                            <select name="courier_type" required>
                                <option value="">-- Select Type --</option>
                                <option value="Document">Document</option>
                                <option value="Parcel">Parcel</option>
                                <option value="Package">Package</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Origin</label>
                            <input type="text" name="origin" placeholder="e.g., New York, NY" required>
                        </div>
                        <div class="form-group">
                            <label>Destination</label>
                            <input type="text" name="destination" placeholder="e.g., Los Angeles, CA" required>
                        </div>
                    </div>
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Delivery Date</label>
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
                    </div>
                    
                    <button type="submit" class="btn btn-success">Add Courier</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Switch tabs
        function switchTab(event, tabName) {
            event.preventDefault();
            
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
        
        // Load couriers
        function loadCouriers() {
            fetch('management_api.php?action=get_couriers')
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data.length > 0) {
                        const html = result.data.map(courier => {
                            let statusBadge = 'badge-pending';
                            if (courier.status === 'In Progress') statusBadge = 'badge-in-progress';
                            if (courier.status === 'Delivered') statusBadge = 'badge-delivered';
                            if (courier.status === 'Cancelled') statusBadge = 'badge-cancelled';
                            
                            return `
                                <tr>
                                    <td>${courier.courier_id}</td>
                                    <td><strong>${courier.tracking_number}</strong></td>
                                    <td>${courier.customer_name || 'N/A'}</td>
                                    <td>${courier.agent_name || 'Unassigned'}</td>
                                    <td><span class="badge">${courier.courier_type}</span></td>
                                    <td>${courier.origin} → ${courier.destination}</td>
                                    <td><span class="badge ${statusBadge}">${courier.status}</span></td>
                                    <td>${courier.delivery_date}</td>
                                    <td>
                                        <button class="btn btn-small" onclick="editCourier(${courier.courier_id})">Edit</button>
                                        <button class="btn btn-small btn-danger" onclick="deleteCourier(${courier.courier_id})">Delete</button>
                                    </td>
                                </tr>
                            `;
                        }).join('');
                        document.getElementById('couriers-table').innerHTML = html;
                    } else {
                        document.getElementById('couriers-table').innerHTML = `
                            <tr>
                                <td colspan="9" style="text-align: center; color: #999;">
                                    No couriers found. Click "Add New Courier" to create one.
                                </td>
                            </tr>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('couriers-table').innerHTML = `
                        <tr>
                            <td colspan="9" style="text-align: center; color: red;">Error loading couriers</td>
                        </tr>
                    `;
                });
        }
        
        // Add courier
        function addCourier(event) {
            event.preventDefault();
            const form = event.target;
            const inputs = form.querySelectorAll('input, select');
            const data = {};
            inputs.forEach(input => {
                if (input.name) {
                    data[input.name] = input.value;
                }
            });
            
            fetch('management_api.php?action=add_courier', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('✓ Courier added successfully!');
                    form.reset();
                    loadCouriers();
                    switchTab({target: document.querySelector('[onclick="switchTab(event, \'couriers-list\')"]')}, 'couriers-list');
                } else {
                    alert('✗ Error: ' + result.error);
                }
            });
        }
        
        // Edit courier
        function editCourier(courierId) {
            alert('Edit feature coming soon! Courier ID: ' + courierId);
        }
        
        // Delete courier
        function deleteCourier(courierId) {
            if (confirm('Are you sure you want to delete this courier?')) {
                fetch('management_api.php?action=delete_courier', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({courier_id: courierId})
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert('✓ Courier deleted successfully!');
                        loadCouriers();
                    } else {
                        alert('✗ Error: ' + result.error);
                    }
                });
            }
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadCouriers();
        });
    </script>
</body>
</html>
