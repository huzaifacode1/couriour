<?php
declare(strict_types=1);

namespace Core;

abstract class Controller {
    /**
     * Validate that required keys exist and optionally match patterns
     * @param array $data Input data (e.g. $_POST)
     * @param array $rules ['key' => ['required' => bool, 'pattern' => regex|null]]
     * @return array Validated data or throws exception
     * @throws \InvalidArgumentException
     */
    protected function validateInput(array $data, array $rules): array {
        $validated = [];
        foreach ($rules as $key => $rule) {
            $required = $rule['required'] ?? false;
            $pattern = $rule['pattern'] ?? null;

            if ($required && (!isset($data[$key]) || $data[$key] === '')) {
                throw new \InvalidArgumentException("Missing required parameter: $key");
            }

            if (isset($data[$key])) {
                $value = trim($data[$key]);
                if ($pattern !== null && !preg_match($pattern, $value)) {
                    throw new \InvalidArgumentException("Invalid format for parameter: $key");
                }
                $validated[$key] = $value;
            }
        }
        return $validated;
    }

    /**
     * Send JSON response with headers
     * @param mixed $data
     * @param int $statusCode
     */
    protected function jsonResponse($data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Start PHP session safely with configured session name
     */
    protected function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $sessionName = getenv('SESSION_NAME') ?: 'COURIER_SESSION';
            session_name($sessionName);
            session_start();
        }
    }

    /**
     * Check if user is authenticated by role and session key
     * @param string $role E.g. 'admin', 'agent', 'customer'
     * @return bool
     */
    protected function isAuthenticated(string $role): bool {
        $this->startSession();
        return isset($_SESSION[$role]['id']) && !empty($_SESSION[$role]['id']);
    }

    /**
     * Log user in setting session data
     * @param string $role
     * @param array $userData
     */
    protected function loginUser(string $role, array $userData): void {
        $this->startSession();
        $_SESSION[$role] = $userData;
    }

    /**
     * Log user out clearing session data
     * @param string $role
     */
    protected function logoutUser(string $role): void {
        $this->startSession();
        if (isset($_SESSION[$role])) {
            unset($_SESSION[$role]);
        }
        session_regenerate_id(true);
    }

    /**
     * Get currently authenticated user data
     * @param string $role
     * @return array|null
     */
    protected function getAuthenticatedUser(string $role): ?array {
        $this->startSession();
        return $_SESSION[$role] ?? null;
    }
}
