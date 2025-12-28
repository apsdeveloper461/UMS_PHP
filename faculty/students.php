<?php
/**
 * UMS - Faculty Students View
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('faculty');

$pageTitle = 'Students';
$currentPage = 'students';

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
$students = [];
$subjectInfo = null;

if ($selectedSubject) {
    // Get subject info
    foreach ($assignedSubjects as $subj) {
        if ($subj['subject_id'] == $selectedSubject) {
            $subjectInfo = $subj;
            break;
        }
    }
    
    if ($subjectInfo) {
        // Get students enrolled in the course
        $stmt = $pdo->prepare("
            SELECT sd.*, u.email, u.first_name, u.last_name
            FROM student_details sd
            JOIN users u ON sd.user_id = u.id
            WHERE sd.course_id = ?
            ORDER BY u.first_name, u.last_name
        ");
        $stmt->execute([$subjectInfo['course_id']]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get attendance and marks summary for each student
        for ($i = 0; $i < count($students); $i++) {
            // Total attendance for this subject
            $stmtAtt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_classes,
                    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count
                FROM attendance 
                WHERE student_id = ? AND subject_id = ?
            ");
            $stmtAtt->execute([$students[$i]['user_id'], $selectedSubject]);
            $attendance = $stmtAtt->fetch(PDO::FETCH_ASSOC);
            $students[$i]['attendance'] = $attendance;
            
            // Get marks for this subject
            $stmtMarks = $pdo->prepare("
                SELECT exam_type, obtained_marks as marks, max_marks
                FROM marks
                WHERE student_id = ? AND subject_id = ?
            ");
            $stmtMarks->execute([$students[$i]['user_id'], $selectedSubject]);
            $students[$i]['marks'] = $stmtMarks->fetchAll(PDO::FETCH_ASSOC);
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
        .form-row { display: flex; gap: 1rem; align-items: flex-end; }
        .form-group { margin-bottom: 0; flex: 1; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 8px; font-size: 0.95rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 18px; height: 18px; }
        .btn-primary { background: var(--role-faculty); color: white; }
        .btn-primary:hover { background: #0e7490; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        tbody tr:hover { background: var(--bg-secondary); }
        .empty-state { text-align: center; padding: 3rem; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-info { background: var(--role-faculty-light); color: var(--role-faculty); }
        .stats-mini { display: flex; gap: 0.5rem; flex-wrap: wrap; }
        .stats-mini span { font-size: 0.75rem; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } .form-row { flex-direction: column; } }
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
                        <h1>Students</h1>
                        <p>View students enrolled in your subjects</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header"><h3>Select Subject</h3></div>
                    <div class="card-body">
                        <form method="GET" class="form-row">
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
                        </form>
                    </div>
                </div>
                
                <?php if ($selectedSubject && $subjectInfo): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>Students - <?php echo htmlspecialchars($subjectInfo['subject_name']); ?> (<?php echo count($students); ?>)</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($students)): ?>
                            <div class="empty-state">
                                <i data-lucide="users"></i>
                                <p>No students enrolled in this course</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Student</th>
                                            <th>Roll No</th>
                                            <th>Email</th>
                                            <th>Attendance</th>
                                            <th>Marks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $index => $student): 
                                            $attendance = $student['attendance'];
                                            $total = $attendance['total_classes'] ?? 0;
                                            $present = $attendance['present_count'] ?? 0;
                                            $percentage = $total > 0 ? round(($present / $total) * 100) : 0;
                                            
                                            $badgeClass = 'badge-success';
                                            if ($percentage < 75) $badgeClass = 'badge-warning';
                                            if ($percentage < 50) $badgeClass = 'badge-danger';
                                        ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['roll_number'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $badgeClass; ?>">
                                                    <?php echo $present; ?>/<?php echo $total; ?> (<?php echo $percentage; ?>%)
                                                </span>
                                            </td>
                                            <td>
                                                <div class="stats-mini">
                                                    <?php if (empty($student['marks'])): ?>
                                                        <span class="badge badge-info">No marks</span>
                                                    <?php else: ?>
                                                        <?php foreach ($student['marks'] as $mark): ?>
                                                            <span class="badge badge-info">
                                                                <?php echo htmlspecialchars(ucfirst($mark['exam_type'])); ?>: 
                                                                <?php echo $mark['marks']; ?>/<?php echo $mark['max_marks'] ?? 100; ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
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
