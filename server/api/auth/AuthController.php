<?php

class AuthController
{
    private $pdo;
    private $jwt;
    private $middleware;

    public function __construct($pdo, $jwt, $middleware)
    {
        $this->pdo = $pdo;
        $this->jwt = $jwt;
        $this->middleware = $middleware;
    }

    /**
     * POST /api/auth/login
     * Login user and return JWT token
     */
    public function login()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate input
        $validator = new Validator($data);
        $validator->required('username', 'Username is required')
            ->required('password', 'Password is required');

        if ($validator->fails()) {
            Response::validationError($validator->getErrors());
        }

        $username = $data['username'];
        $password = $data['password'];

        // Find user
        $stmt = $this->pdo->prepare('SELECT u.*, r.name as role_name FROM users u 
                                     JOIN roles r ON u.role_id = r.id 
                                     WHERE u.username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            Response::error('Invalid username or password', 401);
        }

        // Generate tokens
        $accessToken = $this->jwt->encode([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role_name']
        ], JWT_ACCESS_TOKEN_EXPIRY);

        $refreshToken = $this->jwt->encode([
            'user_id' => $user['id'],
            'type' => 'refresh'
        ], JWT_REFRESH_TOKEN_EXPIRY);

        // Log login
        $this->middleware->logAction('login via API', $user['id']);

        Response::success([
            'token' => $accessToken,
            'refresh_token' => $refreshToken,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role_name']
            ]
        ], 'Login successful');
    }

    /**
     * POST /api/auth/register
     * Register new user
     */
    public function register()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate input
        $validator = new Validator($data);
        $validator->required('username', 'Username is required')
            ->minLength('username', 3, 'Username must be at least 3 characters')
            ->required('password', 'Password is required')
            ->minLength('password', 6, 'Password must be at least 6 characters')
            ->required('full_name', 'Full name is required');

        if ($validator->fails()) {
            Response::validationError($validator->getErrors());
        }

        // Check if username exists
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$data['username']]);
        if ($stmt->fetch()) {
            Response::error('Username already exists', 409);
        }

        // Create user
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $roleId = $data['role_id'] ?? 3; // Default to viewer role

        try {
            $stmt = $this->pdo->prepare('INSERT INTO users (username, password, full_name, role_id) VALUES (?, ?, ?, ?)');
            $stmt->execute([$data['username'], $hashedPassword, $data['full_name'], $roleId]);

            $userId = $this->pdo->lastInsertId();

            // Get created user
            $stmt = $this->pdo->prepare('SELECT u.*, r.name as role_name FROM users u 
                                         JOIN roles r ON u.role_id = r.id 
                                         WHERE u.id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            // Log registration
            $this->middleware->logAction('user registered via API: ' . $data['username'], $userId);

            Response::created([
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role_name']
            ], 'User registered successfully');
        } catch (PDOException $e) {
            Response::serverError('Failed to create user: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/auth/refresh
     * Refresh access token using refresh token
     */
    public function refresh()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['refresh_token'])) {
            Response::error('Refresh token is required', 400);
        }

        try {
            $payload = $this->jwt->decode($data['refresh_token']);

            if (!isset($payload['type']) || $payload['type'] !== 'refresh') {
                Response::error('Invalid refresh token', 401);
            }

            // Generate new access token
            $stmt = $this->pdo->prepare('SELECT u.*, r.name as role_name FROM users u 
                                         JOIN roles r ON u.role_id = r.id 
                                         WHERE u.id = ?');
            $stmt->execute([$payload['user_id']]);
            $user = $stmt->fetch();

            if (!$user) {
                Response::error('User not found', 404);
            }

            $accessToken = $this->jwt->encode([
                'user_id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role_name']
            ], JWT_ACCESS_TOKEN_EXPIRY);

            Response::success([
                'token' => $accessToken
            ], 'Token refreshed successfully');
        } catch (Exception $e) {
            Response::error('Invalid or expired refresh token', 401);
        }
    }

    /**
     * GET /api/auth/me
     * Get current user information
     */
    public function me()
    {
        $this->middleware->authenticate();
        $user = Middleware::getCurrentUser();

        Response::success([
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role_name'],
            'created_at' => $user['created_at']
        ], 'User information retrieved');
    }

    /**
     * POST /api/auth/logout
     * Logout user (client-side token removal)
     */
    public function logout()
    {
        $this->middleware->authenticate();
        $user = Middleware::getCurrentUser();

        $this->middleware->logAction('logout via API', $user['id']);

        Response::success(null, 'Logged out successfully');
    }
}
