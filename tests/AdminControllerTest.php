<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Controllers\AdminController;

final class AdminControllerTest extends TestCase {
    private AdminController $controller;

    protected function setUp(): void {
        $this->controller = new AdminController();
        // Normally, you would mock dependencies here.
    }

    public function testLoginWithInvalidCredentials(): void {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $input = ['username' => 'wrong', 'password' => 'wrongpass'];
        $this->setInput($input);

        ob_start();
        $this->controller->login();
        $output = ob_get_clean();
        $response = json_decode($output, true);

        $this->assertArrayHasKey('error', $response);
        $this->assertEquals('Invalid credentials', $response['error']);
    }

    public function testLoginWithMissingParameters(): void {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $input = ['username' => 'admin'];
        $this->setInput($input);

        ob_start();
        $this->controller->login();
        $output = ob_get_clean();
        $response = json_decode($output, true);

        $this->assertArrayHasKey('error', $response);
    }

    private function setInput(array $data): void {
        $json = json_encode($data);
        file_put_contents('php://memory', $json);
        // Instead, override php://input temporarily
        $GLOBALS['mocked_input'] = $json;
    }
}
