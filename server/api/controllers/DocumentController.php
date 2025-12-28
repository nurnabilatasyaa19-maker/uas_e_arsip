<?php

class DocumentController
{
    private $pdo;
    private $middleware;

    public function __construct($pdo, $middleware)
    {
        $this->pdo = $pdo;
        $this->middleware = $middleware;
    }

    /**
     * GET /api/documents
     * List all documents with pagination and filters
     */
    public function index()
    {
        $this->middleware->authenticate();

        // Get query parameters
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $limit = isset($_GET['limit']) ? min(intval($_GET['limit']), MAX_PAGE_SIZE) : DEFAULT_PAGE_SIZE;
        $offset = ($page - 1) * $limit;

        $search = $_GET['search'] ?? '';
        $categoryId = $_GET['category_id'] ?? '';
        $tag = $_GET['tag'] ?? '';

        // Build query
        $sql = 'SELECT d.*, c.name AS category_name, u.full_name, u.username,
                GROUP_CONCAT(t.name) as tags
                FROM documents d
                LEFT JOIN categories c ON d.category_id = c.id
                LEFT JOIN users u ON d.uploaded_by = u.id
                LEFT JOIN document_tags dt ON d.id = dt.document_id
                LEFT JOIN tags t ON dt.tag_id = t.id
                WHERE 1=1';

        $params = [];

        if ($search) {
            $sql .= ' AND (d.title LIKE ? OR d.original_name LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        if ($categoryId) {
            $sql .= ' AND d.category_id = ?';
            $params[] = $categoryId;
        }

        $sql .= ' GROUP BY d.id ORDER BY d.created_at DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();

        // Get total count
        $countSql = 'SELECT COUNT(DISTINCT d.id) as total FROM documents d WHERE 1=1';
        $countParams = [];

        if ($search) {
            $countSql .= ' AND (d.title LIKE ? OR d.original_name LIKE ?)';
            $countParams[] = "%$search%";
            $countParams[] = "%$search%";
        }

        if ($categoryId) {
            $countSql .= ' AND d.category_id = ?';
            $countParams[] = $categoryId;
        }

        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($countParams);
        $total = $countStmt->fetch()['total'];

        // Format documents
        $formattedDocs = array_map(function ($doc) {
            return [
                'id' => $doc['id'],
                'title' => $doc['title'],
                'filename' => $doc['filename'],
                'original_name' => $doc['original_name'],
                'mime' => $doc['mime'],
                'size' => $doc['size'],
                'category' => $doc['category_id'] ? [
                    'id' => $doc['category_id'],
                    'name' => $doc['category_name']
                ] : null,
                'tags' => $doc['tags'] ? explode(',', $doc['tags']) : [],
                'uploaded_by' => [
                    'id' => $doc['uploaded_by'],
                    'username' => $doc['username'],
                    'full_name' => $doc['full_name']
                ],
                'version' => $doc['version'],
                'parent_id' => $doc['parent_id'],
                'created_at' => $doc['created_at']
            ];
        }, $documents);

        Response::success([
            'documents' => $formattedDocs,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ], 'Documents retrieved successfully');
    }

    /**
     * GET /api/documents/{id}
     * Get single document
     */
    public function show($id)
    {
        $this->middleware->authenticate();

        $stmt = $this->pdo->prepare('SELECT d.*, c.name AS category_name, u.full_name, u.username,
                                     GROUP_CONCAT(t.name) as tags
                                     FROM documents d
                                     LEFT JOIN categories c ON d.category_id = c.id
                                     LEFT JOIN users u ON d.uploaded_by = u.id
                                     LEFT JOIN document_tags dt ON d.id = dt.document_id
                                     LEFT JOIN tags t ON dt.tag_id = t.id
                                     WHERE d.id = ?
                                     GROUP BY d.id');
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Response::notFound('Document not found');
        }

        $formattedDoc = [
            'id' => $doc['id'],
            'title' => $doc['title'],
            'filename' => $doc['filename'],
            'original_name' => $doc['original_name'],
            'mime' => $doc['mime'],
            'size' => $doc['size'],
            'category' => $doc['category_id'] ? [
                'id' => $doc['category_id'],
                'name' => $doc['category_name']
            ] : null,
            'tags' => $doc['tags'] ? explode(',', $doc['tags']) : [],
            'uploaded_by' => [
                'id' => $doc['uploaded_by'],
                'username' => $doc['username'],
                'full_name' => $doc['full_name']
            ],
            'version' => $doc['version'],
            'parent_id' => $doc['parent_id'],
            'created_at' => $doc['created_at']
        ];

        Response::success($formattedDoc, 'Document retrieved successfully');
    }

