/**
 * API Client for E-Arsip
 * Handles all API communication with automatic token injection
 */

class APIClient {
    constructor(baseURL = '/e-arsip/server/api') {
        this.baseURL = baseURL;
        this.token = localStorage.getItem('auth_token');
    }

    /**
     * Set authentication token
     */
    setToken(token) {
        this.token = token;
        if (token) {
            localStorage.setItem('auth_token', token);
        } else {
            localStorage.removeItem('auth_token');
        }
    }

    /**
     * Get authentication token
     */
    getToken() {
        return this.token || localStorage.getItem('auth_token');
    }

    /**
     * Clear authentication
     */
    clearAuth() {
        this.token = null;
        localStorage.removeItem('auth_token');
        localStorage.removeItem('refresh_token');
        localStorage.removeItem('user');
    }

    /**
     * Make HTTP request
     */
    async request(endpoint, options = {}) {
        const url = `${this.baseURL}/${endpoint}`;

        const headers = {
            ...options.headers
        };

        // Add authorization header if token exists
        const token = this.getToken();
        if (token && !options.skipAuth) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        // Don't set Content-Type for FormData (browser will set it with boundary)
        if (!(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }

        const config = {
            ...options,
            headers
        };

        try {
            const response = await fetch(url, config);

            // Handle non-JSON responses (like file downloads)
            const contentType = response.headers.get('content-type');
            if (contentType && !contentType.includes('application/json')) {
                if (response.ok) {
                    return response;
                }
                throw new Error('Request failed');
            }

            const data = await response.json();

            if (!response.ok) {
                // Handle token expiration
                if (response.status === 401 && data.message.includes('expired')) {
                    // Try to refresh token
                    const refreshed = await this.refreshToken();
                    if (refreshed) {
                        // Retry original request
                        return this.request(endpoint, options);
                    } else {
                        // Redirect to login
                        this.clearAuth();
                        window.location.href = '/e-arsip/clients/login.html';
                    }
                }

                throw new APIError(data.message || 'Request failed', response.status, data);
            }

            return data;
        } catch (error) {
            if (error instanceof APIError) {
                throw error;
            }
            throw new APIError('Network error: ' + error.message, 0);
        }
    }

    /**
     * Refresh authentication token
     */
    async refreshToken() {
        const refreshToken = localStorage.getItem('refresh_token');
        if (!refreshToken) {
            return false;
        }

        try {
            const data = await this.request('auth/refresh', {
                method: 'POST',
                body: JSON.stringify({ refresh_token: refreshToken }),
                skipAuth: true
            });

            if (data.success && data.data.token) {
                this.setToken(data.data.token);
                return true;
            }
            return false;
        } catch (error) {
            return false;
        }
    }

    /**
     * GET request
     */
    async get(endpoint, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const url = queryString ? `${endpoint}?${queryString}` : endpoint;

        return this.request(url, {
            method: 'GET'
        });
    }

    /**
     * POST request
     */
    async post(endpoint, data, isFormData = false) {
        return this.request(endpoint, {
            method: 'POST',
            body: isFormData ? data : JSON.stringify(data)
        });
    }

    /**
     * PUT request
     */
    async put(endpoint, data) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }

    /**
     * DELETE request
     */
    async delete(endpoint) {
        return this.request(endpoint, {
            method: 'DELETE'
        });
    }

    // ===== Authentication Methods =====

    async login(username, password) {
        const data = await this.post('auth/login', { username, password });

        if (data.success) {
            this.setToken(data.data.token);
            localStorage.setItem('refresh_token', data.data.refresh_token);
            localStorage.setItem('user', JSON.stringify(data.data.user));
        }

        return data;
    }

    async register(userData) {
        return this.post('auth/register', userData);
    }

    async logout() {
        try {
            await this.post('auth/logout', {});
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            this.clearAuth();
        }
    }

    async getCurrentUser() {
        return this.get('auth/me');
    }

    // ===== Document Methods =====

    async getDocuments(params = {}) {
        return this.get('documents', params);
    }

    async getDocument(id) {
        return this.get(`documents/${id}`);
    }

    async uploadDocument(formData) {
        return this.post('documents', formData, true);
    }

    async updateDocument(id, data) {
        return this.put(`documents/${id}`, data);
    }

    async deleteDocument(id) {
        return this.delete(`documents/${id}`);
    }

    getDownloadUrl(id) {
        const token = this.getToken();
        return `${this.baseURL}/documents/${id}/download?token=${token}`;
    }

    // ===== Category Methods =====

    async getCategories() {
        return this.get('categories');
    }

    async getCategory(id) {
        return this.get(`categories/${id}`);
    }

    async createCategory(data) {
        return this.post('categories', data);
    }

    async updateCategory(id, data) {
        return this.put(`categories/${id}`, data);
    }

    async deleteCategory(id) {
        return this.delete(`categories/${id}`);
    }

    // ===== User Methods =====

    async getUsers() {
        return this.get('users');
    }

    async getUser(id) {
        return this.get(`users/${id}`);
    }

    async createUser(data) {
        return this.post('users', data);
    }

    async updateUser(id, data) {
        return this.put(`users/${id}`, data);
    }

    async deleteUser(id) {
        return this.delete(`users/${id}`);
    }

    async getRoles() {
        return this.get('roles');
    }
}

/**
 * Custom API Error class
 */
class APIError extends Error {
    constructor(message, status, data = null) {
        super(message);
        this.name = 'APIError';
        this.status = status;
        this.data = data;
    }
}

// Export for use in other files
const api = new APIClient();
