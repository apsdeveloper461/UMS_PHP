<?php
/**
 * UMS - University Management System
 * Main Entry Point
 */

session_start();

// Check if user is already logged in, redirect to their dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    
    switch ($role) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'faculty':
            header('Location: faculty/dashboard.php');
            break;
        case 'student':
            header('Location: student/dashboard.php');
            break;
        case 'librarian':
            header('Location: librarian/dashboard.php');
            break;
        case 'warden':
            header('Location: warden/dashboard.php');
            break;
        default:
            header('Location: login.php');
    }
    exit;
}

// Not logged in, redirect to login page
header('Location: login.php');
exit;
?>
