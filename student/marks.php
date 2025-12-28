<?php
/**
 * UMS - Student Marks View
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');

$pageTitle = 'Marks';
$currentPage = 'marks';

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

// Get marks records
$marksRecords = [];
if ($selectedSubject) {
    $stmt = $pdo->prepare("
        SELECT m.*, s.subject_name, s.subject_code
        FROM marks m
        JOIN subjects s ON m.subject_id = s.id
        WHERE m.student_id = ? AND m.subject_id = ?
        ORDER BY m.exam_type
    ");
    $stmt->execute([$_SESSION['user_id'], $selectedSubject]);
    $marksRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get overall marks by subject
$stmt = $pdo->prepare("
    SELECT 
        s.id, s.subject_name, s.subject_code, s.semester,
        GROUP_CONCAT(CONCAT(m.exam_type, ':', m.obtained_marks, '/', m.max_marks) SEPARATOR '|') as marks_data
    FROM subjects s
    LEFT JOIN marks m ON s.id = m.subject_id AND m.student_id = ?
    WHERE s.course_id = ?
    GROUP BY s.id
    ORDER BY s.semester, s.subject_name
");
$stmt->execute([$_SESSION['user_id'], $studentDetails['course_id'] ?? 0]);
$overallMarks = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: var(--role-student-light); color: var(--role-student); }
        .marks-grid { display: grid; gap: 0.75rem; }
        .marks-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: var(--bg-secondary); border-radius: 8px; }
        .marks-info h4 { margin: 0 0 0.25rem; font-size: 0.95rem; }
        .marks-info p { margin: 0; font-size: 0.8rem; color: var(--text-secondary); }
        .marks-tags { display: flex; flex-wrap: wrap; gap: 0.5rem; }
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
                    <h1>My Marks</h1>
                    <p>View your examination marks</p>
                </div>
                
                <!-- Overall Marks Summary -->
                <div class="card">
                    <div class="card-header"><h3>Marks Summary by Subject</h3></div>
                    <div class="card-body">
                        <?php if (empty($overallMarks)): ?>
                            <div class="empty-state"><p>No subjects found</p></div>
                        <?php else: ?>
                            <div class="marks-grid">
                                <?php foreach ($overallMarks as $subject): ?>
                                    <div class="marks-item">
                                        <div class="marks-info">
                                            <h4><?php echo htmlspecialchars($subject['subject_name']); ?></h4>
                                            <p><?php echo htmlspecialchars($subject['subject_code']); ?> • Semester <?php echo $subject['semester']; ?></p>
                                        </div>
                                        <div class="marks-tags">
                                            <?php if ($subject['marks_data']): 
                                                $marksArr = explode('|', $subject['marks_data']);
                                                foreach ($marksArr as $mark):
                                                    list($examType, $scores) = explode(':', $mark);
                                                    list($obtained, $max) = explode('/', $scores);
                                                    $percent = $max > 0 ? round(($obtained / $max) * 100) : 0;
                                                    $badgeClass = $percent >= 60 ? 'badge-success' : ($percent >= 40 ? 'badge-warning' : 'badge-danger');
                                            ?>
                                                <span class="badge <?php echo $badgeClass; ?>">
                                                    <?php echo ucfirst($examType); ?>: <?php echo $obtained; ?>/<?php echo $max; ?>
                                                </span>
                                            <?php endforeach; else: ?>
                                                <span class="badge badge-info">No marks yet</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Detailed Marks -->
                <div class="card">
                    <div class="card-header"><h3>Detailed Marks Records</h3></div>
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
                        
                        <?php if ($selectedSubject): ?>
                            <?php if (!empty($marksRecords)): ?>
                                <div class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Exam Type</th>
                                                <th>Obtained</th>
                                                <th>Max Marks</th>
                                                <th>Percentage</th>
                                                <th>Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($marksRecords as $record): 
                                                $percent = $record['max_marks'] > 0 ? round(($record['obtained_marks'] / $record['max_marks']) * 100) : 0;
                                                $badgeClass = $percent >= 60 ? 'badge-success' : ($percent >= 40 ? 'badge-warning' : 'badge-danger');
                                            ?>
                                                <tr>
                                                    <td><?php echo ucfirst(str_replace('_', ' ', $record['exam_type'])); ?></td>
                                                    <td><strong><?php echo $record['obtained_marks']; ?></strong></td>
                                                    <td><?php echo $record['max_marks']; ?></td>
                                                    <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $percent; ?>%</span></td>
                                                    <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state"><p>No marks found for this subject</p></div>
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
