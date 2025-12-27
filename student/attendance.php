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

// Get all subjects for student's course
$stmt = $pdo->prepare("
    SELECT s.* FROM subjects s
    WHERE s.course_id = ?
    ORDER BY s.subject_name
");
$stmt->execute([$student_info['course_id']]);
$subjects = $stmt->fetchAll();

$selected_subject = $_GET['subject_id'] ?? '';

// Get attendance for selected subject or all
if ($selected_subject) {
    $stmt = $pdo->prepare("
        SELECT 
            a.*,
            s.subject_name,
            COUNT(*) OVER (PARTITION BY a.subject_id) as total_classes,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) OVER (PARTITION BY a.subject_id) as present_count
        FROM attendance a
        JOIN subjects s ON a.subject_id = s.subject_id
        WHERE a.student_id = ? AND a.subject_id = ?
        ORDER BY a.date DESC
    ");
    $stmt->execute([$student_id, $selected_subject]);
} else {
    $stmt = $pdo->prepare("
        SELECT 
            a.*,
            s.subject_name,
            COUNT(*) OVER (PARTITION BY a.subject_id) as total_classes,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) OVER (PARTITION BY a.subject_id) as present_count
        FROM attendance a
        JOIN subjects s ON a.subject_id = s.subject_id
        WHERE a.student_id = ?
        ORDER BY a.date DESC
        LIMIT 100
    ");
    $stmt->execute([$student_id]);
}
$attendance_records = $stmt->fetchAll();

// Get overall attendance summary
$stmt = $pdo->prepare("
    SELECT 
        s.subject_id,
        s.subject_name,
        s.subject_code,
        COUNT(a.attendance_id) as total_classes,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent,
        SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late
    FROM subjects s
    LEFT JOIN attendance a ON s.subject_id = a.subject_id AND a.student_id = ?
    WHERE s.course_id = ?
    GROUP BY s.subject_id
    ORDER BY s.subject_name
");
$stmt->execute([$student_id, $student_info['course_id']]);
$attendance_summary = $stmt->fetchAll();

// Calculate overall percentage
$total_present = 0;
$total_classes = 0;
foreach ($attendance_summary as $summary) {
    $total_present += $summary['present'];
    $total_classes += $summary['total_classes'];
}
$overall_percentage = $total_classes > 0 ? ($total_present / $total_classes) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - UMS</title>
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
                    <li class="active">
                        <a href="attendance.php">
                            <i data-lucide="calendar-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    <li>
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
                        <h1>My Attendance</h1>
                        <p class="text-muted"><?= htmlspecialchars($student_info['course_name']) ?> - Semester <?= $student_info['semester'] ?></p>
                    </div>
                </div>
                
                <!-- Overall Stats -->
                <div class="grid grid-cols-4 gap-4 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: <?= $overall_percentage >= 75 ? 'var(--success-100)' : 'var(--error-100)' ?>; color: <?= $overall_percentage >= 75 ? 'var(--success)' : 'var(--error)' ?>;">
                            <i data-lucide="percent"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= number_format($overall_percentage, 1) ?>%</span>
                            <span class="stat-label">Overall Attendance</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--primary-100); color: var(--primary);">
                            <i data-lucide="calendar"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_classes ?></span>
                            <span class="stat-label">Total Classes</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--success-100); color: var(--success);">
                            <i data-lucide="check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_present ?></span>
                            <span class="stat-label">Present</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--error-100); color: var(--error);">
                            <i data-lucide="x-circle"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_classes - $total_present ?></span>
                            <span class="stat-label">Absent/Late</span>
                        </div>
                    </div>
                </div>
                
                <!-- Subject-wise Attendance -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title">Subject-wise Attendance</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Total Classes</th>
                                        <th>Present</th>
                                        <th>Absent</th>
                                        <th>Late</th>
                                        <th>Percentage</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendance_summary as $summary): ?>
                                    <?php 
                                    $percentage = $summary['total_classes'] > 0 
                                        ? ($summary['present'] / $summary['total_classes']) * 100 
                                        : 0;
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="font-medium"><?= htmlspecialchars($summary['subject_name']) ?></span>
                                            <br>
                                            <span class="text-muted text-sm"><?= htmlspecialchars($summary['subject_code']) ?></span>
                                        </td>
                                        <td><?= $summary['total_classes'] ?></td>
                                        <td class="text-success"><?= $summary['present'] ?></td>
                                        <td class="text-danger"><?= $summary['absent'] ?></td>
                                        <td class="text-warning"><?= $summary['late'] ?></td>
                                        <td>
                                            <div class="progress-bar-wrapper">
                                                <div class="progress-bar">
                                                    <div class="progress-fill <?= $percentage >= 75 ? 'bg-success' : 'bg-danger' ?>" 
                                                         style="width: <?= $percentage ?>%"></div>
                                                </div>
                                                <span class="progress-text"><?= number_format($percentage, 1) ?>%</span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($percentage >= 75): ?>
                                            <span class="badge badge-success">Good</span>
                                            <?php elseif ($percentage >= 50): ?>
                                            <span class="badge badge-warning">Low</span>
                                            <?php else: ?>
                                            <span class="badge badge-danger">Critical</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Detailed Records -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Attendance Records</h3>
                        <form method="GET" class="flex gap-3">
                            <select name="subject_id" class="form-select" onchange="this.form.submit()" style="width: 200px;">
                                <option value="">All Subjects</option>
                                <?php foreach ($subjects as $subject): ?>
                                <option value="<?= $subject['subject_id'] ?>" <?= $selected_subject == $subject['subject_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject['subject_name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($attendance_records)): ?>
                        <div class="empty-state p-6">
                            <i data-lucide="calendar" style="width: 48px; height: 48px;"></i>
                            <h3>No Records Found</h3>
                            <p class="text-muted">No attendance records available.</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Subject</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td><?= date('M d, Y (D)', strtotime($record['date'])) ?></td>
                                        <td><?= htmlspecialchars($record['subject_name']) ?></td>
                                        <td>
                                            <?php
                                            $status_classes = [
                                                'present' => 'badge-success',
                                                'absent' => 'badge-danger',
                                                'late' => 'badge-warning',
                                                'excused' => 'badge-secondary'
                                            ];
                                            ?>
                                            <span class="badge <?= $status_classes[$record['status']] ?? 'badge-secondary' ?>">
                                                <?= ucfirst($record['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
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
