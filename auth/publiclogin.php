<?php
declare(strict_types=1);

// Set DB environment variables
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

require_once __DIR__ . '/../includes/auth_functions.php';

// Make this endpoint a POST-only login handler and redirect GETs back to the front-end login
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Redirect any direct visits to the front-end login page
    header('Location: /courier_Db/front%20end/login.html');
    exit;
}

$error = '';
// Process POST login
$email = trim($_POST['email'] ?? '');
$fullName = trim($_POST['full_name'] ?? '');
$password = $_POST['password'] ?? '';

if ($email !== '' && $fullName !== '' && $password !== '') {
    try {
        $conn = \Config\Database::getConnection();
        $stmt = $conn->prepare('SELECT customer_id as id, password_hash, full_name, email, phone FROM customer WHERE email = :email AND full_name = :full_name LIMIT 1');
        $stmt->execute(['email' => $email, 'full_name' => $fullName]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($customer && password_verify($password, $customer['password_hash'])) {
            unset($customer['password_hash']);
            $customer['role'] = 'customer';
            // store session and redirect to customer dashboard
            $_SESSION['user'] = $customer;
            header('Location: /courier_Db/dashboards/customer.php');
            exit;
        } else {
            $error = 'Invalid email, name, or password.';
        }
    } catch (Throwable $e) {
        $error = 'Server error';
    }
} else {
    // Fallback: accept legacy username + password login, but restrict to customer role
    $username = trim($_POST['username'] ?? '');
    if ($username === '' || $password === '') {
        $error = 'Email/full name and password are required.';
    } else {
        $user = auth_login($username, $password);
        if ($user) {
            $role = $user['role'] ?? '';
            if ($role === 'customer') {
                header('Location: /courier_Db/dashboards/customer.php');
                exit;
            } else {
                $error = 'You do not have customer access.';
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

// On failure, redirect back to front-end login and include error flag (short message)
$params = []; 
if ($error !== '') $params['error'] = urlencode($error);
$qs = $params ? ('?' . http_build_query($params)) : '';
header('Location: /courier_Db/front%20end/login.html' . $qs);
exit;

?>
