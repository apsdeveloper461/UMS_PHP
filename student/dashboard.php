<?php
/**
 * UMS - Student Dashboard
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

// Get student details
$stmt = $pdo->prepare("
    SELECT sd.*, c.course_name, d.department_name, u.first_name, u.last_name, u.email
    FROM student_details sd
    JOIN users u ON sd.user_id = u.id
    LEFT JOIN courses c ON sd.course_id = c.id
    LEFT JOIN departments d ON c.department_id = d.id
    WHERE sd.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$studentDetails = $stmt->fetch(PDO::FETCH_ASSOC);

// Get subjects for student's course
$stmt = $pdo->prepare("
    SELECT s.*, c.course_name
    FROM subjects s
    JOIN courses c ON s.course_id = c.id
    WHERE s.course_id = ? AND s.semester = ?
");
$stmt->execute([$studentDetails['course_id'] ?? 0, $studentDetails['current_semester'] ?? 1]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get attendance summary
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
    FROM attendance 
    WHERE student_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$attendance = $stmt->fetch(PDO::FETCH_ASSOC);
$attendancePercent = $attendance['total'] > 0 ? round(($attendance['present'] / $attendance['total']) * 100) : 0;

// Get issued books count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM book_issues WHERE student_id = ? AND status = 'issued'");
$stmt->execute([$_SESSION['user_id']]);
$issuedBooks = $stmt->fetchColumn();

// Get notes count
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM notes n
    JOIN subjects s ON n.subject_id = s.id
    WHERE s.course_id = ? AND n.status = 'active'
");
$stmt->execute([$studentDetails['course_id'] ?? 0]);
$notesCount = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Student</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/base.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/utilities.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .admin-layout { display: flex; min-height: 100vh; background: var(--bg-secondary); }
        .main-content { flex: 1; margin-left: 260px; display: flex; flex-direction: column; }
        .content-wrapper { padding: 1.5rem; flex: 1; }
        .page-header { margin-bottom: 1.5rem; }
        .page-header h1 { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 600; color: var(--text-primary); }
        .page-header p { margin: 0; color: var(--text-secondary); }
        
        /* Stats Grid - Student Green Theme */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem; }
        .stat-card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: var(--shadow-sm); display: flex; align-items: flex-start; gap: 1rem; }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .stat-icon svg { width: 24px; height: 24px; }
        .stat-icon.primary { background: var(--role-student-light); color: var(--role-student); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.warning { background: rgba(234, 179, 8, 0.1); color: #ca8a04; }
        .stat-icon.info { background: rgba(6, 182, 212, 0.1); color: #0891b2; }
        .stat-content { flex: 1; }
        .stat-label { font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.25rem; }
        .stat-value { font-size: 1.75rem; font-weight: 700; color: var(--text-primary); }
        .stat-change { font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem; }
        
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .info-item label { display: block; font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 0.25rem; }
        .info-item span { font-weight: 500; }
        .subject-list { display: grid; gap: 0.75rem; }
        .subject-item { display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 1rem; background: var(--bg-secondary); border-radius: 8px; }
        .subject-info h4 { margin: 0; font-size: 0.95rem; }
        .subject-info p { margin: 0; font-size: 0.8rem; color: var(--text-secondary); }
        .badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-cyan { background: rgba(5, 150, 105, 0.1); color: #059669; }
        .empty-state { text-align: center; padding: 2rem; color: var(--text-secondary); }
        @media (max-width: 992px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Welcome, <?php echo htmlspecialchars($studentDetails['first_name'] ?? $_SESSION['user_name']); ?>!</h1>
                    <p><?php echo htmlspecialchars($studentDetails['course_name'] ?? 'Student'); ?> - Semester <?php echo $studentDetails['current_semester'] ?? '1'; ?></p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary"><i data-lucide="book-open"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Current Subjects</div>
                            <div class="stat-value"><?php echo count($subjects); ?></div>
                            <div class="stat-change">Semester <?php echo $studentDetails['current_semester'] ?? '1'; ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success"><i data-lucide="calendar-check"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Attendance</div>
                            <div class="stat-value"><?php echo $attendancePercent; ?>%</div>
                            <div class="stat-change"><?php echo $attendance['present'] ?? 0; ?> of <?php echo $attendance['total'] ?? 0; ?> classes</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon warning"><i data-lucide="library"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Issued Books</div>
                            <div class="stat-value"><?php echo $issuedBooks; ?></div>
                            <div class="stat-change">Currently borrowed</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon info"><i data-lucide="file-text"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Available Notes</div>
                            <div class="stat-value"><?php echo $notesCount; ?></div>
                            <div class="stat-change">For your course</div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header"><h3>Student Information</h3></div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Roll Number</label>
                                <span><?php echo htmlspecialchars($studentDetails['roll_number'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Course</label>
                                <span><?php echo htmlspecialchars($studentDetails['course_name'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Department</label>
                                <span><?php echo htmlspecialchars($studentDetails['department_name'] ?? '-'); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Semester</label>
                                <span><?php echo $studentDetails['current_semester'] ?? '-'; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Batch Year</label>
                                <span><?php echo $studentDetails['batch_year'] ?? '-'; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Email</label>
                                <span><?php echo htmlspecialchars($studentDetails['email'] ?? '-'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header"><h3>Current Semester Subjects</h3></div>
                    <div class="card-body">
                        <?php if (empty($subjects)): ?>
                            <div class="empty-state">
                                <i data-lucide="book"></i>
                                <p>No subjects found for current semester</p>
                            </div>
                        <?php else: ?>
                            <div class="subject-list">
                                <?php foreach ($subjects as $subject): ?>
                                    <div class="subject-item">
                                        <div class="subject-info">
                                            <h4><?php echo htmlspecialchars($subject['subject_name']); ?></h4>
                                            <p><?php echo htmlspecialchars($subject['subject_code']); ?> • <?php echo $subject['credits']; ?> Credits</p>
                                        </div>
                                        <span class="badge badge-cyan">Semester <?php echo $subject['semester']; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
