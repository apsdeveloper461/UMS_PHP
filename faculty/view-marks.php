<?php
/**
 * UMS - Faculty View All Marks
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('faculty');

$pageTitle = 'View Marks';
$currentPage = 'view-marks';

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
$selectedExamType = $_GET['exam_type'] ?? '';
$marksRecords = [];
$subjectInfo = null;
$examTypes = [];

if ($selectedSubject) {
    // Verify faculty has access to this subject
    foreach ($assignedSubjects as $subj) {
        if ($subj['subject_id'] == $selectedSubject) {
            $subjectInfo = $subj;
            break;
        }
    }
    
    if ($subjectInfo) {
        // Get all exam types for this subject
        $stmt = $pdo->prepare("
            SELECT DISTINCT exam_type 
            FROM marks 
            WHERE subject_id = ?
            ORDER BY exam_type
        ");
        $stmt->execute([$selectedSubject]);
        $examTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get marks records
        $query = "
            SELECT m.*, u.first_name, u.last_name, sd.roll_number
            FROM marks m
            JOIN users u ON m.student_id = u.id
            LEFT JOIN student_details sd ON m.student_id = sd.user_id
            WHERE m.subject_id = ?
        ";
        $params = [$selectedSubject];
        
        if ($selectedExamType) {
            $query .= " AND m.exam_type = ?";
            $params[] = $selectedExamType;
        }
        
        $query .= " ORDER BY m.exam_type, u.first_name";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $marksRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Calculate statistics
$stats = [
    'total_students' => 0,
    'highest' => 0,
    'lowest' => 0,
    'average' => 0,
    'pass_count' => 0
];

if (!empty($marksRecords)) {
    $stats['total_students'] = count(array_unique(array_column($marksRecords, 'student_id')));
    $marks = array_column($marksRecords, 'obtained_marks');
    $stats['highest'] = max($marks);
    $stats['lowest'] = min($marks);
    $stats['average'] = round(array_sum($marks) / count($marks), 2);
    
    // Calculate pass count (assuming 40% is pass mark)
    foreach ($marksRecords as $record) {
        $passMarks = ($record['max_marks'] ?? 100) * 0.4;
        if ($record['obtained_marks'] >= $passMarks) {
            $stats['pass_count']++;
        }
    }
}

// Function to format exam type
function formatExamType($type) {
    $types = [
        'internal1' => 'Internal 1',
        'internal2' => 'Internal 2',
        'internal3' => 'Internal 3',
        'midterm' => 'Midterm',
        'final' => 'Final',
        'practical' => 'Practical',
        'assignment' => 'Assignment'
    ];
    return $types[$type] ?? ucfirst($type);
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
        .form-group select { padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; min-width: 200px; }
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
        .stat-box.students h4 { color: var(--role-faculty); }
        .stat-box.highest h4 { color: #16a34a; }
        .stat-box.lowest h4 { color: #dc2626; }
        .stat-box.average h4 { color: #f59e0b; }
        .stat-box.pass h4 { color: #8b5cf6; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        tbody tr:hover { background: var(--bg-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-pass { background: #dcfce7; color: #166534; }
        .badge-fail { background: #fee2e2; color: #dc2626; }
        .badge-exam { background: var(--role-faculty-light); color: var(--role-faculty); }
        .marks-display { font-weight: 600; font-size: 1rem; }
        .marks-display.pass { color: #16a34a; }
        .marks-display.fail { color: #dc2626; }
        .empty-state { text-align: center; padding: 3rem; color: var(--text-secondary); }
        .empty-state i { width: 48px; height: 48px; margin-bottom: 1rem; opacity: 0.5; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } .filter-row { flex-direction: column; align-items: stretch; } .form-group select { width: 100%; } }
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
                        <h1>View Marks Records</h1>
                        <p>View all marks records for your subjects</p>
                    </div>
                    <a href="marks.php" class="btn btn-primary">
                        <i data-lucide="plus"></i> Add Marks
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
                            
                            <?php if (!empty($examTypes)): ?>
                            <div class="form-group">
                                <label for="exam_type">Exam Type</label>
                                <select name="exam_type" id="exam_type" onchange="this.form.submit()">
                                    <option value="">All Exams</option>
                                    <?php foreach ($examTypes as $type): ?>
                                        <option value="<?php echo $type; ?>" <?php echo ($selectedExamType == $type) ? 'selected' : ''; ?>>
                                            <?php echo formatExamType($type); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($selectedSubject || $selectedExamType): ?>
                            <a href="view-marks.php" class="btn btn-secondary">Clear Filters</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                
                <?php if ($selectedSubject && $subjectInfo): ?>
                
                <div class="stats-row">
                    <div class="stat-box students">
                        <h4><?php echo $stats['total_students']; ?></h4>
                        <p>Total Students</p>
                    </div>
                    <div class="stat-box highest">
                        <h4><?php echo $stats['highest']; ?></h4>
                        <p>Highest</p>
                    </div>
                    <div class="stat-box lowest">
                        <h4><?php echo $stats['lowest']; ?></h4>
                        <p>Lowest</p>
                    </div>
                    <div class="stat-box average">
                        <h4><?php echo $stats['average']; ?></h4>
                        <p>Average</p>
                    </div>
                    <div class="stat-box pass">
                        <h4><?php echo $stats['pass_count']; ?></h4>
                        <p>Passed</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Marks Records - <?php echo htmlspecialchars($subjectInfo['subject_name']); ?></h3>
                        <span class="badge" style="background: var(--role-faculty-light); color: var(--role-faculty);">
                            <?php echo count($marksRecords); ?> Records
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($marksRecords)): ?>
                            <div class="empty-state">
                                <i data-lucide="file-x"></i>
                                <p>No marks records found</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Student</th>
                                            <th>Roll No</th>
                                            <th>Exam Type</th>
                                            <th>Marks</th>
                                            <th>Max Marks</th>
                                            <th>Percentage</th>
                                            <th>Status</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($marksRecords as $index => $record): 
                                            $maxMarks = $record['max_marks'] ?? 100;
                                            $percentage = $maxMarks > 0 ? round(($record['obtained_marks'] / $maxMarks) * 100, 1) : 0;
                                            $isPassed = $percentage >= 40;
                                        ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($record['roll_number'] ?? '-'); ?></td>
                                            <td><span class="badge badge-exam"><?php echo formatExamType($record['exam_type']); ?></span></td>
                                            <td>
                                                <span class="marks-display <?php echo $isPassed ? 'pass' : 'fail'; ?>">
                                                    <?php echo $record['obtained_marks']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $maxMarks; ?></td>
                                            <td><?php echo $percentage; ?>%</td>
                                            <td>
                                                <span class="badge <?php echo $isPassed ? 'badge-pass' : 'badge-fail'; ?>">
                                                    <?php echo $isPassed ? 'Pass' : 'Fail'; ?>
                                                </span>
                                            </td>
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
                            <p>Select a subject to view marks records</p>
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
