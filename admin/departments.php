<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

$pageTitle = 'Department Management';
$currentPage = 'departments';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create':
                $dept_code = trim($_POST['dept_code'] ?? '');
                $dept_name = trim($_POST['dept_name'] ?? '');
                $hod_id = (int)($_POST['hod_id'] ?? 0);
                $description = trim($_POST['description'] ?? '');
                
                if (empty($dept_code) || empty($dept_name)) {
                    throw new Exception('Department code and name are required');
                }
                
                $stmt = $pdo->prepare("SELECT id FROM departments WHERE dept_code = ?");
                $stmt->execute([$dept_code]);
                if ($stmt->fetch()) {
                    throw new Exception('Department code already exists');
                }
                
                $stmt = $pdo->prepare("INSERT INTO departments (dept_code, dept_name, hod_id, description, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute([$dept_code, $dept_name, $hod_id ?: null, $description]);
                
                echo json_encode(['success' => true, 'message' => 'Department created successfully']);
                break;
                
            case 'update':
                $id = (int)($_POST['id'] ?? 0);
                $dept_code = trim($_POST['dept_code'] ?? '');
                $dept_name = trim($_POST['dept_name'] ?? '');
                $hod_id = (int)($_POST['hod_id'] ?? 0);
                $description = trim($_POST['description'] ?? '');
                
                if ($id <= 0) throw new Exception('Invalid department ID');
                
                $stmt = $pdo->prepare("SELECT id FROM departments WHERE dept_code = ? AND id != ?");
                $stmt->execute([$dept_code, $id]);
                if ($stmt->fetch()) {
                    throw new Exception('Department code already exists');
                }
                
                $stmt = $pdo->prepare("UPDATE departments SET dept_code = ?, dept_name = ?, hod_id = ?, description = ? WHERE id = ?");
                $stmt->execute([$dept_code, $dept_name, $hod_id ?: null, $description, $id]);
                
                echo json_encode(['success' => true, 'message' => 'Department updated successfully']);
                break;
                
            case 'delete':
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) throw new Exception('Invalid department ID');
                
                $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Department deleted successfully']);
                break;
                
            case 'get':
                $id = (int)($_POST['id'] ?? 0);
                $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
                $stmt->execute([$id]);
                $department = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$department) throw new Exception('Department not found');
                
                echo json_encode(['success' => true, 'department' => $department]);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Fetch faculty for dropdown
$stmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) as full_name FROM users WHERE role = 'faculty' ORDER BY first_name, last_name");
$faculty = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch departments
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';

$where = "1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (d.dept_code LIKE ? OR d.dept_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM departments d WHERE $where");
$stmt->execute($params);
$totalDepartments = $stmt->fetchColumn();
$totalPages = ceil($totalDepartments / $limit);

$stmt = $pdo->prepare("
    SELECT d.*, CONCAT(u.first_name, ' ', u.last_name) as head_name 
    FROM departments d 
    LEFT JOIN users u ON d.hod_id = u.id 
    WHERE $where 
    ORDER BY d.created_at DESC 
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        }
        
        .modal-close:hover { background: var(--bg-secondary); }
        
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
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Department Management</h1>
                    <p>Manage all academic departments</p>
                </div>
                
                <div class="table-container">
                    <div class="table-header">
                        <h2>All Departments (<?php echo $totalDepartments; ?>)</h2>
                        <div class="table-actions">
                            <form action="" method="GET" class="search-box">
                                <i data-lucide="search"></i>
                                <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                            </form>
                            <button class="btn btn-primary" onclick="openModal('add')">
                                <i data-lucide="plus"></i> Add Department
                            </button>
                        </div>
                    </div>
                    
                    <?php if (empty($departments)): ?>
                        <div class="empty-state">
                            <i data-lucide="building-2"></i>
                            <h3>No departments found</h3>
                            <p>Add a new department to get started</p>
                        </div>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Department Name</th>
                                    <th>Head</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($departments as $dept): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($dept['dept_code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($dept['dept_name']); ?></td>
                                        <td><?php echo htmlspecialchars($dept['head_name'] ?? 'Not Assigned'); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-icon" onclick="editDepartment(<?php echo $dept['id']; ?>)" title="Edit">
                                                    <i data-lucide="edit-2"></i>
                                                </button>
                                                <button class="btn-icon delete" onclick="deleteDepartment(<?php echo $dept['id']; ?>, '<?php echo htmlspecialchars($dept['dept_name']); ?>')" title="Delete">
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
    
    <!-- Modal -->
    <div class="modal-overlay" id="deptModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Department</h3>
                <button class="modal-close" onclick="closeModal()"><i data-lucide="x"></i></button>
            </div>
            <form id="deptForm" onsubmit="submitForm(event)">
                <div class="modal-body">
                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="deptId" value="">
                    
                    <div class="form-group">
                        <label for="dept_code">Department Code *</label>
                        <input type="text" id="dept_code" name="dept_code" required placeholder="e.g., CS">
                    </div>
                    
                    <div class="form-group">
                        <label for="dept_name">Department Name *</label>
                        <input type="text" id="dept_name" name="dept_name" required placeholder="e.g., Computer Science">
                    </div>
                    
                    <div class="form-group">
                        <label for="hod_id">Department Head</label>
                        <select id="hod_id" name="hod_id">
                            <option value="">Select Faculty</option>
                            <?php foreach ($faculty as $f): ?>
                                <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" placeholder="Department description..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">Create</button>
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
                document.getElementById('deptForm').reset();
                document.getElementById('deptId').value = '';
            }
            document.getElementById('modalTitle').textContent = mode === 'add' ? 'Add New Department' : 'Edit Department';
            document.getElementById('formAction').value = mode === 'add' ? 'create' : 'update';
            document.getElementById('submitBtn').textContent = mode === 'add' ? 'Create' : 'Update';
            document.getElementById('deptModal').classList.add('active');
            lucide.createIcons();
        }
        
        function closeModal() { document.getElementById('deptModal').classList.remove('active'); }
        function closeDeleteModal() { document.getElementById('deleteModal').classList.remove('active'); deleteId = null; }
        
        async function editDepartment(id) {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'get');
            formData.append('id', id);
            
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            
            if (data.success) {
                const d = data.department;
                document.getElementById('deptId').value = d.id;
                document.getElementById('dept_code').value = d.dept_code;
                document.getElementById('dept_name').value = d.dept_name;
                document.getElementById('hod_id').value = d.hod_id || '';
                document.getElementById('description').value = d.description || '';
                openModal('edit');
            } else {
                showToast(data.message, 'error');
            }
        }
        
        function deleteDepartment(id, name) {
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
        
        document.querySelectorAll('.modal-overlay').forEach(o => {
            o.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('active'); });
        });
        
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.active').forEach(m => m.classList.remove('active'));
        });
    </script>
</body>
</html>
