<?php
/**
 * UMS - Get Subjects API
 * Returns subjects with optional filtering
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
$auth->requireAuth();

$db = Database::getInstance();
$user = $_SESSION['user'];

try {
    $courseId = $_GET['course_id'] ?? null;
    $semester = $_GET['semester'] ?? null;
    $facultyId = $_GET['faculty_id'] ?? null;
    
    $where = [];
    $params = [];
    
    if ($courseId) {
        $where[] = "s.course_id = ?";
        $params[] = $courseId;
    }
    
    if ($semester) {
        $where[] = "s.semester = ?";
        $params[] = $semester;
    }
    
    if ($facultyId) {
        $where[] = "s.faculty_id = ?";
        $params[] = $facultyId;
    }
    
    // For faculty, only show their subjects
    if ($user['role'] === 'faculty') {
        $stmt = $db->prepare("SELECT id FROM faculty WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $faculty = $stmt->fetch();
        if ($faculty) {
            $where[] = "s.faculty_id = ?";
            $params[] = $faculty['id'];
        }
    }
    
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    $stmt = $db->prepare("
        SELECT s.*, c.name as course_name, 
               CONCAT(u.full_name) as faculty_name
        FROM subjects s
        LEFT JOIN courses c ON s.course_id = c.id
        LEFT JOIN faculty f ON s.faculty_id = f.id
        LEFT JOIN users u ON f.user_id = u.id
        $whereClause
        ORDER BY s.semester, s.name
    ");
    $stmt->execute($params);
    $subjects = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $subjects
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch subjects'
    ]);
}
