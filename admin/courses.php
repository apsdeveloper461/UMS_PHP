<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

$pageTitle = 'Course Management';
$currentPage = 'courses';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create':
                $course_code = trim($_POST['course_code'] ?? '');
                $course_name = trim($_POST['course_name'] ?? '');
                $department_id = (int)($_POST['department_id'] ?? 0);
                $duration_years = (int)($_POST['duration_years'] ?? 4);
                $total_semesters = (int)($_POST['total_semesters'] ?? 8);
                $description = trim($_POST['description'] ?? '');
                
                if (empty($course_code) || empty($course_name)) {
                    throw new Exception('Course code and name are required');
                }
                
                // Check if course code exists
                $stmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = ?");
                $stmt->execute([$course_code]);
                if ($stmt->fetch()) {
                    throw new Exception('Course code already exists');
                }
                
                $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, department_id, duration_years, total_semesters, description, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$course_code, $course_name, $department_id ?: null, $duration_years, $total_semesters, $description]);
                
                echo json_encode(['success' => true, 'message' => 'Course created successfully']);
                break;
                
            case 'update':
                $id = (int)($_POST['id'] ?? 0);
                $course_code = trim($_POST['course_code'] ?? '');
                $course_name = trim($_POST['course_name'] ?? '');
                $department_id = (int)($_POST['department_id'] ?? 0);
                $duration_years = (int)($_POST['duration_years'] ?? 4);
                $total_semesters = (int)($_POST['total_semesters'] ?? 8);
                $description = trim($_POST['description'] ?? '');
                
                if ($id <= 0) throw new Exception('Invalid course ID');
                
                // Check if course code exists for other courses
                $stmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? AND id != ?");
                $stmt->execute([$course_code, $id]);
                if ($stmt->fetch()) {
                    throw new Exception('Course code already exists');
                }
                
                $stmt = $pdo->prepare("UPDATE courses SET course_code = ?, course_name = ?, department_id = ?, duration_years = ?, total_semesters = ?, description = ? WHERE id = ?");
                $stmt->execute([$course_code, $course_name, $department_id ?: null, $duration_years, $total_semesters, $description, $id]);
                
                echo json_encode(['success' => true, 'message' => 'Course updated successfully']);
                break;
                
            case 'delete':
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) throw new Exception('Invalid course ID');
                
                $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Course deleted successfully']);
                break;
                
            case 'get':
                $id = (int)($_POST['id'] ?? 0);
                $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
                $stmt->execute([$id]);
                $course = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$course) throw new Exception('Course not found');
                
                echo json_encode(['success' => true, 'course' => $course]);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Fetch departments for dropdown
$stmt = $pdo->query("SELECT id, dept_name FROM departments ORDER BY dept_name");
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch courses with pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';

$where = "1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (c.course_code LIKE ? OR c.course_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM courses c WHERE $where");
$stmt->execute($params);
$totalCourses = $stmt->fetchColumn();
$totalPages = ceil($totalCourses / $limit);

