<?php
/**
 * UMS - Student Subjects/Courses Page
 * View and enroll in subjects based on enrolled course
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');

$pageTitle = 'My Subjects';
$currentPage = 'courses';

// Handle enrollment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'enroll':
                $subject_id = (int)($_POST['subject_id'] ?? 0);
                
                if ($subject_id <= 0) {
                    throw new Exception('Invalid subject');
                }
                
                // Check if subject belongs to student's course
                $stmt = $pdo->prepare("
                    SELECT s.id FROM subjects s
                    JOIN student_details sd ON s.course_id = sd.course_id
                    WHERE s.id = ? AND sd.user_id = ?
                ");
                $stmt->execute([$subject_id, $_SESSION['user_id']]);
                if (!$stmt->fetch()) {
                    throw new Exception('This subject is not available for your course');
                }
                
                // Check if already enrolled
                $stmt = $pdo->prepare("SELECT id FROM student_subjects WHERE student_id = ? AND subject_id = ?");
                $stmt->execute([$_SESSION['user_id'], $subject_id]);
                if ($stmt->fetch()) {
                    throw new Exception('You are already enrolled in this subject');
                }
                
                // Enroll student
                $stmt = $pdo->prepare("INSERT INTO student_subjects (student_id, subject_id, status) VALUES (?, ?, 'enrolled')");
                $stmt->execute([$_SESSION['user_id'], $subject_id]);
                
                echo json_encode(['success' => true, 'message' => 'Successfully enrolled in subject']);
                break;
                
            case 'drop':
                $subject_id = (int)($_POST['subject_id'] ?? 0);
                
                $stmt = $pdo->prepare("UPDATE student_subjects SET status = 'dropped' WHERE student_id = ? AND subject_id = ?");
                $stmt->execute([$_SESSION['user_id'], $subject_id]);
                
                if ($stmt->rowCount() > 0) {
                    echo json_encode(['success' => true, 'message' => 'Subject dropped successfully']);
                } else {
                    throw new Exception('Unable to drop subject');
                }
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Get student's course details
$stmt = $pdo->prepare("
    SELECT sd.*, c.course_name, c.course_code, c.total_semesters, d.dept_name
    FROM student_details sd
    LEFT JOIN courses c ON sd.course_id = c.id
    LEFT JOIN departments d ON c.department_id = d.id
    WHERE sd.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$studentInfo = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all subjects for student's course (grouped by semester)
$subjectsBySemester = [];
if ($studentInfo && $studentInfo['course_id']) {
    $stmt = $pdo->prepare("
        SELECT s.*, 
               CASE WHEN ss.id IS NOT NULL AND ss.status = 'enrolled' THEN 1 ELSE 0 END as is_enrolled,
               ss.enrolled_at,
               (SELECT CONCAT(u.first_name, ' ', u.last_name) 
                FROM faculty_subjects fs 
                JOIN users u ON fs.faculty_id = u.id 
                WHERE fs.subject_id = s.id 
                ORDER BY fs.created_at DESC LIMIT 1) as faculty_name
        FROM subjects s
        LEFT JOIN student_subjects ss ON s.id = ss.subject_id AND ss.student_id = ?
        WHERE s.course_id = ?
        ORDER BY s.semester, s.subject_name
    ");
    $stmt->execute([$_SESSION['user_id'], $studentInfo['course_id']]);
    $allSubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($allSubjects as $subject) {
        $sem = $subject['semester'] ?? 1;
        if (!isset($subjectsBySemester[$sem])) {
            $subjectsBySemester[$sem] = [];
        }
        $subjectsBySemester[$sem][] = $subject;
    }
    ksort($subjectsBySemester);
}

// Count enrolled subjects
$enrolledCount = 0;
foreach ($subjectsBySemester as $subjects) {
    foreach ($subjects as $s) {
        if ($s['is_enrolled']) $enrolledCount++;
    }
}
$totalSubjects = array_sum(array_map('count', $subjectsBySemester));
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
        .course-info-card {
            background: linear-gradient(135deg, var(--role-student) 0%, #047857 100%);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .course-info-card h2 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .course-info-card .course-code {
            opacity: 0.9;
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }
        
        .course-stats {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }
        
        .course-stat {
            background: rgba(255, 255, 255, 0.15);
            padding: 0.75rem 1rem;
            border-radius: 8px;
        }
        
        .course-stat label {
            font-size: 0.8rem;
            opacity: 0.8;
            display: block;
        }
        
        .course-stat span {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .semester-section {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }
        
        .semester-header {
            background: var(--bg-secondary);
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .semester-header h3 {
            margin: 0;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .semester-header .current-badge {
            background: var(--role-student);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .subjects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1rem;
            padding: 1.5rem;
        }
        
        .subject-card {
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1rem;
            transition: all 0.2s;
        }
        
        .subject-card:hover {
            border-color: var(--role-student);
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.15);
        }
        
        .subject-card.enrolled {
            border-color: var(--role-student);
            background: var(--role-student-light);
        }
        
        .subject-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 0.75rem;
        }
        
        .subject-code {
            background: var(--bg-secondary);
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-secondary);
        }
        
        .subject-card.enrolled .subject-code {
            background: var(--role-student);
            color: white;
        }
        
        .subject-type {
            font-size: 0.75rem;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            text-transform: capitalize;
        }
        
        .subject-type.theory { background: #dbeafe; color: #1d4ed8; }
        .subject-type.practical { background: #fce7f3; color: #be185d; }
        .subject-type.both { background: #f3e8ff; color: #7c3aed; }
        
        .subject-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .subject-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 0.75rem;
        }
        
        .subject-meta span {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .subject-meta svg {
            width: 14px;
            height: 14px;
        }
        
        .subject-faculty {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        
        .subject-faculty svg {
            width: 14px;
            height: 14px;
        }
        
        .btn-enroll {
            width: 100%;
            padding: 0.6rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.2s;
        }
        
        .btn-enroll.enroll {
            background: var(--role-student);
            color: white;
        }
        
        .btn-enroll.enroll:hover {
            background: #047857;
        }
        
        .btn-enroll.enrolled {
            background: white;
            color: var(--role-student);
            border: 1px solid var(--role-student);
        }
        
        .btn-enroll.drop {
            background: white;
            color: #dc2626;
            border: 1px solid #dc2626;
        }
        
        .btn-enroll.drop:hover {
            background: #fee2e2;
        }
        
        .btn-enroll svg {
            width: 16px;
            height: 16px;
        }
        
        .no-course {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
        }
        
        .no-course h2 {
            color: #d97706;
            margin-bottom: 0.5rem;
        }
        
        .no-course p {
            color: #92400e;
        }
        
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 2000;
            display: none;
        }
        
        .toast.show { display: block; animation: toastSlide 0.3s ease; }
        .toast.success { background: #16a34a; }
        .toast.error { background: #dc2626; }
        
        @keyframes toastSlide {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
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
                    <h1>My Subjects</h1>
                    <p>View and enroll in subjects for your course</p>
                </div>
                
                <?php if ($studentInfo && $studentInfo['course_id']): ?>
                    <div class="course-info-card">
                        <h2><?php echo htmlspecialchars($studentInfo['course_name']); ?></h2>
                        <div class="course-code"><?php echo htmlspecialchars($studentInfo['course_code']); ?> • <?php echo htmlspecialchars($studentInfo['dept_name'] ?? 'N/A'); ?></div>
                        <div class="course-stats">
                            <div class="course-stat">
                                <label>Current Semester</label>
                                <span>Semester <?php echo $studentInfo['current_semester'] ?? 1; ?></span>
                            </div>
                            <div class="course-stat">
                                <label>Total Semesters</label>
                                <span><?php echo $studentInfo['total_semesters'] ?? 'N/A'; ?></span>
                            </div>
                            <div class="course-stat">
                                <label>Enrolled Subjects</label>
                                <span><?php echo $enrolledCount; ?> / <?php echo $totalSubjects; ?></span>
                            </div>
                            <div class="course-stat">
                                <label>Batch</label>
                                <span><?php echo $studentInfo['batch_year'] ?? 'N/A'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (empty($subjectsBySemester)): ?>
                        <div class="no-course">
                            <h2>No Subjects Available</h2>
                            <p>No subjects have been added to your course yet. Please contact administration.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($subjectsBySemester as $semester => $subjects): ?>
                            <div class="semester-section">
                                <div class="semester-header">
                                    <h3>
                                        <i data-lucide="layers"></i>
                                        Semester <?php echo $semester; ?>
                                        <?php if ($semester == ($studentInfo['current_semester'] ?? 1)): ?>
                                            <span class="current-badge">Current</span>
                                        <?php endif; ?>
                                    </h3>
                                    <span><?php echo count($subjects); ?> subjects</span>
                                </div>
                                <div class="subjects-grid">
                                    <?php foreach ($subjects as $subject): ?>
                                        <div class="subject-card <?php echo $subject['is_enrolled'] ? 'enrolled' : ''; ?>">
                                            <div class="subject-header">
                                                <span class="subject-code"><?php echo htmlspecialchars($subject['subject_code']); ?></span>
                                                <span class="subject-type <?php echo $subject['subject_type']; ?>"><?php echo $subject['subject_type']; ?></span>
                                            </div>
                                            <div class="subject-name"><?php echo htmlspecialchars($subject['subject_name']); ?></div>
                                            <div class="subject-meta">
                                                <span><i data-lucide="award"></i> <?php echo $subject['credits']; ?> Credits</span>
                                            </div>
                                            <?php if ($subject['faculty_name']): ?>
                                                <div class="subject-faculty">
                                                    <i data-lucide="user"></i> <?php echo htmlspecialchars($subject['faculty_name']); ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="subject-faculty">
                                                    <i data-lucide="user-x"></i> Faculty not assigned
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($subject['is_enrolled']): ?>
                                                <button class="btn-enroll enrolled" disabled>
                                                    <i data-lucide="check-circle"></i> Enrolled
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-enroll enroll" onclick="enrollSubject(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['subject_name']); ?>')">
                                                    <i data-lucide="plus-circle"></i> Enroll Now
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="no-course">
                        <h2><i data-lucide="alert-circle"></i> Not Enrolled in Course</h2>
                        <p>You are not currently enrolled in any course. Please contact administration to get enrolled in a course.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <div class="toast" id="toast"></div>
    
    <script>
        lucide.createIcons();
        
        async function enrollSubject(subjectId, subjectName) {
            if (!confirm(`Enroll in "${subjectName}"?`)) return;
            
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'enroll');
            formData.append('subject_id', subjectId);
            
            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                showToast('Error enrolling in subject', 'error');
            }
        }
        
        async function dropSubject(subjectId, subjectName) {
            if (!confirm(`Are you sure you want to drop "${subjectName}"?`)) return;
            
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'drop');
            formData.append('subject_id', subjectId);
            
            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                showToast('Error dropping subject', 'error');
            }
        }
        
        function showToast(message, type) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast ' + type + ' show';
            setTimeout(() => toast.classList.remove('show'), 3000);
        }
    </script>
</body>
</html>
