<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

$pageTitle = 'Subject Management';
$currentPage = 'subjects';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create':
                $subject_code = trim($_POST['subject_code'] ?? '');
                $subject_name = trim($_POST['subject_name'] ?? '');
                $course_id = (int)($_POST['course_id'] ?? 0);
                $semester = (int)($_POST['semester'] ?? 1);
                $credits = (int)($_POST['credits'] ?? 3);
                $subject_type = trim($_POST['subject_type'] ?? 'theory');
                
                if (empty($subject_code) || empty($subject_name)) {
                    throw new Exception('Subject code and name are required');
                }
                
                $stmt = $pdo->prepare("SELECT id FROM subjects WHERE subject_code = ?");
                $stmt->execute([$subject_code]);
                if ($stmt->fetch()) {
                    throw new Exception('Subject code already exists');
                }
                
                $stmt = $pdo->prepare("INSERT INTO subjects (subject_code, subject_name, course_id, semester, credits, subject_type, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$subject_code, $subject_name, $course_id ?: null, $semester, $credits, $subject_type]);
                
                echo json_encode(['success' => true, 'message' => 'Subject created successfully']);
                break;
                
            case 'update':
                $id = (int)($_POST['id'] ?? 0);
                $subject_code = trim($_POST['subject_code'] ?? '');
                $subject_name = trim($_POST['subject_name'] ?? '');
                $course_id = (int)($_POST['course_id'] ?? 0);
                $semester = (int)($_POST['semester'] ?? 1);
                $credits = (int)($_POST['credits'] ?? 3);
                $subject_type = trim($_POST['subject_type'] ?? 'theory');
                
                if ($id <= 0) throw new Exception('Invalid subject ID');
                
                $stmt = $pdo->prepare("SELECT id FROM subjects WHERE subject_code = ? AND id != ?");
                $stmt->execute([$subject_code, $id]);
                if ($stmt->fetch()) {
                    throw new Exception('Subject code already exists');
                }
                
                $stmt = $pdo->prepare("UPDATE subjects SET subject_code = ?, subject_name = ?, course_id = ?, semester = ?, credits = ?, subject_type = ? WHERE id = ?");
                $stmt->execute([$subject_code, $subject_name, $course_id ?: null, $semester, $credits, $subject_type, $id]);
                
                echo json_encode(['success' => true, 'message' => 'Subject updated successfully']);
                break;
                
            case 'delete':
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) throw new Exception('Invalid subject ID');
                
                $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Subject deleted successfully']);
                break;
                
            case 'get':
                $id = (int)($_POST['id'] ?? 0);
                $stmt = $pdo->prepare("SELECT * FROM subjects WHERE id = ?");
                $stmt->execute([$id]);
                $subject = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$subject) throw new Exception('Subject not found');
                
                echo json_encode(['success' => true, 'subject' => $subject]);
                break;
            
            case 'get_assigned_faculty':
                $subject_id = (int)($_POST['subject_id'] ?? 0);
                $stmt = $pdo->prepare("
                    SELECT fs.id as assignment_id, fs.faculty_id, fs.academic_year, 
                           u.first_name, u.last_name, u.email
                    FROM faculty_subjects fs
                    JOIN users u ON fs.faculty_id = u.id
                    WHERE fs.subject_id = ?
                    ORDER BY fs.academic_year DESC
                ");
                $stmt->execute([$subject_id]);
                $faculty = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'faculty' => $faculty]);
                break;
            
            case 'assign_faculty':
                $subject_id = (int)($_POST['subject_id'] ?? 0);
                $faculty_id = (int)($_POST['faculty_id'] ?? 0);
                $academic_year = trim($_POST['academic_year'] ?? date('Y'));
                
                if ($subject_id <= 0 || $faculty_id <= 0) {
                    throw new Exception('Invalid subject or faculty selection');
                }
                
                // Check if already assigned
                $stmt = $pdo->prepare("SELECT id FROM faculty_subjects WHERE faculty_id = ? AND subject_id = ? AND academic_year = ?");
                $stmt->execute([$faculty_id, $subject_id, $academic_year]);
                if ($stmt->fetch()) {
                    throw new Exception('Faculty is already assigned to this subject for this year');
                }
                
                $stmt = $pdo->prepare("INSERT INTO faculty_subjects (faculty_id, subject_id, academic_year, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$faculty_id, $subject_id, $academic_year]);
                
                echo json_encode(['success' => true, 'message' => 'Faculty assigned successfully']);
                break;
            
            case 'unassign_faculty':
                $assignment_id = (int)($_POST['assignment_id'] ?? 0);
                if ($assignment_id <= 0) throw new Exception('Invalid assignment ID');
                
                $stmt = $pdo->prepare("DELETE FROM faculty_subjects WHERE id = ?");
                $stmt->execute([$assignment_id]);
                
                echo json_encode(['success' => true, 'message' => 'Faculty unassigned successfully']);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Fetch courses for dropdown
$stmt = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_name");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch faculty for assignment dropdown
$stmt = $pdo->query("SELECT id, first_name, last_name, email FROM users WHERE role = 'faculty' AND status = 'active' ORDER BY first_name, last_name");
$facultyList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch subjects
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';

$where = "1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (s.subject_code LIKE ? OR s.subject_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM subjects s WHERE $where");
$stmt->execute($params);
$totalSubjects = $stmt->fetchColumn();
$totalPages = ceil($totalSubjects / $limit);

