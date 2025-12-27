<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('student');

$student_id = $_SESSION['user_id'];

// Get student's course info
$stmt = $pdo->prepare("
    SELECT s.*, c.course_name, c.course_code, d.department_name
    FROM students s
    JOIN courses c ON s.course_id = c.course_id
    JOIN departments d ON c.department_id = d.department_id
    WHERE s.user_id = ?
");
$stmt->execute([$student_id]);
$student_info = $stmt->fetch();

// Get all marks for this student
$stmt = $pdo->prepare("
    SELECT 
        m.*,
        s.subject_name,
        s.subject_code
    FROM marks m
    JOIN subjects s ON m.subject_id = s.subject_id
    WHERE m.student_id = ?
    ORDER BY m.exam_date DESC, s.subject_name
");
$stmt->execute([$student_id]);
$all_marks = $stmt->fetchAll();

// Group marks by subject and exam type
$marks_by_subject = [];
foreach ($all_marks as $mark) {
    $subject_id = $mark['subject_id'];
    if (!isset($marks_by_subject[$subject_id])) {
        $marks_by_subject[$subject_id] = [
            'subject_name' => $mark['subject_name'],
            'subject_code' => $mark['subject_code'],
            'exams' => []
        ];
    }
    $marks_by_subject[$subject_id]['exams'][] = $mark;
}

// Calculate GPA (simplified)
$total_percentage = 0;
$exam_count = 0;
foreach ($all_marks as $mark) {
    if ($mark['max_marks'] > 0) {
        $total_percentage += ($mark['marks_obtained'] / $mark['max_marks']) * 100;
        $exam_count++;
    }
}
$average_percentage = $exam_count > 0 ? $total_percentage / $exam_count : 0;

// Convert to GPA (10-point scale)
$gpa = min(10, ($average_percentage / 10));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Marks - UMS</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="logo">
                    <div class="logo-icon">
                        <i data-lucide="graduation-cap"></i>
                    </div>
                    <span class="logo-text">UMS</span>
                </a>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="dashboard.php">
                            <i data-lucide="layout-dashboard"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="attendance.php">
                            <i data-lucide="calendar-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="marks.php">
                            <i data-lucide="file-text"></i>
                            <span>Marks</span>
                        </a>
                    </li>
                    <li>
                        <a href="notes.php">
                            <i data-lucide="book-open"></i>
                            <span>Notes</span>
                        </a>
                    </li>
                    <li>
                        <a href="library.php">
                            <i data-lucide="library"></i>
                            <span>Library</span>
                        </a>
                    </li>
                    <li>
                        <a href="hostel.php">
                            <i data-lucide="home"></i>
                            <span>Hostel</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../api/auth/logout.php" class="logout-btn">
                    <i data-lucide="log-out"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <button class="menu-toggle" id="menuToggle">
                    <i data-lucide="menu"></i>
                </button>
                
                <div class="header-right">
                    <div class="user-menu">
                        <img src="../assets/images/default-avatar.png" alt="User" class="user-avatar">
                        <span class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    </div>
                </div>
            </header>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>My Marks</h1>
                        <p class="text-muted"><?= htmlspecialchars($student_info['course_name']) ?> - Semester <?= $student_info['semester'] ?></p>
                    </div>
                </div>
                
                <!-- Stats -->
                <div class="grid grid-cols-4 gap-4 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--primary-100); color: var(--primary);">
                            <i data-lucide="trophy"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= number_format($gpa, 2) ?></span>
                            <span class="stat-label">CGPA (out of 10)</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--success-100); color: var(--success);">
                            <i data-lucide="percent"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= number_format($average_percentage, 1) ?>%</span>
                            <span class="stat-label">Average Score</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--warning-100); color: var(--warning);">
                            <i data-lucide="file-check"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $exam_count ?></span>
                            <span class="stat-label">Exams Taken</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--secondary-100); color: var(--secondary);">
                            <i data-lucide="book"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= count($marks_by_subject) ?></span>
                            <span class="stat-label">Subjects</span>
                        </div>
                    </div>
                </div>
                
                <?php if (empty($marks_by_subject)): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="file-text" style="width: 48px; height: 48px;"></i>
                            <h3>No Marks Available</h3>
                            <p class="text-muted">Your exam marks will appear here once they are uploaded.</p>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                
                <!-- Subject-wise Marks -->
                <?php foreach ($marks_by_subject as $subject_id => $subject): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title"><?= htmlspecialchars($subject['subject_name']) ?></h3>
                            <span class="text-muted text-sm"><?= htmlspecialchars($subject['subject_code']) ?></span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Exam Type</th>
                                        <th>Date</th>
                                        <th>Marks Obtained</th>
                                        <th>Max Marks</th>
                                        <th>Percentage</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subject['exams'] as $exam): ?>
                                    <?php $percentage = ($exam['marks_obtained'] / $exam['max_marks']) * 100; ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-secondary"><?= ucfirst($exam['exam_type']) ?></span>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($exam['exam_date'])) ?></td>
                                        <td class="font-semibold"><?= $exam['marks_obtained'] ?></td>
                                        <td><?= $exam['max_marks'] ?></td>
                                        <td>
                                            <div class="progress-bar-wrapper">
                                                <div class="progress-bar">
                                                    <div class="progress-fill <?= $percentage >= 40 ? 'bg-success' : 'bg-danger' ?>" 
                                                         style="width: <?= $percentage ?>%"></div>
                                                </div>
                                                <span class="progress-text"><?= number_format($percentage, 1) ?>%</span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($percentage >= 40): ?>
                                            <span class="badge badge-success">Pass</span>
                                            <?php else: ?>
                                            <span class="badge badge-danger">Fail</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted"><?= htmlspecialchars($exam['remarks'] ?? '--') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <style>
        .progress-bar-wrapper {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
        }
        
        .progress-bar {
            flex: 1;
            height: 8px;
            background: var(--gray-200);
            border-radius: var(--radius-full);
            overflow: hidden;
            min-width: 80px;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: var(--radius-full);
            transition: width var(--transition-normal);
        }
        
        .progress-text {
            font-size: var(--text-sm);
            font-weight: var(--font-medium);
            min-width: 50px;
            text-align: right;
        }
    </style>
    
    <script>
        lucide.createIcons();
        
        // Sidebar toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });
    </script>
</body>
</html>
