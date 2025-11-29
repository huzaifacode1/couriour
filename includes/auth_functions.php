<?php
declare(strict_types=1);

// Authentication helper functions
// Usage: require_once __DIR__ . '/includes/auth_functions.php';

require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    // start session with secure defaults
    session_start([
        'cookie_httponly' => true,
        'use_strict_mode' => true,
        'cookie_lifetime' => 0,
    ]);
}

function auth_get_db(): PDO {
    return \Config\Database::getConnection();
}

function auth_login(string $username, string $password): ?array {
    $conn = auth_get_db();
    // Try admin first (admin table has: admin_id, username, password_hash, email, created_at, updated_at)
    $sql = 'SELECT admin_id as id, username, password_hash, email FROM admin WHERE username = :username LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->execute(['username' => $username]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        unset($admin['password_hash']);
        $admin['role'] = 'admin';
        // Try to fetch must_reset_password flag if present
        try {
            $stmt = $conn->prepare('SELECT must_reset_password FROM admin WHERE admin_id = :id LIMIT 1');
            $stmt->execute(['id' => $admin['id']]);
            $row = $stmt->fetch();
            $admin['must_reset_password'] = (int)($row['must_reset_password'] ?? 0);
        } catch (Throwable $e) {
            $admin['must_reset_password'] = 0;
        }
        $_SESSION['user'] = $admin;
        return $admin;
    }

    // Try agent next (agent table has: agent_id, username, password_hash, full_name, branch, email, phone, ...)
    // Include phone so agent sessions can contain contact phone if needed
    $sql = 'SELECT agent_id as id, username, password_hash, full_name, email, phone FROM agent WHERE username = :username LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->execute(['username' => $username]);
    $agent = $stmt->fetch();
    if ($agent && password_verify($password, $agent['password_hash'])) {
        // Remove sensitive fields
        unset($agent['password_hash']);
        $agent['role'] = 'agent';
        try {
            $stmt = $conn->prepare('SELECT must_reset_password FROM agent WHERE agent_id = :id LIMIT 1');
            $stmt->execute(['id' => $agent['id']]);
            $row = $stmt->fetch();
            $agent['must_reset_password'] = (int)($row['must_reset_password'] ?? 0);
        } catch (Throwable $e) {
            $agent['must_reset_password'] = 0;
        }
        $_SESSION['user'] = $agent;
        return $agent;
    }

    // Try customer (customer table has: customer_id, username, password_hash, full_name, email, phone, address, ...)
    // Include phone so customer sessions contain their phone number for message lookup
    $sql = 'SELECT customer_id as id, username, password_hash, full_name, email, phone FROM customer WHERE username = :username LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->execute(['username' => $username]);
    $customer = $stmt->fetch();
    if ($customer && password_verify($password, $customer['password_hash'])) {
        unset($customer['password_hash']);
        $customer['role'] = 'customer';
        try {
            $stmt = $conn->prepare('SELECT must_reset_password FROM customer WHERE customer_id = :id LIMIT 1');
            $stmt->execute(['id' => $customer['id']]);
            $row = $stmt->fetch();
            $customer['must_reset_password'] = (int)($row['must_reset_password'] ?? 0);
        } catch (Throwable $e) {
            $customer['must_reset_password'] = 0;
        }
        $_SESSION['user'] = $customer;
        return $customer;
    }

    return null;
}

/**
 * Return true if current logged-in user is admin
 */
function auth_is_admin(): bool {
    $u = auth_user();
    return !empty($u) && (!empty($u['role']) && $u['role'] === 'admin');
}

/**
 * Require the current user to be admin. If $json is true, output JSON error; otherwise redirect to login.
 */
function auth_require_admin(bool $json = false): void {
    if (!auth_is_admin()) {
        if ($json) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Permission denied: admin only']);
            exit;
        }
        // If user must reset password, redirect to change_password page instead
        if (!empty($_SESSION['user']['must_reset_password'])) {
            header('Location: /courier_Db/auth/change_password.php');
            exit;
        }
        header('Location: /courier_Db/auth/login.php');
        exit;
    }
}

function auth_signup_customer(array $data): array {
    $conn = auth_get_db();

    // Basic validation
    $required = ['username', 'password', 'full_name', 'email', 'phone'];
    foreach ($required as $f) {
        if (empty($data[$f])) {
            throw new \InvalidArgumentException("Missing field: $f");
        }
    }

    // Check username unique
    $check = $conn->prepare('SELECT 1 FROM customer WHERE username = :username LIMIT 1');
    $check->execute(['username' => $data['username']]);
    if ($check->fetch()) {
        throw new \RuntimeException('Username already exists');
    }

    $password_hash = password_hash($data['password'], PASSWORD_BCRYPT);

    $sql = "INSERT INTO customer (username, password_hash, full_name, email, phone, address, created_at, updated_at)
            VALUES (:username, :password_hash, :full_name, :email, :phone, :address, NOW(), NOW())";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'username' => $data['username'],
        'password_hash' => $password_hash,
        'full_name' => $data['full_name'],
        'email' => $data['email'],
        'phone' => $data['phone'],
        'address' => $data['address'] ?? ''
    ]);

    $customer_id = (int)$conn->lastInsertId();
    return [
        'customer_id' => $customer_id,
        'username' => $data['username'],
        'full_name' => $data['full_name']
    ];
}

function auth_logout(): void {
    // Unset user and destroy session
    if (session_status() === PHP_SESSION_ACTIVE) {
        unset($_SESSION['user']);
        // destroy session cookie
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'], $params['secure'] ?? false, $params['httponly'] ?? true
            );
        }
        session_destroy();
    }
}

function auth_is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function auth_user(): ?array {
    return $_SESSION['user'] ?? null;
}
?>