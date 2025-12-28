# E-Arsip RESTful API Documentation

## Base URL
```
http://localhost/e-arsip/server/api
```

## Authentication

All endpoints except login and register require authentication using JWT Bearer token.

### Headers
```
Authorization: Bearer <your_jwt_token>
Content-Type: application/json
```

---

## Authentication Endpoints

### POST /auth/login
Login with username and password to receive JWT token.

**Request Body:**
```json
{
  "username": "king",
  "password": "password123"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "user": {
      "id": 1,
      "username": "king",
      "full_name": "Administrator",
      "role": "admin"
    }
  }
}
```

**Error Responses:**
- `401 Unauthorized`: Invalid credentials
- `422 Unprocessable Entity`: Validation error

---

### POST /auth/register
Register a new user account.

**Request Body:**
```json
{
  "username": "newuser",
  "password": "password123",
  "full_name": "New User",
  "role_id": 3
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "id": 5,
    "username": "newuser",
    "full_name": "New User",
    "role": "viewer"
  }
}
```

---

### POST /auth/refresh
Refresh an expired access token using refresh token.

**Request Body:**
```json
{
  "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Token refreshed successfully",
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
  }
}
```

---

### GET /auth/me
Get current authenticated user information.

**Headers Required:** Authorization

**Response (200 OK):**
```json
{
  "success": true,
  "message": "User information retrieved",
  "data": {
    "id": 1,
    "username": "king",
    "full_name": "Administrator",
    "role": "admin",
    "created_at": "2025-11-04 19:37:30"
  }
}
```

---

### POST /auth/logout
Logout current user (client should remove token).

**Headers Required:** Authorization

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Logged out successfully",
  "data": null
}
```

---

## Document Endpoints

### GET /documents
List all documents with pagination and filters.

**Headers Required:** Authorization

**Query Parameters:**
- `page` (optional): Page number (default: 1)
- `limit` (optional): Items per page (default: 20, max: 100)
- `search` (optional): Search in title and filename
- `category_id` (optional): Filter by category ID

**Example:**
```
GET /documents?page=1&limit=10&search=laporan&category_id=4
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Documents retrieved successfully",
  "data": {
    "documents": [
      {
        "id": 1,
        "title": "Laporan Keuangan 2025",
        "filename": "abc123def456.pdf",
        "original_name": "laporan_keuangan.pdf",
        "mime": "application/pdf",
        "size": 1024000,
        "category": {
          "id": 4,
          "name": "Laporan"
        },
        "tags": ["keuangan", "2025"],
        "uploaded_by": {
          "id": 1,
          "username": "king",
          "full_name": "Administrator"
        },
        "version": 1,
        "parent_id": null,
        "created_at": "2025-12-25 10:00:00"
      }
    ],
    "pagination": {
      "current_page": 1,
      "per_page": 10,
      "total": 25,
      "total_pages": 3
    }
  }
}
```

---

### GET /documents/{id}
Get single document details.

**Headers Required:** Authorization

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Document retrieved successfully",
  "data": {
    "id": 1,
    "title": "Laporan Keuangan 2025",
    "filename": "abc123def456.pdf",
    "original_name": "laporan_keuangan.pdf",
    "mime": "application/pdf",
    "size": 1024000,
    "category": {
      "id": 4,
      "name": "Laporan"
    },
    "tags": ["keuangan", "2025"],
    "uploaded_by": {
      "id": 1,
      "username": "king",
      "full_name": "Administrator"
    },
    "version": 1,
    "parent_id": null,
    "created_at": "2025-12-25 10:00:00"
  }
}
```

**Error Responses:**
- `404 Not Found`: Document not found

---

### POST /documents
Upload a new document.

**Headers Required:** Authorization  
**Permission Required:** admin or staff role

**Content-Type:** `multipart/form-data`

**Form Data:**
- `title` (required): Document title
- `file` (required): File to upload (PDF, DOC, DOCX)
- `category_id` (optional): Category ID
- `tags` (optional): Comma-separated tags

**Example using cURL:**
```bash
curl -X POST http://localhost/e-arsip/server/api/documents \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "title=Laporan Keuangan" \
  -F "file=@/path/to/file.pdf" \
  -F "category_id=4" \
  -F "tags=keuangan,2025"
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Document uploaded successfully",
  "data": {
    "id": 10,
    "title": "Laporan Keuangan",
    "filename": "xyz789abc123.pdf",
    "original_name": "file.pdf",
    "version": 1
  }
}
```

**Error Responses:**
- `400 Bad Request`: File upload error or validation error
- `403 Forbidden`: Insufficient permissions
- `422 Unprocessable Entity`: Validation error

---

### PUT /documents/{id}
Update document metadata (title, category, tags).

**Headers Required:** Authorization  
**Permission Required:** admin or staff role

**Request Body:**
```json
{
  "title": "Updated Title",
  "category_id": 5,
  "tags": ["new", "tags"]
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Document updated successfully",
  "data": null
}
```

**Error Responses:**
- `403 Forbidden`: Insufficient permissions
- `404 Not Found`: Document not found

---

### DELETE /documents/{id}
Delete a document permanently.

