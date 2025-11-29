<?php
/**
 * Courier Database Dashboard
 * Main entry point for the web interface
 */

// If you want the public frontend to be the site root, redirect here.
// This ensures visiting http://localhost/courier_Db shows the frontend landing page.
// Admin pages remain available via their direct URLs (admin.php, dashboards/, auth/...).
header('Location: /courier_Db/front%20end/index.html');
exit;

// Load environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

// Include the database connection class
require_once(__DIR__ . '/config/config.php');
// Include auth helpers
require_once(__DIR__ . '/includes/auth_functions.php');

try {
    $conn = \Config\Database::getConnection();
    
    // Get all tables
    $sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = :db_name ORDER BY TABLE_NAME";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['db_name' => getenv('DB_NAME')]);
    $tables = $stmt->fetchAll();
    
    // Get action
    $action = $_GET['action'] ?? 'dashboard';
    $table = $_GET['table'] ?? null;
    
} catch (\Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Database Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        header {
            background: #ffffff;
            color: #222;
            padding: 24px 30px;
            text-align: left;
            border-bottom: 1px solid #e6e9ef;
        }

        header h1 {
            font-size: 1.6em;
            margin: 0 0 6px 0;
            color: #111827;
        }

        header p {
            font-size: 0.95em;
            color: #6b7280;
            margin: 0;
        }
        
        .content {
            display: flex;
            min-height: 500px;
        }
        
        .sidebar {
            width: 250px;
            background: #f8f9fa;
            border-right: 1px solid #dee2e6;
            padding: 20px;
            overflow-y: auto;
        }
        
        .sidebar h3 {
            color: #667eea;
            font-size: 1.1em;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        
        .nav-item {
            display: block;
            padding: 12px 15px;
            margin-bottom: 8px;
            background: white;
            border: 1px solid #edf2f7;
            border-radius: 6px;
            text-decoration: none;
            color: #111827;
            transition: all 0.18s ease;
            cursor: pointer;
            box-shadow: none;
        }

        .nav-item:hover {
            background: #eef2ff;
            color: #0f172a;
            border-color: #e6eefc;
        }

        .nav-item.active {
            background: #eef2ff;
            color: #0f172a;
            border-color: #c7d2fe;
            font-weight: 700;
        }
        
        .main {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 2em;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            opacity: 0.9;
            font-size: 0.9em;
        }
        
        .section {
            display: none;
        }
        
        .section.active {
            display: block;
            animation: fadeIn 0.3s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .badge-primary {
            background: #667eea;
            color: white;
        }
        
        .badge-success {
            background: #28a745;
            color: white;
        }
        
        .badge-warning {
            background: #ffc107;
            color: black;
        }
        
        .badge-danger {
            background: #dc3545;
            color: white;
        }
        
        .badge-info {
            background: #17a2b8;
            color: white;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-right: 10px;
        }
        
        .btn:hover {
            background: #764ba2;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-small {
            padding: 5px 10px;
            font-size: 0.85em;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .empty-state svg {
            width: 100px;
            height: 100px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #666;
            border-top: 1px solid #dee2e6;
            font-size: 0.9em;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .no-data {
            text-align: center;
            padding: 30px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Courier Database Dashboard</h1>
            <p>Manage and view your courier database</p>
            <div style="position:absolute;top:18px;right:20px;color:#0f172a;">
                <?php if (auth_is_logged_in()): $u = auth_user(); ?>
                    <span>Welcome, <?php echo htmlspecialchars($u['full_name'] ?? $u['username']); ?> (<?php echo htmlspecialchars($u['role']); ?>)</span>
                    <a href="/courier_Db/auth/logout.php" style="color:#0b5cff;margin-left:10px">Logout</a>
                <?php else: ?>
                    <a href="/courier_Db/auth/login.php" style="color:#0b5cff;margin-left:10px">Login</a>
                    <a href="/courier_Db/auth/signup.php" style="color:#0b5cff;margin-left:10px">Sign up</a>
                <?php endif; ?>
            </div>
        </header>
        
        <div class="content">
            <div class="sidebar">
                <h3>Navigation</h3>
                <a href="?action=dashboard" class="nav-item <?php echo $action === 'dashboard' ? 'active' : ''; ?>" onclick="showSection('dashboard')">
                    Dashboard
                </a>
                <a href="?action=browser" class="nav-item <?php echo $action === 'browser' ? 'active' : ''; ?>" onclick="showSection('browser')">
                    Database Browser
                </a>
                
                <h3 style="margin-top: 30px;">Tables</h3>
                <?php foreach ($tables as $tbl): ?>
                    <a href="?action=table&table=<?php echo urlencode($tbl['TABLE_NAME']); ?>" class="nav-item <?php echo ($action === 'table' && $table === $tbl['TABLE_NAME']) ? 'active' : ''; ?>" onclick="showSection('table-view')">
                        <?php echo htmlspecialchars($tbl['TABLE_NAME']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <div class="main">
                <!-- Dashboard Section -->
                <div id="dashboard" class="section <?php echo $action === 'dashboard' ? 'active' : ''; ?>">
                    <h2>Database Overview</h2>
                    <div class="stats" id="stats-container"></div>
                    <h3 style="margin-top: 30px;">Quick Stats</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Table Name</th>
                                <th>Records</th>
                                <th>Columns</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="table-stats"></tbody>
                    </table>
                </div>
                
                <!-- Browser Section -->
                <div id="browser" class="section <?php echo $action === 'browser' ? 'active' : ''; ?>">
                    <h2>Database Browser</h2>
                    <p>Select a table from the sidebar to view its contents.</p>
                </div>
                
                <!-- Table View Section -->
                <div id="table-view" class="section <?php echo $action === 'table' ? 'active' : ''; ?>">
                    <div id="table-content"></div>
                </div>
            </div>
        </div>
        
        <footer>
            <p>Courier Database Management System | PHP 8.2 | MySQL | Last Updated: <?php echo date('Y-m-d H:i:s'); ?></p>
        </footer>
    </div>
    
    <script>
        // Load table statistics
        function loadTableStats() {
            fetch('api.php?action=get_tables')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const statsHtml = data.tables.map(table => `
                            <div class="stat-card">
                                <h3>${table.count}</h3>
                                <p>${table.name}</p>
                            </div>
                        `).join('');
                        document.getElementById('stats-container').innerHTML = statsHtml;
                        
                        const tableStatsHtml = data.tables.map(table => `
                            <tr>
                                <td><strong>${table.name}</strong></td>
                                <td><span class="badge badge-info">${table.count}</span></td>
                                <td><span class="badge badge-primary">${table.columns}</span></td>
                                <td><a href="?action=table&table=${table.name}" class="btn btn-small">View</a></td>
                            </tr>
                        `).join('');
                        document.getElementById('table-stats').innerHTML = tableStatsHtml;
                    }
                });
        }
        
        // Show section
        function showSection(section) {
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            document.getElementById(section).classList.add('active');
        }
        
        // Load table view
        function loadTableView(tableName) {
            if (!tableName) return;
            
            fetch(`api.php?action=get_table&table=${encodeURIComponent(tableName)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = `<h2>Table: ${tableName}</h2>`;
                        
                        if (data.columns && data.columns.length > 0) {
                            html += `<div class="table-container">
                                <table>
                                    <thead>
                                        <tr>
                                            ${data.columns.map(col => `<th>${col.COLUMN_NAME}</th>`).join('')}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${data.rows.length > 0 ? 
                                            data.rows.map(row => `
                                                <tr>
                                                    ${Object.values(row).map(val => `<td>${val === null ? '<em>NULL</em>' : escapeHtml(val)}</td>`).join('')}
                                                </tr>
                                            `).join('') :
                                            `<tr><td colspan="${data.columns.length}" class="no-data">No records found</td></tr>`
                                        }
                                    </tbody>
                                </table>
                            </div>`;
                        }
                        
                        document.getElementById('table-content').innerHTML = html;
                    } else {
                        document.getElementById('table-content').innerHTML = `<div class="no-data">Error: ${data.error}</div>`;
                    }
                });
        }
        
        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadTableStats();
            
            const params = new URLSearchParams(window.location.search);
            if (params.get('action') === 'table' && params.get('table')) {
                loadTableView(params.get('table'));
            }
        });
    </script>
</body>
</html>