$stmt = $pdo->prepare("
    SELECT c.*, d.dept_name as department_name 
    FROM courses c 
    LEFT JOIN departments d ON c.department_id = d.id 
    WHERE $where 
    ORDER BY c.created_at DESC 
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Admin</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/base.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/utilities.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            padding: 1rem;
        }
        
        .modal-overlay.active { display: flex; }
        
        .modal {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideIn 0.3s ease;
        }
        
        @keyframes modalSlideIn {
            from { opacity: 0; transform: translateY(-20px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .modal-header h3 { margin: 0; font-size: 1.25rem; font-weight: 600; }
        
        .modal-close {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 6px;
            color: var(--text-secondary);
            transition: all 0.2s;
        }
        
        .modal-close:hover { background: var(--bg-secondary); color: var(--text-primary); }
        
        .modal-body { padding: 1.5rem; }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border-color);
            background: var(--bg-secondary);
            border-radius: 0 0 12px 12px;
        }
        
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.95rem;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.1);
        }
        
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .table-header h2 { margin: 0; font-size: 1.25rem; }
        
        .table-actions { display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; }
        
        .search-box {
            display: flex;
            align-items: center;
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.5rem 1rem;
        }
        
        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            padding: 0.25rem;
            min-width: 150px;
        }
        
        .search-box i { color: var(--text-secondary); width: 18px; height: 18px; }
        
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 1rem 1.5rem; text-align: left; }
        .data-table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.85rem;
            text-transform: uppercase;
        }
        .data-table tr:not(:last-child) td { border-bottom: 1px solid var(--border-color); }
        .data-table tr:hover td { background: var(--bg-secondary); }
        
        .action-buttons { display: flex; gap: 0.5rem; }
        
        .btn-icon {
            padding: 0.5rem;
            border: none;
            background: transparent;
            border-radius: 6px;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-icon svg {
            width: 18px;
            height: 18px;
        }
        
        .btn-icon:hover { background: var(--bg-secondary); color: var(--primary-color); }
        .btn-icon.delete:hover { background: #fee2e2; color: #dc2626; }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        .pagination a, .pagination span {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            text-decoration: none;
            color: var(--text-primary);
        }
        
        .pagination a:hover, .pagination .active {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .pagination .disabled { opacity: 0.5; pointer-events: none; }
        
        .empty-state { text-align: center; padding: 3rem; color: var(--text-secondary); }
        .empty-state i { width: 64px; height: 64px; margin-bottom: 1rem; opacity: 0.5; }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            border: none;
        }
        
        .btn svg {
            width: 18px;
            height: 18px;
        }
        
        .btn-primary { background: var(--primary-color); color: white; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-secondary { background: var(--bg-secondary); color: var(--text-primary); border: 1px solid var(--border-color); }
        .btn-danger { background: #dc2626; color: white; }
        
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
        
        .badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            background: var(--bg-secondary);
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Course Management</h1>
                    <p>Manage all academic courses in the system</p>
                </div>
                
                <div class="table-container">
                    <div class="table-header">
                        <h2>All Courses (<?php echo $totalCourses; ?>)</h2>
                        <div class="table-actions">
                            <form action="" method="GET" class="search-box">
                                <i data-lucide="search"></i>
                                <input type="text" name="search" placeholder="Search courses..." value="<?php echo htmlspecialchars($search); ?>">
                            </form>
                            <button class="btn btn-primary" onclick="openModal('add')">
                                <i data-lucide="plus"></i> Add Course
                            </button>
                        </div>
                    </div>
                    
                    <?php if (empty($courses)): ?>
                        <div class="empty-state">
                            <i data-lucide="book-open"></i>
                            <h3>No courses found</h3>
                            <p>Add a new course to get started</p>
                        </div>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Department</th>
                                    <th>Duration</th>
                                    <th>Semesters</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $course): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                        <td><?php echo htmlspecialchars($course['department_name'] ?? 'N/A'); ?></td>
                                        <td><span class="badge"><?php echo $course['duration_years']; ?> Years</span></td>
                                        <td><span class="badge"><?php echo $course['total_semesters']; ?> Semesters</span></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-icon" onclick="editCourse(<?php echo $course['id']; ?>)" title="Edit">
                                                    <i data-lucide="edit-2"></i>
                                                </button>
                                                <button class="btn-icon delete" onclick="deleteCourse(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['course_name']); ?>')" title="Delete">
                                                    <i data-lucide="trash-2"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if ($totalPages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>"><i data-lucide="chevron-left"></i></a>
                                <?php endif; ?>
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="active"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>"><i data-lucide="chevron-right"></i></a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add/Edit Modal -->
    <div class="modal-overlay" id="courseModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Course</h3>
                <button class="modal-close" onclick="closeModal()"><i data-lucide="x"></i></button>
            </div>
            <form id="courseForm" onsubmit="submitForm(event)">
                <div class="modal-body">
                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="courseId" value="">
                    
                    <div class="form-group">
                        <label for="course_code">Course Code *</label>
                        <input type="text" id="course_code" name="course_code" required placeholder="e.g., Bachelor">
                    </div>
                    
                    <div class="form-group">
                        <label for="course_name">Course Name *</label>
                        <input type="text" id="course_name" name="course_name" required placeholder="e.g., Computer Science">
                    </div>
                    
                    <div class="form-group">
                        <label for="department_id">Department</label>
                        <select id="department_id" name="department_id">
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['dept_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="duration_years">Duration (Years) *</label>
                        <input type="number" id="duration_years" name="duration_years" min="1" max="10" value="4" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="total_semesters">Total Semesters *</label>
                        <input type="number" id="total_semesters" name="total_semesters" min="1" max="20" value="8" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" placeholder="Course description..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">Create Course</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close" onclick="closeDeleteModal()"><i data-lucide="x"></i></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="deleteName"></strong>?</p>
                <p style="color: var(--text-secondary);">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="confirmDelete()">Delete</button>
            </div>
        </div>
    </div>
    
    <div class="toast" id="toast"></div>
    
    <script>
        lucide.createIcons();
        let deleteId = null;
        
        function openModal(mode) {
            if (mode === 'add') {
                document.getElementById('courseForm').reset();
                document.getElementById('courseId').value = '';
            }
            document.getElementById('modalTitle').textContent = mode === 'add' ? 'Add New Course' : 'Edit Course';
            document.getElementById('formAction').value = mode === 'add' ? 'create' : 'update';
            document.getElementById('submitBtn').textContent = mode === 'add' ? 'Create Course' : 'Update Course';
            document.getElementById('courseModal').classList.add('active');
            lucide.createIcons();
        }
        
        function closeModal() { document.getElementById('courseModal').classList.remove('active'); }
        function closeDeleteModal() { document.getElementById('deleteModal').classList.remove('active'); deleteId = null; }
        
        async function editCourse(id) {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'get');
            formData.append('id', id);
            
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            
            if (data.success) {
                const c = data.course;
                document.getElementById('courseId').value = c.id;
                document.getElementById('course_code').value = c.course_code;
                document.getElementById('course_name').value = c.course_name;
                document.getElementById('department_id').value = c.department_id || '';
                document.getElementById('duration_years').value = c.duration_years || 4;
                document.getElementById('total_semesters').value = c.total_semesters || 8;
                document.getElementById('description').value = c.description || '';
                openModal('edit');
            } else {
                showToast(data.message, 'error');
            }
        }
        
        function deleteCourse(id, name) {
            deleteId = id;
            document.getElementById('deleteName').textContent = name;
            document.getElementById('deleteModal').classList.add('active');
            lucide.createIcons();
        }
        
        async function confirmDelete() {
            if (!deleteId) return;
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'delete');
            formData.append('id', deleteId);
            
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            
            if (data.success) {
                showToast(data.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message, 'error');
            }
            closeDeleteModal();
        }
        
        async function submitForm(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            
            if (data.success) {
                showToast(data.message, 'success');
                closeModal();
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message, 'error');
            }
        }
        
        function showToast(message, type) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast ' + type + ' show';
            setTimeout(() => toast.classList.remove('show'), 3000);
        }
        
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) this.classList.remove('active');
            });
        });
        
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.active').forEach(m => m.classList.remove('active'));
            }
        });
    </script>
</body>
</html>
