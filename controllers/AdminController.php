<?php
declare(strict_types=1);

namespace Controllers;

use Core\Controller;
use Models\Admin;
use Models\Agent;
use Models\Customer;

class AdminController extends Controller {
    private Admin $adminModel;
    private Agent $agentModel;
    private Customer $customerModel;

    public function __construct() {
        $this->adminModel = new Admin();
        $this->agentModel = new Agent();
        $this->customerModel = new Customer();
    }

    /**
     * Admin login endpoint
     */
    public function login(): void {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'username' => ['required' => true],
                'password' => ['required' => true],
            ]);
            $admin = $this->adminModel->login($data['username'], $data['password']);
            if ($admin === null) {
                $this->jsonResponse(['error' => 'Invalid credentials'], 401);
                return;
            }
            $this->loginUser('admin', $admin);
            $this->jsonResponse(['message' => 'Login successful', 'admin' => $admin]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Admin logout endpoint
     */
    public function logout(): void {
        $this->logoutUser('admin');
        $this->jsonResponse(['message' => 'Logged out']);
    }

    /**
     * Create a new courier shipment
     */
    public function createCourier(): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'sender_id' => ['required' => true, 'pattern' => '/^\d+$/'],
                'receiver_id' => ['required' => true, 'pattern' => '/^\d+$/'],
                'agent_id' => ['required' => true, 'pattern' => '/^\d+$/'],
                'status_id' => ['required' => true, 'pattern' => '/^\d+$/'],
            ]);
            $courierId = $this->adminModel->createCourier([
                'sender_id' => (int)$data['sender_id'],
                'receiver_id' => (int)$data['receiver_id'],
                'agent_id' => (int)$data['agent_id'],
                'status_id' => (int)$data['status_id'],
            ]);
            $this->jsonResponse(['message' => 'Courier created', 'courier_id' => $courierId], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update courier shipment by ID
     * @param string $id
     */
    public function updateCourier(string $id): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        if (!ctype_digit($id)) {
            $this->jsonResponse(['error' => 'Invalid courier ID'], 400);
            return;
        }
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $allowedFields = ['sender_id', 'receiver_id', 'agent_id', 'status_id'];
            $data = [];
            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    if (!is_numeric($input[$field])) {
                        throw new \InvalidArgumentException("$field must be numeric");
                    }
                    $data[$field] = (int)$input[$field];
                }
            }
            if (empty($data)) {
                $this->jsonResponse(['error' => 'No valid fields provided for update'], 400);
                return;
            }
            $updated = $this->adminModel->updateCourier((int)$id, $data);
            if ($updated) {
                $this->jsonResponse(['message' => 'Courier updated']);
            } else {
                $this->jsonResponse(['error' => 'Courier not updated'], 500);
            }
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Delete courier by ID
     * @param string $id
     */
    public function deleteCourier(string $id): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        if (!ctype_digit($id)) {
            $this->jsonResponse(['error' => 'Invalid courier ID'], 400);
            return;
        }
        try {
            $this->adminModel->deleteCourier((int)$id);
            $this->jsonResponse(['message' => 'Courier deleted']);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * List all couriers
     */
    public function listCouriers(): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        try {
            $couriers = $this->adminModel->listCouriers();
            $this->jsonResponse(['couriers' => $couriers]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    // Agent CRUD methods

    public function createAgent(): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'username' => ['required' => true, 'pattern' => '/^[a-zA-Z0-9_]{3,20}$/'],
                'password' => ['required' => true],
                'assigned_branch_id' => ['required' => true, 'pattern' => '/^\d+$/']
            ]);
            $agentId = $this->adminModel->createAgent([
                'username' => $data['username'],
                'password' => $data['password'],
                'assigned_branch_id' => (int)$data['assigned_branch_id']
            ]);
            $this->jsonResponse(['message' => 'Agent created', 'agent_id' => $agentId], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    public function updateAgent(string $id): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        if (!ctype_digit($id)) {
            $this->jsonResponse(['error' => 'Invalid agent ID'], 400);
            return;
        }
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $allowedFields = ['username', 'password', 'assigned_branch_id'];
            $data = [];
            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    if ($field === 'assigned_branch_id' && !is_numeric($input[$field])) {
                        throw new \InvalidArgumentException("$field must be numeric");
                    }
                    if ($field === 'username' && !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $input[$field])) {
                        throw new \InvalidArgumentException("Invalid username format");
                    }
                    $data[$field] = $input[$field];
                }
            }
            if (empty($data)) {
                $this->jsonResponse(['error' => 'No valid fields provided for update'], 400);
                return;
            }
            $updated = $this->adminModel->updateAgent((int)$id, $data);
            if ($updated) {
                $this->jsonResponse(['message' => 'Agent updated']);
            } else {
                $this->jsonResponse(['error' => 'Agent not updated'], 500);
            }
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    public function deleteAgent(string $id): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        if (!ctype_digit($id)) {
            $this->jsonResponse(['error' => 'Invalid agent ID'], 400);
            return;
        }
        try {
            $this->adminModel->deleteAgent((int)$id);
            $this->jsonResponse(['message' => 'Agent deleted']);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    public function listAgents(): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        try {
            $agents = $this->adminModel->listAgents();
            $this->jsonResponse(['agents' => $agents]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    // Customer CRUD methods

    public function createCustomer(): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'username' => ['required' => true, 'pattern' => '/^[a-zA-Z0-9_]{3,20}$/'],
                'password' => ['required' => true],
                'email' => ['required' => true, 'pattern' => '/^[\w\.\-]+@([\w\-]+\.)+[a-zA-Z]{2,7}$/'],
                'phone' => ['required' => true, 'pattern' => '/^\+?[0-9]{7,15}$/'],
            ]);
            $customerId = $this->adminModel->createCustomer([
                'username' => $data['username'],
                'password' => $data['password'],
                'email' => $data['email'],
                'phone' => $data['phone']
            ]);
            $this->jsonResponse(['message' => 'Customer created', 'customer_id' => $customerId], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    public function updateCustomer(string $id): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        if (!ctype_digit($id)) {
            $this->jsonResponse(['error' => 'Invalid customer ID'], 400);
            return;
        }
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $allowedFields = ['username', 'password', 'email', 'phone'];
            $data = [];
            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    if ($field === 'username' && !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $input[$field])) {
                        throw new \InvalidArgumentException("Invalid username format");
                    }
                    if ($field === 'email' && !filter_var($input[$field], FILTER_VALIDATE_EMAIL)) {
                        throw new \InvalidArgumentException("Invalid email format");
                    }
                    if ($field === 'phone' && !preg_match('/^\+?[0-9]{7,15}$/', $input[$field])) {
                        throw new \InvalidArgumentException("Invalid phone format");
                    }
                    $data[$field] = $input[$field];
                }
            }
            if (empty($data)) {
                $this->jsonResponse(['error' => 'No valid fields provided for update'], 400);
                return;
            }
            $updated = $this->adminModel->updateCustomer((int)$id, $data);
            if ($updated) {
                $this->jsonResponse(['message' => 'Customer updated']);
            } else {
                $this->jsonResponse(['error' => 'Customer not updated'], 500);
            }
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    public function deleteCustomer(string $id): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        if (!ctype_digit($id)) {
            $this->jsonResponse(['error' => 'Invalid customer ID'], 400);
            return;
        }
        try {
            $this->adminModel->deleteCustomer((int)$id);
            $this->jsonResponse(['message' => 'Customer deleted']);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    public function listCustomers(): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        try {
            $customers = $this->adminModel->listCustomers();
            $this->jsonResponse(['customers' => $customers]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    // List SMS logs
    public function listSMSLogs(): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        try {
            // Optional date range filter
            $start = $_GET['start_date'] ?? null;
            $end = $_GET['end_date'] ?? null;

            if ($start && $end && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
                $smsLogs = $this->adminModel->getSMSLogsByDateRange($start, $end);
            } else {
                $smsLogs = $this->adminModel->listSMSLogs();
            }

            $this->jsonResponse(['sms_logs' => $smsLogs]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    // Report generation placeholder (implement as needed)
    public function generateReports(): void {
        if (!$this->isAuthenticated('admin')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }

        try {
            // Accept optional query params: start_date, end_date (YYYY-MM-DD), branch_id
            $input = $_GET;
            $start = $input['start_date'] ?? null;
            $end = $input['end_date'] ?? null;
            $branch = isset($input['branch_id']) && ctype_digit((string)$input['branch_id']) ? (int)$input['branch_id'] : null;

            // Basic validation of dates if provided
            if (($start !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) || ($end !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end))) {
                $this->jsonResponse(['error' => 'Invalid date format. Use YYYY-MM-DD.'], 400);
                return;
            }

            $report = $this->adminModel->generateReport($start, $end, $branch);

            // Optionally include report logs for admins (requires ReportLog model)
            $reportLog = new \Models\ReportLog();
            $logs = $reportLog->getAllReports();

            $this->jsonResponse(['report' => $report, 'report_logs' => $logs]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }
}
