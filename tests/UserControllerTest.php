<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Controllers\UserController;

final class UserControllerTest extends TestCase {
    private UserController $controller;

    protected function setUp(): void {
        $this->controller = new UserController();
    }

    public function testRegisterWithInvalidEmail(): void {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $input = [
            'username' => 'user1',
            'password' => 'password',
            'email' => 'invalid-email',
            'phone' => '+1234567890'
        ];
        $this->setInput($input);

        ob_start();
        $this->controller->register();
        $output = ob_get_clean();
        $response = json_decode($output, true);

        $this->assertArrayHasKey('error', $response);
    }

    private function setInput(array $data): void {
        $json = json_encode($data);
        file_put_contents('php://memory', $json);
        $GLOBALS['mocked_input'] = $json;
    }
}
