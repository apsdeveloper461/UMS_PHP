<?php
/**
 * UMS - Faculty Marks Management
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('faculty');

$pageTitle = 'Marks';
$currentPage = 'marks';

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

// Handle marks submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_marks') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $examType = $_POST['exam_type'] ?? '';
        $maxMarks = (int)($_POST['max_marks'] ?? 100);
        $marks = $_POST['marks'] ?? [];
        
        if (!$subjectId || !$examType || empty($marks)) {
            $error = 'Please fill all required fields.';
        } else {
            try {
                $pdo->beginTransaction();
                
                foreach ($marks as $studentId => $obtainedMarks) {
                    if ($obtainedMarks !== '') {
                        $stmt = $pdo->prepare("
                            INSERT INTO marks (student_id, subject_id, exam_type, max_marks, obtained_marks, uploaded_by)
                            VALUES (?, ?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE obtained_marks = ?, max_marks = ?, uploaded_by = ?
                        ");
                        $stmt->execute([$studentId, $subjectId, $examType, $maxMarks, $obtainedMarks, $_SESSION['user_id'], $obtainedMarks, $maxMarks, $_SESSION['user_id']]);
                    }
                }
                
                $pdo->commit();
                $message = 'Marks saved successfully!';
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'Error saving marks: ' . $e->getMessage();
            }
        }
    }
}

// Get selected subject students
$selectedSubject = $_GET['subject'] ?? '';
$selectedExam = $_GET['exam'] ?? 'midterm';
$students = [];
$existingMarks = [];

if ($selectedSubject) {
    $stmt = $pdo->prepare("SELECT course_id FROM subjects WHERE id = ?");
    $stmt->execute([$selectedSubject]);
    $subjectInfo = $stmt->fetch();
    
    if ($subjectInfo) {
        $stmt = $pdo->prepare("
            SELECT u.id, u.user_id, u.first_name, u.last_name, sd.roll_number
            FROM users u
            JOIN student_details sd ON u.id = sd.user_id
            WHERE sd.course_id = ? AND u.role = 'student' AND u.status = 'active'
            ORDER BY sd.roll_number
        ");
        $stmt->execute([$subjectInfo['course_id']]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("
            SELECT student_id, obtained_marks, max_marks FROM marks 
            WHERE subject_id = ? AND exam_type = ?
        ");
        $stmt->execute([$selectedSubject, $selectedExam]);
        while ($row = $stmt->fetch()) {
            $existingMarks[$row['student_id']] = $row;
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
        .page-header { margin-bottom: 1.5rem; }
        .page-header h1 { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 600; }
        .page-header p { margin: 0; color: var(--text-secondary); }
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select, .form-group input { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 8px; font-size: 0.95rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 18px; height: 18px; }
        .btn-primary { background: var(--role-faculty); color: white; }
        .btn-primary:hover { background: #0e7490; }
        .alert { padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
        .alert.success { background: #dcfce7; color: #166534; }
        .alert.error { background: #fee2e2; color: #dc2626; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        .data-table th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .data-table input[type="number"] { width: 80px; padding: 0.5rem; border: 1px solid var(--border-color); border-radius: 6px; }
        .empty-state { text-align: center; padding: 3rem; color: var(--text-secondary); }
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
                    <h1>Upload Marks</h1>
                    <p>Record student marks for exams</p>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert success"><i data-lucide="check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert error"><i data-lucide="alert-circle"></i> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header"><h3>Select Subject & Exam</h3></div>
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
                                    <label for="exam">Exam Type</label>
                                    <select name="exam" id="exam" onchange="this.form.submit()">
                                        <option value="midterm" <?php echo $selectedExam === 'midterm' ? 'selected' : ''; ?>>Midterm</option>
                                        <option value="final" <?php echo $selectedExam === 'final' ? 'selected' : ''; ?>>Final</option>
                                        <option value="quiz" <?php echo $selectedExam === 'quiz' ? 'selected' : ''; ?>>Quiz</option>
                                        <option value="assignment" <?php echo $selectedExam === 'assignment' ? 'selected' : ''; ?>>Assignment</option>
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if ($selectedSubject && !empty($students)): ?>
                    <div class="card">
                        <div class="card-header"><h3>Enter Marks</h3></div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="save_marks">
                                <input type="hidden" name="subject_id" value="<?php echo $selectedSubject; ?>">
                                <input type="hidden" name="exam_type" value="<?php echo $selectedExam; ?>">
                                
                                <div class="form-group" style="max-width: 200px; margin-bottom: 1rem;">
                                    <label for="max_marks">Maximum Marks</label>
                                    <input type="number" name="max_marks" id="max_marks" value="100" min="1">
                                </div>
                                
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Roll No</th>
                                            <th>Student Name</th>
                                            <th>Marks Obtained</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['roll_number'] ?? $student['user_id']); ?></td>
                                                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                                <td>
                                                    <input type="number" name="marks[<?php echo $student['id']; ?>]" 
                                                        value="<?php echo $existingMarks[$student['id']]['obtained_marks'] ?? ''; ?>" 
                                                        min="0" max="100" step="0.5">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <div style="margin-top: 1.5rem; text-align: right;">
                                    <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> Save Marks</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php elseif ($selectedSubject): ?>
                    <div class="card"><div class="card-body"><div class="empty-state"><i data-lucide="users"></i><p>No students found</p></div></div></div>
                <?php else: ?>
                    <div class="card"><div class="card-body"><div class="empty-state"><i data-lucide="file-text"></i><p>Select a subject to enter marks</p></div></div></div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>
