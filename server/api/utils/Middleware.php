<?php

class Middleware
{
    private $pdo;
    private $jwt;

    public function __construct($pdo, $jwt)
    {
        $this->pdo = $pdo;
        $this->jwt = $jwt;
    }

    /**
     * Authenticate request using JWT
     */
    public function authenticate()
    {
        $token = JWTHandler::extractFromHeader();

        if (!$token) {
            Response::unauthorized('No token provided');
        }

        try {
            $payload = $this->jwt->decode($token);

            // Verify user still exists
            $stmt = $this->pdo->prepare('SELECT u.*, r.name as role_name FROM users u 
                                         JOIN roles r ON u.role_id = r.id 
                                         WHERE u.id = ?');
            $stmt->execute([$payload['user_id']]);
            $user = $stmt->fetch();

            if (!$user) {
                Response::unauthorized('User not found');
            }

            // Store user in global variable for access in controllers
            $GLOBALS['current_user'] = $user;

            return $user;
        } catch (Exception $e) {
            Response::unauthorized('Invalid or expired token: ' . $e->getMessage());
        }
    }

    /**
     * Check if user has required role
     */
    public function requireRole($allowedRoles)
    {
        $user = $GLOBALS['current_user'] ?? null;

        if (!$user) {
            Response::unauthorized('Authentication required');
        }

        if (!in_array($user['role_name'], $allowedRoles)) {
            Response::forbidden('Insufficient permissions');
        }

        return true;
    }

    /**
     * Check if user can manage (admin or staff)
     */
    public function requireManage()
    {
        return $this->requireRole(['admin', 'staff']);
    }

    /**
     * Check if user is admin
     */
    public function requireAdmin()
    {
        return $this->requireRole(['admin']);
    }

    /**
     * Get current authenticated user
     */
    public static function getCurrentUser()
    {
        return $GLOBALS['current_user'] ?? null;
    }

    /**
     * Log action to database
     */
    public function logAction($action, $userId = null)
    {
        try {
            if ($userId === null) {
                $user = self::getCurrentUser();
                $userId = $user['id'] ?? null;
            }

            $ip = $_SERVER['REMOTE_ADDR'] ?? null;

            $stmt = $this->pdo->prepare('INSERT INTO logs (user_id, action, ip) VALUES (?, ?, ?)');
            $stmt->execute([$userId, $action, $ip]);
        } catch (Exception $e) {
            // Log error but don't fail the request
            error_log('Failed to log action: ' . $e->getMessage());
        }
    }
}
