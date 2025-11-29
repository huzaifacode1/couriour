<?php
declare(strict_types=1);

// Redirect to login based on user's last role or show selection page
session_start();
$lastRole = $_SESSION['last_role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome — Courier Management</title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg1: #0f172a;
            --accent-1: #6d28d9;
            --accent-2: #06b6d4;
            --glass: rgba(255,255,255,0.06);
            --card-bg: rgba(255,255,255,0.02);
            --muted: #9aa4b2;
        }
        *{box-sizing:border-box}
        body{font-family:Inter,Segoe UI,Arial, sans-serif;margin:0;min-height:100vh;background:linear-gradient(120deg,#071029 0%,#0b2a4a 50%, #061022 100%);color:#e6eef6;display:flex;align-items:center;justify-content:center;padding:32px}
        .wrap{width:100%;max-width:1100px}
        .panel{display:grid;grid-template-columns:1fr;gap:32px;align-items:stretch}
        .hero{padding:40px;border-radius:14px;background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));box-shadow:0 8px 30px rgba(2,6,23,0.6);border:1px solid rgba(255,255,255,0.03)}
        .brand{display:flex;align-items:center;gap:14px;margin-bottom:18px}
        .logo{width:56px;height:56px;border-radius:12px;background:linear-gradient(135deg,var(--accent-1),var(--accent-2));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:20px}
        h1{font-size:26px;margin:0 0 6px;color:#fff}
        p.lead{margin:0;color:var(--muted);font-size:14px}
        .features{display:flex;gap:14px;margin-top:22px;flex-wrap:wrap}
        .feature{background:var(--glass);padding:10px 12px;border-radius:8px;font-size:13px;color:var(--muted);display:flex;gap:10px;align-items:center}
        .feature .dot{width:10px;height:10px;border-radius:50%;background:linear-gradient(180deg,var(--accent-1),var(--accent-2))}
        .cards{display:grid;grid-template-columns:repeat(1,1fr);gap:14px}
        .login-card{background:var(--card-bg);padding:18px;border-radius:12px;border:1px solid rgba(255,255,255,0.03);display:flex;align-items:center;gap:14px;cursor:pointer;transition:transform .18s,box-shadow .18s;text-decoration:none}
        .login-card:hover{transform:translateY(-6px);box-shadow:0 12px 40px rgba(2,6,23,0.6)}
        .login-icon{width:64px;height:64;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:28px;background:linear-gradient(135deg,var(--accent-1),var(--accent-2));color:white}
        .login-info h3{margin:0;font-size:16px;color:#fff}
        .login-info p{margin:6px 0 0;font-size:13px;color:var(--muted)}
        .login-cta{margin-left:auto}
        .btn{background:linear-gradient(90deg,var(--accent-1),var(--accent-2));color:white;padding:10px 14px;border-radius:10px;text-decoration:none;font-weight:600;border:none;cursor:pointer}
        .small{font-size:12px;color:var(--muted)}
        .side{display:none}
        .side h4{margin:0 0 10px;color:#fff}
        .quick{display:flex;flex-direction:column;gap:10px}
        .quick a{display:flex;gap:10px;align-items:center; padding:10px;border-radius:8px;color:var(--muted);text-decoration:none;border:1px dashed rgba(255,255,255,0.03)}
        .note{margin-top:18px;font-size:13px;color:var(--muted)}
        footer{margin-top:22px;text-align:center;color:var(--muted);font-size:13px}
        @media(max-width:980px){.panel{grid-template-columns:1fr;}.side{order:-1}}
    </style>
</head>
<body>
    <div class="wrap">
        <div class="panel">
            <div class="hero">
                <div class="brand">
                    <div class="logo">CS</div>
                    <div>
                        <h1>Courier Management System</h1>
                        <p class="lead">Fast, clear and secure parcel management for Admins, Agents and Customers.</p>
                    </div>
                </div>

                <div class="features">
                    <div class="feature"><div class="dot"></div> Real-time tracking</div>
                    <div class="feature"><div class="dot"></div> Assign & handover workflows</div>
                    <div class="feature"><div class="dot"></div> Notifications & audit logs</div>
                </div>

                <hr style="border:none;border-top:1px solid rgba(255,255,255,0.03);margin:20px 0">

                <div class="cards">
                    <a class="login-card" href="/courier_Db/auth/publiclogin.php" title="Customer login">
                        <div class="login-icon">C</div>
                        <div class="login-info">
                            <h3>Customer</h3>
                            <p>Track shipments, receive updates and manage addresses.</p>
                        </div>
                        <div class="login-cta"><button class="btn">Customer</button></div>
                    </a>

                    <a class="login-card" href="/courier_Db/auth/agent.php" title="Agent login">
                        <div class="login-icon" style="background:linear-gradient(135deg,#06b6d4,#0ea5a0)">A</div>
                        <div class="login-info">
                            <h3>Agent</h3>
                            <p>View assigned couriers, update delivery status and manage handovers.</p>
                        </div>
                        <div class="login-cta"><button class="btn">Agent</button></div>
                    </a>

                    <a class="login-card" href="/courier_Db/auth/admin.php" title="Administrator login">
                        <div class="login-icon" style="background:linear-gradient(135deg,#0ea5a0,#4f46e5)">AD</div>
                        <div class="login-info">
                            <h3>Administrator</h3>
                            <p>Full system access: assignments, reports, users and settings.</p>
                        </div>
                        <div class="login-cta"><button class="btn">Admin</button></div>
                    </a>
                </div>

                <footer>
                    <div class="small">© 2025 Courier Management System</div>
                </footer>
            </div>
        </div>
    </div>

    <script>
        // Improve keyboard accessibility: Enter on focused card triggers link
        document.querySelectorAll('.login-card').forEach(card => {
            card.setAttribute('tabindex', '0');
            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    const link = card.getAttribute('href');
                    if (link) window.location.href = link;
                }
            });
        });
        // Highlight last used role visually
        (function(){
            const last = '<?php echo addslashes($lastRole ?? ''); ?>';
            if (last) {
                const map = { 'customer':'/courier_Db/auth/publiclogin.php', 'agent':'/courier_Db/auth/agent.php', 'admin':'/courier_Db/auth/admin.php' };
                // Try to highlight matching card
                document.querySelectorAll('.login-card').forEach(c=>{
                    if ((c.href||'').includes(map[last]||'')){
                        c.style.boxShadow='0 18px 50px rgba(109,40,217,0.25)';
                        c.style.transform='translateY(-8px)';
                    }
                });
            }
        })();
    </script>
</body>
</html>
