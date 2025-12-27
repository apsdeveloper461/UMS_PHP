<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('faculty');

$faculty_id = $_SESSION['user_id'];

// Get faculty's subjects
$stmt = $pdo->prepare("
    SELECT s.*, c.course_name, d.department_name 
    FROM subjects s
    JOIN courses c ON s.course_id = c.course_id
    JOIN departments d ON c.department_id = d.department_id
    JOIN faculty_details fd ON fd.department_id = d.department_id
    WHERE fd.user_id = ?
    ORDER BY s.subject_name
");
$stmt->execute([$faculty_id]);
$subjects = $stmt->fetchAll();

$selected_subject = $_GET['subject_id'] ?? '';
$exam_type = $_GET['exam_type'] ?? 'midterm';
$students = [];
$subject_info = null;

if ($selected_subject) {
    // Get subject info
    $stmt = $pdo->prepare("
        SELECT s.*, c.course_name 
        FROM subjects s
        JOIN courses c ON s.course_id = c.course_id
        WHERE s.subject_id = ?
    ");
    $stmt->execute([$selected_subject]);
    $subject_info = $stmt->fetch();
    
    // Get students enrolled in this course with their marks
    $stmt = $pdo->prepare("
        SELECT 
            u.user_id, u.first_name, u.last_name, u.email,
            st.roll_number, st.semester,
            m.marks_id, m.marks_obtained, m.max_marks, m.exam_type, m.exam_date, m.remarks
        FROM users u
        JOIN students st ON u.user_id = st.user_id
        LEFT JOIN marks m ON m.student_id = u.user_id 
            AND m.subject_id = ? 
            AND m.exam_type = ?
        WHERE st.course_id = (SELECT course_id FROM subjects WHERE subject_id = ?)
        AND u.status = 'active'
        ORDER BY st.roll_number
    ");
    $stmt->execute([$selected_subject, $exam_type, $selected_subject]);
    $students = $stmt->fetchAll();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    $subject_id = $_POST['subject_id'];
    $exam_type = $_POST['exam_type'];
    $max_marks = $_POST['max_marks'];
    $exam_date = $_POST['exam_date'];
    
    try {
        $pdo->beginTransaction();
        
        foreach ($_POST['marks'] as $student_id => $marks_obtained) {
            if ($marks_obtained !== '') {
                $remarks = $_POST['remarks'][$student_id] ?? '';
                
                // Check if marks exist
                $stmt = $pdo->prepare("SELECT marks_id FROM marks WHERE student_id = ? AND subject_id = ? AND exam_type = ?");
                $stmt->execute([$student_id, $subject_id, $exam_type]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // Update
                    $stmt = $pdo->prepare("
                        UPDATE marks SET marks_obtained = ?, max_marks = ?, exam_date = ?, remarks = ?
                        WHERE marks_id = ?
                    ");
                    $stmt->execute([$marks_obtained, $max_marks, $exam_date, $remarks, $existing['marks_id']]);
                } else {
                    // Insert
                    $stmt = $pdo->prepare("
                        INSERT INTO marks (student_id, subject_id, exam_type, marks_obtained, max_marks, exam_date, remarks)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$student_id, $subject_id, $exam_type, $marks_obtained, $max_marks, $exam_date, $remarks]);
                }
            }
        }
        
        $pdo->commit();
        $success = "Marks saved successfully!";
        
        // Refresh students list
        $stmt = $pdo->prepare("
            SELECT 
                u.user_id, u.first_name, u.last_name, u.email,
                st.roll_number, st.semester,
                m.marks_id, m.marks_obtained, m.max_marks, m.exam_type, m.exam_date, m.remarks
            FROM users u
            JOIN students st ON u.user_id = st.user_id
            LEFT JOIN marks m ON m.student_id = u.user_id 
                AND m.subject_id = ? 
                AND m.exam_type = ?
            WHERE st.course_id = (SELECT course_id FROM subjects WHERE subject_id = ?)
            AND u.status = 'active'
            ORDER BY st.roll_number
        ");
        $stmt->execute([$selected_subject, $exam_type, $selected_subject]);
        $students = $stmt->fetchAll();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error saving marks: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marks Management - UMS</title>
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
                        <a href="students.php">
                            <i data-lucide="users"></i>
                            <span>Students</span>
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
                        <h1>Marks Management</h1>
                        <p class="text-muted">Enter and manage student marks</p>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i data-lucide="check-circle"></i>
                    <?= $success ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i data-lucide="alert-circle"></i>
                    <?= $error ?>
                </div>
                <?php endif; ?>
                
                <!-- Filter Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="flex gap-4 flex-wrap items-end">
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Subject</label>
                                <select name="subject_id" class="form-select" required onchange="this.form.submit()">
                                    <option value="">Select Subject</option>
                                    <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= $subject['subject_id'] ?>" <?= $selected_subject == $subject['subject_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($subject['subject_name']) ?> (<?= htmlspecialchars($subject['course_name']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group mb-0" style="min-width: 150px;">
                                <label class="form-label">Exam Type</label>
                                <select name="exam_type" class="form-select" onchange="this.form.submit()">
                                    <option value="midterm" <?= $exam_type == 'midterm' ? 'selected' : '' ?>>Midterm</option>
                                    <option value="final" <?= $exam_type == 'final' ? 'selected' : '' ?>>Final</option>
                                    <option value="quiz" <?= $exam_type == 'quiz' ? 'selected' : '' ?>>Quiz</option>
                                    <option value="assignment" <?= $exam_type == 'assignment' ? 'selected' : '' ?>>Assignment</option>
                                    <option value="practical" <?= $exam_type == 'practical' ? 'selected' : '' ?>>Practical</option>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if ($selected_subject && $subject_info): ?>
                <!-- Marks Entry Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <?= htmlspecialchars($subject_info['subject_name']) ?> - <?= ucfirst($exam_type) ?> Marks
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($students)): ?>
                        <div class="empty-state">
                            <i data-lucide="users" style="width: 48px; height: 48px;"></i>
                            <h3>No Students Found</h3>
                            <p class="text-muted">No students are enrolled in this course.</p>
                        </div>
                        <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="subject_id" value="<?= $selected_subject ?>">
                            <input type="hidden" name="exam_type" value="<?= $exam_type ?>">
                            
                            <div class="flex gap-4 mb-4 flex-wrap">
                                <div class="form-group mb-0" style="width: 150px;">
                                    <label class="form-label required">Max Marks</label>
                                    <input type="number" name="max_marks" class="form-input" 
                                           value="<?= $students[0]['max_marks'] ?? 100 ?>" 
                                           min="1" required>
                                </div>
                                <div class="form-group mb-0" style="width: 180px;">
                                    <label class="form-label required">Exam Date</label>
                                    <input type="date" name="exam_date" class="form-input" 
                                           value="<?= $students[0]['exam_date'] ?? date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Roll No</th>
                                            <th>Student Name</th>
                                            <th>Semester</th>
                                            <th style="width: 120px;">Marks</th>
                                            <th style="width: 200px;">Remarks</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($student['roll_number']) ?></td>
                                            <td>
                                                <div class="user-info">
                                                    <span class="user-name"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></span>
                                                    <span class="user-email"><?= htmlspecialchars($student['email']) ?></span>
                                                </div>
                                            </td>
                                            <td>Semester <?= $student['semester'] ?></td>
                                            <td>
                                                <input type="number" 
                                                       name="marks[<?= $student['user_id'] ?>]" 
                                                       class="form-input marks-input"
                                                       value="<?= $student['marks_obtained'] ?? '' ?>"
                                                       min="0" 
                                                       max="100"
                                                       step="0.5"
                                                       placeholder="--">
                                            </td>
                                            <td>
                                                <input type="text" 
                                                       name="remarks[<?= $student['user_id'] ?>]" 
                                                       class="form-input"
                                                       value="<?= htmlspecialchars($student['remarks'] ?? '') ?>"
                                                       placeholder="Optional">
                                            </td>
                                            <td>
                                                <?php if ($student['marks_obtained'] !== null): ?>
                                                    <?php 
                                                    $percentage = ($student['marks_obtained'] / $student['max_marks']) * 100;
                                                    $status_class = $percentage >= 40 ? 'badge-success' : 'badge-danger';
                                                    $status_text = $percentage >= 40 ? 'Pass' : 'Fail';
                                                    ?>
                                                    <span class="badge <?= $status_class ?>"><?= $status_text ?> (<?= number_format($percentage, 1) ?>%)</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Not Entered</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="flex justify-end gap-3 mt-4">
                                <button type="submit" name="save_marks" class="btn btn-primary">
                                    <i data-lucide="save"></i>
                                    Save Marks
                                </button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="file-text" style="width: 48px; height: 48px;"></i>
                            <h3>Select a Subject</h3>
                            <p class="text-muted">Please select a subject and exam type to enter marks.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        lucide.createIcons();
        
        // Sidebar toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });
        
        // Auto-calculate percentage on marks input
        document.querySelectorAll('.marks-input').forEach(input => {
            input.addEventListener('input', function() {
                const maxMarks = document.querySelector('input[name="max_marks"]').value;
                if (this.value && maxMarks) {
                    const percentage = (this.value / maxMarks) * 100;
                    const statusCell = this.closest('tr').querySelector('td:last-child');
                    if (percentage >= 40) {
                        statusCell.innerHTML = `<span class="badge badge-success">Pass (${percentage.toFixed(1)}%)</span>`;
                    } else {
                        statusCell.innerHTML = `<span class="badge badge-danger">Fail (${percentage.toFixed(1)}%)</span>`;
                    }
                }
            });
        });
    </script>
</body>
</html>
