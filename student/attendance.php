<?php
/**
 * UMS - Student Attendance View
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');

$pageTitle = 'Attendance';
$currentPage = 'attendance';

// Get student details
$stmt = $pdo->prepare("SELECT * FROM student_details WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$studentDetails = $stmt->fetch(PDO::FETCH_ASSOC);

// Get subjects for student's course
$stmt = $pdo->prepare("
    SELECT s.* FROM subjects s
    WHERE s.course_id = ?
    ORDER BY s.semester, s.subject_name
");
$stmt->execute([$studentDetails['course_id'] ?? 0]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selectedSubject = $_GET['subject_id'] ?? '';

// Get attendance records
$attendanceRecords = [];
$attendanceSummary = null;

if ($selectedSubject) {
    // Get attendance records for selected subject
    $stmt = $pdo->prepare("
        SELECT a.*, s.subject_name, u.first_name as faculty_name
        FROM attendance a
        JOIN subjects s ON a.subject_id = s.id
        LEFT JOIN users u ON a.faculty_id = u.id
        WHERE a.student_id = ? AND a.subject_id = ?
        ORDER BY a.attendance_date DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $selectedSubject]);
    $attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get summary
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late
        FROM attendance 
        WHERE student_id = ? AND subject_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $selectedSubject]);
    $attendanceSummary = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get overall attendance summary by subject
$stmt = $pdo->prepare("
    SELECT 
        s.id, s.subject_name, s.subject_code,
        COUNT(a.id) as total,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present
    FROM subjects s
    LEFT JOIN attendance a ON s.id = a.subject_id AND a.student_id = ?
    WHERE s.course_id = ?
    GROUP BY s.id
    ORDER BY s.semester, s.subject_name
");
$stmt->execute([$_SESSION['user_id'], $studentDetails['course_id'] ?? 0]);
$overallSummary = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        .page-header h1 { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 600; }
        .page-header p { margin: 0; color: var(--text-secondary); }
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select { width: 100%; max-width: 300px; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-box { text-align: center; padding: 1rem; background: var(--bg-secondary); border-radius: 8px; }
        .stat-box h4 { margin: 0; font-size: 1.5rem; font-weight: 700; }
        .stat-box p { margin: 0.25rem 0 0; font-size: 0.8rem; color: var(--text-secondary); }
        .stat-box.green h4 { color: #16a34a; }
        .stat-box.red h4 { color: #dc2626; }
        .stat-box.orange h4 { color: #ea580c; }
        .stat-box.cyan h4 { color: var(--role-student); }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .progress-bar { height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden; }
        .progress-fill { height: 100%; border-radius: 4px; transition: width 0.3s; }
        .progress-fill.green { background: #16a34a; }
        .progress-fill.yellow { background: #eab308; }
        .progress-fill.red { background: #dc2626; }
        .summary-grid { display: grid; gap: 0.75rem; }
        .summary-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: var(--bg-secondary); border-radius: 8px; }
        .summary-info h4 { margin: 0 0 0.25rem; font-size: 0.95rem; }
        .summary-info p { margin: 0; font-size: 0.8rem; color: var(--text-secondary); }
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
                    <h1>My Attendance</h1>
                    <p>View your attendance records</p>
                </div>
                
                <!-- Overall Summary -->
                <div class="card">
                    <div class="card-header"><h3>Attendance Summary by Subject</h3></div>
                    <div class="card-body">
                        <?php if (empty($overallSummary)): ?>
                            <div class="empty-state"><p>No subjects found</p></div>
                        <?php else: ?>
                            <div class="summary-grid">
                                <?php foreach ($overallSummary as $summary): 
                                    $percent = $summary['total'] > 0 ? round(($summary['present'] / $summary['total']) * 100) : 0;
                                    $colorClass = $percent >= 75 ? 'green' : ($percent >= 50 ? 'yellow' : 'red');
                                ?>
                                    <div class="summary-item">
                                        <div class="summary-info">
                                            <h4><?php echo htmlspecialchars($summary['subject_name']); ?></h4>
                                            <p><?php echo htmlspecialchars($summary['subject_code']); ?> • <?php echo $summary['present']; ?>/<?php echo $summary['total']; ?> classes</p>
                                        </div>
                                        <div style="width: 150px;">
                                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                                <span class="<?php echo $colorClass === 'red' ? 'badge badge-danger' : ($colorClass === 'yellow' ? 'badge badge-warning' : 'badge badge-success'); ?>">
                                                    <?php echo $percent; ?>%
                                                </span>
                                            </div>
                                            <div class="progress-bar">
                                                <div class="progress-fill <?php echo $colorClass; ?>" style="width: <?php echo $percent; ?>%;"></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Detailed View -->
                <div class="card">
                    <div class="card-header"><h3>Detailed Attendance Records</h3></div>
                    <div class="card-body">
                        <form method="GET" class="form-group">
                            <label for="subject_id">Select Subject</label>
                            <select name="subject_id" id="subject_id" onchange="this.form.submit()">
                                <option value="">Select Subject</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>" <?php echo ($selectedSubject == $subject['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($subject['subject_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        
                        <?php if ($selectedSubject && $attendanceSummary): ?>
                            <div class="stats-row">
                                <div class="stat-box cyan">
                                    <h4><?php echo $attendanceSummary['total']; ?></h4>
                                    <p>Total Classes</p>
                                </div>
                                <div class="stat-box green">
                                    <h4><?php echo $attendanceSummary['present']; ?></h4>
                                    <p>Present</p>
                                </div>
                                <div class="stat-box red">
                                    <h4><?php echo $attendanceSummary['absent']; ?></h4>
                                    <p>Absent</p>
                                </div>
                                <div class="stat-box orange">
                                    <h4><?php echo $attendanceSummary['late']; ?></h4>
                                    <p>Late</p>
                                </div>
                            </div>
                            
                            <?php if (!empty($attendanceRecords)): ?>
                                <div class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Subject</th>
                                                <th>Status</th>
                                                <th>Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($attendanceRecords as $record): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                                                    <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                                    <td>
                                                        <?php
                                                        $statusClass = match($record['status']) {
                                                            'present' => 'badge-success',
                                                            'absent' => 'badge-danger',
                                                            'late' => 'badge-warning',
                                                            default => 'badge-warning'
                                                        };
                                                        ?>
                                                        <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($record['status']); ?></span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state"><p>No attendance records found for this subject</p></div>
                            <?php endif; ?>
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
