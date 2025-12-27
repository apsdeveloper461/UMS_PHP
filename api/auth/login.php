<?php
/**
 * UMS - Login API Endpoint
 */

require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
$password = $input['password'] ?? '';
$role = $input['role'] ?? '';

// Validate input
if (empty($email) || empty($password) || empty($role)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please fill all fields']);
    exit;
}

// Validate role
$validRoles = ['admin', 'faculty', 'student', 'librarian', 'warden'];
if (!in_array($role, $validRoles)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid role selected']);
    exit;
}

// Attempt login
$auth = new Auth();
$result = $auth->login($email, $password, $role);

if ($result['success']) {
    echo json_encode($result);
} else {
    http_response_code(401);
    echo json_encode($result);
}
