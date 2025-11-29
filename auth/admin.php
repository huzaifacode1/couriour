<?php
declare(strict_types=1);

// Set DB environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

require_once __DIR__ . '/../includes/auth_functions.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Username and password are required.';
    } else {
        $user = auth_login($username, $password);
        if ($user) {
            // Only allow admin role
            $role = $user['role'] ?? '';
            if ($role === 'admin') {
                header('Location: /courier_Db/admin.php');
                exit;
            } else {
                $errors[] = 'You do not have admin access. Please use the appropriate login page.';
            }
        } else {
            $errors[] = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Courier Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            /* Match admin dashboard background */
            background: #f5f7fa;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 450px;
            padding: 40px;
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-header h1 {
            color: #0066cc;
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        
        .icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #0066cc;
            box-shadow: 0 0 5px rgba(0, 102, 204, 0.2);
        }
        
        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #0066cc 0%, #004080 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 102, 204, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #c33;
        }
        
        .footer-links {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .footer-links a {
            color: #0066cc;
            text-decoration: none;
            font-size: 14px;
            margin: 0 5px;
        }
        
        .footer-links a:hover {
            text-decoration: underline;
        }
        
        .role-badge {
            display: inline-block;
            background: #0066cc;
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            margin-top: 5px;
            font-weight: 600;
        }
        
        .other-login-links {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .other-login-links p {
            color: #666;
            font-size: 13px;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .other-login-links a {
            display: inline-block;
            margin: 0 5px;
            padding: 8px 12px;
            background: #f0f0f0;
            color: #0066cc;
            text-decoration: none;
            border-radius: 4px;
            font-size: 13px;
            transition: background 0.2s;
        }
        
        .other-login-links a:hover {
            background: #e0e0e0;
        }
        
        .security-box {
            background: #f5f5f5;
            border-left: 4px solid #0066cc;
            padding: 12px 15px;
            border-radius: 4px;
            font-size: 13px;
            color: #555;
            margin-bottom: 20px;
        }
        
        .security-box strong {
            color: #0066cc;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="icon" style="font-weight:700;color:#0066cc;">AD</div>
            <h1>Administrator Login</h1>
            <p>System management & control</p>
            <div class="role-badge">⭐ ADMIN ACCESS</div>
        </div>
        
        <div class="security-box">
            <strong>🔒 Secure Login:</strong> This is a restricted area. Only authorized administrators can access.
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars(implode('<br>', $errors)); ?>
            </div>
        <?php endif; ?>
        
        <form method="post" action="">
            <div class="form-group">
                <label for="username">Admin Username</label>
                <input type="text" id="username" name="username" placeholder="Enter admin username" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Admin Password</label>
                <input type="password" id="password" name="password" placeholder="Enter admin password" required>
            </div>
            
            <button type="submit" class="btn-login">Login as Admin</button>
        </form>
        
        <div class="footer-links">
            <p>Need help? <a href="/courier_Db/auth/recover.php">Reset password</a></p>
        </div>
        
        <div class="other-login-links">
            <p>Are you not an admin?</p>
            <a href="/courier_Db/auth/publiclogin.php">Customer Login</a>
            <a href="/courier_Db/auth/agent.php">Agent Login</a>
        </div>
    </div>
</body>
</html>
