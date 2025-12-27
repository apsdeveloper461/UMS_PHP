<?php
/**
 * UMS - Admin Course Management
 */

require_once __DIR__ . '/../config/config.php';
requireRole('admin');

$db = getDB();
$currentUser = getCurrentUser();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $courseCode = trim($_POST['course_code'] ?? '');
        $courseName = trim($_POST['course_name'] ?? '');
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $duration = (int)($_POST['duration_years'] ?? 4);
        $semesters = (int)($_POST['total_semesters'] ?? 8);
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';
        
        if (empty($courseCode) || empty($courseName) || !$departmentId) {
            $error = 'Please fill all required fields.';
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO courses (course_code, course_name, department_id, duration_years, total_semesters, description, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$courseCode, $courseName, $departmentId, $duration, $semesters, $description, $status]);
                $message = 'Course created successfully!';
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = 'Course code already exists.';
                } else {
                    $error = 'Error creating course: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $courseName = trim($_POST['course_name'] ?? '');
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $duration = (int)($_POST['duration_years'] ?? 4);
        $semesters = (int)($_POST['total_semesters'] ?? 8);
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';
        
        try {
            $stmt = $db->prepare("
                UPDATE courses SET course_name = ?, department_id = ?, duration_years = ?, 
                total_semesters = ?, description = ?, status = ? WHERE id = ?
            ");
            $stmt->execute([$courseName, $departmentId, $duration, $semesters, $description, $status, $id]);
            $message = 'Course updated successfully!';
        } catch (PDOException $e) {
            $error = 'Error updating course: ' . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        try {
            $stmt = $db->prepare("DELETE FROM courses WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Course deleted successfully!';
        } catch (PDOException $e) {
            $error = 'Cannot delete course. It may have associated students or subjects.';
        }
    }
}

// Filters
$search = $_GET['search'] ?? '';
$deptFilter = $_GET['department'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($deptFilter) {
    $where .= " AND c.department_id = ?";
    $params[] = $deptFilter;
}
if ($search) {
    $where .= " AND (c.course_code LIKE ? OR c.course_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get courses with department names
$stmt = $db->prepare("
    SELECT c.*, d.dept_name, 
           (SELECT COUNT(*) FROM student_details sd WHERE sd.course_id = c.id) as student_count,
           (SELECT COUNT(*) FROM subjects s WHERE s.course_id = c.id) as subject_count
    FROM courses c
    LEFT JOIN departments d ON c.department_id = d.id
    $where
    ORDER BY c.course_name
");
$stmt->execute($params);
$courses = $stmt->fetchAll();

// Get departments for dropdown
$stmt = $db->query("SELECT * FROM departments ORDER BY dept_name");
$departments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Management - UMS Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-xl);
        }
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-body { padding: 1.5rem; }
        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        @media (max-width: 640px) {
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="app-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="sidebar-logo-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 14l9-5-9-5-9 5 9 5z"/>
                            <path d="M12 14l9-5-9-5-9 5 9 5"/>
                        </svg>
                    </div>
                    <div class="sidebar-logo-text">
                        <h1>UMS</h1>
                        <span>Admin Portal</span>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <a href="dashboard.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="7" height="9" x="3" y="3" rx="1"/>
                                <rect width="7" height="5" x="14" y="3" rx="1"/>
                                <rect width="7" height="9" x="14" y="12" rx="1"/>
                                <rect width="7" height="5" x="3" y="16" rx="1"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Dashboard</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Management</div>
                    <a href="users.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Users</span>
                    </a>
                    <a href="courses.php" class="nav-item active">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Courses</span>
                    </a>
                    <a href="subjects.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                                <polyline points="14 2 14 8 20 8"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Subjects</span>
                    </a>
                    <a href="departments.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="16" height="20" x="4" y="2" rx="2" ry="2"/>
                                <path d="M9 22v-4h6v4"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Departments</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <img src="../assets/images/default-avatar.png" alt="Admin" class="sidebar-user-avatar">
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name"><?php echo htmlspecialchars($currentUser['first_name']); ?></div>
                        <div class="sidebar-user-role">Administrator</div>
                    </div>
                </div>
            </div>
        </aside>

        <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

        <main class="main-content">
            <?php include __DIR__ . '/../includes/components/header.php'; ?>

            <div class="page-content">
                <div class="page-header">
                    <div class="page-header-left">
                        <h1>Course Management</h1>
                        <p>Manage academic courses</p>
                    </div>
                    <div class="page-header-actions">
                        <button class="btn btn-primary" onclick="openModal('createModal')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" x2="12" y1="5" y2="19"/>
                                <line x1="5" x2="19" y1="12" y2="12"/>
                            </svg>
                            Add Course
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="card">
                    <div class="card-body">
                        <form class="flex flex-wrap gap-4 items-end" method="GET">
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-control" placeholder="Course name or code..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Department</label>
                                <select name="department" class="form-select">
                                    <option value="">All Departments</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>" <?php echo $deptFilter == $dept['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['dept_name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="courses.php" class="btn btn-secondary">Reset</a>
                        </form>
                    </div>
                </div>

                <!-- Courses Grid -->
                <div class="widgets-grid mt-6">
                    <?php foreach ($courses as $course): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h4 class="font-semibold"><?php echo htmlspecialchars($course['course_name']); ?></h4>
                                    <code class="text-sm"><?php echo htmlspecialchars($course['course_code']); ?></code>
                                </div>
                                <span class="badge badge-<?php echo $course['status'] === 'active' ? 'success' : 'gray'; ?>">
                                    <?php echo ucfirst($course['status']); ?>
                                </span>
                            </div>
                            
                            <div class="text-sm text-muted mb-3">
                                <?php echo htmlspecialchars($course['dept_name'] ?? 'No Department'); ?>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-3 text-sm mb-4">
                                <div class="p-3 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-muted">Duration</div>
                                    <div class="font-semibold"><?php echo $course['duration_years']; ?> Years</div>
                                </div>
                                <div class="p-3 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-muted">Semesters</div>
                                    <div class="font-semibold"><?php echo $course['total_semesters']; ?></div>
                                </div>
                                <div class="p-3 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-muted">Students</div>
                                    <div class="font-semibold"><?php echo $course['student_count']; ?></div>
                                </div>
                                <div class="p-3 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-muted">Subjects</div>
                                    <div class="font-semibold"><?php echo $course['subject_count']; ?></div>
                                </div>
                            </div>
                            
                            <div class="flex gap-2">
                                <button class="btn btn-secondary btn-sm flex-1" onclick="editCourse(<?php echo htmlspecialchars(json_encode($course)); ?>)">Edit</button>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $course['id']; ?>">
                                    <button type="submit" class="btn btn-ghost btn-sm text-danger">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($courses)): ?>
                    <div class="card col-span-full">
                        <div class="card-body text-center py-12">
                            <p class="text-muted">No courses found. Click "Add Course" to create one.</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Create Modal -->
    <div class="modal" id="createModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Course</h3>
                <button class="btn btn-ghost btn-sm" onclick="closeModal('createModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Course Code *</label>
                            <input type="text" name="course_code" class="form-control" required placeholder="e.g., BSCS">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Department *</label>
                            <select name="department_id" class="form-select" required>
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['dept_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Course Name *</label>
                        <input type="text" name="course_name" class="form-control" required placeholder="e.g., Bachelor of Science in Computer Science">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Duration (Years)</label>
                            <input type="number" name="duration_years" class="form-control" value="4" min="1" max="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Total Semesters</label>
                            <input type="number" name="total_semesters" class="form-control" value="8" min="1" max="12">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Course</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Course</h3>
                <button class="btn btn-ghost btn-sm" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Department *</label>
                        <select name="department_id" id="edit_department_id" class="form-select" required>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['dept_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Course Name *</label>
                        <input type="text" name="course_name" id="edit_course_name" class="form-control" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Duration (Years)</label>
                            <input type="number" name="duration_years" id="edit_duration" class="form-control" min="1" max="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Total Semesters</label>
                            <input type="number" name="total_semesters" id="edit_semesters" class="form-control" min="1" max="12">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Course</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
    }

    function openModal(id) {
        document.getElementById(id).classList.add('active');
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
    }

    function editCourse(course) {
        document.getElementById('edit_id').value = course.id;
        document.getElementById('edit_course_name').value = course.course_name;
        document.getElementById('edit_department_id').value = course.department_id;
        document.getElementById('edit_duration').value = course.duration_years;
        document.getElementById('edit_semesters').value = course.total_semesters;
        document.getElementById('edit_description').value = course.description || '';
        document.getElementById('edit_status').value = course.status;
        openModal('editModal');
    }

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('active');
        });
    });
    </script>
</body>
</html>
