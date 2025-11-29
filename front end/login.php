<?php
session_start();

// Load PDO connection
require_once 'database.php'; // This now DEFINES $pdo correctly

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email       = trim($_POST['email'] ?? '');
    $password    = trim($_POST['password'] ?? '');
    $remember_me = isset($_POST['remember_me']);

    if (empty($email) || empty($password)) {
        $error_message = "Please enter both email and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";

    } else {
        try {
            // Check user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {

                // Start session
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                // Update last login
                $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);

                // REMEMBER ME feature
                if ($remember_me) {
                    $token  = bin2hex(random_bytes(32));
                    $expiry = time() + (30 * 24 * 60 * 60); // 30 days

                    $stmt = $pdo->prepare("UPDATE users SET remember_token=?, token_expiry=? WHERE id=?");
                    $stmt->execute([
                        $token,
                        date("Y-m-d H:i:s", $expiry),
                        $user['id']
                    ]);

                    setcookie("remember_token", $token, $expiry, "/");
                }

                $success_message = "Login successful! Redirecting...";
                header("Refresh: 2; URL=index.php");
                exit();

            } else {
                $error_message = "Invalid email or password.";
            }

        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// Auto login with Remember Token
if (isset($_COOKIE['remember_token']) && !isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare(
            "SELECT * FROM users 
             WHERE remember_token=? 
             AND token_expiry > NOW()"
        );
        $stmt->execute([$_COOKIE['remember_token']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];

            header("Location: index.php");
            exit();
        }
    } catch (PDOException $e) {
        // ignore auto login error
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Elite Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- UI DESIGN START -->
<div class="container mt-5">

    <h1 class="text-center mb-3">Welcome Back</h1>
    <p class="text-center text-muted">Sign in to your Elite Courier account</p>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?= $success_message ?></div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>

    <div class="card shadow p-4 mx-auto" style="max-width: 480px;">
        <h3 class="text-center mb-3">Login</h3>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Email *</label>
                <input type="email"
                       class="form-control"
                       name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password *</label>
                <input type="password"
                       class="form-control"
                       name="password"
                       required>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input"
                       type="checkbox"
                       name="remember_me"
                       <?= isset($_POST['remember_me']) ? 'checked' : '' ?>>
                <label class="form-check-label">Remember Me</label>
            </div>

            <button class="btn btn-danger w-100">Sign In</button>

        </form>

        <p class="text-center mt-3">
            Don't have an account?
            <a href="register.php">Register</a>
        </p>
    </div>

</div>
<!-- UI DESIGN END -->

</body>
</html>
