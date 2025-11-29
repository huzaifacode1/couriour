<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Controllers\AgentController;

final class AgentControllerTest extends TestCase {
    private AgentController $controller;

    protected function setUp(): void {
        $this->controller = new AgentController();
        // Mock dependencies as needed
    }

    public function testAgentLoginWithInvalidCredentials(): void {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $input = ['username' => 'invalid', 'password' => 'invalid'];
        $this->setInput($input);

        ob_start();
        $this->controller->login();
        $output = ob_get_clean();
        $response = json_decode($output, true);

        $this->assertArrayHasKey('error', $response);
        $this->assertEquals('Invalid credentials', $response['error']);
    }

    private function setInput(array $data): void {
        $json = json_encode($data);
        file_put_contents('php://memory', $json);
        $GLOBALS['mocked_input'] = $json;
    }
}
