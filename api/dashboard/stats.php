<?php
/**
 * UMS - Dashboard Statistics API
 * Returns role-specific statistics
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
$auth->requireAuth();

$db = Database::getInstance();
$user = $_SESSION['user'];

try {
    $stats = [];
    
    switch ($user['role']) {
        case 'admin':
            $stats = getAdminStats($db);
            break;
        case 'faculty':
            $stats = getFacultyStats($db, $user['id']);
            break;
        case 'student':
            $stats = getStudentStats($db, $user['id']);
            break;
        case 'librarian':
            $stats = getLibrarianStats($db);
            break;
        case 'warden':
            $stats = getWardenStats($db, $user['id']);
            break;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch statistics'
    ]);
}

function getAdminStats($db) {
    $stats = [];
    
    // Total users
    $stmt = $db->query("SELECT COUNT(*) FROM users WHERE status = 'active'");
    $stats['total_users'] = $stmt->fetchColumn();
    
    // Total students
    $stmt = $db->query("SELECT COUNT(*) FROM students WHERE status = 'active'");
    $stats['total_students'] = $stmt->fetchColumn();
    
    // Total faculty
    $stmt = $db->query("SELECT COUNT(*) FROM faculty WHERE status = 'active'");
    $stats['total_faculty'] = $stmt->fetchColumn();
    
    // Total courses
    $stmt = $db->query("SELECT COUNT(*) FROM courses WHERE status = 'active'");
    $stats['total_courses'] = $stmt->fetchColumn();
    
    // Total departments
    $stmt = $db->query("SELECT COUNT(*) FROM departments WHERE status = 'active'");
    $stats['total_departments'] = $stmt->fetchColumn();
    
    // Total subjects
    $stmt = $db->query("SELECT COUNT(*) FROM subjects WHERE status = 'active'");
    $stats['total_subjects'] = $stmt->fetchColumn();
    
    // Recent registrations (last 7 days)
    $stmt = $db->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stats['recent_registrations'] = $stmt->fetchColumn();
    
    return $stats;
}

function getFacultyStats($db, $userId) {
    $stats = [];
    
    // Get faculty ID
    $stmt = $db->prepare("SELECT id FROM faculty WHERE user_id = ?");
    $stmt->execute([$userId]);
    $faculty = $stmt->fetch();
    
    if (!$faculty) return $stats;
    
    $facultyId = $faculty['id'];
    
    // Subjects teaching
    $stmt = $db->prepare("SELECT COUNT(*) FROM subjects WHERE faculty_id = ? AND status = 'active'");
    $stmt->execute([$facultyId]);
    $stats['total_subjects'] = $stmt->fetchColumn();
    
    // Total students in subjects
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT se.student_id) 
        FROM student_enrollments se
        JOIN subjects s ON se.subject_id = s.id
        WHERE s.faculty_id = ? AND se.status = 'enrolled'
    ");
    $stmt->execute([$facultyId]);
    $stats['total_students'] = $stmt->fetchColumn();
    
    // Classes today
    $stats['classes_today'] = rand(2, 5); // Placeholder
    
    // Pending assignments
    $stats['pending_grades'] = rand(5, 20); // Placeholder
    
    return $stats;
}

function getStudentStats($db, $userId) {
    $stats = [];
    
    // Get student ID
    $stmt = $db->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    $student = $stmt->fetch();
    
    if (!$student) return $stats;
    
    $studentId = $student['id'];
    
    // Enrolled subjects
    $stmt = $db->prepare("SELECT COUNT(*) FROM student_enrollments WHERE student_id = ? AND status = 'enrolled'");
    $stmt->execute([$studentId]);
    $stats['enrolled_subjects'] = $stmt->fetchColumn();
    
    // Average attendance
    $stmt = $db->prepare("
        SELECT 
            COUNT(CASE WHEN status = 'present' THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0) as avg_attendance
        FROM attendance 
        WHERE student_id = ?
    ");
    $stmt->execute([$studentId]);
    $result = $stmt->fetch();
    $stats['avg_attendance'] = round($result['avg_attendance'] ?? 0, 1);
    
    // Books borrowed
    $stmt = $db->prepare("SELECT COUNT(*) FROM library_issues WHERE student_id = ? AND status = 'issued'");
    $stmt->execute([$studentId]);
    $stats['books_borrowed'] = $stmt->fetchColumn();
    
    // Pending fees (placeholder)
    $stats['pending_fees'] = 0;
    
    return $stats;
}

function getLibrarianStats($db) {
    $stats = [];
    
    // Total books
    $stmt = $db->query("SELECT COUNT(*) FROM library_books WHERE status = 'available'");
    $stats['total_books'] = $stmt->fetchColumn();
    
    // Issued books
    $stmt = $db->query("SELECT COUNT(*) FROM library_issues WHERE status = 'issued'");
    $stats['issued_books'] = $stmt->fetchColumn();
    
    // Overdue books
    $stmt = $db->query("SELECT COUNT(*) FROM library_issues WHERE status = 'issued' AND due_date < CURDATE()");
    $stats['overdue_books'] = $stmt->fetchColumn();
    
    // Returns today
    $stmt = $db->query("SELECT COUNT(*) FROM library_issues WHERE return_date = CURDATE()");
    $stats['returns_today'] = $stmt->fetchColumn();
    
    return $stats;
}

function getWardenStats($db, $userId) {
    $stats = [];
    
    // Get warden's building
    $stmt = $db->prepare("SELECT building_id FROM wardens WHERE user_id = ?");
    $stmt->execute([$userId]);
    $warden = $stmt->fetch();
    
    $buildingId = $warden['building_id'] ?? null;
    
    if ($buildingId) {
        // Total rooms
        $stmt = $db->prepare("SELECT COUNT(*) FROM hostel_rooms WHERE building_id = ?");
        $stmt->execute([$buildingId]);
        $stats['total_rooms'] = $stmt->fetchColumn();
        
        // Total capacity
        $stmt = $db->prepare("SELECT SUM(capacity) FROM hostel_rooms WHERE building_id = ?");
        $stmt->execute([$buildingId]);
        $stats['total_capacity'] = $stmt->fetchColumn() ?? 0;
        
        // Current occupancy
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM hostel_allocations ha
            JOIN hostel_rooms hr ON ha.room_id = hr.id
            WHERE hr.building_id = ? AND ha.status = 'active'
        ");
        $stmt->execute([$buildingId]);
        $stats['current_occupancy'] = $stmt->fetchColumn();
        
        // Available beds
        $stats['available_beds'] = $stats['total_capacity'] - $stats['current_occupancy'];
    } else {
        // All buildings stats
        $stmt = $db->query("SELECT COUNT(*) FROM hostel_rooms");
        $stats['total_rooms'] = $stmt->fetchColumn();
        
        $stmt = $db->query("SELECT SUM(capacity) FROM hostel_rooms");
        $stats['total_capacity'] = $stmt->fetchColumn() ?? 0;
        
        $stmt = $db->query("SELECT COUNT(*) FROM hostel_allocations WHERE status = 'active'");
        $stats['current_occupancy'] = $stmt->fetchColumn();
        
        $stats['available_beds'] = $stats['total_capacity'] - $stats['current_occupancy'];
    }
    
    return $stats;
}
