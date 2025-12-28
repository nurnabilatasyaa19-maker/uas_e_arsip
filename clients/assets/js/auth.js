/**
 * Authentication utilities
 */

const Auth = {
    /**
     * Check if user is logged in
     */
    isLoggedIn() {
        return !!localStorage.getItem('auth_token');
    },

    /**
     * Get current user from localStorage
     */
    getUser() {
        const userStr = localStorage.getItem('user');
        return userStr ? JSON.parse(userStr) : null;
    },

    /**
     * Check if user has specific role
     */
    hasRole(role) {
        const user = this.getUser();
        return user && user.role === role;
    },

    /**
     * Check if user can manage (admin or staff)
     */
    canManage() {
        const user = this.getUser();
        return user && (user.role === 'admin' || user.role === 'staff');
    },

    /**
     * Check if user is admin
     */
    isAdmin() {
        return this.hasRole('admin');
    },

    /**
     * Require authentication (redirect to login if not authenticated)
     */
    requireAuth() {
        if (!this.isLoggedIn()) {
            window.location.href = '/e-arsip/clients/login.html';
            return false;
        }
        return true;
    },

    /**
     * Require specific role
     */
    requireRole(role) {
        if (!this.requireAuth()) return false;

        if (!this.hasRole(role)) {
            alert('You do not have permission to access this page');
            window.location.href = '/e-arsip/clients/dashboard.html';
            return false;
        }
        return true;
    },

    /**
     * Logout and redirect to login
     */
    async logout() {
        try {
            await api.logout();
        } catch (error) {
            console.warn('Logout API failed, forcing client logout:', error);
        } finally {
            this.clearLocalAuth();
            window.location.href = '/e-arsip/clients/login.html';
        }
    },

    /**
     * Clear local authentication data
     */
    clearLocalAuth() {
        localStorage.removeItem('auth_token');
        localStorage.removeItem('refresh_token');
        localStorage.removeItem('user');
    }
};
