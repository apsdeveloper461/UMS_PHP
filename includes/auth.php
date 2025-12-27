<?php
/**
 * UMS - Authentication Helper Functions
 * Helper functions for authentication and authorization
 */

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Require user to be logged in, redirect to login if not
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

/**
 * Require user to have specific role
 * @param string $requiredRole The required role (admin, teacher, student)
 */
function requireRole($requiredRole) {
    requireLogin();
    
    if ($_SESSION['role'] !== $requiredRole) {
        http_response_code(403);
        die('Access denied. You do not have permission to access this page.');
    }
}

/**
 * Check if current user has specific role
 * @param string $role The role to check
 * @return bool
 */
function hasRole($role) {
    return isLoggedIn() && $_SESSION['role'] === $role;
}

/**
 * Check if current user is admin
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Check if current user is teacher
 * @return bool
 */
function isTeacher() {
    return hasRole('teacher');
}

/**
 * Check if current user is student
 * @return bool
 */
function isStudent() {
    return hasRole('student');
}

/**
 * Get current logged in user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current logged in user role
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current logged in user email
 * @return string|null
 */
function getCurrentUserEmail() {
    return $_SESSION['email'] ?? null;
}

/**
 * Get current logged in user name
 * @return string|null
 */
function getCurrentUserName() {
    return $_SESSION['name'] ?? null;
}

/**
 * Log user out and redirect to login page
 */
function logout() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

/**
 * Check if user has permission to perform action
 * @param string $action The action to check
 * @param mixed $resource The resource (optional)
 * @return bool
 */
function hasPermission($action, $resource = null) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $role = getCurrentUserRole();
    
    // Admin has all permissions
    if ($role === 'admin') {
        return true;
    }
    
    // Add custom permission logic here based on your requirements
    return false;
}
