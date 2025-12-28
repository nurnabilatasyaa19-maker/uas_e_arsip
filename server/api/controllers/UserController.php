<?php

class UserController
{
    private $pdo;
    private $middleware;

    public function __construct($pdo, $middleware)
    {
        $this->pdo = $pdo;
        $this->middleware = $middleware;
    }

    /**
     * GET /api/users
     * List all users (admin only)
     */
    public function index()
    {
        $this->middleware->authenticate();
        $this->middleware->requireAdmin();

        $stmt = $this->pdo->query('SELECT u.id, u.username, u.full_name, u.created_at, r.name as role_name 
                                   FROM users u 
                                   JOIN roles r ON u.role_id = r.id 
                                   ORDER BY u.created_at DESC');
        $users = $stmt->fetchAll();

        Response::success($users, 'Users retrieved successfully');
    }

    /**
     * GET /api/users/{id}
     * Get single user
     */
    public function show($id)
    {
        $this->middleware->authenticate();

        $currentUser = Middleware::getCurrentUser();

        // Users can view their own profile, admins can view any
        if ($currentUser['role_name'] !== 'admin' && $currentUser['id'] != $id) {
            Response::forbidden('You can only view your own profile');
        }

        $stmt = $this->pdo->prepare('SELECT u.id, u.username, u.full_name, u.created_at, r.name as role_name 
                                     FROM users u 
                                     JOIN roles r ON u.role_id = r.id 
                                     WHERE u.id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::notFound('User not found');
        }

        Response::success($user, 'User retrieved successfully');
    }

    /**
     * POST /api/users
     * Create new user (admin only)
     */
    public function store()
    {
        $this->middleware->authenticate();
        $this->middleware->requireAdmin();

        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('username', 'Username is required')
            ->minLength('username', 3, 'Username must be at least 3 characters')
            ->required('password', 'Password is required')
            ->minLength('password', 6, 'Password must be at least 6 characters')
            ->required('full_name', 'Full name is required')
            ->required('role_id', 'Role is required');

        if ($validator->fails()) {
            Response::validationError($validator->getErrors());
        }

        // Check if username exists
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$data['username']]);
        if ($stmt->fetch()) {
            Response::error('Username already exists', 409);
        }

        // Validate role exists
        $stmt = $this->pdo->prepare('SELECT id FROM roles WHERE id = ?');
        $stmt->execute([$data['role_id']]);
        if (!$stmt->fetch()) {
            Response::error('Invalid role', 400);
        }

        try {
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

            $stmt = $this->pdo->prepare('INSERT INTO users (username, password, full_name, role_id) VALUES (?, ?, ?, ?)');
            $stmt->execute([$data['username'], $hashedPassword, $data['full_name'], $data['role_id']]);

            $userId = $this->pdo->lastInsertId();

            $currentUser = Middleware::getCurrentUser();
            $this->middleware->logAction('create user via API: ' . $data['username'], $currentUser['id']);

            // Get created user
            $stmt = $this->pdo->prepare('SELECT u.id, u.username, u.full_name, r.name as role_name 
                                         FROM users u 
                                         JOIN roles r ON u.role_id = r.id 
                                         WHERE u.id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            Response::created($user, 'User created successfully');
        } catch (PDOException $e) {
            Response::serverError('Failed to create user: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/users/{id}
     * Update user
     */
    public function update($id)
    {
        $this->middleware->authenticate();

        $currentUser = Middleware::getCurrentUser();

        // Users can update their own profile, admins can update any
        if ($currentUser['role_name'] !== 'admin' && $currentUser['id'] != $id) {
            Response::forbidden('You can only update your own profile');
        }

        $data = json_decode(file_get_contents('php://input'), true);

        // Check if user exists
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::notFound('User not found');
        }

        try {
            $updates = [];
            $params = [];

            if (isset($data['full_name'])) {
                $updates[] = 'full_name = ?';
                $params[] = $data['full_name'];
            }

            if (isset($data['password']) && !empty($data['password'])) {
                if (strlen($data['password']) < 6) {
                    Response::validationError(['password' => 'Password must be at least 6 characters']);
                }
                $updates[] = 'password = ?';
                $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            // Only admins can change roles
            if (isset($data['role_id']) && $currentUser['role_name'] === 'admin') {
                $updates[] = 'role_id = ?';
                $params[] = $data['role_id'];
            }

            if (empty($updates)) {
                Response::error('No fields to update', 400);
            }

            $params[] = $id;
            $sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            $this->middleware->logAction('update user via API: ' . $user['username'], $currentUser['id']);

            Response::success(null, 'User updated successfully');
        } catch (PDOException $e) {
            Response::serverError('Failed to update user: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/users/{id}
     * Delete user (admin only)
     */
    public function delete($id)
    {
        $this->middleware->authenticate();
        $this->middleware->requireAdmin();

        $currentUser = Middleware::getCurrentUser();

        // Prevent self-deletion
        if ($currentUser['id'] == $id) {
            Response::error('You cannot delete your own account', 400);
        }

        // Check if user exists
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::notFound('User not found');
        }

        try {
            $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);

            $this->middleware->logAction('delete user via API: ' . $user['username'], $currentUser['id']);

            Response::success(null, 'User deleted successfully');
        } catch (PDOException $e) {
            Response::serverError('Failed to delete user: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/roles
     * Get all available roles
     */
    public function roles()
    {
        $this->middleware->authenticate();

        $stmt = $this->pdo->query('SELECT * FROM roles ORDER BY id');
        $roles = $stmt->fetchAll();

        Response::success($roles, 'Roles retrieved successfully');
    }
}
