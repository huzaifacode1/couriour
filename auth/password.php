<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth_functions.php';

if (!auth_is_logged_in()) {
    header('Location: /courier_Db/auth/publiclogin.php');
    exit;
}

$user = auth_user();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($new) || empty($confirm)) {
        $errors[] = 'Please enter and confirm your new password.';
    } elseif ($new !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } elseif (strlen($new) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } else {
        // Update password in the correct table depending on role
        $conn = auth_get_db();
        $hash = password_hash($new, PASSWORD_BCRYPT);
        try {
            if (($user['role'] ?? '') === 'admin') {
                $sql = 'UPDATE admin SET password_hash = :hash';
                // clear must_reset_password if column exists
                $sql .= ', must_reset_password = 0 WHERE admin_id = :id';
                $stmt = $conn->prepare($sql);
                $stmt->execute(['hash' => $hash, 'id' => $user['id']]);
            } elseif (($user['role'] ?? '') === 'agent') {
                $sql = 'UPDATE agent SET password_hash = :hash, must_reset_password = 0 WHERE agent_id = :id';
                $stmt = $conn->prepare($sql);
                $stmt->execute(['hash' => $hash, 'id' => $user['id']]);
            } elseif (($user['role'] ?? '') === 'customer') {
                $sql = 'UPDATE customer SET password_hash = :hash, must_reset_password = 0 WHERE customer_id = :id';
                $stmt = $conn->prepare($sql);
                $stmt->execute(['hash' => $hash, 'id' => $user['id']]);
            } else {
                $errors[] = 'Unknown user role.';
            }

            if (empty($errors)) {
                $success = true;
                // Optionally refresh session user data
                $_SESSION['user'] = array_merge($_SESSION['user'], ['must_reset_password' => 0]);
            }
        } catch (Throwable $e) {
            $errors[] = 'Failed to update password: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Change Password</title>
<link href="/courier_Db/node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="p-4" style="background:#f5f7fa;">
<div class="container" style="max-width:520px;">
    <div class="card mt-5">
        <div class="card-body">
            <h4 class="card-title">Change Password</h4>
            <?php if ($success): ?>
                <div class="alert alert-success">Password updated successfully. You may continue to the dashboard.</div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars(implode('<br>', $errors)) ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control" required minlength="8">
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="8">
                </div>
                <button class="btn btn-primary">Update Password</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>

USE courier_db;
SELECT admin_id, username, email FROM admin;
SELECT agent_id, username, email FROM agent WHERE username IN ('testagent');
SELECT customer_id, username, email FROM customer WHERE username = 'testcustomer';