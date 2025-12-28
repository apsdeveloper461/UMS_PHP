<?php
/**
 * UMS - Faculty Attendance Management
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('faculty');

$pageTitle = 'Attendance';
$currentPage = 'attendance';

$message = '';
$error = '';

// Get faculty's assigned subjects
$stmt = $pdo->prepare("
    SELECT fs.*, s.id as subject_id, s.subject_code, s.subject_name, c.course_name, c.course_code
    FROM faculty_subjects fs
    JOIN subjects s ON fs.subject_id = s.id
    JOIN courses c ON s.course_id = c.id
    WHERE fs.faculty_id = ?
    ORDER BY s.subject_name
");
$stmt->execute([$_SESSION['user_id']]);
$assignedSubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle attendance marking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'mark_attendance') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $attendanceDate = $_POST['attendance_date'] ?? date('Y-m-d');
        $attendance = $_POST['attendance'] ?? [];
        
        if (!$subjectId || empty($attendance)) {
            $error = 'Please select subject and mark attendance.';
        } else {
            try {
                $pdo->beginTransaction();
                
                foreach ($attendance as $studentId => $status) {
                    $stmt = $pdo->prepare("
                        INSERT INTO attendance (student_id, subject_id, faculty_id, attendance_date, status)
                        VALUES (?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE status = ?, faculty_id = ?
                    ");
                    $stmt->execute([$studentId, $subjectId, $_SESSION['user_id'], $attendanceDate, $status, $status, $_SESSION['user_id']]);
                }
                
                $pdo->commit();
                $message = 'Attendance marked successfully!';
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'Error marking attendance: ' . $e->getMessage();
            }
        }
    }
}

// Get selected subject students
$selectedSubject = $_GET['subject'] ?? '';
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$students = [];
$existingAttendance = [];

if ($selectedSubject) {
    // Get subject's course
    $stmt = $pdo->prepare("SELECT course_id FROM subjects WHERE id = ?");
    $stmt->execute([$selectedSubject]);
    $subjectInfo = $stmt->fetch();
    
    if ($subjectInfo) {
        // Get students enrolled in this course
        $stmt = $pdo->prepare("
            SELECT u.id, u.user_id, u.first_name, u.last_name, sd.roll_number
            FROM users u
            JOIN student_details sd ON u.id = sd.user_id
            WHERE sd.course_id = ? AND u.role = 'student' AND u.status = 'active'
            ORDER BY sd.roll_number
        ");
        $stmt->execute([$subjectInfo['course_id']]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get existing attendance for this date
        $stmt = $pdo->prepare("
            SELECT student_id, status FROM attendance 
            WHERE subject_id = ? AND attendance_date = ?
        ");
        $stmt->execute([$selectedSubject, $selectedDate]);
        while ($row = $stmt->fetch()) {
            $existingAttendance[$row['student_id']] = $row['status'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Faculty</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/base.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/utilities.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .admin-layout {
            display: flex;
            min-height: 100vh;
            background: var(--bg-secondary);
        }
        
        .main-content {
            flex: 1;
            margin-left: 260px;
            display: flex;
            flex-direction: column;
        }
        
        .content-wrapper {
            padding: 1.5rem;
            flex: 1;
        }
        
        .page-header {
            margin-bottom: 1.5rem;
        }
        
        .page-header h1 {
            margin: 0 0 0.25rem;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .page-header p {
            margin: 0;
            color: var(--text-secondary);
        }
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .card-header h3 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.95rem;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            border: none;
        }
        
        .btn svg {
            width: 18px;
            height: 18px;
        }
        
        .btn-primary {
            background: var(--role-faculty);
            color: white;
        }
        
        .btn-primary:hover {
            background: #0e7490;
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert.success {
            background: #dcfce7;
            color: #166534;
        }
        
        .alert.error {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .student-list {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .student-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .student-row:last-child {
            border-bottom: none;
        }
        
        .student-row:hover {
            background: var(--bg-secondary);
        }
        
        .student-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .student-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--role-faculty);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .student-name {
            font-weight: 500;
        }
        
        .student-roll {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .attendance-options {
            display: flex;
            gap: 1.5rem;
        }
        
        .attendance-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }
        
        .attendance-option input[type="radio"] {
            width: 1.25rem;
            height: 1.25rem;
            accent-color: var(--role-faculty);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Mark Attendance</h1>
                    <p>Record student attendance for your classes</p>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert success">
                        <i data-lucide="check-circle"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert error">
                        <i data-lucide="alert-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Filter Card -->
                <div class="card">
                    <div class="card-header">
                        <h3>Select Class</h3>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="subject">Subject</label>
                                    <select name="subject" id="subject" onchange="this.form.submit()">
                                        <option value="">Select Subject</option>
                                        <?php foreach ($assignedSubjects as $subject): ?>
                                            <option value="<?php echo $subject['subject_id']; ?>" <?php echo $selectedSubject == $subject['subject_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($subject['subject_name'] . ' (' . $subject['course_code'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="date">Date</label>
                                    <input type="date" name="date" id="date" value="<?php echo $selectedDate; ?>" onchange="this.form.submit()">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Attendance Form -->
                <?php if ($selectedSubject && !empty($students)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>Student List</h3>
                            <span><?php echo count($students); ?> Students</span>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="mark_attendance">
                                <input type="hidden" name="subject_id" value="<?php echo $selectedSubject; ?>">
                                <input type="hidden" name="attendance_date" value="<?php echo $selectedDate; ?>">
                                
                                <div class="student-list">
                                    <?php foreach ($students as $student): ?>
                                        <div class="student-row">
                                            <div class="student-info">
                                                <div class="student-avatar">
                                                    <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div class="student-name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                                                    <div class="student-roll"><?php echo htmlspecialchars($student['roll_number'] ?? $student['user_id']); ?></div>
                                                </div>
                                            </div>
                                            <div class="attendance-options">
                                                <label class="attendance-option">
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="present" 
                                                        <?php echo ($existingAttendance[$student['id']] ?? '') === 'present' ? 'checked' : ''; ?>>
                                                    <span style="color: #16a34a;">Present</span>
                                                </label>
                                                <label class="attendance-option">
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="absent"
                                                        <?php echo ($existingAttendance[$student['id']] ?? '') === 'absent' ? 'checked' : ''; ?>>
                                                    <span style="color: #dc2626;">Absent</span>
                                                </label>
                                                <label class="attendance-option">
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="late"
                                                        <?php echo ($existingAttendance[$student['id']] ?? '') === 'late' ? 'checked' : ''; ?>>
                                                    <span style="color: #ca8a04;">Late</span>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div style="margin-top: 1.5rem; text-align: right;">
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="save"></i>
                                        Save Attendance
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php elseif ($selectedSubject): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="empty-state">
                                <i data-lucide="users"></i>
                                <p>No students found for this subject</p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="empty-state">
                                <i data-lucide="calendar"></i>
                                <p>Select a subject to mark attendance</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
