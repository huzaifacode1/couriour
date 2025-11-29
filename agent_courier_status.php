<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_functions.php';

if (!auth_is_agent()) {
    header('Location: /courier_Db/auth/agent.php');
    exit;
}

$user = auth_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Status Updates - Agent Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; color: #333; }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h1 { font-size: 1.8em; }
        .navbar a { color: white; text-decoration: none; margin-left: 20px; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
            text-align: center;
        }
        
        .stat-card h3 { color: #666; font-size: 0.85em; margin-bottom: 10px; text-transform: uppercase; }
        .stat-card .number { font-size: 2em; font-weight: bold; color: #667eea; }
        .stat-card.pending { border-left-color: #fd7e14; }
        .stat-card.pending .number { color: #fd7e14; }
        .stat-card.transit { border-left-color: #0dcaf0; }
        .stat-card.transit .number { color: #0dcaf0; }
        .stat-card.delivered { border-left-color: #198754; }
        .stat-card.delivered .number { color: #198754; }
        
        .section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .section h2 { margin-bottom: 20px; color: #333; }
        .section h3 { margin-bottom: 15px; color: #555; margin-top: 20px; }
        
        table { width: 100%; border-collapse: collapse; }
        thead { background: #f9f9f9; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { font-weight: 600; color: #667eea; }
        tr:hover { background: #f5f5f5; }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.95em;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5568d3; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }
        .btn-info { background: #17a2b8; color: white; }
        .btn-info:hover { background: #138496; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-small { padding: 6px 12px; font-size: 0.85em; }
        
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-transit { background: #cfe2ff; color: #084298; }
        .badge-delivered { background: #d1e7dd; color: #0f5132; }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal.show { display: flex; align-items: center; justify-content: center; }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h2 { margin: 0; }
        .close-btn { background: none; border: none; font-size: 24px; cursor: pointer; }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1em;
        }
        
        .form-group textarea {
            resize: vertical;
            font-family: inherit;
        }
        
        .courier-details {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.95em;
        }
        
        .detail-label {
            font-weight: 600;
            color: #555;
            min-width: 150px;
        }
        
        .detail-value {
            color: #333;
        }
        
        .loading { text-align: center; color: #999; padding: 20px; }
        .empty-state { text-align: center; color: #999; padding: 40px 20px; }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <h1>📦 Courier Status Management</h1>
            <p>Update shipment status and notify customers</p>
        </div>
        <div style="text-align: right;">
            <span style="margin-right: 15px;">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
            <a href="/courier_Db/dashboards/agent.php">← Back to Dashboard</a>
            <a href="/courier_Db/auth/logout.php">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Performance Metrics -->
        <div class="stats-grid">
            <div class="stat-card pending">
                <h3>Pending</h3>
                <div class="number" id="stat-pending">0</div>
            </div>
            <div class="stat-card transit">
                <h3>In Transit</h3>
                <div class="number" id="stat-transit">0</div>
            </div>
            <div class="stat-card delivered">
                <h3>Delivered</h3>
                <div class="number" id="stat-delivered">0</div>
            </div>
            <div class="stat-card">
                <h3>Total Assigned</h3>
                <div class="number" id="stat-total">0</div>
            </div>
            <div class="stat-card">
                <h3>Delivery Rate</h3>
                <div class="number" id="stat-rate">0%</div>
            </div>
        </div>
        
        <!-- Assigned Couriers -->
        <div class="section">
            <h2>🤝 My Assigned Couriers</h2>
            <p style="margin-bottom: 15px; color: #666;">Click on a courier to update its status and send customer notifications</p>
            
            <table>
                <thead>
                    <tr>
                        <th>Tracking #</th>
                        <th>Customer</th>
                        <th>Route</th>
                        <th>Assigned</th>
                        <th>Current Status</th>
                        <th>Handover Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="couriers-table">
                    <tr>
                        <td colspan="7" class="loading">Loading assigned couriers...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div id="update-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Courier Status</h2>
                <button class="close-btn" onclick="closeUpdateModal()">&times;</button>
            </div>
            
            <div class="courier-details" id="modal-courier-details">
                <!-- Will be populated by JS -->
            </div>
            
            <form onsubmit="submitStatusUpdate(event)">
                <div class="form-group">
                    <label>New Status *</label>
                    <select id="status-select" required>
                        <option value="">Select Status</option>
                        <option value="In Progress">In Progress</option>
                        <option value="In Transit">In Transit</option>
                        <option value="Out for Delivery">Out for Delivery</option>
                        <option value="Delivered">Delivered</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Remarks/Notes (Optional)</label>
                    <textarea id="remarks" placeholder="Add any important notes about this update..." rows="4"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="closeUpdateModal()">Cancel</button>
                    <button type="submit" class="btn btn-success">✓ Update & Notify</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let currentCourierId = null;
        
        // Load couriers on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadAssignedCouriers();
            loadPerformanceMetrics();
            setInterval(loadAssignedCouriers, 30000); // Refresh every 30 seconds
        });
        
        function loadAssignedCouriers() {
            fetch('/courier_Db/agent_courier_api.php?action=get_assigned_couriers')
                .then(r => r.json())
                .then(result => {
                    const tbody = document.getElementById('couriers-table');
                    if (result.success && result.data && result.data.length > 0) {
                        const html = result.data.map(c => `<tr>
                            <td><strong>${c.tracking_number}</strong></td>
                            <td>${c.customer_name || 'N/A'}</td>
                            <td>${c.origin} → ${c.destination}</td>
                            <td>${new Date(c.assigned_at).toLocaleDateString()}</td>
                            <td><span class="badge badge-${
                                c.status === 'Delivered' ? 'delivered' : 
                                c.status === 'Pending' ? 'pending' : 'transit'
                            }">${c.status}</span></td>
                            <td><span class="badge badge-${
                                c.handover_status === 'Completed' ? 'delivered' : 
                                c.handover_status === 'Assigned' ? 'pending' : 'transit'
                            }">${c.handover_status}</span></td>
                            <td><button class="btn btn-primary btn-small" onclick="openUpdateModal(${c.courier_id})">Update</button></td>
                        </tr>`).join('');
                        tbody.innerHTML = html;
                    } else {
                        tbody.innerHTML = '<tr><td colspan="7" class="empty-state">No assigned couriers at the moment</td></tr>';
                    }
                })
                .catch(err => {
                    document.getElementById('couriers-table').innerHTML = '<tr><td colspan="7" class="empty-state" style="color:red;">Error loading couriers</td></tr>';
                });
        }
        
        function loadPerformanceMetrics() {
            fetch('/courier_Db/agent_courier_api.php?action=get_my_performance')
                .then(r => r.json())
                .then(result => {
                    if (result.success && result.data) {
                        const d = result.data;
                        document.getElementById('stat-pending').textContent = d.pending || 0;
                        document.getElementById('stat-transit').textContent = d.in_progress || 0;
                        document.getElementById('stat-delivered').textContent = d.delivered || 0;
                        document.getElementById('stat-total').textContent = d.total_assigned || 0;
                        document.getElementById('stat-rate').textContent = (d.delivery_rate || 0) + '%';
                    }
                });
        }
        
        function openUpdateModal(courier_id) {
            currentCourierId = courier_id;
            
            fetch('/courier_Db/agent_courier_api.php?action=get_courier_details&id=' + courier_id)
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        const c = res.data;
                        const details = `
                            <div class="detail-row">
                                <div class="detail-label">Tracking #:</div>
                                <div class="detail-value"><strong>${c.tracking_number}</strong></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Customer:</div>
                                <div class="detail-value">${c.customer_name} <br/> ${c.customer_phone || ''}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Route:</div>
                                <div class="detail-value">${c.origin} → ${c.destination}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Current Status:</div>
                                <div class="detail-value"><span class="badge badge-${
                                    c.status === 'Delivered' ? 'delivered' : 
                                    c.status === 'Pending' ? 'pending' : 'transit'
                                }">${c.status}</span></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Delivery Date:</div>
                                <div class="detail-value">${c.delivery_date}</div>
                            </div>
                        `;
                        document.getElementById('modal-courier-details').innerHTML = details;
                        document.getElementById('update-modal').classList.add('show');
                        document.getElementById('status-select').value = '';
                        document.getElementById('remarks').value = '';
                    }
                });
        }
        
        function closeUpdateModal() {
            document.getElementById('update-modal').classList.remove('show');
            currentCourierId = null;
        }
        
        function submitStatusUpdate(event) {
            event.preventDefault();
            
            const status = document.getElementById('status-select').value;
            const remarks = document.getElementById('remarks').value;
            
            if (!status) {
                alert('Please select a status');
                return;
            }
            
            fetch('/courier_Db/agent_courier_api.php?action=update_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    courier_id: currentCourierId,
                    status: status,
                    remarks: remarks
                })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert('✓ ' + res.message);
                    closeUpdateModal();
                    loadAssignedCouriers();
                    loadPerformanceMetrics();
                } else {
                    alert('✗ Error: ' + res.error);
                }
            });
        }
    </script>
</body>
</html>
