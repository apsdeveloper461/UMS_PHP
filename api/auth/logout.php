<?php
/**
 * UMS - Logout API Endpoint
 */

require_once __DIR__ . '/../../includes/Auth.php';

$auth = new Auth();
$result = $auth->logout();

// Redirect to login page
header('Location: ../../login.php');
exit;
