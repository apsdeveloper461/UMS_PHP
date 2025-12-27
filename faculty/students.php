<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('faculty');

$faculty_id = $_SESSION['user_id'];

// Get faculty's department
$stmt = $pdo->prepare("SELECT department_id FROM faculty_details WHERE user_id = ?");
$stmt->execute([$faculty_id]);
$faculty_dept = $stmt->fetch();

// Get courses in faculty's department
$stmt = $pdo->prepare("
    SELECT c.* FROM courses c
    WHERE c.department_id = ?
    ORDER BY c.course_name
");
$stmt->execute([$faculty_dept['department_id']]);
$courses = $stmt->fetchAll();

$selected_course = $_GET['course_id'] ?? '';
$selected_semester = $_GET['semester'] ?? '';
$search = $_GET['search'] ?? '';

// Build query for students
$query = "
    SELECT 
        u.user_id, u.first_name, u.last_name, u.email, u.phone, u.status,
        s.roll_number, s.semester, s.admission_date,
        c.course_name, c.course_code
    FROM users u
    JOIN students s ON u.user_id = s.user_id
    JOIN courses c ON s.course_id = c.course_id
    WHERE c.department_id = ?
";
$params = [$faculty_dept['department_id']];

if ($selected_course) {
    $query .= " AND s.course_id = ?";
    $params[] = $selected_course;
}

if ($selected_semester) {
    $query .= " AND s.semester = ?";
    $params[] = $selected_semester;
}

if ($search) {
    $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.roll_number LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

$query .= " ORDER BY s.roll_number";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students - UMS</title>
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
                    <li class="active">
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
                        <h1>Students</h1>
                        <p class="text-muted">View students in your department</p>
                    </div>
                </div>
                
                <!-- Filter Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="flex gap-4 flex-wrap items-end">
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Course</label>
                                <select name="course_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Courses</option>
                                    <?php foreach ($courses as $course): ?>
                                    <option value="<?= $course['course_id'] ?>" <?= $selected_course == $course['course_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['course_name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group mb-0" style="min-width: 150px;">
                                <label class="form-label">Semester</label>
                                <select name="semester" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Semesters</option>
                                    <?php for ($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?= $i ?>" <?= $selected_semester == $i ? 'selected' : '' ?>>
                                        Semester <?= $i ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Search</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-input" 
                                           placeholder="Name, Roll No, Email..." value="<?= htmlspecialchars($search) ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Students Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Students List</h3>
                        <span class="badge badge-primary"><?= count($students) ?> students</span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($students)): ?>
                        <div class="empty-state p-6">
                            <i data-lucide="users" style="width: 48px; height: 48px;"></i>
                            <h3>No Students Found</h3>
                            <p class="text-muted">No students match your search criteria.</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Roll Number</th>
                                        <th>Student</th>
                                        <th>Course</th>
                                        <th>Semester</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td>
                                            <span class="font-medium"><?= htmlspecialchars($student['roll_number']) ?></span>
                                        </td>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar-sm">
                                                    <?= strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <span class="user-name"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></span>
                                                    <span class="user-email"><?= htmlspecialchars($student['email']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary"><?= htmlspecialchars($student['course_code']) ?></span>
                                            <?= htmlspecialchars($student['course_name']) ?>
                                        </td>
                                        <td>Semester <?= $student['semester'] ?></td>
                                        <td>
                                            <?php if ($student['phone']): ?>
                                            <a href="tel:<?= htmlspecialchars($student['phone']) ?>" class="text-muted">
                                                <?= htmlspecialchars($student['phone']) ?>
                                            </a>
                                            <?php else: ?>
                                            <span class="text-muted">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= $student['status'] === 'active' ? 'success' : 'warning' ?>">
                                                <?= ucfirst($student['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-secondary" onclick="viewStudent(<?= $student['user_id'] ?>)">
                                                <i data-lucide="eye"></i>
                                                View
                                            </button>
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
    
    <!-- Student Details Modal -->
    <div class="modal-overlay" id="studentModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Student Details</h3>
                <button class="modal-close" onclick="closeModal('studentModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <div class="modal-body" id="studentDetails">
                <div class="loading-spinner">
                    <i data-lucide="loader-2" class="spin"></i>
                    Loading...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('studentModal')">Close</button>
            </div>
        </div>
    </div>
    
    <style>
        .user-avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: var(--radius-full);
            background: linear-gradient(135deg, var(--primary), var(--primary-600));
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-xs);
            font-weight: var(--font-semibold);
            flex-shrink: 0;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
        }
        
        .user-info .user-name {
            display: block;
            font-weight: var(--font-medium);
        }
        
        .user-info .user-email {
            display: block;
            font-size: var(--text-xs);
            color: var(--text-muted);
        }
        
        .input-group {
            display: flex;
            gap: var(--spacing-2);
        }
        
        .input-group .form-input {
            flex: 1;
        }
        
        .loading-spinner {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: var(--spacing-6);
            gap: var(--spacing-2);
        }
        
        .spin {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .student-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: var(--spacing-4);
        }
        
        .detail-item {
            padding: var(--spacing-3);
            background: var(--bg-secondary);
            border-radius: var(--radius-default);
        }
        
        .detail-label {
            font-size: var(--text-xs);
            color: var(--text-muted);
            margin-bottom: var(--spacing-1);
        }
        
        .detail-value {
            font-weight: var(--font-medium);
        }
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
        
        // View student details
        function viewStudent(studentId) {
            openModal('studentModal');
            const detailsDiv = document.getElementById('studentDetails');
            detailsDiv.innerHTML = `<div class="loading-spinner"><i data-lucide="loader-2" class="spin"></i>Loading...</div>`;
            lucide.createIcons();
            
            // Fetch student details via AJAX
            fetch(`../api/students/get.php?id=${studentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const student = data.student;
                        detailsDiv.innerHTML = `
                            <div class="student-detail-grid">
                                <div class="detail-item">
                                    <div class="detail-label">Full Name</div>
                                    <div class="detail-value">${student.first_name} ${student.last_name}</div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Roll Number</div>
                                    <div class="detail-value">${student.roll_number}</div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Email</div>
                                    <div class="detail-value">${student.email}</div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Phone</div>
                                    <div class="detail-value">${student.phone || '--'}</div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Course</div>
                                    <div class="detail-value">${student.course_name}</div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Semester</div>
                                    <div class="detail-value">Semester ${student.semester}</div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Admission Date</div>
                                    <div class="detail-value">${student.admission_date || '--'}</div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Status</div>
                                    <div class="detail-value"><span class="badge badge-${student.status === 'active' ? 'success' : 'warning'}">${student.status}</span></div>
                                </div>
                            </div>
                        `;
                    } else {
                        detailsDiv.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
                    }
                })
                .catch(error => {
                    detailsDiv.innerHTML = `<div class="alert alert-error">Failed to load student details</div>`;
                });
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
