<?php
/**
 * UMS - Get Courses API
 * Returns courses with optional filtering
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
$auth->requireAuth();

$db = Database::getInstance();

try {
    $departmentId = $_GET['department_id'] ?? null;
    $status = $_GET['status'] ?? null;
    
    $where = [];
    $params = [];
    
    if ($departmentId) {
        $where[] = "c.department_id = ?";
        $params[] = $departmentId;
    }
    
    if ($status) {
        $where[] = "c.status = ?";
        $params[] = $status;
    }
    
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    $stmt = $db->prepare("
        SELECT c.*, d.name as department_name,
               (SELECT COUNT(*) FROM students s WHERE s.course_id = c.id) as student_count
        FROM courses c
        LEFT JOIN departments d ON c.department_id = d.id
        $whereClause
        ORDER BY c.name
    ");
    $stmt->execute($params);
    $courses = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $courses
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch courses'
    ]);
}
