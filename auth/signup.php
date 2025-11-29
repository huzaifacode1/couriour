<?php
declare(strict_types=1);

// Set DB environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

require_once __DIR__ . '/../includes/auth_functions.php';

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'username' => trim($_POST['username'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
    ];

    try {
        $res = auth_signup_customer($data);
        $success = true;
        // Do not redirect immediately — show a success popup on this page instead
    } catch (\Exception $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account - Elite Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root{
            --primary:#ef4444;
            --secondary:#dc2626;
            --text-dark:#1e293b;
            --text-gray:#64748b;
        }
        *{box-sizing:border-box}
        body{font-family:'Poppins',sans-serif;background:#f5f7fa;color:var(--text-dark);padding:30px}
        .signup-wrap{max-width:760px;margin:40px auto}
        .signup-card{background:#fff;border-radius:14px;box-shadow:0 10px 40px rgba(2,6,23,0.08);overflow:hidden}
        .signup-left{background:linear-gradient(135deg,var(--primary),var(--secondary));color:#fff;padding:40px 30px;display:flex;flex-direction:column;justify-content:center;align-items:flex-start}
        .signup-left h2{font-family:'Playfair Display',serif;font-size:2rem;margin-bottom:8px}
        .signup-left p{color:rgba(255,255,255,0.9)}
        .signup-right{padding:34px}
        .form-label{font-weight:600;color:var(--primary);text-transform:uppercase;font-size:0.8rem}
        .form-control{border-radius:10px;padding:12px 14px;border:1px solid #e6e6e6}
        .btn-primary-custom{background:linear-gradient(135deg,#f87171,#ef4444);border:none;color:#fff;padding:12px 20px;border-radius:10px;font-weight:700}
        .errors{color:#b91c1c;background:#fff1f2;padding:12px;border-radius:8px;border-left:4px solid #f87171;margin-bottom:12px}
        .success{color:#065f46;background:#ecfdf5;padding:12px;border-radius:8px;border-left:4px solid #10b981;margin-bottom:12px}
        @media (min-width: 768px){.signup-grid{display:grid;grid-template-columns:1fr 1fr}}
    </style>
</head>
<body>
<div class="signup-wrap">
    <div class="signup-card">
        <div class="signup-grid">
            <div class="signup-left">
                <h2>Join Elite Courier</h2>
                <p>Create your account to track shipments, request pickups, and manage your orders.</p>
                <div style="margin-top:18px;font-size:0.95rem;color:rgba(255,255,255,0.85)">
                    <i class="fas fa-shipping-fast" style="margin-right:8px"></i> Fast shipping tools
                </div>
            </div>
            <div class="signup-right">
                <div class="container-fluid">
                    <h3 style="margin-bottom:8px">Create account</h3>
                    <?php if (!empty($errors)): ?>
                        <div class="errors"><?php echo htmlspecialchars(implode('<br>', $errors)); ?></div>
                    <?php endif; ?>
                    <form method="post" action="" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input class="form-control" type="text" name="username" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password</label>
                                <input class="form-control" type="password" name="password" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Full name</label>
                                <input class="form-control" type="text" name="full_name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input class="form-control" type="email" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input class="form-control" type="tel" name="phone">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Address</label>
                                <input class="form-control" type="text" name="address">
                            </div>
                        </div>
                        <div style="margin-top:18px;display:flex;gap:12px;align-items:center">
                            <button type="submit" class="btn-primary-custom"><?php echo $success ? 'Created' : 'Create account'; ?></button>
                            <a href="/courier_Db/front%20end/login.html" class="btn btn-link">Back to login</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Success modal -->
<div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;overflow:hidden">
            <div class="modal-body text-center p-4">
                <div style="font-size:56px;color:var(--primary)">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h4 style="margin-top:12px;font-weight:700">Account created</h4>
                <p style="color:var(--text-gray);margin-top:6px">Your account has been created successfully. You can now sign in.</p>
                <div style="margin-top:18px;display:flex;gap:10px;justify-content:center">
                    <a href="/courier_Db/front%20end/login.html" class="btn btn-outline-secondary">Go to Login</a>
                    <button type="button" class="btn btn-sm btn-primary" id="closeSuccess">Continue</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Simple confetti burst
    function confettiBurst() {
        const colors = ['#ef4444','#f97316','#f59e0b','#10b981','#3b82f6','#8b5cf6'];
        const count = 36;
        for (let i = 0; i < count; i++) {
            const el = document.createElement('div');
            el.className = 'confetti-piece';
            el.style.background = colors[Math.floor(Math.random()*colors.length)];
            el.style.left = (50 + (Math.random()*160-80)) + '%';
            el.style.top = (10 + Math.random()*20) + '%';
            el.style.transform = 'translateY(-10vh) rotate(' + (Math.random()*360) + 'deg)';
            el.style.position = 'fixed';
            el.style.width = (6 + Math.random()*6) + 'px';
            el.style.height = (8 + Math.random()*8) + 'px';
            el.style.zIndex = 9999;
            el.style.opacity = '0.95';
            el.style.borderRadius = '2px';
            el.style.transition = 'transform 1200ms cubic-bezier(.2,.8,.3,1), opacity 1400ms linear';
            document.body.appendChild(el);
            // animate
            requestAnimationFrame(() => {
                el.style.transform = 'translateY(80vh) rotate(' + (360 + Math.random()*360) + 'deg)';
                el.style.opacity = '0';
            });
            setTimeout(() => el.remove(), 1600 + Math.random()*600);
        }
    }

    document.addEventListener('DOMContentLoaded', function(){
        var success = <?php echo $success ? 'true' : 'false'; ?>;
        if (success) {
            // show bootstrap modal
            var modalEl = document.getElementById('successModal');
            var modal = new bootstrap.Modal(modalEl);
            modal.show();
            confettiBurst();
            document.getElementById('closeSuccess').addEventListener('click', function(){
                modal.hide();
            });
        }
    });
</script>
</body>
</html>
</body>
</html>