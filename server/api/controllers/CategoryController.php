<?php

class CategoryController
{
    private $pdo;
    private $middleware;

    public function __construct($pdo, $middleware)
    {
        $this->pdo = $pdo;
        $this->middleware = $middleware;
    }

    /**
     * GET /api/categories
     * List all categories
     */
    public function index()
    {
        $this->middleware->authenticate();

        $stmt = $this->pdo->query('SELECT c.*, COUNT(d.id) as document_count 
                                   FROM categories c 
                                   LEFT JOIN documents d ON c.id = d.category_id 
                                   GROUP BY c.id 
                                   ORDER BY c.name');
        $categories = $stmt->fetchAll();

        Response::success($categories, 'Categories retrieved successfully');
    }

    /**
     * GET /api/categories/{id}
     * Get single category
     */
    public function show($id)
    {
        $this->middleware->authenticate();

        $stmt = $this->pdo->prepare('SELECT c.*, COUNT(d.id) as document_count 
                                     FROM categories c 
                                     LEFT JOIN documents d ON c.id = d.category_id 
                                     WHERE c.id = ? 
                                     GROUP BY c.id');
        $stmt->execute([$id]);
        $category = $stmt->fetch();

        if (!$category) {
            Response::notFound('Category not found');
        }

        Response::success($category, 'Category retrieved successfully');
    }

    /**
     * POST /api/categories
     * Create new category
     */
    public function store()
    {
        $this->middleware->authenticate();
        $this->middleware->requireAdmin();

        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('name', 'Category name is required')
            ->maxLength('name', 120, 'Category name is too long');

        if ($validator->fails()) {
            Response::validationError($validator->getErrors());
        }

        // Check if category exists
        $stmt = $this->pdo->prepare('SELECT id FROM categories WHERE name = ?');
        $stmt->execute([$data['name']]);
        if ($stmt->fetch()) {
            Response::error('Category already exists', 409);
        }

        try {
            $stmt = $this->pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$data['name']]);
            $id = $this->pdo->lastInsertId();

            $user = Middleware::getCurrentUser();
            $this->middleware->logAction('create category via API: ' . $data['name'], $user['id']);

            Response::created([
                'id' => $id,
                'name' => $data['name']
            ], 'Category created successfully');
        } catch (PDOException $e) {
            Response::serverError('Failed to create category: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/categories/{id}
     * Update category
     */
    public function update($id)
    {
        $this->middleware->authenticate();
        $this->middleware->requireAdmin();

        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('name', 'Category name is required')
            ->maxLength('name', 120, 'Category name is too long');

        if ($validator->fails()) {
            Response::validationError($validator->getErrors());
        }

        // Check if category exists
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $category = $stmt->fetch();

        if (!$category) {
            Response::notFound('Category not found');
        }

        // Check if new name already exists
        $stmt = $this->pdo->prepare('SELECT id FROM categories WHERE name = ? AND id != ?');
        $stmt->execute([$data['name'], $id]);
        if ($stmt->fetch()) {
            Response::error('Category name already exists', 409);
        }

        try {
            $stmt = $this->pdo->prepare('UPDATE categories SET name = ? WHERE id = ?');
            $stmt->execute([$data['name'], $id]);

            $user = Middleware::getCurrentUser();
            $this->middleware->logAction('update category via API: ' . $data['name'], $user['id']);

            Response::success([
                'id' => $id,
                'name' => $data['name']
            ], 'Category updated successfully');
        } catch (PDOException $e) {
            Response::serverError('Failed to update category: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/categories/{id}
     * Delete category
     */
    public function delete($id)
    {
        $this->middleware->authenticate();
        $this->middleware->requireAdmin();

        // Check if category exists
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $category = $stmt->fetch();

        if (!$category) {
            Response::notFound('Category not found');
        }

        // Check if category has documents
        $stmt = $this->pdo->prepare('SELECT COUNT(*) as count FROM documents WHERE category_id = ?');
        $stmt->execute([$id]);
        $count = $stmt->fetch()['count'];

        if ($count > 0) {
            Response::error('Cannot delete category with existing documents', 409);
        }

        try {
            $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);

            $user = Middleware::getCurrentUser();
            $this->middleware->logAction('delete category via API: ' . $category['name'], $user['id']);

            Response::success(null, 'Category deleted successfully');
        } catch (PDOException $e) {
            Response::serverError('Failed to delete category: ' . $e->getMessage());
        }
    }
}