    /**
     * POST /api/documents
     * Upload new document
     */
    public function store()
    {
        $this->middleware->authenticate();
        $this->middleware->requireManage();

        $user = Middleware::getCurrentUser();

        // Validate input
        $title = $_POST['title'] ?? '';
        $categoryId = $_POST['category_id'] ?? null;
        $tagsInput = $_POST['tags'] ?? '';
        $file = $_FILES['file'] ?? null;

        if (!$title || !$file) {
            Response::validationError(['title' => 'Title and file are required']);
        }

        // Validate file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Response::error('File upload failed', 400);
        }

        if ($file['size'] > MAX_FILE_SIZE) {
            Response::error('File size exceeds maximum allowed size', 400);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!in_array($mime, ALLOWED_MIME_TYPES)) {
            Response::error('File type not allowed', 400);
        }

        // Save file
        try {
            $this->pdo->beginTransaction();

            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $uniq = bin2hex(random_bytes(8));
            $stored = $uniq . '.' . $ext;

            if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $stored)) {
                throw new Exception('Failed to save file');
            }

            // Check for existing document with same title (versioning)
            $stmt = $this->pdo->prepare('SELECT id, version FROM documents WHERE title = ? ORDER BY version DESC LIMIT 1');
            $stmt->execute([$title]);
            $prev = $stmt->fetch();
            $parentId = $prev ? $prev['id'] : null;
            $version = $prev ? $prev['version'] + 1 : 1;

            // Insert document
            $stmt = $this->pdo->prepare('INSERT INTO documents (title, filename, original_name, mime, size, category_id, uploaded_by, parent_id, version) 
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$title, $stored, $file['name'], $mime, $file['size'], $categoryId, $user['id'], $parentId, $version]);
            $docId = $this->pdo->lastInsertId();

            // Handle tags
            if ($tagsInput) {
                $tags = array_filter(array_map('trim', explode(',', $tagsInput)));
                foreach ($tags as $tagName) {
                    $stmt = $this->pdo->prepare('SELECT id FROM tags WHERE name = ?');
                    $stmt->execute([$tagName]);
                    $tag = $stmt->fetch();

                    if (!$tag) {
                        $stmt = $this->pdo->prepare('INSERT INTO tags (name) VALUES (?)');
                        $stmt->execute([$tagName]);
                        $tagId = $this->pdo->lastInsertId();
                    } else {
                        $tagId = $tag['id'];
                    }

                    $stmt = $this->pdo->prepare('INSERT IGNORE INTO document_tags (document_id, tag_id) VALUES (?, ?)');
                    $stmt->execute([$docId, $tagId]);
                }
            }

            $this->middleware->logAction('upload document via API: ' . $title, $user['id']);
            $this->pdo->commit();

            // Get created document
            $stmt = $this->pdo->prepare('SELECT d.*, c.name AS category_name FROM documents d 
                                         LEFT JOIN categories c ON d.category_id = c.id 
                                         WHERE d.id = ?');
            $stmt->execute([$docId]);
            $doc = $stmt->fetch();

            Response::created([
                'id' => $doc['id'],
                'title' => $doc['title'],
                'filename' => $doc['filename'],
                'original_name' => $doc['original_name'],
                'version' => $doc['version']
            ], 'Document uploaded successfully');
        } catch (Exception $e) {
            $this->pdo->rollBack();
            Response::serverError('Failed to upload document: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/documents/{id}
     * Update document metadata
     */
    public function update($id)
    {
        $this->middleware->authenticate();
        $this->middleware->requireManage();

        $user = Middleware::getCurrentUser();
        $data = json_decode(file_get_contents('php://input'), true);

        // Check if document exists
        $stmt = $this->pdo->prepare('SELECT * FROM documents WHERE id = ?');
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Response::notFound('Document not found');
        }

        try {
            $this->pdo->beginTransaction();

            $updates = [];
            $params = [];

            if (isset($data['title'])) {
                $updates[] = 'title = ?';
                $params[] = $data['title'];
            }

            if (isset($data['category_id'])) {
                $updates[] = 'category_id = ?';
                $params[] = $data['category_id'];
            }

            if (!empty($updates)) {
                $params[] = $id;
                $sql = 'UPDATE documents SET ' . implode(', ', $updates) . ' WHERE id = ?';
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
            }

            // Update tags if provided
            if (isset($data['tags'])) {
                // Remove existing tags
                $stmt = $this->pdo->prepare('DELETE FROM document_tags WHERE document_id = ?');
                $stmt->execute([$id]);

                // Add new tags
                if (!empty($data['tags'])) {
                    $tags = is_array($data['tags']) ? $data['tags'] : explode(',', $data['tags']);
                    foreach ($tags as $tagName) {
                        $tagName = trim($tagName);
                        if (!$tagName)
                            continue;

                        $stmt = $this->pdo->prepare('SELECT id FROM tags WHERE name = ?');
                        $stmt->execute([$tagName]);
                        $tag = $stmt->fetch();

                        if (!$tag) {
                            $stmt = $this->pdo->prepare('INSERT INTO tags (name) VALUES (?)');
                            $stmt->execute([$tagName]);
                            $tagId = $this->pdo->lastInsertId();
                        } else {
                            $tagId = $tag['id'];
                        }

                        $stmt = $this->pdo->prepare('INSERT IGNORE INTO document_tags (document_id, tag_id) VALUES (?, ?)');
                        $stmt->execute([$id, $tagId]);
                    }
                }
            }

            $this->middleware->logAction('update document via API: ' . $doc['title'], $user['id']);
            $this->pdo->commit();

            Response::success(null, 'Document updated successfully');
        } catch (Exception $e) {
            $this->pdo->rollBack();
            Response::serverError('Failed to update document: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/documents/{id}
     * Delete document
     */
    public function delete($id)
    {
        $this->middleware->authenticate();
        $this->middleware->requireAdmin();

        $user = Middleware::getCurrentUser();

        // Check if document exists
        $stmt = $this->pdo->prepare('SELECT * FROM documents WHERE id = ?');
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Response::notFound('Document not found');
        }

        try {
            // Delete file
            $filePath = UPLOAD_DIR . '/' . $doc['filename'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            // Delete from database
            $stmt = $this->pdo->prepare('DELETE FROM documents WHERE id = ?');
            $stmt->execute([$id]);

            $this->middleware->logAction('delete document via API: ' . $doc['title'], $user['id']);

            Response::success(null, 'Document deleted successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to delete document: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/documents/{id}/download
     * Download document file
     */
    public function download($id)
    {
        $this->middleware->authenticate();

        $user = Middleware::getCurrentUser();

        $stmt = $this->pdo->prepare('SELECT * FROM documents WHERE id = ?');
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if (!$doc) {
            Response::notFound('Document not found');
        }

        $filePath = UPLOAD_DIR . '/' . $doc['filename'];

        if (!file_exists($filePath)) {
            Response::notFound('File not found on server');
        }

        $this->middleware->logAction('download document via API: ' . $doc['title'], $user['id']);

        // Send file
        header('Content-Type: ' . $doc['mime']);
        header('Content-Disposition: attachment; filename="' . $doc['original_name'] . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }
}
