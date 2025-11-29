<?php
declare(strict_types=1);

// Agent Dashboard - Isolated view for agents only
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth_functions.php';

// Require login and agent role
if (!auth_is_logged_in() || (auth_user()['role'] ?? '') !== 'agent') {
    header('Location: /courier_Db/auth/agent.php');
    exit;
}

$user = auth_user();
$agent_id = $user['id'];

try {
    $conn = \Config\Database::getConnection();

    // Get agent statistics
    $stmt = $conn->prepare('SELECT COUNT(*) as count FROM courier WHERE agent_id = :aid');
    $stmt->execute(['aid' => $agent_id]);
    $assignedCourierCount = $stmt->fetch()['count'];
    
    // Get status breakdown
    $stmt = $conn->prepare('SELECT status, COUNT(*) as count FROM courier WHERE agent_id = :aid GROUP BY status');
    $stmt->execute(['aid' => $agent_id]);
    $statusBreakdown = $stmt->fetchAll();
    
    // Count pending and delivered
    $pendingCount = 0;
    $inTransitCount = 0;
    $deliveredCount = 0;
    foreach ($statusBreakdown as $row) {
        if ($row['status'] === 'Pending') $pendingCount = $row['count'];
        elseif ($row['status'] === 'In Transit') $inTransitCount = $row['count'];
        elseif ($row['status'] === 'Delivered') $deliveredCount = $row['count'];
    }

} catch (Throwable $e) {
    die("Error: " . $e->getMessage());
}
// Preload assigned couriers for this agent to ensure the "Assigned Couriers" tab shows data even if AJAX has issues
try {
    $stmt = $conn->prepare('SELECT c.courier_id, c.tracking_number, c.customer_id, c.courier_type, c.origin, c.destination, c.status, c.delivery_date, cu.full_name as customer_name FROM courier c LEFT JOIN customer cu ON c.customer_id = cu.customer_id WHERE c.agent_id = :aid ORDER BY c.courier_id DESC LIMIT 500');
    $stmt->execute(['aid' => $agent_id]);
    $assignedCouriers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $assignedCouriers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
            padding: 1.5rem 0;
            border-bottom: 1px solid rgba(239, 68, 68, 0.3);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            letter-spacing: 2px;
            position: relative;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .navbar-brand i {
            color: white;
            font-size: 1.8rem;
        }

        .navbar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            padding: 0 2rem;
        }

        .navbar-welcome {
            color: white;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .navbar-welcome span {
            font-weight: 500;
        }

        .navbar-welcome a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .navbar-welcome a:hover {
            color: white;
        }

        .navbar-time {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }

        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 30px 20px; 
        }
        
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
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-top: 4px solid var(--primary);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stat-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 8px 20px rgba(0,0,0,0.15); 
        }
        .stat-card h3 { 
            color: var(--text-gray); 
            font-size: 0.85em; 
            margin-bottom: 15px; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            font-weight: 600;
        }
        .stat-card .number { 
            font-size: 2.5em; 
            font-weight: bold; 
            color: var(--primary); 
        }

        /* Enhanced stat card visuals */
        .stat-card .stat-head {
            display:flex;
            align-items:center;
            gap:12px;
            margin-bottom:8px;
        }

        .stat-card .stat-icon {
            width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;color:white;font-size:18px;
            box-shadow: 0 6px 18px rgba(14,30,37,0.06);
        }

        .stat-card .stat-title { font-size:0.9rem; color:var(--text-gray); font-weight:700; text-transform:uppercase; letter-spacing:1px; }

        .stat-card .stat-sub { margin-top:8px; color:var(--text-gray); font-size:0.9rem }

        .stat-card .stat-footer { margin-top:12px; display:flex; gap:8px; align-items:center; justify-content:space-between }

        .progress-track { background: #f1f3f5; height:8px; border-radius:8px; overflow:hidden; flex:1 }
        .progress-fill { height:8px; border-radius:8px; background: linear-gradient(90deg,var(--gradient-start),var(--gradient-end)); width:0%; transition: width 0.6s ease }

        /* Color variants for icons */
        .stat-card.default .stat-icon { background: linear-gradient(135deg,var(--gradient-start),var(--gradient-mid)); }
        .stat-card.pending .stat-icon { background: linear-gradient(135deg,#f59e0b,#ffb86b); }
        .stat-card.transit .stat-icon { background: linear-gradient(135deg,#17a2b8,#36c1d8); }
        .stat-card.delivered .stat-icon { background: linear-gradient(135deg,#28a745,#6ee7b7); }
        .stat-card.alt .stat-icon { background: linear-gradient(135deg,#6c757d,#a6a6a6); }
        
        .stat-card.pending { border-top-color: #ffc107; }
        .stat-card.pending .number { color: #ffc107; }
        
        .stat-card.transit { border-top-color: #17a2b8; }
        .stat-card.transit .number { color: #17a2b8; }
        
        .stat-card.delivered { border-top-color: #28a745; }
        .stat-card.delivered .number { color: #28a745; }
        
        /* Tabs */
        .tabs-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .tabs-header {
            display: flex;
            border-bottom: 2px solid #f0f0f0;
            gap: 0;
            background: #f8f9fa;
        }
        
        .tab-btn {
            flex: 1;
            padding: 16px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 0.95em;
            font-weight: 600;
            color: var(--text-gray);
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .tab-btn:hover { color: var(--primary); }
        
        .tab-content {
            display: none;
            padding: 30px;
            animation: fadeIn 0.3s;
        }
        
        .tab-content.active { display: block; }
        
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .section h2 { 
            color: var(--text-dark); 
            margin-bottom: 20px; 
            padding-bottom: 15px; 
            border-bottom: 2px solid #f0f0f0;
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
        }
        
        .search-box {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .search-box input {
            flex: 1;
            padding: 12px;
            border: 2px solid rgba(239, 68, 68, 0.2);
            border-radius: 8px;
            font-size: 1em;
            font-family: 'Poppins', sans-serif;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 10px rgba(239, 68, 68, 0.2);
        }
        /* Form improvements for Add New Courier */
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            align-items: end;
        }

        .form-group { display:flex; flex-direction:column; gap:6px; }

        .form-group label { font-weight:700; color:var(--text-gray); font-size:0.9rem }

        .form-group input[type="text"], .form-group input[type="tel"], .form-group input[type="email"], .form-group input[type="date"], .form-group select, .form-group textarea {
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid #e6e6e6;
            background: #fff;
            font-size: 0.95rem;
            color: var(--text-dark);
        }

        .form-group textarea { min-height:120px; resize:vertical }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline:none; border-color:var(--primary); box-shadow:0 6px 18px rgba(239,68,68,0.06) }

        .required { color: var(--secondary); margin-left:4px; font-weight:800 }

        .helper-text { font-size:0.85rem; color:var(--text-gray) }

        .input-row { display:flex; gap:10px; align-items:center }

        .input-icon { width:40px;height:40px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#f3f4f6;color:var(--primary);font-size:18px }

        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { 
            background: #f8f9fa; 
            padding: 12px; 
            text-align: left; 
            font-weight: 700; 
            color: var(--primary); 
            border-bottom: 2px solid #e0e0e0;
            font-family: 'Playfair Display', serif;
        }
        td { padding: 12px; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }
        
        .btn { 
            display: inline-block; 
            padding: 10px 20px; 
            background: var(--primary); 
            color: white; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-size: 0.9em; 
            margin-right: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn:hover { 
            background: var(--secondary);
            transform: translateY(-2px);
        }
        .btn-small { padding: 6px 12px; font-size: 0.85em; }
        .btn-print { background: #6c757d; }
        .btn-print:hover { background: #5a6268; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        
        .badge { display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 0.8em; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        
        .empty-state { text-align: center; padding: 50px 20px; color: var(--text-gray); }
        
        .shipment-detail {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary);
        }
        
        .shipment-detail h3 {
            margin-bottom: 15px;
            color: var(--primary);
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
        }
        
        .shipment-detail p {
            margin: 8px 0;
            color: var(--text-gray);
        }
        
        .shipment-detail .label {
            font-weight: 700;
            display: inline-block;
            min-width: 140px;
            color: var(--text-dark);
        }
        
        @media print {
            .navbar, .tabs-header, .btn-print, .search-box { display: none !important; }
            .section { box-shadow: none; border: 1px solid #ddd; page-break-inside: avoid; }
            body { background: white; }
        }
        
        @media (max-width: 768px) {
            .navbar-content { flex-direction: column; gap: 10px; text-align: center; }
            .navbar-welcome { flex-direction: column; }
            .stats-grid { grid-template-columns: 1fr; }
            .tabs-header { flex-wrap: wrap; }
            .tab-btn { flex: auto; min-width: 100px; }
            .search-box { flex-direction: column; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container-fluid navbar-content">
            <a class="navbar-brand" href="/courier_Db/">
                <i class="fas fa-shipping-fast"></i> Elite Courier
            </a>
            <div class="navbar-welcome">
                <span>Welcome, <?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></span>
                <a href="/courier_Db/auth/logout.php">Logout</a>
                <div class="navbar-time"><?php echo date('Y-m-d H:i:s'); ?></div>
            </div>
        </div>
    </nav>

    <script>
        // Load dashboard metrics and charts
        function loadAgentDashboard() {
            fetch('/courier_Db/management_api.php?action=get_agent_dashboard_metrics')
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        const d = res.data;
                        document.getElementById('kpi-total').textContent = d.total_shipments;
                        document.getElementById('kpi-inprogress').textContent = d.in_progress;
                        document.getElementById('kpi-delivered').textContent = d.delivered;
                        document.getElementById('kpi-pending').textContent = d.pending_pickup;
                        document.getElementById('kpi-returned').textContent = d.returned_failed;
                        document.getElementById('kpi-created-today').textContent = d.shipments_created_today;
                        document.getElementById('kpi-delivered-today').textContent = d.deliveries_completed_today;
                        document.getElementById('kpi-revenue-today').textContent = (d.revenue_today !== null) ? ('$' + Number(d.revenue_today).toFixed(2)) : '—';
                        // update progress fills (visual indicators)
                        const total = Number(d.total_shipments) || 0;
                        const pending = Number(d.pending_pickup) || 0;
                        const inprogress = Number(d.in_progress) || 0;
                        const delivered = Number(d.delivered) || 0;
                        const createdToday = Number(d.shipments_created_today) || 0;
                        const deliveredToday = Number(d.deliveries_completed_today) || 0;
                        // set widths safely
                        const setWidth = (id, pct) => { const el = document.getElementById(id); if (el) el.style.width = (pct || 0) + '%'; };
                        setWidth('fill-pending', total ? Math.round((pending/total)*100) : 0);
                        setWidth('fill-transit', total ? Math.round((inprogress/total)*100) : 0);
                        setWidth('fill-delivered', total ? Math.round((delivered/total)*100) : 0);
                        setWidth('fill-created', total ? Math.round((createdToday/Math.max(total,1))*100) : 0);
                        setWidth('fill-delivered-today', total ? Math.round((deliveredToday/Math.max(total,1))*100) : 0);
                        // revenue fill (if revenue known, map to 0-100 scale by a heuristic)
                        if (d.revenue_today !== null) {
                            const rev = Number(d.revenue_today) || 0;
                            // heuristic cap at $500 for visual scaling
                            setWidth('fill-revenue', Math.min(100, Math.round((rev/500)*100)));
                        }
                    }
                }).catch(err => console.error('Dashboard metrics error', err));

            // Shipments trend
            fetch('/courier_Db/management_api.php?action=get_shipment_trends&days=14')
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        const ctx = document.getElementById('shipmentsTrendChart').getContext('2d');
                        if (window.shipmentsTrendChart) window.shipmentsTrendChart.destroy();
                        window.shipmentsTrendChart = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: res.data.labels,
                                datasets: [{
                                    label: 'Shipments',
                                    data: res.data.data,
                                    borderColor: '#28a745',
                                    backgroundColor: 'rgba(40,167,69,0.1)',
                                    fill: true,
                                    tension: 0.3
                                }]
                            },
                            options: { responsive: true, plugins: { legend: { display: false } } }
                        });
                    }
                }).catch(err => console.error('Trends error', err));

            // Top agents
            fetch('/courier_Db/management_api.php?action=get_top_agents')
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        const labels = res.data.map(r => r.full_name || ('Agent ' + r.agent_id));
                        const data = res.data.map(r => parseInt(r.cnt || 0));
                        const ctx = document.getElementById('topAgentsChart').getContext('2d');
                        if (window.topAgentsChart) window.topAgentsChart.destroy();
                        window.topAgentsChart = new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [{ label: 'Shipments', data: data, backgroundColor: '#17a2b8' }]
                            },
                            options: { responsive: true, plugins: { legend: { display: false } } }
                        });
                    }
                }).catch(err => console.error('Top agents error', err));
        }

        // initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadAgentDashboard();
        });
    </script>
    
    <div class="container">
        <!-- Universal Tracking -->
        <div class="section" style="margin-bottom:30px;">
            <h2>Track Any Courier</h2>
            <form id="universal-tracking-form" onsubmit="return trackAnyCourier(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label for="universal-tracking-number">Tracking Number</label>
                        <input type="text" id="universal-tracking-number" name="tracking_number" placeholder="Enter any courier tracking number" required autocomplete="off">
                    </div>
                    <div class="form-group" style="align-self:end;">
                        <button type="submit" class="btn">Track</button>
                    </div>
                </div>
            </form>
            <div id="universal-tracking-result" style="margin-top:18px;"></div>
        </div>
        <!-- Statistics -->
        <div class="stats-grid" id="kpi-cards">
            <div class="stat-card default">
                <div class="stat-head">
                    <div class="stat-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                    <div>
                        <div class="stat-title">Total Assigned</div>
                        <div class="stat-sub">Couriers assigned to you</div>
                    </div>
                </div>
                <div class="number" id="kpi-total"><?php echo $assignedCourierCount; ?></div>
                <div class="stat-footer"><small>All time</small><div class="progress-track"><div class="progress-fill" id="fill-total" style="width:80%"></div></div></div>
            </div>
            <div class="stat-card pending">
                <div class="stat-head">
                    <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                    <div>
                        <div class="stat-title">Pending Pickup</div>
                        <div class="stat-sub">Awaiting collection</div>
                    </div>
                </div>
                <div class="number" id="kpi-pending"><?php echo $pendingCount; ?></div>
                <div class="stat-footer"><small>Needs attention</small><div class="progress-track"><div class="progress-fill" id="fill-pending" style="width:<?php echo ($assignedCourierCount>0?round(($pendingCount/$assignedCourierCount)*100):0); ?>%"></div></div></div>
            </div>
            <div class="stat-card transit">
                <div class="stat-head">
                    <div class="stat-icon"><i class="fa-solid fa-truck-fast"></i></div>
                    <div>
                        <div class="stat-title">In Progress</div>
                        <div class="stat-sub">Currently en route</div>
                    </div>
                </div>
                <div class="number" id="kpi-inprogress"><?php echo $inTransitCount; ?></div>
                <div class="stat-footer"><small>Tracked</small><div class="progress-track"><div class="progress-fill" id="fill-transit" style="width:<?php echo ($assignedCourierCount>0?round(($inTransitCount/$assignedCourierCount)*100):0); ?>%"></div></div></div>
            </div>
            <div class="stat-card delivered">
                <div class="stat-head">
                    <div class="stat-icon"><i class="fa-solid fa-check-circle"></i></div>
                    <div>
                        <div class="stat-title">Delivered</div>
                        <div class="stat-sub">Completed deliveries</div>
                    </div>
                </div>
                <div class="number" id="kpi-delivered"><?php echo $deliveredCount; ?></div>
                <div class="stat-footer"><small>Completed</small><div class="progress-track"><div class="progress-fill" id="fill-delivered" style="width:<?php echo ($assignedCourierCount>0?round(($deliveredCount/$assignedCourierCount)*100):0); ?>%"></div></div></div>
            </div>
            <div class="stat-card alt">
                <div class="stat-head">
                    <div class="stat-icon"><i class="fa-solid fa-rotate-left"></i></div>
                    <div>
                        <div class="stat-title">Returned / Failed</div>
                        <div class="stat-sub">Delivery exceptions</div>
                    </div>
                </div>
                <div class="number" id="kpi-returned">0</div>
                <div class="stat-footer"><small>Review</small><div class="progress-track"><div class="progress-fill" id="fill-returned" style="width:0%"></div></div></div>
            </div>
        </div>

        <!-- Today's activity -->
        <div class="stats-grid" style="margin-top: 18px;">
            <div class="stat-card default">
                <div class="stat-head">
                    <div class="stat-icon"><i class="fa-solid fa-calendar-plus"></i></div>
                    <div>
                        <div class="stat-title">Shipments Created Today</div>
                        <div class="stat-sub">New orders created</div>
                    </div>
                </div>
                <div class="number" id="kpi-created-today">0</div>
                <div class="stat-footer"><small>Today</small><div class="progress-track"><div class="progress-fill" id="fill-created" style="width:0%"></div></div></div>
            </div>
            <div class="stat-card delivered">
                <div class="stat-head">
                    <div class="stat-icon"><i class="fa-solid fa-box-check"></i></div>
                    <div>
                        <div class="stat-title">Deliveries Completed Today</div>
                        <div class="stat-sub">Successful deliveries</div>
                    </div>
                </div>
                <div class="number" id="kpi-delivered-today">0</div>
                <div class="stat-footer"><small>Today</small><div class="progress-track"><div class="progress-fill" id="fill-delivered-today" style="width:0%"></div></div></div>
            </div>
            <div class="stat-card alt">
                <div class="stat-head">
                    <div class="stat-icon"><i class="fa-solid fa-dollar-sign"></i></div>
                    <div>
                        <div class="stat-title">Revenue Today</div>
                        <div class="stat-sub">Estimated revenue</div>
                    </div>
                </div>
                <div class="number" id="kpi-revenue-today">—</div>
                <div class="stat-footer"><small>Today</small><div class="progress-track"><div class="progress-fill" id="fill-revenue" style="width:0%"></div></div></div>
            </div>
        </div>
        
        <!-- Tabbed Interface -->
        <div class="tabs-container">
            <div class="tabs-header">
                <button class="tab-btn active" data-tab="my-couriers" onclick="switchTab('my-couriers')">My Couriers</button>
                <button class="tab-btn" data-tab="add-courier" onclick="switchTab('add-courier')">Add New Courier</button>
                <button class="tab-btn" data-tab="send-sms" onclick="switchTab('send-sms')">Send SMS</button>
                <button class="tab-btn" data-tab="branch-status" onclick="switchTab('branch-status')">Branch Status</button>
                <button class="tab-btn" data-tab="reports" onclick="switchTab('reports')">Reports</button>
            </div>
            
            <!-- Tab 1: My Couriers -->
            <div id="my-couriers" class="tab-content active">
                <h2>My Assigned Couriers</h2>
                <p style="margin-bottom: 15px; color: #666;">View all couriers assigned to you and update their status</p>
                
                <!-- Performance Charts -->
                <div class="section" style="margin-bottom:20px;">
                    <h2>Performance</h2>
                    <div style="display:flex; gap:20px; flex-wrap:wrap;">
                        <div style="flex:1 1 600px; background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.05);">
                            <h4>Daily Shipments (last 14 days)</h4>
                            <canvas id="shipmentsTrendChart" height="120"></canvas>
                        </div>
                        <div style="flex:1 1 300px; background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.05);">
                            <h4>Top Agents (30d)</h4>
                            <canvas id="topAgentsChart" height="120"></canvas>
                        </div>
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Origin → Destination</th>
                            <th>Status</th>
                            <th>Delivery Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="couriers-table">
                        <tr>
                            <td colspan="7" style="text-align: center; color: #999;">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Tab 2: Add New Courier -->
            <div id="add-courier" class="tab-content">
                <h2>Add New Courier / Bill</h2>
                <form id="add-courier-form" onsubmit="addCourier(event)" class="section">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tracking Number <span class="required">*</span></label>
                            <div class="input-row">
                                <div class="input-icon"><i class="fa-solid fa-hashtag"></i></div>
                                <input type="text" name="tracking_number" placeholder="e.g., TRK-001-2025" required autocomplete="off">
                            </div>
                            <div class="helper-text">Unique tracking reference shown to customers.</div>
                        </div>

                        <div class="form-group">
                            <label>Courier Type <span class="required">*</span></label>
                            <div class="input-row">
                                <div class="input-icon"><i class="fa-solid fa-box"></i></div>
                                <select name="courier_type" required>
                                    <option value="">Select Type</option>
                                    <option value="Document">Document</option>
                                    <option value="Parcel">Parcel</option>
                                    <option value="Package">Package</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Courier Company <span class="required">*</span></label>
                            <div class="input-row">
                                <div class="input-icon"><i class="fa-solid fa-industry"></i></div>
                                <input type="text" name="courier_company" placeholder="e.g., FedEx, DHL, UPS" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Customer <span class="required">*</span></label>
                            <div class="input-row">
                                <div class="input-icon"><i class="fa-solid fa-user"></i></div>
                                <select name="customer_id" id="customer-select" required onchange="updateCustomerPhone()">
                                    <option value="">Select customer</option>
                                </select>
                            </div>
                            <div class="helper-text">Select an existing customer or add one from the Customers page.</div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Origin <span class="required">*</span></label>
                            <div class="input-row">
                                <div class="input-icon"><i class="fa-solid fa-location-dot"></i></div>
                                <input type="text" name="origin" placeholder="e.g., New York" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Destination <span class="required">*</span></label>
                            <div class="input-row">
                                <div class="input-icon"><i class="fa-solid fa-location-pin"></i></div>
                                <input type="text" name="destination" placeholder="e.g., Los Angeles" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Delivery Date <span class="required">*</span></label>
                            <div class="input-row">
                                <div class="input-icon"><i class="fa-solid fa-calendar-days"></i></div>
                                <input type="date" name="delivery_date" required>
                            </div>
                            <div class="helper-text">Format: mm/dd/yyyy (use the date picker or type manually)</div>
                        </div>

                        <div class="form-group">
                            <label>Status</label>
                            <div class="input-row">
                                <div class="input-icon"><i class="fa-solid fa-list-check"></i></div>
                                <select name="status">
                                    <option value="Pending">Pending</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Delivered">Delivered</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex;gap:12px;margin-top:12px;align-items:center">
                        <button type="submit" class="btn">Create Bill</button>
                        <button type="button" class="btn btn-print" onclick="document.getElementById('add-courier-form').reset()">Clear</button>
                    </div>
                </form>
            </div>
            
            <!-- Tab 3: Send SMS -->
            <div id="send-sms" class="tab-content">
                <h2>Send SMS Notifications</h2>
                <p style="margin-bottom: 20px; color: #666;">Send SMS to customers about their deliveries</p>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <!-- From-To SMS -->
                    <div>
                        <h3 style="color: #28a745; margin-bottom: 15px;">Send From-To SMS</h3>
                        <form onsubmit="sendFromToSMS(event)">
                            <div class="form-group">
                                <label>Recipient Phone <span style="color: red;">*</span></label>
                                <input type="tel" name="to_phone" placeholder="+1234567890" required>
                            </div>
                            <div class="form-group">
                                <label>Your Phone <span style="color: red;">*</span></label>
                                <input type="tel" name="from_phone" placeholder="Your phone number" required>
                            </div>
                            <div class="form-group">
                                <label>Message <span style="color: red;">*</span></label>
                                <textarea name="message" placeholder="Type your message..." required></textarea>
                            </div>
                            <button type="submit" class="btn">Send SMS</button>
                        </form>
                    </div>
                    
                    <!-- Delivery Status SMS -->
                    <div>
                        <h3 style="color: #28a745; margin-bottom: 15px;">Send Delivery Status SMS</h3>
                        <form onsubmit="sendDeliveryStatusSMS(event)">
                            <div class="form-group">
                                <label>Select Courier <span style="color: red;">*</span></label>
                                <select name="courier_id" id="delivery-courier-select" required onchange="updateDeliveryInfo()">
                                    <option value="">Loading couriers...</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Customer Phone</label>
                                <input type="text" id="delivery-customer-phone" readonly>
                            </div>
                            <div class="form-group">
                                <label>Current Status</label>
                                <select name="status" id="delivery-status">
                                    <option value="Pending">Pending</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Delivered">Delivered</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Message Template <span style="color: red;">*</span></label>
                                <textarea name="message" id="delivery-message" placeholder="Message will be auto-generated" required></textarea>
                            </div>
                            <button type="submit" class="btn">Send Status SMS</button>
                        </form>
                    </div>
                </div>
                
                <div id="sms-alert" class="alert" style="display: none; margin-top: 20px;"></div>
            </div>
            
            <!-- Tab 4: Branch Status -->
            <div id="branch-status" class="tab-content">
                <h2>Branch Status Overview</h2>
                <p style="margin-bottom: 20px; color: #666;">View summary of couriers in your branch</p>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
                    <div class="stat-card pending">
                        <h3>Pending Delivery</h3>
                        <div class="number"><?php echo $pendingCount; ?></div>
                        <p style="margin-top: 10px; color: #666;">Awaiting pickup</p>
                    </div>
                    <div class="stat-card transit">
                        <h3>In Transit</h3>
                        <div class="number"><?php echo $inTransitCount; ?></div>
                        <p style="margin-top: 10px; color: #666;">On the way</p>
                    </div>
                    <div class="stat-card delivered">
                        <h3>Delivered</h3>
                        <div class="number"><?php echo $deliveredCount; ?></div>
                        <p style="margin-top: 10px; color: #666;">Successfully completed</p>
                    </div>
                </div>
                
                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <h3 style="margin-bottom: 15px;">Branch Information</h3>
                    <table style="margin-top: 0;">
                        <tr>
                            <td><strong>Agent Name:</strong></td>
                            <td><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Branch:</strong></td>
                            <td><?php echo htmlspecialchars($user['branch'] ?? 'Not assigned'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Email:</strong></td>
                            <td><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Phone:</strong></td>
                            <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Total Couriers Assigned:</strong></td>
                            <td><strong style="color: #28a745;"><?php echo $assignedCourierCount; ?></strong></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Tab 5: Reports -->
            <div id="reports" class="tab-content">
                <h2>Branch Reports</h2>
                <p style="margin-bottom: 20px; color: #666;">Download courier reports and analytics for your branch</p>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                        <h3 style="margin-bottom: 15px;">Download Report</h3>
                        <div class="form-group">
                            <label>Filter by Status</label>
                            <select id="report-status-filter">
                                <option value="">All Statuses</option>
                                <option value="Pending">Pending</option>
                                <option value="In Transit">In Transit</option>
                                <option value="Delivered">Delivered</option>
                            </select>
                        </div>
                        <button class="btn" onclick="downloadBranchReport()">Download CSV Report</button>
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                        <h3 style="margin-bottom: 15px;">Quick Stats</h3>
                        <p style="margin-bottom: 10px;"><strong>Total Couriers:</strong> <span style="color: #28a745; font-size: 1.2em;"><?php echo $assignedCourierCount; ?></span></p>
                        <p style="margin-bottom: 10px;"><strong>Completion Rate:</strong> <span style="color: #28a745; font-size: 1.2em;"><?php echo $assignedCourierCount > 0 ? round(($deliveredCount / $assignedCourierCount) * 100, 1) : 0; ?>%</span></p>
                        <p><strong>Last Updated:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                    </div>
                </div>
                
                <h3 style="margin-bottom: 15px;">Recent Courier Activity</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Delivery Date</th>
                            <th>Updated</th>
                        </tr>
                    </thead>
                    <tbody id="recent-activity">
                        <tr>
                            <td colspan="5" style="text-align: center; color: #999;">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    
    <script>
        const initialAssignedCouriers = <?php echo json_encode($assignedCouriers ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?> || [];
        // Global variables to store customer data
        let customersData = [];
        let couriersData = [];
        
        // Switch tabs
        function switchTab(tabName) {
            // Hide all tabs
            const tabs = document.querySelectorAll('.tab-content');
            tabs.forEach(tab => tab.classList.remove('active'));
            
            // Remove active class from all buttons
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            
            // Show selected tab and mark button as active
            document.getElementById(tabName).classList.add('active');
            // mark corresponding button active (supports programmatic calls)
            const btn = document.querySelector(`.tab-btn[data-tab="${tabName}"]`);
            if (btn) btn.classList.add('active');
            
            // Load data based on tab
            if (tabName === 'my-couriers') {
                loadAssignedCouriers();
            } else if (tabName === 'add-courier') {
                loadCustomersForSelect();
            } else if (tabName === 'send-sms') {
                loadCouriersForDeliveryStatus();
            } else if (tabName === 'reports') {
                loadRecentActivity();
            }
        }
        
        // Load assigned couriers
        function loadAssignedCouriers() {
            // If server-injected data exists, render it immediately
            if (typeof initialAssignedCouriers !== 'undefined' && initialAssignedCouriers.length > 0) {
                couriersData = initialAssignedCouriers;
                const html = initialAssignedCouriers.map(courier => `
                    <tr>
                        <td><strong>${courier.tracking_number}</strong></td>
                        <td>${courier.customer_name || 'N/A'}</td>
                        <td>${courier.courier_type}</td>
                        <td>${courier.origin} → ${courier.destination}</td>
                        <td><span class="badge badge-${courier.status === 'Delivered' ? 'success' : courier.status === 'In Transit' ? 'info' : courier.status === 'Cancelled' ? 'cancelled' : 'warning'}">${courier.status}</span></td>
                        <td>${courier.delivery_date}</td>
                        <td>
                            <button class="btn btn-small btn-warning" onclick="updateCourierStatus(${courier.courier_id})">Update</button>
                            <button class="btn btn-small btn-info" onclick="openSMSForCourier(${courier.courier_id})">SMS</button>
                        </td>
                    </tr>
                `).join('');
                document.getElementById('couriers-table').innerHTML = html;
            }

            // Still attempt to fetch live data to keep UI up-to-date
            fetch('/courier_Db/management_api.php?action=get_agent_couriers')
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data) {
                        couriersData = result.data;
                        if (result.data.length === 0) {
                            document.getElementById('couriers-table').innerHTML = `
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #999;">No couriers assigned.</td>
                                </tr>
                            `;
                            return;
                        }
                        const html = result.data.map(courier => `
                            <tr>
                                <td><strong>${courier.tracking_number}</strong></td>
                                <td>${courier.customer_name || 'N/A'}</td>
                                <td>${courier.courier_type}</td>
                                <td>${courier.origin} → ${courier.destination}</td>
                                <td><span class="badge badge-${courier.status === 'Delivered' ? 'success' : courier.status === 'In Transit' ? 'info' : courier.status === 'Cancelled' ? 'cancelled' : 'warning'}">${courier.status}</span></td>
                                <td>${courier.delivery_date}</td>
                                <td>
                                    <button class="btn btn-small btn-warning" onclick="updateCourierStatus(${courier.courier_id})">Update</button>
                                    <button class="btn btn-small btn-info" onclick="openSMSForCourier(${courier.courier_id})">SMS</button>
                                </td>
                            </tr>
                        `).join('');
                        document.getElementById('couriers-table').innerHTML = html;
                    } else if (!result.success) {
                        console.error('Agent API error:', result.error);
                        // Keep existing table (possibly initial data) but show console error
                    }
                })
                .catch(error => {
                    console.error('Error loading couriers:', error);
                    // Keep any preloaded data visible; only replace table if no initial data
                    if (!initialAssignedCouriers || initialAssignedCouriers.length === 0) {
                        document.getElementById('couriers-table').innerHTML = `<tr><td colspan="7" style="text-align: center; color: red;">Error loading data</td></tr>`;
                    }
                });
        }
        
        // Track any courier by tracking number
        function trackAnyCourier(event) {
            event.preventDefault();
            const trackingNumber = document.getElementById('universal-tracking-number').value.trim();
            const resultDiv = document.getElementById('universal-tracking-result');
            
            if (!trackingNumber) {
                resultDiv.innerHTML = '<div class="alert alert-danger">Please enter a tracking number</div>';
                return false;
            }
            
            resultDiv.innerHTML = '<div style="color: #666;">Searching for tracking number...</div>';
            
            fetch('/courier_Db/track_shipment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tracking_number: trackingNumber })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success && result.data) {
                    const shipment = result.data;
                    const statusColor = shipment.status === 'Delivered' ? '#28a745' : 
                                       shipment.status === 'In Transit' ? '#17a2b8' : 
                                       shipment.status === 'Cancelled' ? '#a71d2a' : '#ffc107';
                    
                    resultDiv.innerHTML = `
                        <div style="background:#f8f9fa; border-left:4px solid ${statusColor}; padding:20px; border-radius:5px;">
                            <h3 style="margin:0 0 15px; color:#333;">Shipment Found</h3>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                                <div>
                                    <strong>Tracking Number:</strong> ${shipment.tracking_number}
                                </div>
                                <div>
                                    <strong>Status:</strong> <span style="color:${statusColor}; font-weight:600;">${shipment.status}</span>
                                </div>
                                <div>
                                    <strong>Customer:</strong> ${shipment.customer_name || 'N/A'}
                                </div>
                                <div>
                                    <strong>Courier Type:</strong> ${shipment.courier_type}
                                </div>
                                <div>
                                    <strong>Origin:</strong> ${shipment.origin}
                                </div>
                                <div>
                                    <strong>Destination:</strong> ${shipment.destination}
                                </div>
                                <div>
                                    <strong>Delivery Date:</strong> ${shipment.delivery_date || 'N/A'}
                                </div>
                                <div>
                                    <strong>Source:</strong> <span style="background:#e8f4f8; padding:4px 8px; border-radius:3px; font-size:0.9em;">${shipment.source || 'Internal'}</span>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `<div class="alert alert-danger">${result.error || 'Shipment not found'}</div>`;
                }
            })
            .catch(error => {
                console.error('Tracking error:', error);
                resultDiv.innerHTML = '<div class="alert alert-danger">Error fetching shipment data. Please try again.</div>';
            });
            
            return false;
        }
        
        // Load customers for add-courier form
        function loadCustomersForSelect() {
            fetch('/courier_Db/management_api.php?action=get_customers')
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data && result.data.length > 0) {
                        customersData = result.data;
                        const options = result.data.map(customer => 
                            `<option value="${customer.customer_id}">${customer.full_name} (${customer.email})</option>`
                        ).join('');
                        document.getElementById('customer-select').innerHTML = '<option value="">Select Customer</option>' + options;
                    }
                })
                .catch(error => console.error('Error loading customers:', error));
        }
        
        // Update customer phone when selected
        function updateCustomerPhone() {
            const customerId = document.querySelector('[name="customer_id"]').value;
            const customer = customersData.find(c => c.customer_id == customerId);
            if (customer) {
                document.getElementById('customer-phone').value = customer.phone || 'N/A';
            }
        }
        
        // Add new courier
        function addCourier(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            
            // Get customer phone for SMS template
            const customerId = formData.get('customer_id');
            const customer = customersData.find(c => c.customer_id == customerId);
            const customerPhone = customer ? customer.phone : '';
            
            const data = Object.fromEntries(formData);
            data.customer_phone = customerPhone;
            data.agent_id = <?php echo $agent_id; ?>;
            
            fetch('/courier_Db/management_api.php?action=add_courier', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('✓ Bill created successfully!');
                    event.target.reset();
                    loadAssignedCouriers();
                } else {
                    alert('Error: ' + result.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to create bill');
            });
        }
        
        // Load couriers for delivery status SMS
        function loadCouriersForDeliveryStatus() {
            fetch('/courier_Db/management_api.php?action=get_agent_couriers')
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data && result.data.length > 0) {
                        couriersData = result.data;
                        const options = result.data.map(courier => 
                            `<option value="${courier.courier_id}">${courier.tracking_number} - ${courier.customer_name}</option>`
                        ).join('');
                        document.getElementById('delivery-courier-select').innerHTML = '<option value="">Select Courier</option>' + options;
                    }
                })
                .catch(error => console.error('Error loading couriers:', error));
        }
        
        // Update delivery info when courier is selected
        function updateDeliveryInfo() {
            const courierId = document.getElementById('delivery-courier-select').value;
            const courier = couriersData.find(c => c.courier_id == courierId);
            if (courier) {
                document.getElementById('delivery-customer-phone').value = courier.customer_phone || 'N/A';
                document.getElementById('delivery-status').value = courier.status;
                
                // Auto-generate message
                const message = `Hi ${courier.customer_name}, your package (${courier.tracking_number}) is currently ${courier.status.toLowerCase()}. Expected delivery: ${courier.delivery_date}. Track your order anytime. Thank you!`;
                document.getElementById('delivery-message').value = message;
            }
        }
        
        // Send from-to SMS
        function sendFromToSMS(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            const data = Object.fromEntries(formData);
            
            // Convert to_phone to phone for API compatibility
            data.phone = data.to_phone;
            delete data.to_phone;
            delete data.from_phone; // Remove from_phone as API doesn't use it
            
            fetch('/courier_Db/management_api.php?action=send_sms', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                const alertDiv = document.getElementById('sms-alert');
                if (result.success) {
                    alertDiv.className = 'alert alert-success';
                    alertDiv.textContent = '✓ SMS sent successfully!';
                    alertDiv.style.display = 'block';
                    event.target.reset();
                    setTimeout(() => alertDiv.style.display = 'none', 3000);
                } else {
                    alertDiv.className = 'alert alert-danger';
                    alertDiv.textContent = '✗ Error: ' + result.error;
                    alertDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                const alertDiv = document.getElementById('sms-alert');
                alertDiv.className = 'alert alert-danger';
                alertDiv.textContent = '✗ Failed to send SMS';
                alertDiv.style.display = 'block';
            });
        }
        
        // Send delivery status SMS
        function sendDeliveryStatusSMS(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            const data = Object.fromEntries(formData);
            
            // Get customer phone
            const customerPhone = document.getElementById('delivery-customer-phone').value;
            data.phone = customerPhone;
            
            fetch('/courier_Db/management_api.php?action=send_sms', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                const alertDiv = document.getElementById('sms-alert');
                if (result.success) {
                    alertDiv.className = 'alert alert-success';
                    alertDiv.textContent = '✓ Status SMS sent to customer!';
                    alertDiv.style.display = 'block';
                    setTimeout(() => alertDiv.style.display = 'none', 3000);
                } else {
                    alertDiv.className = 'alert alert-danger';
                    alertDiv.textContent = '✗ Error: ' + result.error;
                    alertDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                const alertDiv = document.getElementById('sms-alert');
                alertDiv.className = 'alert alert-danger';
                alertDiv.textContent = '✗ Failed to send SMS';
                alertDiv.style.display = 'block';
            });
        }
        
        // Update courier status
        function updateCourierStatus(courierId) {
            const currentCourier = couriersData.find(c => c.courier_id == courierId);
            const newStatus = prompt(`Update status for ${currentCourier.tracking_number}:\n\nCurrent: ${currentCourier.status}\n\nNew Status (Pending, In Transit, Delivered):`, currentCourier.status);
            
            if (newStatus && newStatus !== currentCourier.status) {
                fetch('/courier_Db/management_api.php?action=update_courier', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ courier_id: courierId, status: newStatus })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert('✓ Status updated!');
                        loadAssignedCouriers();
                    } else {
                        alert('Error: ' + result.error);
                    }
                });
            }
        }
        
        // Open SMS for specific courier
        function openSMSForCourier(courierId) {
            const courier = couriersData.find(c => c.courier_id == courierId);
            if (courier) {
                document.getElementById('delivery-courier-select').value = courierId;
                updateDeliveryInfo();
                switchTab('send-sms');
            }
        }
        
        // Load recent activity
        function loadRecentActivity() {
            fetch('/courier_Db/management_api.php?action=get_agent_couriers')
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data && result.data.length > 0) {
                        const html = result.data.slice(0, 10).map(courier => `
                            <tr>
                                <td><strong>${courier.tracking_number}</strong></td>
                                <td>${courier.customer_name || 'N/A'}</td>
                                <td><span class="badge badge-${courier.status === 'Delivered' ? 'success' : courier.status === 'In Transit' ? 'info' : courier.status === 'Cancelled' ? 'cancelled' : 'warning'}">${courier.status}</span></td>
                                <td>${courier.delivery_date}</td>
                                <td>${courier.updated_at || 'N/A'}</td>
                            </tr>
                        `).join('');
                        document.getElementById('recent-activity').innerHTML = html;
                    } else {
                        document.getElementById('recent-activity').innerHTML = `<tr><td colspan="5" style="text-align: center; color: #999;">No couriers found.</td></tr>`;
                    }
                })
                .catch(error => console.error('Error loading activity:', error));
        }
        
        // Download branch report
        function downloadBranchReport() {
            const status = document.getElementById('report-status-filter').value;
            const url = status ? 
                `/courier_Db/management_api.php?action=download_report&status=${encodeURIComponent(status)}` :
                '/courier_Db/management_api.php?action=download_report';
            
            window.location.href = url;
        }
        
        // Initial load
        document.addEventListener('DOMContentLoaded', () => {
            loadAssignedCouriers();
            loadCustomersForSelect();
            loadCouriersForDeliveryStatus();
            // regenerate message if status changed manually
            const statusEl = document.getElementById('delivery-status');
            if (statusEl) {
                statusEl.addEventListener('change', function(){
                    const courierId = document.getElementById('delivery-courier-select').value;
                    const courier = couriersData.find(c => c.courier_id == courierId);
                    const status = this.value || (courier ? courier.status : 'Pending');
                    if (courier) {
                        const msg = `Hi ${courier.customer_name}, your package (${courier.tracking_number}) is currently ${status.toLowerCase()}. Expected delivery: ${courier.delivery_date}. Track your order anytime. Thank you!`;
                        document.getElementById('delivery-message').value = msg;
                    }
                });
            }
        });
    </script>
</body>
</html>
