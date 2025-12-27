<?php
/**
 * UMS - Faculty Attendance Management
 */

require_once __DIR__ . '/../config/config.php';
requireRole('faculty');

$db = getDB();
$currentUser = getCurrentUser();

$message = '';
$error = '';

// Get faculty's assigned subjects
$stmt = $db->prepare("
    SELECT fs.*, s.subject_code, s.subject_name, c.course_name, c.course_code
    FROM faculty_subjects fs
    JOIN subjects s ON fs.subject_id = s.id
    JOIN courses c ON s.course_id = c.id
    WHERE fs.faculty_id = ?
    ORDER BY s.subject_name
");
$stmt->execute([$currentUser['id']]);
$assignedSubjects = $stmt->fetchAll();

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
                $db->beginTransaction();
                
                foreach ($attendance as $studentId => $status) {
                    $stmt = $db->prepare("
                        INSERT INTO attendance (student_id, subject_id, faculty_id, attendance_date, status)
                        VALUES (?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE status = ?, faculty_id = ?
                    ");
                    $stmt->execute([$studentId, $subjectId, $currentUser['id'], $attendanceDate, $status, $status, $currentUser['id']]);
                }
                
                $db->commit();
                $message = 'Attendance marked successfully!';
            } catch (PDOException $e) {
                $db->rollBack();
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
    $stmt = $db->prepare("SELECT course_id FROM subjects WHERE id = ?");
    $stmt->execute([$selectedSubject]);
    $subjectInfo = $stmt->fetch();
    
    if ($subjectInfo) {
        // Get students enrolled in this course
        $stmt = $db->prepare("
            SELECT u.id, u.user_id, u.first_name, u.last_name, sd.roll_number
            FROM users u
            JOIN student_details sd ON u.id = sd.user_id
            WHERE sd.course_id = ? AND u.role = 'student' AND u.status = 'active'
            ORDER BY sd.roll_number
        ");
        $stmt->execute([$subjectInfo['course_id']]);
        $students = $stmt->fetchAll();
        
        // Get existing attendance for this date
        $stmt = $db->prepare("
            SELECT student_id, status FROM attendance 
            WHERE subject_id = ? AND attendance_date = ?
        ");
        $stmt->execute([$selectedSubject, $selectedDate]);
        while ($row = $stmt->fetch()) {
            $existingAttendance[$row['student_id']] = $row['status'];
        }
    }
}

// Get recent attendance records
$stmt = $db->prepare("
    SELECT a.*, s.subject_name, u.first_name, u.last_name
    FROM attendance a
    JOIN subjects s ON a.subject_id = s.id
    JOIN users u ON a.student_id = u.id
    WHERE a.faculty_id = ?
    ORDER BY a.attendance_date DESC, s.subject_name
    LIMIT 50
");
$stmt->execute([$currentUser['id']]);
$recentAttendance = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - UMS Faculty</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .attendance-form { margin-top: 1.5rem; }
        .student-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        .student-row:last-child { border-bottom: none; }
        .student-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .attendance-options {
            display: flex;
            gap: 1rem;
        }
        .attendance-option {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            cursor: pointer;
        }
        .attendance-option input[type="radio"] {
            width: 1rem;
            height: 1rem;
        }
    </style>
</head>
<body>
    <div class="app-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="sidebar-logo-icon" style="background: linear-gradient(135deg, var(--role-faculty) 0%, #0284c7 100%);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                            <path d="M6 12v5c0 2 2 3 6 3s6-1 6-3v-5"/>
                        </svg>
                    </div>
                    <div class="sidebar-logo-text">
                        <h1>UMS</h1>
                        <span>Faculty Portal</span>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <a href="dashboard.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="7" height="9" x="3" y="3" rx="1"/>
                                <rect width="7" height="5" x="14" y="3" rx="1"/>
                                <rect width="7" height="9" x="14" y="12" rx="1"/>
                                <rect width="7" height="5" x="3" y="16" rx="1"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Dashboard</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Academic</div>
                    <a href="subjects.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">My Subjects</span>
                    </a>
                    <a href="attendance.php" class="nav-item active">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M8 2v4"/>
                                <path d="M16 2v4"/>
                                <rect width="18" height="18" x="3" y="4" rx="2"/>
                                <path d="M3 10h18"/>
                                <path d="m9 16 2 2 4-4"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Attendance</span>
                    </a>
                    <a href="marks.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                                <polyline points="14 2 14 8 20 8"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Marks</span>
                    </a>
                    <a href="notes.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/>
                                <path d="M14 2v4a2 2 0 0 0 2 2h4"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Notes</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <img src="../assets/images/default-avatar.png" alt="Faculty" class="sidebar-user-avatar">
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name"><?php echo htmlspecialchars($currentUser['first_name']); ?></div>
                        <div class="sidebar-user-role">Faculty</div>
                    </div>
                </div>
            </div>
        </aside>

        <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

        <main class="main-content">
            <?php include __DIR__ . '/../includes/components/header.php'; ?>

            <div class="page-content">
                <div class="page-header">
                    <div class="page-header-left">
                        <h1>Attendance Management</h1>
                        <p>Mark and view student attendance</p>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Subject Selection -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Mark Attendance</h3>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="flex flex-wrap gap-4 items-end">
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Select Subject</label>
                                <select name="subject" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Select Subject --</option>
                                    <?php foreach ($assignedSubjects as $subject): ?>
                                    <option value="<?php echo $subject['subject_id']; ?>" <?php echo $selectedSubject == $subject['subject_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($subject['subject_code'] . ' - ' . $subject['subject_name']); ?>
                                        (<?php echo htmlspecialchars($subject['course_code']); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="<?php echo $selectedDate; ?>" max="<?php echo date('Y-m-d'); ?>" onchange="this.form.submit()">
                            </div>
                        </form>

                        <?php if ($selectedSubject && !empty($students)): ?>
                        <form method="POST" class="attendance-form">
                            <input type="hidden" name="action" value="mark_attendance">
                            <input type="hidden" name="subject_id" value="<?php echo $selectedSubject; ?>">
                            <input type="hidden" name="attendance_date" value="<?php echo $selectedDate; ?>">
                            
                            <div class="flex justify-between items-center mb-4">
                                <h4><?php echo count($students); ?> Students</h4>
                                <div class="flex gap-2">
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="markAll('present')">Mark All Present</button>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="markAll('absent')">Mark All Absent</button>
                                </div>
                            </div>
                            
                            <div class="table-container" style="border: 1px solid var(--border-color); border-radius: var(--radius-lg);">
                                <?php foreach ($students as $student): ?>
                                <div class="student-row">
                                    <div class="student-info">
                                        <img src="../assets/images/default-avatar.png" alt="Student" class="avatar avatar-sm">
                                        <div>
                                            <div class="font-medium"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                                            <div class="text-sm text-muted"><?php echo htmlspecialchars($student['roll_number']); ?></div>
                                        </div>
                                    </div>
                                    <div class="attendance-options">
                                        <?php $currentStatus = $existingAttendance[$student['id']] ?? ''; ?>
                                        <label class="attendance-option">
                                            <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="present" <?php echo $currentStatus === 'present' ? 'checked' : ''; ?> required>
                                            <span class="text-success">Present</span>
                                        </label>
                                        <label class="attendance-option">
                                            <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="absent" <?php echo $currentStatus === 'absent' ? 'checked' : ''; ?>>
                                            <span class="text-danger">Absent</span>
                                        </label>
                                        <label class="attendance-option">
                                            <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="late" <?php echo $currentStatus === 'late' ? 'checked' : ''; ?>>
                                            <span class="text-warning">Late</span>
                                        </label>
                                        <label class="attendance-option">
                                            <input type="radio" name="attendance[<?php echo $student['id']; ?>]" value="excused" <?php echo $currentStatus === 'excused' ? 'checked' : ''; ?>>
                                            <span class="text-muted">Excused</span>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">Save Attendance</button>
                            </div>
                        </form>
                        <?php elseif ($selectedSubject): ?>
                        <div class="empty-state mt-4">
                            <p class="text-muted">No students enrolled in this subject's course.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Attendance -->
                <div class="card mt-6">
                    <div class="card-header">
                        <h3 class="card-title">Recent Attendance Records</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Subject</th>
                                        <th>Student</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAttendance as $record): ?>
                                    <tr>
                                        <td><?php echo formatDate($record['attendance_date']); ?></td>
                                        <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo match($record['status']) {
                                                    'present' => 'success',
                                                    'absent' => 'danger',
                                                    'late' => 'warning',
                                                    'excused' => 'gray',
                                                    default => 'gray'
                                                };
                                            ?>"><?php echo ucfirst($record['status']); ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($recentAttendance)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-8">No attendance records yet</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
    }

    function markAll(status) {
        document.querySelectorAll(`input[value="${status}"]`).forEach(input => {
            input.checked = true;
        });
    }
    </script>
</body>
</html>
