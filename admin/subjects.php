<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('admin');

// Get all courses for dropdown
$courses = $pdo->query("SELECT * FROM courses ORDER BY course_name")->fetchAll();

// Get all subjects with course info
$stmt = $pdo->query("
    SELECT s.*, c.course_name, c.course_code 
    FROM subjects s 
    JOIN courses c ON s.course_id = c.course_id 
    ORDER BY c.course_name, s.subject_name
");
$subjects = $stmt->fetchAll();

$selected_course = $_GET['course_id'] ?? '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_subject'])) {
        $subject_code = trim($_POST['subject_code']);
        $subject_name = trim($_POST['subject_name']);
        $course_id = $_POST['course_id'];
        $credits = $_POST['credits'];
        $semester = $_POST['semester'];
        
        try {
            $stmt = $pdo->prepare("INSERT INTO subjects (subject_code, subject_name, course_id, credits, semester) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$subject_code, $subject_name, $course_id, $credits, $semester]);
            $success = "Subject added successfully!";
            
            // Refresh subjects list
            $stmt = $pdo->query("SELECT s.*, c.course_name, c.course_code FROM subjects s JOIN courses c ON s.course_id = c.course_id ORDER BY c.course_name, s.subject_name");
            $subjects = $stmt->fetchAll();
        } catch (Exception $e) {
            $error = "Error adding subject: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_subject'])) {
        $subject_id = $_POST['subject_id'];
        $subject_code = trim($_POST['subject_code']);
        $subject_name = trim($_POST['subject_name']);
        $course_id = $_POST['course_id'];
        $credits = $_POST['credits'];
        $semester = $_POST['semester'];
        
        try {
            $stmt = $pdo->prepare("UPDATE subjects SET subject_code = ?, subject_name = ?, course_id = ?, credits = ?, semester = ? WHERE subject_id = ?");
            $stmt->execute([$subject_code, $subject_name, $course_id, $credits, $semester, $subject_id]);
            $success = "Subject updated successfully!";
            
            // Refresh subjects list
            $stmt = $pdo->query("SELECT s.*, c.course_name, c.course_code FROM subjects s JOIN courses c ON s.course_id = c.course_id ORDER BY c.course_name, s.subject_name");
            $subjects = $stmt->fetchAll();
        } catch (Exception $e) {
            $error = "Error updating subject: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['delete_subject'])) {
        $subject_id = $_POST['subject_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM subjects WHERE subject_id = ?");
            $stmt->execute([$subject_id]);
            $success = "Subject deleted successfully!";
            
            // Refresh subjects list
            $stmt = $pdo->query("SELECT s.*, c.course_name, c.course_code FROM subjects s JOIN courses c ON s.course_id = c.course_id ORDER BY c.course_name, s.subject_name");
            $subjects = $stmt->fetchAll();
        } catch (Exception $e) {
            $error = "Error deleting subject. It may be referenced by other records.";
        }
    }
}

// Filter by course
if ($selected_course) {
    $subjects = array_filter($subjects, fn($s) => $s['course_id'] == $selected_course);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subjects - UMS Admin</title>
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
                    <span class="logo-text">UMS Admin</span>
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
                        <a href="users.php">
                            <i data-lucide="users"></i>
                            <span>Users</span>
                        </a>
                    </li>
                    <li>
                        <a href="courses.php">
                            <i data-lucide="book-open"></i>
                            <span>Courses</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="subjects.php">
                            <i data-lucide="file-text"></i>
                            <span>Subjects</span>
                        </a>
                    </li>
                    <li>
                        <a href="departments.php">
                            <i data-lucide="building"></i>
                            <span>Departments</span>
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
                        <h1>Subjects Management</h1>
                        <p class="text-muted">Manage course subjects</p>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('addModal')">
                        <i data-lucide="plus"></i>
                        Add Subject
                    </button>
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
                
                <!-- Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="flex gap-4 items-end">
                            <div class="form-group mb-0" style="min-width: 250px;">
                                <label class="form-label">Filter by Course</label>
                                <select name="course_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Courses</option>
                                    <?php foreach ($courses as $course): ?>
                                    <option value="<?= $course['course_id'] ?>" <?= $selected_course == $course['course_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['course_name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Subjects Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Subjects List</h3>
                        <span class="badge badge-primary"><?= count($subjects) ?> subjects</span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($subjects)): ?>
                        <div class="empty-state p-6">
                            <i data-lucide="file-text" style="width: 48px; height: 48px;"></i>
                            <h3>No Subjects Found</h3>
                            <p class="text-muted">Add your first subject to get started.</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Subject Code</th>
                                        <th>Subject Name</th>
                                        <th>Course</th>
                                        <th>Semester</th>
                                        <th>Credits</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subjects as $subject): ?>
                                    <tr>
                                        <td><span class="badge badge-secondary"><?= htmlspecialchars($subject['subject_code']) ?></span></td>
                                        <td class="font-medium"><?= htmlspecialchars($subject['subject_name']) ?></td>
                                        <td>
                                            <?= htmlspecialchars($subject['course_name']) ?>
                                            <br>
                                            <small class="text-muted"><?= htmlspecialchars($subject['course_code']) ?></small>
                                        </td>
                                        <td>Semester <?= $subject['semester'] ?></td>
                                        <td><?= $subject['credits'] ?></td>
                                        <td>
                                            <div class="flex gap-2">
                                                <button class="btn btn-sm btn-secondary" 
                                                        onclick="editSubject(<?= htmlspecialchars(json_encode($subject)) ?>)">
                                                    <i data-lucide="edit-2"></i>
                                                </button>
                                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                                                    <input type="hidden" name="subject_id" value="<?= $subject['subject_id'] ?>">
                                                    <button type="submit" name="delete_subject" class="btn btn-sm btn-danger">
                                                        <i data-lucide="trash-2"></i>
                                                    </button>
                                                </form>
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
            </div>
        </main>
    </div>
    
    <!-- Add Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Add Subject</h3>
                <button class="modal-close" onclick="closeModal('addModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label required">Subject Code</label>
                            <input type="text" name="subject_code" class="form-input" placeholder="e.g., CS101" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Subject Name</label>
                            <input type="text" name="subject_name" class="form-input" placeholder="e.g., Programming Fundamentals" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Course</label>
                        <select name="course_id" class="form-select" required>
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                            <option value="<?= $course['course_id'] ?>"><?= htmlspecialchars($course['course_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label required">Semester</label>
                            <select name="semester" class="form-select" required>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?= $i ?>">Semester <?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Credits</label>
                            <input type="number" name="credits" class="form-input" min="1" max="6" value="3" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" name="add_subject" class="btn btn-primary">Add Subject</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Edit Subject</h3>
                <button class="modal-close" onclick="closeModal('editModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="subject_id" id="edit_subject_id">
                <div class="modal-body">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label required">Subject Code</label>
                            <input type="text" name="subject_code" id="edit_subject_code" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Subject Name</label>
                            <input type="text" name="subject_name" id="edit_subject_name" class="form-input" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Course</label>
                        <select name="course_id" id="edit_course_id" class="form-select" required>
                            <?php foreach ($courses as $course): ?>
                            <option value="<?= $course['course_id'] ?>"><?= htmlspecialchars($course['course_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label required">Semester</label>
                            <select name="semester" id="edit_semester" class="form-select" required>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?= $i ?>">Semester <?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Credits</label>
                            <input type="number" name="credits" id="edit_credits" class="form-input" min="1" max="6" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" name="update_subject" class="btn btn-primary">Update Subject</button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
        .inline { display: inline; }
    </style>
    
    <script>
        lucide.createIcons();
        
        // Sidebar toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });
        
        // Modal functions
        function openModal(id) {
            document.getElementById(id).classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Edit subject
        function editSubject(subject) {
            document.getElementById('edit_subject_id').value = subject.subject_id;
            document.getElementById('edit_subject_code').value = subject.subject_code;
            document.getElementById('edit_subject_name').value = subject.subject_name;
            document.getElementById('edit_course_id').value = subject.course_id;
            document.getElementById('edit_semester').value = subject.semester;
            document.getElementById('edit_credits').value = subject.credits;
            openModal('editModal');
        }
        
        // Close modal on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });
    </script>
</body>
</html>
