<?php
declare(strict_types=1);

namespace Controllers;

use Core\Controller;
use Models\Agent;
use Models\Courier;
use Models\SMSLog;

class AgentController extends Controller {
    private Agent $agentModel;
    private Courier $courierModel;
    private SMSLog $smsLogModel;

    public function __construct() {
        $this->agentModel = new Agent();
        $this->courierModel = new Courier();
        $this->smsLogModel = new SMSLog();
    }

    /**
     * Agent login
     */
    public function login(): void {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'username' => ['required' => true],
                'password' => ['required' => true],
            ]);
            $agent = $this->agentModel->login($data['username'], $data['password']);
            if ($agent === null) {
                $this->jsonResponse(['error' => 'Invalid credentials'], 401);
                return;
            }
            $this->loginUser('agent', $agent);
            $this->jsonResponse(['message' => 'Login successful', 'agent' => $agent]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Agent logout
     */
    public function logout(): void {
        $this->logoutUser('agent');
        $this->jsonResponse(['message' => 'Logged out']);
    }

    /**
     * Get assigned couriers
     */
    public function getAssignedCouriers(): void {
        if (!$this->isAuthenticated('agent')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        $agent = $this->getAuthenticatedUser('agent');
        try {
            $couriers = $this->agentModel->getAssignedCouriers((int)$agent['id']);
            $this->jsonResponse(['couriers' => $couriers]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update shipment status
     */
    public function updateShipmentStatus(): void {
        if (!$this->isAuthenticated('agent')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }

        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'courier_id' => ['required' => true, 'pattern' => '/^\d+$/'],
                'status_id' => ['required' => true, 'pattern' => '/^\d+$/']
            ]);
            $courierId = (int)$data['courier_id'];
            $statusId = (int)$data['status_id'];

            // Ensure the agent is allowed to update this courier (branch-level check)
            $agent = $this->getAuthenticatedUser('agent');
            $courier = $this->courierModel->get($courierId);
            if (empty($courier)) {
                $this->jsonResponse(['error' => 'Courier not found'], 404);
                return;
            }

            // Get the agent record that currently owns/was assigned the courier
            $courierAgent = $this->agentModel->getAgentById((int)$courier['agent_id']);
            if (empty($courierAgent)) {
                $this->jsonResponse(['error' => 'Courier owner agent not found'], 403);
                return;
            }

            // Allow update only if courierAgent branch == current agent branch
            $currentBranch = isset($agent['assigned_branch_id']) ? (int)$agent['assigned_branch_id'] : null;
            $courierBranch = isset($courierAgent['assigned_branch_id']) ? (int)$courierAgent['assigned_branch_id'] : null;
            if ($currentBranch === null || $courierBranch === null || $currentBranch !== $courierBranch) {
                $this->jsonResponse(['error' => 'Permission denied: cannot update courier from another branch'], 403);
                return;
            }

            $updated = $this->agentModel->updateShipmentStatus($courierId, $statusId);
            if ($updated) {
                $this->jsonResponse(['message' => 'Shipment status updated']);
            } else {
                $this->jsonResponse(['error' => 'Update failed'], 500);
            }
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Send SMS related to courier shipment
     */
    public function sendSMS(): void {
        if (!$this->isAuthenticated('agent')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        $agent = $this->getAuthenticatedUser('agent');

        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'courier_id' => ['required' => true, 'pattern' => '/^\d+$/'],
                'message' => ['required' => true]
            ]);
            $courier_id = (int)$data['courier_id'];
            $message = $data['message'];

            // Send SMS (simulate by logging)
            $this->agentModel->id = (int)$agent['id']; // For SMSLog use
            $sent = $this->agentModel->sendSMS($courier_id, $message);
            if ($sent) {
                // Also log SMS
                $this->smsLogModel->logSMS($courier_id, (int)$agent['id'], $message);
                $this->jsonResponse(['message' => 'SMS sent and logged']);
            } else {
                $this->jsonResponse(['error' => 'Failed to send SMS'], 500);
            }
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Download branch report
     */
    public function downloadBranchReport(): void {
        if (!$this->isAuthenticated('agent')) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        $agent = $this->getAuthenticatedUser('agent');
        try {
            $input = $_GET;
            $data = $this->validateInput($input, [
                'start_date' => ['required' => true, 'pattern' => '/^\d{4}-\d{2}-\d{2}$/'],
                'end_date' => ['required' => true, 'pattern' => '/^\d{4}-\d{2}-\d{2}$/'],
            ]);
            $branch_id = (int)$agent['assigned_branch_id'];
            $start_date = $data['start_date'];
            $end_date = $data['end_date'];

            $reports = $this->agentModel->downloadBranchReport($branch_id, $start_date, $end_date);
            $this->jsonResponse(['reports' => $reports]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }
}
