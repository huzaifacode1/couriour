<?php
declare(strict_types=1);

// Customer Dashboard - Isolated view for customers only
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth_functions.php';

// Require login and customer role
if (!auth_is_logged_in() || (auth_user()['role'] ?? '') !== 'customer') {
    header('Location: /courier_Db/auth/publiclogin.php');
    exit;
}

$user = auth_user();
$customer_id = $user['id'];

try {
    $conn = \Config\Database::getConnection();

    // Get customer statistics
    $stmt = $conn->prepare('SELECT COUNT(*) as count FROM courier WHERE customer_id = :cid');
    $stmt->execute(['cid' => $customer_id]);
    $courierCount = $stmt->fetch()['count'];
    
    // Get status breakdown
    $stmt = $conn->prepare('SELECT status, COUNT(*) as count FROM courier WHERE customer_id = :cid GROUP BY status');
    $stmt->execute(['cid' => $customer_id]);
    $statusBreakdown = $stmt->fetchAll();
    
    // Count by status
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Elite Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
    
    <div class="container">
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Shipments</h3>
                <div class="number"><?php echo $courierCount; ?></div>
            </div>
            <div class="stat-card pending">
                <h3>Pending</h3>
                <div class="number"><?php echo $pendingCount; ?></div>
            </div>
            <div class="stat-card transit">
                <h3>In Transit</h3>
                <div class="number"><?php echo $inTransitCount; ?></div>
            </div>
            <div class="stat-card delivered">
                <h3>Delivered</h3>
                <div class="number"><?php echo $deliveredCount; ?></div>
            </div>
        </div>
        
        <!-- Tabbed Interface -->
        <div class="tabs-container">
            <div class="tabs-header">
                <button class="tab-btn active" onclick="switchTab('track-shipment')">Track Consignment</button>
                <button class="tab-btn" onclick="switchTab('all-shipments')">View All Shipments</button>
                <button class="tab-btn" onclick="switchTab('messages')">Messages</button>
                <button class="tab-btn" onclick="switchTab('profile')">My Profile</button>
            </div>
            
            <!-- Tab 1: Track Consignment -->
            <div id="track-shipment" class="tab-content active">
                <h2>Track Your Consignment</h2>
                <p style="margin-bottom: 20px; color: #666;">Enter your tracking number to view detailed shipment status and information.</p>
                
                <div class="search-box">
                    <input 
                        type="text" 
                        id="tracking-search" 
                        placeholder="Enter tracking number (e.g., TRK-001-2025)" 
                        onkeyup="searchTracking()"
                    >
                </div>
                
                <div id="tracking-result"></div>
            </div>
            
            <!-- Tab 2: All Shipments -->
            <div id="all-shipments" class="tab-content">
                <h2>All My Shipments</h2>
                <p style="margin-bottom: 15px; color: #666;">View detailed information about all your shipments</p>
                
                <div class="search-box">
                    <input 
                        type="text" 
                        id="shipment-search" 
                        placeholder="Search by tracking number, origin, or destination..." 
                        onkeyup="filterShipments()"
                    >
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Type</th>
                            <th>Origin → Destination</th>
                            <th>Status</th>
                            <th>Delivery Date</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="couriers-table">
                        <tr>
                            <td colspan="7" style="text-align: center; color: #999;">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Tab 3: Profile -->
            <div id="profile" class="tab-content">
                <h2>My Profile</h2>
                <table style="margin-top: 20px;">
                    <tr>
                        <th style="width: 30%;">Field</th>
                        <th style="width: 70%;">Value</th>
                    </tr>
                    <tr>
                        <td><strong>Full Name</strong></td>
                        <td><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email</strong></td>
                        <td><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Phone</strong></td>
                        <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total Shipments</strong></td>
                        <td><?php echo $courierCount; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Delivered</strong></td>
                        <td><?php echo $deliveredCount; ?></td>
                    </tr>
                    <tr>
                        <td><strong>In Transit</strong></td>
                        <td><?php echo $inTransitCount; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Pending</strong></td>
                        <td><?php echo $pendingCount; ?></td>
                    </tr>
                </table>
            </div>
            
            <!-- Tab 4: Messages -->
            <div id="messages" class="tab-content">
                <h2>Messages</h2>
                <p style="margin-bottom: 15px; color: #666;">Messages sent to your phone by the admin or agents.</p>
                <div id="messages-list">
                    <div class="empty-state">Loading messages...</div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Global data storage
        let allShipments = [];
        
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
            event.target.classList.add('active');
            
            // Load data based on tab
            if (tabName === 'all-shipments') {
                loadAllShipments();
            }
            // Load messages when tab selected
            if (tabName === 'messages') {
                loadUserMessages();
            }
        }
        
        // Load all shipments
        function loadAllShipments() {
            fetch('/courier_Db/management_api.php?action=get_customer_couriers')
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data && result.data.length > 0) {
                        allShipments = result.data;
                        displayShipments(allShipments);
                    } else {
                        document.getElementById('couriers-table').innerHTML = `
                            <tr>
                                <td colspan="7" style="text-align: center; color: #999;">No shipments found.</td>
                            </tr>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading shipments:', error);
                    document.getElementById('couriers-table').innerHTML = `
                        <tr>
                            <td colspan="7" style="text-align: center; color: red;">Error loading data</td>
                        </tr>
                    `;
                });
        }
        
        // Display shipments in table
        function displayShipments(shipments) {
            if (shipments.length === 0) {
                document.getElementById('couriers-table').innerHTML = `
                    <tr>
                        <td colspan="7" style="text-align: center; color: #999;">No shipments found.</td>
                    </tr>
                `;
                return;
            }
            
            const html = shipments.map(courier => `
                <tr>
                    <td><strong>${courier.tracking_number}</strong></td>
                    <td>${courier.courier_type}</td>
                    <td>${courier.origin} → ${courier.destination}</td>
                    <td><span class="badge badge-${courier.status === 'Delivered' ? 'success' : courier.status === 'In Transit' ? 'info' : 'warning'}">${courier.status}</span></td>
                    <td>${courier.delivery_date}</td>
                    <td>${courier.created_at || 'N/A'}</td>
                    <td><button class="btn btn-small" onclick="printShipment(${JSON.stringify(courier).replace(/"/g, '&quot;')})">Print</button></td>
                </tr>
            `).join('');
            document.getElementById('couriers-table').innerHTML = html;
        }
        
        // Search tracking number
        function searchTracking() {
            const searchTerm = document.getElementById('tracking-search').value.trim().toUpperCase();
            const resultDiv = document.getElementById('tracking-result');
            
            if (!searchTerm) {
                resultDiv.innerHTML = '';
                return;
            }
            
            // Fetch all shipments if not already loaded
            if (allShipments.length === 0) {
                fetch('/courier_Db/management_api.php?action=get_customer_couriers')
                    .then(response => response.json())
                    .then(result => {
                        if (result.success && result.data) {
                            allShipments = result.data;
                            findAndDisplayTracking(searchTerm, resultDiv);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            } else {
                findAndDisplayTracking(searchTerm, resultDiv);
            }
        }
        
        // Find and display tracking result
        function findAndDisplayTracking(searchTerm, resultDiv) {
            const shipment = allShipments.find(s => s.tracking_number.toUpperCase() === searchTerm);
            
            if (!shipment) {
                resultDiv.innerHTML = `
                    <div style="text-align: center; padding: 40px; color: #999;">
                        <h3>Shipment Not Found</h3>
                        <p>No shipment found with tracking number: <strong>${searchTerm}</strong></p>
                        <p style="margin-top: 10px; font-size: 0.9em;">Please check the tracking number and try again.</p>
                    </div>
                `;
                return;
            }
            
            // Display shipment details
            const statusColor = shipment.status === 'Delivered' ? '#28a745' : 
                               shipment.status === 'In Transit' ? '#17a2b8' : '#ffc107';
            
            const statusIcon = '';

            resultDiv.innerHTML = `
                <div class="shipment-detail" style="border-left-color: ${statusColor};">
                    <h3>Shipment Status: <span style="color: ${statusColor};">${shipment.status}</span></h3>
                    <p><span class="label">Tracking Number:</span> <strong>${shipment.tracking_number}</strong></p>
                    <p><span class="label">Type:</span> ${shipment.courier_type}</p>
                    <p><span class="label">From:</span> ${shipment.origin}</p>
                    <p><span class="label">To:</span> ${shipment.destination}</p>
                    <p><span class="label">Expected Delivery:</span> ${shipment.delivery_date}</p>
                    <p><span class="label">Created:</span> ${shipment.created_at || 'N/A'}</p>
                    <p><span class="label">Last Updated:</span> ${shipment.updated_at || 'N/A'}</p>
                    <div style="margin-top: 20px;">
                        <button class="btn" onclick="printShipmentDetailed('${shipment.tracking_number}', '${shipment.courier_type}', '${shipment.origin}', '${shipment.destination}', '${shipment.status}', '${shipment.delivery_date}')">Print Status</button>
                    </div>
                </div>
            `;
        }
        
        // Filter shipments by search
        function filterShipments() {
            const searchTerm = document.getElementById('shipment-search').value.trim().toUpperCase();
            
            if (!searchTerm) {
                displayShipments(allShipments);
                return;
            }
            
            const filtered = allShipments.filter(s => 
                s.tracking_number.toUpperCase().includes(searchTerm) ||
                s.origin.toUpperCase().includes(searchTerm) ||
                s.destination.toUpperCase().includes(searchTerm) ||
                s.courier_type.toUpperCase().includes(searchTerm)
            );
            
            displayShipments(filtered);
        }
        
        // Print shipment (simple table row)
        function printShipment(shipment) {
            const printWindow = window.open('', '', 'height=600,width=800');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Shipment ${shipment.tracking_number}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .container { max-width: 800px; margin: 0 auto; }
                        h1 { color: #333; text-align: center; border-bottom: 2px solid #17a2b8; padding-bottom: 10px; }
                        .detail { margin: 15px 0; }
                        .label { font-weight: bold; width: 150px; display: inline-block; }
                        .status { padding: 10px; border-radius: 5px; font-weight: bold; display: inline-block; }
                        .status-pending { background: #fff3cd; color: #856404; }
                        .status-transit { background: #d1ecf1; color: #0c5460; }
                        .status-delivered { background: #d4edda; color: #155724; }
                        .footer { margin-top: 30px; text-align: center; color: #999; font-size: 0.9em; }
                        @media print { body { background: white; } }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <h1>Shipment Status Report</h1>
                        <div class="detail">
                            <span class="label">Tracking Number:</span> <strong>${shipment.tracking_number}</strong>
                        </div>
                        <div class="detail">
                            <span class="label">Status:</span>
                            <span class="status status-${shipment.status.toLowerCase().replace(' ', '-')}">${shipment.status}</span>
                        </div>
                        <div class="detail">
                            <span class="label">Type:</span> ${shipment.courier_type}
                        </div>
                        <div class="detail">
                            <span class="label">Origin:</span> ${shipment.origin}
                        </div>
                        <div class="detail">
                            <span class="label">Destination:</span> ${shipment.destination}
                        </div>
                        <div class="detail">
                            <span class="label">Expected Delivery:</span> ${shipment.delivery_date}
                        </div>
                        <div class="detail">
                            <span class="label">Created:</span> ${shipment.created_at || 'N/A'}
                        </div>
                        <div class="detail">
                            <span class="label">Last Updated:</span> ${shipment.updated_at || 'N/A'}
                        </div>
                        <div class="footer">
                            <p>This is an automated report.</p>
                            <p>For more information, please visit your dashboard.</p>
                            <p><em>To print this document, use the browser's Print button (Ctrl+P or Cmd+P) or File > Print menu.</em></p>
                        </div>
                    </div>
                    <script>
                        // Auto-print disabled - user will print manually if needed
                        // Uncomment below to enable auto-print:
                        // window.print();
                        // window.onafterprint = function() { window.close(); }
                    ${'</'}script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }
        
        // Print shipment with detailed info
        function printShipmentDetailed(tracking, type, origin, destination, status, deliveryDate) {
            const printWindow = window.open('', '', 'height=600,width=800');
            const statusIcon = '';
            
            printWindow.document.write(`
                <html>
                <head>
                    <title>Shipment ${tracking}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; background: white; }
                        .container { max-width: 800px; margin: 0 auto; }
                        .header { 
                            border-bottom: 3px solid #17a2b8; 
                            padding-bottom: 15px;
                            margin-bottom: 30px;
                        }
                        h1 { color: #17a2b8; margin: 0; font-size: 28px; }
                        .tracking { color: #666; font-size: 18px; margin-top: 5px; }
                        .info-grid {
                            display: grid;
                            grid-template-columns: 1fr 1fr;
                            gap: 30px;
                            margin-bottom: 30px;
                        }
                        .info-section { }
                        .info-section h3 { color: #17a2b8; margin-top: 0; }
                        .info-row { margin: 10px 0; }
                        .label { font-weight: bold; color: #333; display: inline-block; min-width: 100px; }
                        .value { color: #666; }
                        .status-box { 
                            background: #f8f9fa; 
                            padding: 20px; 
                            border-radius: 8px;
                            text-align: center;
                            margin-bottom: 30px;
                        }
                        .status-text { 
                            font-size: 24px;
                            font-weight: bold;
                            color: ${status === 'Delivered' ? '#28a745' : status === 'In Transit' ? '#17a2b8' : '#ffc107'};
                        }
                        .footer { 
                            margin-top: 30px; 
                            text-align: center; 
                            color: #999; 
                            font-size: 0.9em;
                            border-top: 1px solid #eee;
                            padding-top: 15px;
                        }
                        @media print { body { background: white; } }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h1>Shipment Status Report</h1>
                            <div class="tracking">Tracking: <strong>${tracking}</strong></div>
                        </div>
                        
                        <div class="status-box">
                            <div class="status-text">${status.toUpperCase()}</div>
                        </div>
                        
                        <div class="info-grid">
                            <div class="info-section">
                                <h3>Shipment Details</h3>
                                <div class="info-row">
                                    <span class="label">Type:</span>
                                    <span class="value">${type}</span>
                                </div>
                                <div class="info-row">
                                    <span class="label">From:</span>
                                    <span class="value">${origin}</span>
                                </div>
                                <div class="info-row">
                                    <span class="label">To:</span>
                                    <span class="value">${destination}</span>
                                </div>
                            </div>
                            
                            <div class="info-section">
                                <h3>Timeline</h3>
                                <div class="info-row">
                                    <span class="label">Expected:</span>
                                    <span class="value">${deliveryDate}</span>
                                </div>
                                <div class="info-row">
                                    <span class="label">Printed:</span>
                                    <span class="value">${new Date().toLocaleDateString()}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="footer">
                            <p>This is an automated shipment status report.</p>
                            <p>For inquiries, please contact our support team or visit your dashboard.</p>
                            <p><em>To print this document, use the browser's Print button (Ctrl+P or Cmd+P) or File > Print menu.</em></p>
                            <p style="color: #ccc; font-size: 0.8em;">Generated on ${new Date().toLocaleString()}</p>
                        </div>
                    </div>
                    <script>
                        // Auto-print disabled - user will print manually if needed
                        // Uncomment below to enable auto-print:
                        // window.print();
                        // window.onafterprint = function() { window.close(); }
                    ${'</'}script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }
        
        // Load data on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadAllShipments();
        });

        // Load user messages (SMS) sent to this user's phone
        function loadUserMessages() {
            const container = document.getElementById('messages-list');
            container.innerHTML = '<div class="empty-state">Loading messages...</div>';

            fetch('/courier_Db/management_api.php?action=get_user_sms')
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data && result.data.length > 0) {
                        renderUserMessages(result.data);
                    } else {
                        container.innerHTML = '<div class="empty-state">No messages found.</div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading messages:', error);
                    container.innerHTML = '<div class="empty-state" style="color: red;">Failed to load messages.</div>';
                });
        }

        function renderUserMessages(logs) {
            const container = document.getElementById('messages-list');
            const html = logs.map(log => `
                <div class="section" style="margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <div style="font-weight:700; color:#17a2b8;">From: ${escapeHtml(log.sender_type)} ${log.sender_id ? ' (ID: ' + escapeHtml(log.sender_id) + ')' : ''}</div>
                        <div style="color:#999; font-size:0.9em;">${escapeHtml(log.sent_at)}</div>
                    </div>
                    <p style="margin-top:8px; color:#333; white-space:pre-wrap;">${escapeHtml(log.message)}</p>
                </div>
            `).join('');
            container.innerHTML = html;
        }

        // simple escape helper
        function escapeHtml(str) {
            if (!str && str !== 0) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    </script>
</body>
</html>
