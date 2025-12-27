<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('admin');

// Get all departments with stats
$stmt = $pdo->query("
    SELECT 
        d.*,
        (SELECT COUNT(*) FROM courses WHERE department_id = d.department_id) as course_count,
        (SELECT COUNT(*) FROM faculty_details WHERE department_id = d.department_id) as faculty_count,
        (SELECT u.first_name FROM users u JOIN faculty_details fd ON u.user_id = fd.user_id WHERE fd.department_id = d.department_id AND fd.designation = 'Professor' LIMIT 1) as hod_name
    FROM departments d
    ORDER BY d.department_name
");
$departments = $stmt->fetchAll();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_department'])) {
        $dept_code = trim($_POST['department_code']);
        $dept_name = trim($_POST['department_name']);
        $description = trim($_POST['description'] ?? '');
        
        try {
            $stmt = $pdo->prepare("INSERT INTO departments (department_code, department_name, description) VALUES (?, ?, ?)");
            $stmt->execute([$dept_code, $dept_name, $description]);
            $success = "Department added successfully!";
            header("Location: departments.php?success=1");
            exit;
        } catch (Exception $e) {
            $error = "Error adding department: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_department'])) {
        $dept_id = $_POST['department_id'];
        $dept_code = trim($_POST['department_code']);
        $dept_name = trim($_POST['department_name']);
        $description = trim($_POST['description'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE departments SET department_code = ?, department_name = ?, description = ? WHERE department_id = ?");
            $stmt->execute([$dept_code, $dept_name, $description, $dept_id]);
            $success = "Department updated successfully!";
            header("Location: departments.php?success=1");
            exit;
        } catch (Exception $e) {
            $error = "Error updating department: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['delete_department'])) {
        $dept_id = $_POST['department_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM departments WHERE department_id = ?");
            $stmt->execute([$dept_id]);
            $success = "Department deleted successfully!";
            header("Location: departments.php?success=1");
            exit;
        } catch (Exception $e) {
            $error = "Cannot delete department. It may have associated courses or faculty.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments - UMS Admin</title>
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
                    <li>
                        <a href="subjects.php">
                            <i data-lucide="file-text"></i>
                            <span>Subjects</span>
                        </a>
                    </li>
                    <li class="active">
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
                        <h1>Departments</h1>
                        <p class="text-muted">Manage university departments</p>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('addModal')">
                        <i data-lucide="plus"></i>
                        Add Department
                    </button>
                </div>
                
                <?php if (isset($success) || isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i data-lucide="check-circle"></i>
                    <?= $success ?? 'Operation completed successfully!' ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i data-lucide="alert-circle"></i>
                    <?= $error ?>
                </div>
                <?php endif; ?>
                
                <!-- Departments Grid -->
                <?php if (empty($departments)): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="building" style="width: 48px; height: 48px;"></i>
                            <h3>No Departments Found</h3>
                            <p class="text-muted">Add your first department to get started.</p>
                            <button class="btn btn-primary" onclick="openModal('addModal')">
                                <i data-lucide="plus"></i>
                                Add Department
                            </button>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-3 gap-4">
                    <?php foreach ($departments as $dept): ?>
                    <div class="card dept-card">
                        <div class="card-body">
                            <div class="dept-header">
                                <div class="dept-icon">
                                    <i data-lucide="building-2"></i>
                                </div>
                                <span class="badge badge-secondary"><?= htmlspecialchars($dept['department_code']) ?></span>
                            </div>
                            <h3 class="dept-name"><?= htmlspecialchars($dept['department_name']) ?></h3>
                            <?php if ($dept['description']): ?>
                            <p class="dept-description text-muted"><?= htmlspecialchars($dept['description']) ?></p>
                            <?php endif; ?>
                            
                            <div class="dept-stats">
                                <div class="dept-stat">
                                    <i data-lucide="book-open"></i>
                                    <span><?= $dept['course_count'] ?> Courses</span>
                                </div>
                                <div class="dept-stat">
                                    <i data-lucide="users"></i>
                                    <span><?= $dept['faculty_count'] ?> Faculty</span>
                                </div>
                            </div>
                            
                            <div class="dept-actions">
                                <button class="btn btn-sm btn-secondary" 
                                        onclick="editDepartment(<?= htmlspecialchars(json_encode($dept)) ?>)">
                                    <i data-lucide="edit-2"></i>
                                    Edit
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure? This cannot be undone.')">
                                    <input type="hidden" name="department_id" value="<?= $dept['department_id'] ?>">
                                    <button type="submit" name="delete_department" class="btn btn-sm btn-danger">
                                        <i data-lucide="trash-2"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Add Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Add Department</h3>
                <button class="modal-close" onclick="closeModal('addModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Department Code</label>
                        <input type="text" name="department_code" class="form-input" placeholder="e.g., CS, EE, ME" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Department Name</label>
                        <input type="text" name="department_name" class="form-input" placeholder="e.g., Computer Science" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-textarea" rows="3" placeholder="Brief description of the department"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" name="add_department" class="btn btn-primary">Add Department</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Edit Department</h3>
                <button class="modal-close" onclick="closeModal('editModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="department_id" id="edit_department_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Department Code</label>
                        <input type="text" name="department_code" id="edit_department_code" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Department Name</label>
                        <input type="text" name="department_name" id="edit_department_name" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-textarea" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" name="update_department" class="btn btn-primary">Update Department</button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
        .dept-card {
            transition: transform var(--transition-fast), box-shadow var(--transition-fast);
        }
        
        .dept-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .dept-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: var(--spacing-3);
        }
        
        .dept-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-lg);
            background: linear-gradient(135deg, var(--primary-50), var(--primary-100));
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .dept-icon i {
            width: 24px;
            height: 24px;
            color: var(--primary);
        }
        
        .dept-name {
            font-size: var(--text-lg);
            font-weight: var(--font-semibold);
            margin-bottom: var(--spacing-2);
        }
        
        .dept-description {
            font-size: var(--text-sm);
            margin-bottom: var(--spacing-4);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .dept-stats {
            display: flex;
            gap: var(--spacing-4);
            padding: var(--spacing-3) 0;
            border-top: 1px solid var(--border-light);
            border-bottom: 1px solid var(--border-light);
            margin-bottom: var(--spacing-4);
        }
        
        .dept-stat {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
            font-size: var(--text-sm);
            color: var(--text-muted);
        }
        
        .dept-stat i {
            width: 16px;
            height: 16px;
        }
        
        .dept-actions {
            display: flex;
            gap: var(--spacing-2);
        }
        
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
        
        // Edit department
        function editDepartment(dept) {
            document.getElementById('edit_department_id').value = dept.department_id;
            document.getElementById('edit_department_code').value = dept.department_code;
            document.getElementById('edit_department_name').value = dept.department_name;
            document.getElementById('edit_description').value = dept.description || '';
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
