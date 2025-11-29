<?php
declare(strict_types=1);

namespace Controllers;

use Core\Controller;
use Models\Customer;
use Models\Courier;

class UserController extends Controller {
    private Customer $customerModel;
    private Courier $courierModel;

    public function __construct() {
        $this->customerModel = new Customer();
        $this->courierModel = new Courier();
    }

    /**
     * Customer registration
     */
    public function register(): void {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'username' => ['required' => true, 'pattern' => '/^[a-zA-Z0-9_]{3,20}$/'],
                'password' => ['required' => true],
                'email' => ['required' => true, 'pattern' => '/^[\w\.\-]+@([\w\-]+\.)+[a-zA-Z]{2,7}$/'],
                'phone' => ['required' => true, 'pattern' => '/^\+?[0-9]{7,15}$/'],
            ]);

            $customerId = $this->customerModel->register([
                'username' => $data['username'],
                'password' => $data['password'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);
            $this->jsonResponse(['message' => 'Registration successful', 'customer_id' => $customerId], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Customer login
     */
    public function login(): void {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'username' => ['required' => true],
                'password' => ['required' => true],
            ]);
            $customer = $this->customerModel->login($data['username'], $data['password']);
            if ($customer === null) {
                $this->jsonResponse(['error' => 'Invalid credentials'], 401);
                return;
            }
            $this->loginUser('customer', $customer);
            $this->jsonResponse(['message' => 'Login successful', 'customer' => $customer]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Customer logout
     */
    public function logout(): void {
        $this->logoutUser('customer');
        $this->jsonResponse(['message' => 'Logged out']);
    }

    /**
     * Track shipment
     */
    public function trackShipment(): void {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $data = $this->validateInput($input, [
                'tracking_number' => ['required' => true, 'pattern' => '/^\d+$/']
            ]);
            $tracking_number = $data['tracking_number'];
            $exists = $this->customerModel->trackShipment($tracking_number);
            if (!$exists) {
                $this->jsonResponse(['error' => 'Tracking number not found'], 404);
                return;
            }
            $shipment = $this->customerModel->getShipmentDetails($tracking_number);
            $this->jsonResponse(['shipment' => $shipment]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            $this->jsonResponse(['error' => 'Server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Print tracking details (returns JSON, frontend handles printing)
     */
    public function printTrackingDetails(): void {
        $this->trackShipment();
    }
}
