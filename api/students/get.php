<?php
require_once '../../config.php';
require_once '../../includes/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$student_id = $_GET['id'] ?? null;

if (!$student_id) {
    echo json_encode(['success' => false, 'message' => 'Student ID required']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            u.user_id, u.first_name, u.last_name, u.email, u.phone, u.status,
            s.roll_number, s.semester, s.admission_date,
            c.course_name, c.course_code,
            d.dept_name as department_name
        FROM users u
        JOIN students s ON u.user_id = s.user_id
        JOIN courses c ON s.course_id = c.course_id
        JOIN departments d ON c.department_id = d.id
        WHERE u.user_id = ? AND u.role = 'student'
    ");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        echo json_encode(['success' => true, 'student' => $student]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Student not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
