<?php
declare(strict_types=1);

// SMS Management Dashboard - Advanced logging and analytics
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_functions.php';

// Require admin or agent role
if (!auth_is_logged_in()) {
    header('Location: /courier_Db/auth/login.php');
    exit;
}

$user = auth_user();
if (!in_array($user['role'], ['admin', 'agent'])) {
    header('Location: /courier_Db/index.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Management - Advanced Logging & Analytics</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        
        .navbar h1 { font-size: 1.8em; margin: 0; }
        .navbar p { opacity: 0.9; margin: 5px 0 0 0; }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            text-transform: uppercase;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid white;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 30px 20px; }
        
        /* Analytics Cards */
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-left: 4px solid #667eea;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }
        
        .stat-card h3 {
            color: #999;
            font-size: 0.9em;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-sub {
            font-size: 0.85em;
            color: #999;
        }
        
        .stat-card.delivered { border-left-color: #10b981; }
        .stat-card.delivered .stat-number { color: #10b981; }
        
        .stat-card.failed { border-left-color: #ef4444; }
        .stat-card.failed .stat-number { color: #ef4444; }
        
        .stat-card.pending { border-left-color: #f59e0b; }
        .stat-card.pending .stat-number { color: #f59e0b; }
        
        .stat-card.rate { border-left-color: #8b5cf6; }
        .stat-card.rate .stat-number { color: #8b5cf6; }
        
        /* Filters Section */
        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .filters-section h3 {
            margin-bottom: 20px;
            color: #333;
            font-size: 1.1em;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-size: 0.9em;
            color: #666;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.9em;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9em;
            font-weight: 600;
            transition: 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-secondary {
            background: #f3f4f6;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e5e7eb;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        #smsTable {
            width: 100%;
            border-collapse: collapse;
        }
        
        #smsTable thead {
            background: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
        }
        
        #smsTable th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            font-size: 0.9em;
        }
        
        #smsTable td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        /* Status Badges */
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            text-align: center;
        }
        
        .badge-delivered {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-failed {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .badge-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .badge-sent {
            background: #dbeafe;
            color: #0c2d6b;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8em;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .btn-view {
            background: #667eea;
            color: white;
        }
        
        .btn-view:hover {
            background: #5568d3;
        }
        
        .btn-resend {
            background: #10b981;
            color: white;
        }
        
        .btn-resend:hover {
            background: #059669;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        
        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.5em;
            color: #333;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 1.5em;
            cursor: pointer;
            color: #999;
        }
        
        .close-btn:hover {
            color: #333;
        }
        
        .modal-body {
            margin: 20px 0;
        }
        
        .detail-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .detail-label {
            font-weight: 600;
            color: #666;
            min-width: 150px;
            width: 30%;
        }
        
        .detail-value {
            color: #333;
            flex: 1;
            word-break: break-all;
        }
        
        .detail-value code {
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        
        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }
        
        /* Charts */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .chart-container h3 {
            margin-bottom: 20px;
            color: #333;
            font-size: 1.1em;
        }
        
        canvas {
            max-width: 100%;
        }
        
        /* Loading state */
        .loading {
            display: none;
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .loading.active {
            display: block;
        }
        
        .spinner {
            border: 4px solid #f3f4f6;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* DataTables customization */
        .dataTables_wrapper {
            padding: 0 !important;
        }
        
        .dataTables_filter, .dataTables_info, .dataTables_paginate {
            padding: 15px 20px !important;
        }
        
        .dataTables_paginate a.paginate_button.current {
            background: #667eea !important;
            border: 1px solid #667eea !important;
            color: white !important;
        }
        
        .dataTables_paginate a.paginate_button:hover {
            background: #f3f4f6 !important;
            border: 1px solid #ddd !important;
        }
        
        @media (max-width: 768px) {
            .analytics-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            #smsTable {
                font-size: 0.9em;
            }
            
            #smsTable th, #smsTable td {
                padding: 10px 8px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <div class="navbar">
        <div>
            <h1>SMS Management</h1>
            <p>Advanced logging and analytics</p>
        </div>
        <div class="user-info">
            <div class="user-badge"><?php echo strtoupper($user['role']); ?></div>
            <a href="/courier_Db/auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Analytics Overview -->
        <div class="analytics-grid" id="analyticsGrid">
            <div class="stat-card">
                <h3>Total SMS</h3>
                <div class="stat-number" id="totalSMS">0</div>
                <div class="stat-sub">All time</div>
            </div>
            <div class="stat-card delivered">
                <h3>Delivered</h3>
                <div class="stat-number" id="deliveredSMS">0</div>
                <div class="stat-sub">Successfully sent</div>
            </div>
            <div class="stat-card failed">
                <h3>Failed</h3>
                <div class="stat-number" id="failedSMS">0</div>
                <div class="stat-sub">Delivery failed</div>
            </div>
            <div class="stat-card pending">
                <h3>Pending</h3>
                <div class="stat-number" id="pendingSMS">0</div>
                <div class="stat-sub">Awaiting delivery</div>
            </div>
            <div class="stat-card rate">
                <h3>Delivery Rate</h3>
                <div class="stat-number" id="deliveryRate">0%</div>
                <div class="stat-sub">Success percentage</div>
            </div>
        </div>
        
        <!-- Filters Section -->
        <div class="filters-section">
            <h3>Advanced Filters & Search</h3>
            <div class="filter-grid">
                <div class="filter-group">
                    <label>Status</label>
                    <select id="filterStatus">
                        <option value="">All Statuses</option>
                        <option value="delivered">Delivered</option>
                        <option value="failed">Failed</option>
                        <option value="pending">Pending</option>
                        <option value="sent">Sent</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Phone Number</label>
                    <input type="text" id="filterPhone" placeholder="Search by phone...">
                </div>
                <div class="filter-group">
                    <label>Message Content</label>
                    <input type="text" id="filterMessage" placeholder="Search in message...">
                </div>
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" id="filterStartDate">
                </div>
                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" id="filterEndDate">
                </div>
                <div class="filter-buttons">
                    <button class="btn btn-primary" onclick="applyFilters()">Apply Filters</button>
                    <button class="btn btn-secondary" onclick="resetFilters()">Reset</button>
                    <button class="btn btn-success" onclick="exportReport()">Export CSV</button>
                </div>
            </div>
        </div>
        
        <!-- SMS Table -->
        <div class="table-container">
            <table id="smsTable" class="display">
                <thead>
                    <tr>
                        <th>SMS ID</th>
                        <th>Phone</th>
                        <th>Message Preview</th>
                        <th>Status</th>
                        <th>Sender</th>
                        <th>Sent At</th>
                        <th>Retries</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="smsTableBody">
                </tbody>
            </table>
        </div>
        
        <!-- Charts Section -->
        <div class="charts-grid" id="chartsGrid" style="display:none;">
            <div class="chart-container">
                <h3>Status Distribution</h3>
                <canvas id="statusChart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Daily SMS Trend</h3>
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- SMS Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>SMS Details</h2>
                <button class="close-btn" onclick="closeModal('detailsModal')">&times;</button>
            </div>
            <div class="modal-body" id="detailsContent">
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('detailsModal')">Close</button>
                <button class="btn btn-danger" id="resendBtn" onclick="resendSMS()">Resend</button>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script>
        let dataTable;
        let currentSMSId = null;
        let statusChart, trendChart;
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            initializeDataTable();
            loadAnalytics();
            loadSMSLogs();
        });
        
        // Initialize DataTable
        function initializeDataTable() {
            dataTable = $('#smsTable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[5, 'desc']],
                columnDefs: [
                    { orderable: false, targets: [7] }
                ]
            });
        }
        
        // Load Analytics
        function loadAnalytics() {
            const filters = getFilterValues();
            
            fetch('/courier_Db/management_api.php?action=get_sms_analytics', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(filters)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success && res.data) {
                    const data = res.data;
                    document.getElementById('totalSMS').textContent = data.total_sms || 0;
                    document.getElementById('deliveredSMS').textContent = data.delivered || 0;
                    document.getElementById('failedSMS').textContent = data.failed || 0;
                    document.getElementById('pendingSMS').textContent = data.pending || 0;
                    document.getElementById('deliveryRate').textContent = (data.delivery_rate || 0) + '%';
                }
            });
        }
        
        // Load SMS Logs
        function loadSMSLogs() {
            const filters = getFilterValues();
            
            fetch('/courier_Db/management_api.php?action=get_sms_logs_advanced', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(filters)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success && res.data) {
                    renderSMSTable(res.data);
                    if (dataTable) {
                        dataTable.destroy();
                        initializeDataTable();
                    }
                }
            })
            .catch(err => console.error('Error:', err));
        }
        
        // Render SMS Table
        function renderSMSTable(logs) {
            const tbody = document.getElementById('smsTableBody');
            tbody.innerHTML = logs.map(log => {
                const statusBadgeClass = `badge-${log.message_status}`;
                const messagePreview = log.message.substring(0, 40) + (log.message.length > 40 ? '...' : '');
                const senderDisplay = log.sender_type === 'admin' ? 'System' : `Agent #${log.sender_id}`;
                
                return `<tr>
                    <td><code>#${log.sms_id}</code></td>
                    <td>${log.recipient_phone}</td>
                    <td>${messagePreview}</td>
                    <td><span class="badge ${statusBadgeClass}">${log.message_status.toUpperCase()}</span></td>
                    <td>${senderDisplay}</td>
                    <td>${new Date(log.sent_at).toLocaleString()}</td>
                    <td><strong>${log.retry_count}</strong></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-sm btn-view" onclick="viewDetails(${log.sms_id})">View</button>
                            ${log.message_status === 'failed' && '<?php echo $user["role"] === "admin" ? "1" : "0"; ?>' === '1' ? 
                                `<button class="btn-sm btn-resend" onclick="prepareResend(${log.sms_id})">Resend</button>` : 
                                ''}
                        </div>
                    </td>
                </tr>`;
            }).join('');
        }
        
        // Get Filter Values
        function getFilterValues() {
            return {
                status: document.getElementById('filterStatus').value,
                phone: document.getElementById('filterPhone').value,
                message: document.getElementById('filterMessage').value,
                start_date: document.getElementById('filterStartDate').value,
                end_date: document.getElementById('filterEndDate').value
            };
        }
        
        // Apply Filters
        function applyFilters() {
            loadAnalytics();
            loadSMSLogs();
        }
        
        // Reset Filters
        function resetFilters() {
            document.getElementById('filterStatus').value = '';
            document.getElementById('filterPhone').value = '';
            document.getElementById('filterMessage').value = '';
            document.getElementById('filterStartDate').value = '';
            document.getElementById('filterEndDate').value = '';
            applyFilters();
        }
        
        // View SMS Details
        function viewDetails(smsId) {
            fetch('/courier_Db/management_api.php?action=get_sms_details', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ sms_id: smsId })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success && res.data) {
                    currentSMSId = smsId;
                    const sms = res.data;
                    const detailsHtml = `
                        <div class="detail-row">
                            <div class="detail-label">SMS ID:</div>
                            <div class="detail-value">#${sms.sms_id}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Status:</div>
                            <div class="detail-value"><span class="badge badge-${sms.message_status}">${sms.message_status.toUpperCase()}</span></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Recipient:</div>
                            <div class="detail-value">${sms.recipient_phone}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Sender:</div>
                            <div class="detail-value">${sms.sender_type} #${sms.sender_id}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Message:</div>
                            <div class="detail-value">${sms.message}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Gateway Response:</div>
                            <div class="detail-value"><code>${sms.gateway_response || 'N/A'}</code></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Cost:</div>
                            <div class="detail-value">$${parseFloat(sms.sms_cost).toFixed(2)}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Retry Count:</div>
                            <div class="detail-value">${sms.retry_count}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Sent At:</div>
                            <div class="detail-value">${new Date(sms.sent_at).toLocaleString()}</div>
                        </div>
                    `;
                    
                    document.getElementById('detailsContent').innerHTML = detailsHtml;
                    
                    // Show/hide resend button based on admin role and status
                    const resendBtn = document.getElementById('resendBtn');
                    resendBtn.style.display = (sms.message_status === 'failed' && '<?php echo $user["role"] === "admin" ? "1" : "0"; ?>' === '1') ? 'block' : 'none';
                    
                    openModal('detailsModal');
                }
            });
        }
        
        // Prepare Resend
        function prepareResend(smsId) {
            currentSMSId = smsId;
            resendSMS();
        }
        
        // Resend SMS
        function resendSMS() {
            if (!currentSMSId) return;
            
            if (!confirm('Are you sure you want to resend this SMS?')) return;
            
            fetch('/courier_Db/management_api.php?action=resend_sms', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ sms_id: currentSMSId })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert('SMS resent successfully.');
                    closeModal('detailsModal');
                    loadSMSLogs();
                } else {
                    alert('Error: ' + res.error);
                }
            });
        }
        
        // Export Report
        function exportReport() {
            const filters = getFilterValues();
            const query = new URLSearchParams(filters).toString();
            window.location.href = `/courier_Db/management_api.php?action=export_sms_report&${query}`;
        }
        
        // Modal Functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        // Auto-refresh every 30 seconds
        setInterval(function() {
            loadAnalytics();
            loadSMSLogs();
        }, 30000);
    </script>
</body>
</html>
