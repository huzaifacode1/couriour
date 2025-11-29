<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Models\Admin;
use Models\Agent;
use Models\Customer;
use Models\Courier;
use Models\SMSLog;
use Models\ShipmentStatus;
use Models\ReportLog;

final class ModelTest extends TestCase {
    private Admin $adminModel;
    private Agent $agentModel;
    private Customer $customerModel;
    private Courier $courierModel;
    private SMSLog $smsLogModel;
    private ShipmentStatus $shipmentStatusModel;
    private ReportLog $reportLogModel;

    protected function setUp(): void {
        $this->adminModel = new Admin();
        $this->agentModel = new Agent();
        $this->customerModel = new Customer();
        $this->courierModel = new Courier();
        $this->smsLogModel = new SMSLog();
        $this->shipmentStatusModel = new ShipmentStatus();
        $this->reportLogModel = new ReportLog();
    }

    public function testAdminLoginInvalid(): void {
        $result = $this->adminModel->login('nonexistent', 'wrongpassword');
        $this->assertNull($result);
    }

    public function testAgentLoginInvalid(): void {
        $result = $this->agentModel->login('nonexistent', 'wrongpassword');
        $this->assertNull($result);
    }

    public function testCustomerLoginInvalid(): void {
        $result = $this->customerModel->login('nonexistent', 'wrongpassword');
        $this->assertNull($result);
    }

    public function testShipmentStatusGetAll(): void {
        $statuses = $this->shipmentStatusModel->getAllStatuses();
        $this->assertIsArray($statuses);
    }

    public function testSMSLogGetLogsByDateRange(): void {
        $logs = $this->smsLogModel->getLogsByDateRange('2000-01-01', '2100-01-01');
        $this->assertIsArray($logs);
    }

    // Additional tests for CRUD operations can be added here.
}