$stmt = $pdo->prepare("
    SELECT s.*, c.course_name, 
           (SELECT COUNT(*) FROM faculty_subjects fs WHERE fs.subject_id = s.id) as faculty_count
    FROM subjects s 
    LEFT JOIN courses c ON s.course_id = c.id 
    WHERE $where 
    ORDER BY s.created_at DESC 
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            border-color: var(--role-admin);
        }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        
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
        
        .btn-icon:hover { background: var(--bg-secondary); color: var(--role-admin); }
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
            background: var(--role-admin);
            border-color: var(--role-admin);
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
        
        .btn-primary { background: var(--role-admin); color: white; }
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
        
        .faculty-badge.assigned {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .faculty-badge.unassigned {
            background: #fef3c7;
            color: #d97706;
        }
        
        .btn-icon.assign:hover {
            background: var(--role-admin-light);
            color: var(--role-admin);
        }
        
        .assigned-faculty-list {
            max-height: 200px;
            overflow-y: auto;
            margin-bottom: 1rem;
        }
        
        .assigned-faculty-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            background: var(--bg-secondary);
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }
        
        .assigned-faculty-item:last-child {
            margin-bottom: 0;
        }
        
        .faculty-info {
            display: flex;
            flex-direction: column;
        }
        
        .faculty-name {
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .faculty-email {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .faculty-year {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }
        
        .btn-remove {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
        }
        
        .btn-remove:hover {
            background: #fecaca;
        }
        
        .no-faculty {
            text-align: center;
            color: var(--text-secondary);
            padding: 1rem;
            background: var(--bg-secondary);
            border-radius: 8px;
        }
        
        .assign-form {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 0.75rem;
            align-items: end;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        @media (max-width: 600px) {
            .assign-form {
                grid-template-columns: 1fr;
            }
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
                    <h1>Subject Management</h1>
                    <p>Manage all academic subjects</p>
                </div>
                
                <div class="table-container">
                    <div class="table-header">
                        <h2>All Subjects (<?php echo $totalSubjects; ?>)</h2>
                        <div class="table-actions">
                            <form action="" method="GET" class="search-box">
                                <i data-lucide="search"></i>
                                <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                            </form>
                            <button class="btn btn-primary" onclick="openModal('add')">
                                <i data-lucide="plus"></i> Add Subject
                            </button>
                        </div>
                    </div>
                    
                    <?php if (empty($subjects)): ?>
                        <div class="empty-state">
                            <i data-lucide="file-text"></i>
                            <h3>No subjects found</h3>
                            <p>Add a new subject to get started</p>
                        </div>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Subject Name</th>
                                    <th>Course</th>
                                    <th>Semester</th>
                                    <th>Credits</th>
                                    <th>Faculty</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subjects as $subject): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($subject['subject_code']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                        <td><?php echo htmlspecialchars($subject['course_name'] ?? 'N/A'); ?></td>
                                        <td><span class="badge">Sem <?php echo $subject['semester'] ?: 'N/A'; ?></span></td>
                                        <td><?php echo $subject['credits']; ?></td>
                                        <td>
                                            <span class="badge faculty-badge <?php echo $subject['faculty_count'] > 0 ? 'assigned' : 'unassigned'; ?>">
                                                <?php echo $subject['faculty_count']; ?> assigned
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-icon assign" onclick="openAssignModal(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['subject_name']); ?>')" title="Assign Faculty">
                                                    <i data-lucide="user-plus"></i>
                                                </button>
                                                <button class="btn-icon" onclick="editSubject(<?php echo $subject['id']; ?>)" title="Edit">
                                                    <i data-lucide="edit-2"></i>
                                                </button>
                                                <button class="btn-icon delete" onclick="deleteSubject(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['subject_name']); ?>')" title="Delete">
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
    <div class="modal-overlay" id="subjectModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Subject</h3>
                <button class="modal-close" onclick="closeModal()"><i data-lucide="x"></i></button>
            </div>
            <form id="subjectForm" onsubmit="submitForm(event)">
                <div class="modal-body">
                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="subjectId" value="">
                    
                    <div class="form-group">
                        <label for="subject_code">Subject Code *</label>
                        <input type="text" id="subject_code" name="subject_code" required placeholder="e.g., CS101">
                    </div>
                    
                    <div class="form-group">
                        <label for="subject_name">Subject Name *</label>
                        <input type="text" id="subject_name" name="subject_name" required placeholder="e.g., Data Structures">
                    </div>
                    
                    <div class="form-group">
                        <label for="course_id">Course</label>
                        <select id="course_id" name="course_id">
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['course_code'] . ' - ' . $c['course_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="semester">Semester *</label>
                            <select id="semester" name="semester" required>
                                <option value="">Select</option>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="credits">Credits *</label>
                            <input type="number" id="credits" name="credits" min="1" max="10" value="3" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject_type">Subject Type *</label>
                        <select id="subject_type" name="subject_type" required>
                            <option value="theory">Theory</option>
                            <option value="practical">Practical</option>
                            <option value="both">Both</option>
                        </select>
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
    
    <!-- Faculty Assignment Modal -->
    <div class="modal-overlay" id="assignModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Assign Faculty</h3>
                <button class="modal-close" onclick="closeAssignModal()"><i data-lucide="x"></i></button>
            </div>
            <div class="modal-body">
                <p style="margin-bottom: 1rem;">Subject: <strong id="assignSubjectName"></strong></p>
                <input type="hidden" id="assignSubjectId">
                
                <h4 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: var(--text-secondary);">Currently Assigned Faculty</h4>
                <div class="assigned-faculty-list" id="assignedFacultyList">
                    <div class="no-faculty">Loading...</div>
                </div>
                
                <div class="assign-form">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="assign_faculty_id">Select Faculty</label>
                        <select id="assign_faculty_id" name="assign_faculty_id">
                            <option value="">-- Select Faculty --</option>
                            <?php foreach ($facultyList as $f): ?>
                                <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name'] . ' (' . $f['email'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="academic_year">Year</label>
                        <input type="text" id="academic_year" name="academic_year" value="<?php echo date('Y'); ?>" style="width: 100px;">
                    </div>
                    <button type="button" class="btn btn-primary" onclick="assignFaculty()" style="height: 42px;">
                        <i data-lucide="plus"></i> Assign
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAssignModal()">Close</button>
            </div>
        </div>
    </div>
    
    <div class="toast" id="toast"></div>
    
    <script>
        lucide.createIcons();
        let deleteId = null;
        let currentAssignSubjectId = null;
        
        function openModal(mode) {
            if (mode === 'add') {
                document.getElementById('subjectForm').reset();
                document.getElementById('subjectId').value = '';
            }
            document.getElementById('modalTitle').textContent = mode === 'add' ? 'Add New Subject' : 'Edit Subject';
            document.getElementById('formAction').value = mode === 'add' ? 'create' : 'update';
            document.getElementById('submitBtn').textContent = mode === 'add' ? 'Create' : 'Update';
            document.getElementById('subjectModal').classList.add('active');
            lucide.createIcons();
        }
        
        function closeModal() { document.getElementById('subjectModal').classList.remove('active'); }
        function closeDeleteModal() { document.getElementById('deleteModal').classList.remove('active'); deleteId = null; }
        function closeAssignModal() { document.getElementById('assignModal').classList.remove('active'); currentAssignSubjectId = null; }
        
        async function openAssignModal(subjectId, subjectName) {
            currentAssignSubjectId = subjectId;
            document.getElementById('assignSubjectId').value = subjectId;
            document.getElementById('assignSubjectName').textContent = subjectName;
            document.getElementById('assignModal').classList.add('active');
            lucide.createIcons();
            await loadAssignedFaculty(subjectId);
        }
        
        async function loadAssignedFaculty(subjectId) {
            const listContainer = document.getElementById('assignedFacultyList');
            listContainer.innerHTML = '<div class="no-faculty">Loading...</div>';
            
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'get_assigned_faculty');
            formData.append('subject_id', subjectId);
            
            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const data = await response.json();
                
                if (data.success) {
                    if (data.faculty.length === 0) {
                        listContainer.innerHTML = '<div class="no-faculty">No faculty assigned yet</div>';
                    } else {
                        listContainer.innerHTML = data.faculty.map(f => `
                            <div class="assigned-faculty-item">
                                <div class="faculty-info">
                                    <span class="faculty-name">${f.first_name} ${f.last_name}</span>
                                    <span class="faculty-email">${f.email}</span>
                                    <span class="faculty-year">Year: ${f.academic_year || 'N/A'}</span>
                                </div>
                                <button class="btn-remove" onclick="unassignFaculty(${f.assignment_id})">Remove</button>
                            </div>
                        `).join('');
                    }
                } else {
                    listContainer.innerHTML = '<div class="no-faculty">Error loading faculty</div>';
                }
            } catch (error) {
                listContainer.innerHTML = '<div class="no-faculty">Error loading faculty</div>';
            }
        }
        
        async function assignFaculty() {
            const facultyId = document.getElementById('assign_faculty_id').value;
            const academicYear = document.getElementById('academic_year').value;
            
            if (!facultyId) {
                showToast('Please select a faculty member', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'assign_faculty');
            formData.append('subject_id', currentAssignSubjectId);
            formData.append('faculty_id', facultyId);
            formData.append('academic_year', academicYear);
            
            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    document.getElementById('assign_faculty_id').value = '';
                    await loadAssignedFaculty(currentAssignSubjectId);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                showToast('Error assigning faculty', 'error');
            }
        }
        
        async function unassignFaculty(assignmentId) {
            if (!confirm('Are you sure you want to remove this faculty assignment?')) return;
            
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'unassign_faculty');
            formData.append('assignment_id', assignmentId);
            
            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    await loadAssignedFaculty(currentAssignSubjectId);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                showToast('Error removing faculty', 'error');
            }
        }
        
        async function editSubject(id) {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'get');
            formData.append('id', id);
            
            const response = await fetch('', { method: 'POST', body: formData });
            const data = await response.json();
            
            if (data.success) {
                const s = data.subject;
                document.getElementById('subjectId').value = s.id;
                document.getElementById('subject_code').value = s.subject_code;
                document.getElementById('subject_name').value = s.subject_name;
                document.getElementById('course_id').value = s.course_id || '';
                document.getElementById('semester').value = s.semester || '';
                document.getElementById('credits').value = s.credits || 3;
                document.getElementById('subject_type').value = s.subject_type || 'theory';
                openModal('edit');
            } else {
                showToast(data.message, 'error');
            }
        }
        
        function deleteSubject(id, name) {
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
