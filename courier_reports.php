<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_functions.php';

if (!auth_is_admin()) {
    header('Location: /courier_Db/auth/admin.php');
    exit;
}

$user = auth_user();

try {
    $conn = \Config\Database::getConnection();
    
    // Get overall statistics
    $stats = $conn->query("SELECT 
        COUNT(*) as total_couriers,
        SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending
        FROM courier")->fetch();
        
} catch (Throwable $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Assignment & Performance Reports</title>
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
        
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
        
        .stat-card h3 { color: #666; font-size: 0.9em; margin-bottom: 10px; text-transform: uppercase; }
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
        
        .filter-bar {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .filter-bar select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        table { width: 100%; border-collapse: collapse; }
        thead { background: #f9f9f9; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { font-weight: 600; color: #667eea; }
        tr:hover { background: #f5f5f5; }
        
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
        .badge-assigned { background: #e7d4f5; color: #5a2d82; }
        .badge-completed { background: #d1e7dd; color: #0f5132; }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.95em;
        }
        
        .btn-small { padding: 6px 12px; font-size: 0.85em; }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5568d3; }
        .btn-info { background: #17a2b8; color: white; }
        .btn-info:hover { background: #138496; }
        
        .progress {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background: #667eea;
            transition: width 0.3s ease;
        }
        
        .text-muted { color: #999; font-size: 0.9em; }
        .loading { text-align: center; color: #999; padding: 20px; }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <h1>📊 Courier Assignment & Performance</h1>
            <p>Monitor agent performance and courier handover tracking</p>
        </div>
        <div style="text-align: right;">
            <span style="margin-right: 15px;">Welcome, <?php echo htmlspecialchars($user['username']); ?></span>
            <a href="/courier_Db/admin.php">← Back to Admin</a>
            <a href="/courier_Db/auth/logout.php">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Overall Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Couriers</h3>
                <div class="number"><?php echo $stats['total_couriers'] ?? 0; ?></div>
            </div>
            <div class="stat-card delivered">
                <h3>Delivered</h3>
                <div class="number"><?php echo $stats['delivered'] ?? 0; ?></div>
            </div>
            <div class="stat-card transit">
                <h3>In Progress</h3>
                <div class="number"><?php echo $stats['in_progress'] ?? 0; ?></div>
            </div>
            <div class="stat-card pending">
                <h3>Pending</h3>
                <div class="number"><?php echo $stats['pending'] ?? 0; ?></div>
            </div>
        </div>
        
        <!-- Agent Performance Report -->
        <div class="section">
            <h2>👷 Agent Performance Metrics</h2>
            <p style="margin-bottom: 15px; color: #666;">View detailed performance metrics for each agent including delivery rates and average completion time</p>
            
            <table>
                <thead>
                    <tr>
                        <th>Agent Name</th>
                        <th>Branch</th>
                        <th>Total Assigned</th>
                        <th>Delivered</th>
                        <th>In Progress</th>
                        <th>Pending</th>
                        <th>Delivery Rate</th>
                        <th>Avg Completion</th>
                    </tr>
                </thead>
                <tbody id="performance-table">
                    <tr><td colspan="8" class="loading">Loading performance data...</td></tr>
                </tbody>
            </table>
        </div>
        
        <!-- Assignment Tracking -->
        <div class="section">
            <h2>🤝 Active Assignments</h2>
            
            <div class="filter-bar">
                <select id="assignment-status-filter" onchange="loadActiveAssignments()">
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
                        <th>Agent</th>
                        <th>Branch</th>
                        <th>Route</th>
                        <th>Assigned</th>
                        <th>Handover Status</th>
                        <th>Courier Status</th>
                        <th>Completed</th>
                    </tr>
                </thead>
                <tbody id="assignments-table">
                    <tr><td colspan="8" class="loading">Loading assignments...</td></tr>
                </tbody>
            </table>
        </div>
        
        <!-- Delivery Timeline -->
        <div class="section">
            <h2>📈 Delivery Timeline (Last 30 Days)</h2>
            <p style="margin-bottom: 15px; color: #666;">Daily courier delivery volume</p>
            
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Assigned</th>
                        <th>Delivered</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody id="timeline-table">
                    <tr><td colspan="4" class="loading">Loading timeline data...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            loadAgentPerformance();
            loadActiveAssignments();
            loadDeliveryTimeline();
            setInterval(function() {
                loadActiveAssignments();
                loadAgentPerformance();
            }, 60000); // Refresh every 60 seconds
        });
        
        function loadAgentPerformance() {
            fetch('/courier_Db/courier_assignment_api.php?action=get_agent_performance')
                .then(r => r.json())
                .then(result => {
                    const tbody = document.getElementById('performance-table');
                    if (result.success && result.data && result.data.length > 0) {
                        const html = result.data.map(agent => `<tr>
                            <td><strong>${agent.full_name}</strong></td>
                            <td>${agent.branch}</td>
                            <td>${agent.total_assigned || 0}</td>
                            <td><span class="badge badge-delivered">${agent.delivered || 0}</span></td>
                            <td><span class="badge badge-transit">${agent.in_progress || 0}</span></td>
                            <td><span class="badge badge-pending">${agent.pending || 0}</span></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div class="progress" style="flex: 1;">
                                        <div class="progress-bar" style="width: ${agent.delivery_rate || 0}%"></div>
                                    </div>
                                    <span>${(agent.delivery_rate || 0).toFixed(1)}%</span>
                                </div>
                            </td>
                            <td class="text-muted">${agent.avg_completion_hours ? agent.avg_completion_hours.toFixed(1) + ' hrs' : '—'}</td>
                        </tr>`).join('');
                        tbody.innerHTML = html;
                    } else {
                        tbody.innerHTML = '<tr><td colspan="8" class="loading" style="color: #999;">No performance data available</td></tr>';
                    }
                })
                .catch(err => {
                    document.getElementById('performance-table').innerHTML = '<tr><td colspan="8" class="loading" style="color: red;">Error loading data</td></tr>';
                });
        }
        
        function loadActiveAssignments() {
            const status = document.getElementById('assignment-status-filter').value;
            const url = '/courier_Db/courier_assignment_api.php?action=get_assignments' + (status ? '&status=' + status : '');
            
            fetch(url)
                .then(r => r.json())
                .then(result => {
                    const tbody = document.getElementById('assignments-table');
                    if (result.success && result.data && result.data.length > 0) {
                        const html = result.data.map(a => `<tr>
                            <td><strong>${a.tracking_number}</strong></td>
                            <td>${a.agent_name}</td>
                            <td>${a.branch}</td>
                            <td>${a.origin} → ${a.destination}</td>
                            <td>${new Date(a.assigned_at).toLocaleDateString()}</td>
                            <td><span class="badge badge-${a.handover_status === 'Completed' ? 'completed' : a.handover_status === 'Assigned' ? 'assigned' : 'transit'}">${a.handover_status}</span></td>
                            <td><span class="badge badge-${a.courier_status === 'Delivered' ? 'delivered' : a.courier_status === 'Pending' ? 'pending' : 'transit'}">${a.courier_status}</span></td>
                            <td>${a.completed_at ? new Date(a.completed_at).toLocaleDateString() : '—'}</td>
                        </tr>`).join('');
                        tbody.innerHTML = html;
                    } else {
                        tbody.innerHTML = '<tr><td colspan="8" class="loading" style="color: #999;">No assignments found</td></tr>';
                    }
                })
                .catch(err => {
                    document.getElementById('assignments-table').innerHTML = '<tr><td colspan="8" class="loading" style="color: red;">Error loading assignments</td></tr>';
                });
        }
        
        function loadDeliveryTimeline() {
            fetch('/courier_Db/courier_assignment_api.php?action=get_delivery_timeline')
                .then(r => r.json())
                .then(result => {
                    const tbody = document.getElementById('timeline-table');
                    if (result.success && result.data && result.data.length > 0) {
                        const html = result.data.map(t => {
                            const rate = t.assigned_count > 0 ? Math.round(100 * (t.delivered_count / t.assigned_count)) : 0;
                            return `<tr>
                                <td>${new Date(t.date).toLocaleDateString()}</td>
                                <td>${t.assigned_count}</td>
                                <td><span class="badge badge-delivered">${t.delivered_count}</span></td>
                                <td>
                                    <div class="progress" style="width: 200px;">
                                        <div class="progress-bar" style="width: ${rate}%"></div>
                                    </div>
                                </td>
                            </tr>`;
                        }).join('');
                        tbody.innerHTML = html;
                    } else {
                        tbody.innerHTML = '<tr><td colspan="4" class="loading" style="color: #999;">No timeline data</td></tr>';
                    }
                })
                .catch(err => {
                    document.getElementById('timeline-table').innerHTML = '<tr><td colspan="4" class="loading" style="color: red;">Error loading timeline</td></tr>';
                });
        }
    </script>
</body>
</html>
