<?php
/**
 * UMS - Faculty View All Attendance
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('faculty');

$pageTitle = 'View Attendance';
$currentPage = 'view-attendance';

// Get faculty's assigned subjects
$stmt = $pdo->prepare("
    SELECT fs.*, s.id as subject_id, s.subject_code, s.subject_name, c.id as course_id, c.course_name
    FROM faculty_subjects fs
    JOIN subjects s ON fs.subject_id = s.id
    JOIN courses c ON s.course_id = c.id
    WHERE fs.faculty_id = ?
    ORDER BY s.subject_name
");
$stmt->execute([$_SESSION['user_id']]);
$assignedSubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selectedSubject = $_GET['subject_id'] ?? '';
$selectedDate = $_GET['date'] ?? '';
$attendanceRecords = [];
$subjectInfo = null;
$attendanceDates = [];

if ($selectedSubject) {
    // Verify faculty has access to this subject
    foreach ($assignedSubjects as $subj) {
        if ($subj['subject_id'] == $selectedSubject) {
            $subjectInfo = $subj;
            break;
        }
    }
    
    if ($subjectInfo) {
        // Get all dates where attendance was recorded
        $stmt = $pdo->prepare("
            SELECT DISTINCT attendance_date 
            FROM attendance 
            WHERE subject_id = ? AND faculty_id = ?
            ORDER BY attendance_date DESC
        ");
        $stmt->execute([$selectedSubject, $_SESSION['user_id']]);
        $attendanceDates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get attendance records
        $query = "
            SELECT a.*, u.first_name, u.last_name, sd.roll_number
            FROM attendance a
            JOIN users u ON a.student_id = u.id
            LEFT JOIN student_details sd ON a.student_id = sd.user_id
            WHERE a.subject_id = ? AND a.faculty_id = ?
        ";
        $params = [$selectedSubject, $_SESSION['user_id']];
        
        if ($selectedDate) {
            $query .= " AND a.attendance_date = ?";
            $params[] = $selectedDate;
        }
        
        $query .= " ORDER BY a.attendance_date DESC, u.first_name";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Get attendance statistics
$stats = [
    'total_classes' => 0,
    'total_present' => 0,
    'total_absent' => 0,
    'total_late' => 0
];

if (!empty($attendanceRecords)) {
    $stats['total_classes'] = count(array_unique(array_column($attendanceRecords, 'attendance_date')));
    foreach ($attendanceRecords as $record) {
        if ($record['status'] === 'present') $stats['total_present']++;
        elseif ($record['status'] === 'absent') $stats['total_absent']++;
        elseif ($record['status'] === 'late') $stats['total_late']++;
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
        .admin-layout { display: flex; min-height: 100vh; background: var(--bg-secondary); }
        .main-content { flex: 1; margin-left: 260px; display: flex; flex-direction: column; }
        .content-wrapper { padding: 1.5rem; flex: 1; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .page-header h1 { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 600; }
        .page-header p { margin: 0; color: var(--text-secondary); }
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .filter-row { display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
        .form-group { margin-bottom: 0; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; font-size: 0.9rem; }
        .form-group select, .form-group input { padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; min-width: 200px; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 8px; font-size: 0.95rem; font-weight: 500; cursor: pointer; border: none; text-decoration: none; }
        .btn svg { width: 18px; height: 18px; }
        .btn-primary { background: var(--role-faculty); color: white; }
        .btn-primary:hover { background: #0e7490; }
        .btn-secondary { background: var(--bg-tertiary); color: var(--text-primary); border: 1px solid var(--border-color); }
        .btn-secondary:hover { background: var(--gray-200); }
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-box { background: white; border-radius: 12px; padding: 1.25rem; text-align: center; box-shadow: var(--shadow-sm); }
        .stat-box h4 { margin: 0; font-size: 2rem; font-weight: 700; }
        .stat-box p { margin: 0.5rem 0 0; font-size: 0.85rem; color: var(--text-secondary); }
        .stat-box.present h4 { color: #16a34a; }
        .stat-box.absent h4 { color: #dc2626; }
        .stat-box.late h4 { color: #f59e0b; }
        .stat-box.classes h4 { color: var(--role-faculty); }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        tbody tr:hover { background: var(--bg-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-present { background: #dcfce7; color: #166534; }
        .badge-absent { background: #fee2e2; color: #dc2626; }
        .badge-late { background: #fef3c7; color: #92400e; }
        .badge-excused { background: #e0e7ff; color: #4338ca; }
        .empty-state { text-align: center; padding: 3rem; color: var(--text-secondary); }
        .empty-state i { width: 48px; height: 48px; margin-bottom: 1rem; opacity: 0.5; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } .filter-row { flex-direction: column; align-items: stretch; } .form-group select, .form-group input { width: 100%; } }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <div>
                        <h1>View Attendance Records</h1>
                        <p>View all attendance records for your subjects</p>
                    </div>
                    <a href="attendance.php" class="btn btn-primary">
                        <i data-lucide="plus"></i> Take Attendance
                    </a>
                </div>
                
                <div class="card">
                    <div class="card-header"><h3>Filter Records</h3></div>
                    <div class="card-body">
                        <form method="GET" class="filter-row">
                            <div class="form-group">
                                <label for="subject_id">Subject</label>
                                <select name="subject_id" id="subject_id" onchange="this.form.submit()">
                                    <option value="">Select Subject</option>
                                    <?php foreach ($assignedSubjects as $subject): ?>
                                        <option value="<?php echo $subject['subject_id']; ?>" <?php echo ($selectedSubject == $subject['subject_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($subject['subject_name'] . ' (' . $subject['course_name'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <?php if (!empty($attendanceDates)): ?>
                            <div class="form-group">
                                <label for="date">Date</label>
                                <select name="date" id="date" onchange="this.form.submit()">
                                    <option value="">All Dates</option>
                                    <?php foreach ($attendanceDates as $date): ?>
                                        <option value="<?php echo $date; ?>" <?php echo ($selectedDate == $date) ? 'selected' : ''; ?>>
                                            <?php echo date('M d, Y', strtotime($date)); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($selectedSubject || $selectedDate): ?>
                            <a href="view-attendance.php" class="btn btn-secondary">Clear Filters</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                
                <?php if ($selectedSubject && $subjectInfo): ?>
                
                <div class="stats-row">
                    <div class="stat-box classes">
                        <h4><?php echo $stats['total_classes']; ?></h4>
                        <p>Total Classes</p>
                    </div>
                    <div class="stat-box present">
                        <h4><?php echo $stats['total_present']; ?></h4>
                        <p>Present</p>
                    </div>
                    <div class="stat-box absent">
                        <h4><?php echo $stats['total_absent']; ?></h4>
                        <p>Absent</p>
                    </div>
                    <div class="stat-box late">
                        <h4><?php echo $stats['total_late']; ?></h4>
                        <p>Late</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Attendance Records - <?php echo htmlspecialchars($subjectInfo['subject_name']); ?></h3>
                        <span class="badge" style="background: var(--role-faculty-light); color: var(--role-faculty);">
                            <?php echo count($attendanceRecords); ?> Records
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($attendanceRecords)): ?>
                            <div class="empty-state">
                                <i data-lucide="calendar-x"></i>
                                <p>No attendance records found</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Student</th>
                                            <th>Roll No</th>
                                            <th>Status</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($attendanceRecords as $index => $record): 
                                            $badgeClass = 'badge-' . $record['status'];
                                        ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                                            <td><strong><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($record['roll_number'] ?? '-'); ?></td>
                                            <td><span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst($record['status']); ?></span></td>
                                            <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php elseif (!$selectedSubject): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="filter"></i>
                            <p>Select a subject to view attendance records</p>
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