**Headers Required:** Authorization  
**Permission Required:** admin role only

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Document deleted successfully",
  "data": null
}
```

**Error Responses:**
- `403 Forbidden`: Insufficient permissions
- `404 Not Found`: Document not found

---

### GET /documents/{id}/download
Download document file.

**Headers Required:** Authorization

**Response:** Binary file with appropriate headers
```
Content-Type: application/pdf
Content-Disposition: attachment; filename="original_filename.pdf"
```

**Error Responses:**
- `404 Not Found`: Document or file not found

---

## Category Endpoints

### GET /categories
List all categories with document count.

**Headers Required:** Authorization

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Categories retrieved successfully",
  "data": [
    {
      "id": 1,
      "name": "Surat Keputusan",
      "document_count": 15
    },
    {
      "id": 2,
      "name": "Proposal",
      "document_count": 8
    }
  ]
}
```

---

### GET /categories/{id}
Get single category details.

**Headers Required:** Authorization

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Category retrieved successfully",
  "data": {
    "id": 1,
    "name": "Surat Keputusan",
    "document_count": 15
  }
}
```

---

### POST /categories
Create a new category.

**Headers Required:** Authorization  
**Permission Required:** admin role only

**Request Body:**
```json
{
  "name": "New Category"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Category created successfully",
  "data": {
    "id": 7,
    "name": "New Category"
  }
}
```

---

### PUT /categories/{id}
Update category name.

**Headers Required:** Authorization  
**Permission Required:** admin role only

**Request Body:**
```json
{
  "name": "Updated Category Name"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Category updated successfully",
  "data": {
    "id": 7,
    "name": "Updated Category Name"
  }
}
```

---

### DELETE /categories/{id}
Delete a category (only if no documents are assigned).

**Headers Required:** Authorization  
**Permission Required:** admin role only

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Category deleted successfully",
  "data": null
}
```

**Error Responses:**
- `409 Conflict`: Category has existing documents

---

## User Endpoints

### GET /users
List all users (admin only).

**Headers Required:** Authorization  
**Permission Required:** admin role only

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Users retrieved successfully",
  "data": [
    {
      "id": 1,
      "username": "king",
      "full_name": "Administrator",
      "role_name": "admin",
      "created_at": "2025-11-04 19:37:30"
    }
  ]
}
```

---

### GET /users/{id}
Get single user details.

**Headers Required:** Authorization  
**Permission:** Users can view their own profile, admins can view any

**Response (200 OK):**
```json
{
  "success": true,
  "message": "User retrieved successfully",
  "data": {
    "id": 1,
    "username": "king",
    "full_name": "Administrator",
    "role_name": "admin",
    "created_at": "2025-11-04 19:37:30"
  }
}
```

---

### POST /users
Create a new user (admin only).

**Headers Required:** Authorization  
**Permission Required:** admin role only

**Request Body:**
```json
{
  "username": "newuser",
  "password": "password123",
  "full_name": "New User",
  "role_id": 2
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "User created successfully",
  "data": {
    "id": 6,
    "username": "newuser",
    "full_name": "New User",
    "role_name": "staff"
  }
}
```

---

### PUT /users/{id}
Update user information.

**Headers Required:** Authorization  
**Permission:** Users can update their own profile, admins can update any

**Request Body:**
```json
{
  "full_name": "Updated Name",
  "password": "newpassword123",
  "role_id": 2
}
```

> **Note:** Only admins can change `role_id`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "User updated successfully",
  "data": null
}
```

---

### DELETE /users/{id}
Delete a user (admin only, cannot delete self).

**Headers Required:** Authorization  
**Permission Required:** admin role only

**Response (200 OK):**
```json
{
  "success": true,
  "message": "User deleted successfully",
  "data": null
}
```

---

### GET /roles
Get all available roles.

**Headers Required:** Authorization

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Roles retrieved successfully",
  "data": [
    {
      "id": 1,
      "name": "admin"
    },
    {
      "id": 2,
      "name": "staff"
    },
    {
      "id": 3,
      "name": "viewer"
    }
  ]
}
```

---

## Error Responses

All error responses follow this format:

```json
{
  "success": false,
  "message": "Error message",
  "errors": {
    "field_name": "Specific error for this field"
  }
}
```

### HTTP Status Codes

- `200 OK`: Request successful
- `201 Created`: Resource created successfully
- `204 No Content`: Request successful, no content to return
- `400 Bad Request`: Invalid request
- `401 Unauthorized`: Authentication required or invalid token
- `403 Forbidden`: Insufficient permissions
- `404 Not Found`: Resource not found
- `409 Conflict`: Resource conflict (e.g., duplicate)
- `422 Unprocessable Entity`: Validation error
- `500 Internal Server Error`: Server error

---

## Rate Limiting

Currently no rate limiting is implemented. Consider implementing rate limiting in production.

---

## CORS

CORS is enabled for all origins in development. Update `CORS_ORIGIN` in `config.php` for production.

---

## Testing with cURL

### Login Example
```bash
curl -X POST http://localhost/e-arsip/server/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"king","password":"your_password"}'
```

### Get Documents Example
```bash
curl -X GET http://localhost/e-arsip/server/api/documents \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Upload Document Example
```bash
curl -X POST http://localhost/e-arsip/server/api/documents \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "title=Test Document" \
  -F "file=@/path/to/file.pdf" \
  -F "category_id=1" \
  -F "tags=test,sample"
```

---

## Support

For issues or questions, please contact the development team.
