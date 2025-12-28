<?php
/**
 * E-Arsip RESTful API
 * Main router and entry point
 */

// Load configuration
require_once __DIR__ . '/config.php';

// Load utilities
require_once __DIR__ . '/utils/Response.php';
require_once __DIR__ . '/utils/Validator.php';
require_once __DIR__ . '/utils/Middleware.php';

// Load auth
require_once __DIR__ . '/auth/JWTHandler.php';
require_once __DIR__ . '/auth/AuthController.php';

// Load controllers
require_once __DIR__ . '/controllers/DocumentController.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/controllers/UserController.php';

// Initialize JWT handler and middleware
$jwt = new JWTHandler(JWT_SECRET, JWT_ALGORITHM);
$middleware = new Middleware($pdo, $jwt);

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = $_GET['request'] ?? '';

// Remove trailing slash
$path = rtrim($path, '/');

// Split path into segments
$segments = array_filter(explode('/', $path));
$segments = array_values($segments); // Re-index array

/**
 * Route the request
 */
try {
    // Auth routes
    if ($segments[0] === 'auth') {
        $authController = new AuthController($pdo, $jwt, $middleware);

        if ($method === 'POST' && $segments[1] === 'login') {
            $authController->login();
        } elseif ($method === 'POST' && $segments[1] === 'register') {
            $authController->register();
        } elseif ($method === 'POST' && $segments[1] === 'refresh') {
            $authController->refresh();
        } elseif ($method === 'GET' && $segments[1] === 'me') {
            $authController->me();
        } elseif ($method === 'POST' && $segments[1] === 'logout') {
            $authController->logout();
        } else {
            Response::notFound('Auth endpoint not found');
        }
    }

    // Document routes
    elseif ($segments[0] === 'documents') {
        $documentController = new DocumentController($pdo, $middleware);

        if ($method === 'GET' && !isset($segments[1])) {
            $documentController->index();
        } elseif ($method === 'GET' && isset($segments[1]) && $segments[1] !== 'download') {
            $documentController->show($segments[1]);
        } elseif ($method === 'GET' && isset($segments[1]) && isset($segments[2]) && $segments[2] === 'download') {
            $documentController->download($segments[1]);
        } elseif ($method === 'POST' && !isset($segments[1])) {
            $documentController->store();
        } elseif ($method === 'PUT' && isset($segments[1])) {
            $documentController->update($segments[1]);
        } elseif ($method === 'DELETE' && isset($segments[1])) {
            $documentController->delete($segments[1]);
        } else {
            Response::notFound('Document endpoint not found');
        }
    }

    // Category routes
    elseif ($segments[0] === 'categories') {
        $categoryController = new CategoryController($pdo, $middleware);

        if ($method === 'GET' && !isset($segments[1])) {
            $categoryController->index();
        } elseif ($method === 'GET' && isset($segments[1])) {
            $categoryController->show($segments[1]);
        } elseif ($method === 'POST' && !isset($segments[1])) {
            $categoryController->store();
        } elseif ($method === 'PUT' && isset($segments[1])) {
            $categoryController->update($segments[1]);
        } elseif ($method === 'DELETE' && isset($segments[1])) {
            $categoryController->delete($segments[1]);
        } else {
            Response::notFound('Category endpoint not found');
        }
    }

    // User routes
    elseif ($segments[0] === 'users') {
        $userController = new UserController($pdo, $middleware);

        if ($method === 'GET' && !isset($segments[1])) {
            $userController->index();
        } elseif ($method === 'GET' && isset($segments[1])) {
            $userController->show($segments[1]);
        } elseif ($method === 'POST' && !isset($segments[1])) {
            $userController->store();
        } elseif ($method === 'PUT' && isset($segments[1])) {
            $userController->update($segments[1]);
        } elseif ($method === 'DELETE' && isset($segments[1])) {
            $userController->delete($segments[1]);
        } else {
            Response::notFound('User endpoint not found');
        }
    }

    // Roles route
    elseif ($segments[0] === 'roles' && $method === 'GET') {
        $userController = new UserController($pdo, $middleware);
        $userController->roles();
    }

    // Root endpoint - API info
    elseif (empty($segments[0]) || $segments[0] === '') {
        Response::success([
            'name' => 'E-Arsip API',
            'version' => '1.0.0',
            'description' => 'RESTful API for E-Arsip document management system',
            'endpoints' => [
                'auth' => '/api/auth/*',
                'documents' => '/api/documents',
                'categories' => '/api/categories',
                'users' => '/api/users',
                'roles' => '/api/roles'
            ],
            'documentation' => '/api/docs'
        ], 'Welcome to E-Arsip API');
    }

    // Not found
    else {
        Response::notFound('Endpoint not found');
    }

} catch (Exception $e) {
    Response::serverError('An error occurred: ' . $e->getMessage());
}
