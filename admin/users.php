<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

$pageTitle = 'User Management';
$currentPage = 'users';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create':
                $first_name = trim($_POST['first_name'] ?? '');
                $last_name = trim($_POST['last_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'student';
                $phone = trim($_POST['phone'] ?? '');
                
                // Validation
                if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
                    throw new Exception('All required fields must be filled');
                }
                
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Invalid email format');
                }
                
                // Check if email exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    throw new Exception('Email already exists');
                }
                
                // Create user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $user_id = generateUserId($role);
                $stmt = $pdo->prepare("INSERT INTO users (user_id, email, password, first_name, last_name, phone, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())");
                $stmt->execute([$user_id, $email, $hashedPassword, $first_name, $last_name, $phone, $role]);
                
                $newUserId = $pdo->lastInsertId();
                
                // If student, create student_details record with course
                if ($role === 'student') {
                    $course_id = (int)($_POST['course_id'] ?? 0);
                    $roll_number = trim($_POST['roll_number'] ?? $user_id);
                    $current_semester = (int)($_POST['current_semester'] ?? 1);
                    $batch_year = (int)($_POST['batch_year'] ?? date('Y'));
                    
                    $stmt = $pdo->prepare("INSERT INTO student_details (user_id, roll_number, course_id, current_semester, batch_year, admission_date) VALUES (?, ?, ?, ?, ?, CURDATE())");
                    $stmt->execute([$newUserId, $roll_number, $course_id ?: null, $current_semester, $batch_year]);
                }
                
                // If faculty, create faculty_details record
                if ($role === 'faculty') {
                    $department_id = (int)($_POST['department_id'] ?? 0);
                    $designation = trim($_POST['designation'] ?? 'Lecturer');
                    
                    $stmt = $pdo->prepare("INSERT INTO faculty_details (user_id, department_id, designation, joining_date) VALUES (?, ?, ?, CURDATE())");
                    $stmt->execute([$newUserId, $department_id ?: null, $designation]);
                }
                
                echo json_encode(['success' => true, 'message' => 'User created successfully']);
                break;
                
            case 'update':
                $id = (int)($_POST['id'] ?? 0);
                $first_name = trim($_POST['first_name'] ?? '');
                $last_name = trim($_POST['last_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $role = $_POST['role'] ?? 'student';
                $password = $_POST['password'] ?? '';
                $phone = trim($_POST['phone'] ?? '');
                
                if ($id <= 0) {
                    throw new Exception('Invalid user ID');
                }
                
                // Check if email exists for other users
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $id]);
                if ($stmt->fetch()) {
                    throw new Exception('Email already exists');
                }
                
                // Update user
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET email = ?, password = ?, first_name = ?, last_name = ?, phone = ?, role = ? WHERE id = ?");
                    $stmt->execute([$email, $hashedPassword, $first_name, $last_name, $phone, $role, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET email = ?, first_name = ?, last_name = ?, phone = ?, role = ? WHERE id = ?");
                    $stmt->execute([$email, $first_name, $last_name, $phone, $role, $id]);
                }
                
                // Update student details if student
                if ($role === 'student') {
                    $course_id = (int)($_POST['course_id'] ?? 0);
                    $current_semester = (int)($_POST['current_semester'] ?? 1);
                    $batch_year = (int)($_POST['batch_year'] ?? date('Y'));
                    
                    // Check if student_details exists
                    $stmt = $pdo->prepare("SELECT id FROM student_details WHERE user_id = ?");
                    $stmt->execute([$id]);
                    if ($stmt->fetch()) {
                        $stmt = $pdo->prepare("UPDATE student_details SET course_id = ?, current_semester = ?, batch_year = ? WHERE user_id = ?");
                        $stmt->execute([$course_id ?: null, $current_semester, $batch_year, $id]);
                    } else {
                        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE id = ?");
                        $stmt->execute([$id]);
                        $userIdStr = $stmt->fetchColumn();
                        $stmt = $pdo->prepare("INSERT INTO student_details (user_id, roll_number, course_id, current_semester, batch_year, admission_date) VALUES (?, ?, ?, ?, ?, CURDATE())");
                        $stmt->execute([$id, $userIdStr, $course_id ?: null, $current_semester, $batch_year]);
                    }
                }
                
                // Update faculty details if faculty
                if ($role === 'faculty') {
                    $department_id = (int)($_POST['department_id'] ?? 0);
                    $designation = trim($_POST['designation'] ?? 'Lecturer');
                    
                    $stmt = $pdo->prepare("SELECT id FROM faculty_details WHERE user_id = ?");
                    $stmt->execute([$id]);
                    if ($stmt->fetch()) {
                        $stmt = $pdo->prepare("UPDATE faculty_details SET department_id = ?, designation = ? WHERE user_id = ?");
                        $stmt->execute([$department_id ?: null, $designation, $id]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO faculty_details (user_id, department_id, designation, joining_date) VALUES (?, ?, ?, CURDATE())");
                        $stmt->execute([$id, $department_id ?: null, $designation]);
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'User updated successfully']);
                break;
                
            case 'delete':
                $id = (int)($_POST['id'] ?? 0);
                
                if ($id <= 0) {
                    throw new Exception('Invalid user ID');
                }
                
                // Don't allow deleting self
                if ($id === $_SESSION['user_id']) {
                    throw new Exception('Cannot delete your own account');
                }
                
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
                break;
                
            case 'get':
                $id = (int)($_POST['id'] ?? 0);
                $stmt = $pdo->prepare("SELECT id, email, first_name, last_name, phone, role, status FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$user) {
                    throw new Exception('User not found');
                }
                
                // Get student details if student
                if ($user['role'] === 'student') {
                    $stmt = $pdo->prepare("SELECT course_id, current_semester, batch_year, roll_number FROM student_details WHERE user_id = ?");
                    $stmt->execute([$id]);
                    $studentDetails = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($studentDetails) {
                        $user = array_merge($user, $studentDetails);
                    }
                }
                
                // Get faculty details if faculty
                if ($user['role'] === 'faculty') {
                    $stmt = $pdo->prepare("SELECT department_id, designation FROM faculty_details WHERE user_id = ?");
                    $stmt->execute([$id]);
                    $facultyDetails = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($facultyDetails) {
                        $user = array_merge($user, $facultyDetails);
                    }
                }
                
                echo json_encode(['success' => true, 'user' => $user]);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Fetch courses for student assignment
$stmt = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_name");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch departments for faculty assignment
$stmt = $pdo->query("SELECT id, dept_code, dept_name FROM departments ORDER BY dept_name");
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch users with pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? '';

$where = "1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($roleFilter)) {
    $where .= " AND role = ?";
    $params[] = $roleFilter;
}

// Get total count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
$stmt->execute($params);
$totalUsers = $stmt->fetchColumn();
$totalPages = ceil($totalUsers / $limit);

// Get users with course/department info
$stmt = $pdo->prepare("
    SELECT u.id, u.user_id, u.email, u.first_name, u.last_name, u.phone, u.role, u.status, u.created_at,
           c.course_name, d.dept_name as department_name
    FROM users u
    LEFT JOIN student_details sd ON u.id = sd.user_id AND u.role = 'student'
    LEFT JOIN courses c ON sd.course_id = c.id
    LEFT JOIN faculty_details fd ON u.id = fd.user_id AND u.role = 'faculty'
    LEFT JOIN departments d ON fd.department_id = d.id
    WHERE $where 
    ORDER BY u.created_at DESC 
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        /* Modal Centering Styles */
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
        
        .modal-overlay.active {
            display: flex;
        }
        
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
            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .modal-close {
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 6px;
            color: var(--text-secondary);
            transition: all 0.2s;
        }
        
        .modal-close:hover {
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border-color);
            background: var(--bg-secondary);
            border-radius: 0 0 12px 12px;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--role-admin);
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        #studentFields, #facultyFields {
            border-top: 1px solid var(--border-color);
            margin-top: 1rem;
            padding-top: 1rem;
        }
        
        /* Password Toggle Styles */
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .password-wrapper input {
            padding-right: 45px;
        }
        
        .password-toggle {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            color: var(--text-secondary);
            display: flex;
            align-items: center; 
            justify-content: center;
        }
        
        .password-toggle:hover {
            color: var(--role-admin);
        }
        
        .password-toggle svg {
            width: 18px;
            height: 18px;
        }
        
        /* Table Styles */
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
        
        .table-header h2 {
            margin: 0;
            font-size: 1.25rem;
        }
        
        .table-actions {
            display: flex;
            gap: 0.75rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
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
        
        .search-box i {
            color: var(--text-secondary);
            width: 18px;
            height: 18px;
        }
        
        .filter-select {
            padding: 0.625rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: white;
            font-size: 0.9rem;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 1rem 1.5rem;
            text-align: left;
        }
        
        .data-table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .data-table tr:not(:last-child) td {
            border-bottom: 1px solid var(--border-color);
        }
        
        .data-table tr:hover td {
            background: var(--bg-secondary);
        }
        
        .user-cell {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--role-admin);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .user-info h4 {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 500;
        }
        
        .user-info p {
            margin: 0;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .role-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .role-badge.admin {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .role-badge.faculty {
            background: #dbeafe;
            color: #2563eb;
        }
        
        .role-badge.student {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .course-badge, .dept-badge {
            background: var(--bg-secondary);
            padding: 0.25rem 0.6rem;
            border-radius: 4px;
            font-size: 0.8rem;
            color: var(--text-primary);
        }
        
        .no-course {
            color: #d97706;
            font-size: 0.85rem;
            font-style: italic;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-icon {
            padding: 0.5rem;
            border: none;
            background: transparent;
            border-radius: 6px;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.2s;
        }
        
        .btn-icon:hover {
            background: var(--bg-secondary);
            color: var(--role-admin);
        }
        
        .btn-icon.delete:hover {
            background: #fee2e2;
            color: #dc2626;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem;
            border-top: 1px solid var(--border-color);
        }
        
        .pagination a,
        .pagination span {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.2s;
        }
        
        .pagination a:hover {
            background: var(--role-admin);
            border-color: var(--role-admin);
            color: white;
        }
        
        .pagination .active {
            background: var(--role-admin);
            border-color: var(--role-admin);
            color: white;
        }
        
        .pagination .disabled {
            opacity: 0.5;
            pointer-events: none;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            width: 64px;
            height: 64px;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }
        
        .btn-primary {
            background: var(--role-admin);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        
        .btn-secondary:hover {
            background: var(--border-color);
        }
        
        .btn-danger {
            background: #dc2626;
            color: white;
        }
        
        .btn-danger:hover {
            background: #b91c1c;
        }
        
        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 2000;
            animation: toastSlide 0.3s ease;
            display: none;
        }
        
        .toast.show {
            display: block;
        }
        
        .toast.success {
            background: #16a34a;
        }
        
        .toast.error {
            background: #dc2626;
        }
        
        @keyframes toastSlide {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .data-table th:nth-child(3),
            .data-table td:nth-child(3) {
                display: none;
            }
            
            .table-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .table-actions {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
            }
            
            .search-box input {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <?php include 'includes/header.php'; ?>
            
            <!-- Page Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>User Management</h1>
                    <p>Manage all system users - students, faculty, and administrators</p>
                </div>
                
                <!-- Users Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h2>All Users (<?php echo $totalUsers; ?>)</h2>
                        <div class="table-actions">
                            <form action="" method="GET" class="search-box">
                                <i data-lucide="search"></i>
                                <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                            </form>
                            <select class="filter-select" onchange="filterByRole(this.value)">
                                <option value="">All Roles</option>
                                <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                <option value="faculty" <?php echo $roleFilter === 'faculty' ? 'selected' : ''; ?>>Faculty</option>
                                <option value="student" <?php echo $roleFilter === 'student' ? 'selected' : ''; ?>>Student</option>
                                <option value="librarian" <?php echo $roleFilter === 'librarian' ? 'selected' : ''; ?>>Librarian</option>
                                <option value="warden" <?php echo $roleFilter === 'warden' ? 'selected' : ''; ?>>Hostel Warden</option>
                            </select>
                            <button class="btn btn-primary" onclick="openModal('add')">
                                <i data-lucide="plus"></i>
                                Add User
                            </button>
                        </div>
                    </div>
                    
                    <?php if (empty($users)): ?>
                        <div class="empty-state">
                            <i data-lucide="users"></i>
                            <h3>No users found</h3>
                            <p>Try adjusting your search or filter criteria</p>
                        </div>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Course/Dept</th>
                                    <th>Email</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): 
                                    $full_name = $user['first_name'] . ' ' . $user['last_name'];
                                ?>
                                    <tr>
                                        <td>
                                            <div class="user-cell">
                                                <div class="user-avatar">
                                                    <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                                                </div>
                                                <div class="user-info">
                                                    <h4><?php echo htmlspecialchars($full_name); ?></h4>
                                                    <p><?php echo htmlspecialchars($user['user_id']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="role-badge <?php echo $user['role']; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['role'] === 'student'): ?>
                                                <?php if ($user['course_name']): ?>
                                                    <span class="course-badge"><?php echo htmlspecialchars($user['course_name']); ?></span>
                                                <?php else: ?>
                                                    <span class="no-course">Not assigned</span>
                                                <?php endif; ?>
                                            <?php elseif ($user['role'] === 'faculty'): ?>
                                                <?php if ($user['department_name']): ?>
                                                    <span class="dept-badge"><?php echo htmlspecialchars($user['department_name']); ?></span>
                                                <?php else: ?>
                                                    <span class="no-course">Not assigned</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-icon" onclick="editUser(<?php echo $user['id']; ?>)" title="Edit">
                                                    <i data-lucide="edit-2"></i>
                                                </button>
                                                <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                    <button class="btn-icon delete" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($full_name); ?>')" title="Delete">
                                                        <i data-lucide="trash-2"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>">
                                        <i data-lucide="chevron-left"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="disabled"><i data-lucide="chevron-left"></i></span>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="active"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>">
                                        <i data-lucide="chevron-right"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="disabled"><i data-lucide="chevron-right"></i></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add/Edit User Modal -->
    <div class="modal-overlay" id="userModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modalTitle">Add New User</h3>
                <button class="modal-close" onclick="closeModal()">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form id="userForm" onsubmit="submitForm(event)">
                <div class="modal-body">
                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="userId" value="">
                    
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password <span id="passwordHint">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password">
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i data-lucide="eye" id="password-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required onchange="toggleRoleFields()">
                            <option value="student">Student</option>
                            <option value="faculty">Faculty</option>
                            <option value="admin">Admin</option>
                            <option value="librarian">Librarian</option>
                            <option value="warden">Warden</option>
                        </select>
                    </div>
                    
                    <!-- Student Fields -->
                    <div id="studentFields">
                        <div class="form-group">
                            <label for="course_id">Course/Degree *</label>
                            <select id="course_id" name="course_id">
                                <option value="">-- Select Course --</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="current_semester">Semester</label>
                                <select id="current_semester" name="current_semester">
                                    <?php for ($i = 1; $i <= 8; $i++): ?>
                                        <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="batch_year">Batch Year</label>
                                <input type="number" id="batch_year" name="batch_year" value="<?php echo date('Y'); ?>" min="2000" max="2100">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Faculty Fields -->
                    <div id="facultyFields" style="display: none;">
                        <div class="form-group">
                            <label for="department_id">Department *</label>
                            <select id="department_id" name="department_id">
                                <option value="">-- Select Department --</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['dept_code'] . ' - ' . $dept['dept_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="designation">Designation</label>
                            <select id="designation" name="designation">
                                <option value="Lecturer">Lecturer</option>
                                <option value="Assistant Professor">Assistant Professor</option>
                                <option value="Associate Professor">Associate Professor</option>
                                <option value="Professor">Professor</option>
                                <option value="HOD">HOD</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">Create User</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close" onclick="closeDeleteModal()">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="deleteUserName"></strong>?</p>
                <p class="text-muted">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="confirmDelete()">Delete</button>
            </div>
        </div>
    </div>
    
    <!-- Toast Notification -->
    <div class="toast" id="toast"></div>
    
    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        let deleteUserId = null;
        
        // Password toggle function
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const eyeIcon = document.getElementById(inputId + '-eye');
            
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                eyeIcon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
        
        // Modal functions
        function openModal(mode, userId = null) {
            const modal = document.getElementById('userModal');
            const title = document.getElementById('modalTitle');
            const action = document.getElementById('formAction');
            const submitBtn = document.getElementById('submitBtn');
            const passwordField = document.getElementById('password');
            const passwordHint = document.getElementById('passwordHint');
            
            if (mode === 'add') {
                // Reset form only when adding
                document.getElementById('userForm').reset();
                document.getElementById('userId').value = '';
                
                title.textContent = 'Add New User';
                action.value = 'create';
                submitBtn.textContent = 'Create User';
                passwordField.required = true;
                passwordHint.textContent = '*';
            } else {
                // Don't reset form when editing - data already populated
                title.textContent = 'Edit User';
                action.value = 'update';
                submitBtn.textContent = 'Update User';
                passwordField.required = false;
                passwordHint.textContent = '(leave blank to keep current)';
            }
            
            modal.classList.add('active');
            lucide.createIcons();
            toggleRoleFields();
        }
        
        function closeModal() {
            document.getElementById('userModal').classList.remove('active');
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            deleteUserId = null;
        }
        
        // Toggle role-specific fields
        function toggleRoleFields() {
            const role = document.getElementById('role').value;
            const studentFields = document.getElementById('studentFields');
            const facultyFields = document.getElementById('facultyFields');
            
            studentFields.style.display = role === 'student' ? 'block' : 'none';
            facultyFields.style.display = role === 'faculty' ? 'block' : 'none';
        }
        
        // Edit user
        async function editUser(id) {
            try {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'get');
                formData.append('id', id);
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    const user = data.user;
                    document.getElementById('userId').value = user.id;
                    document.getElementById('first_name').value = user.first_name;
                    document.getElementById('last_name').value = user.last_name;
                    document.getElementById('email').value = user.email;
                    document.getElementById('phone').value = user.phone || '';
                    document.getElementById('role').value = user.role;
                    document.getElementById('password').value = '';
                    
                    // Set student fields
                    if (user.role === 'student') {
                        document.getElementById('course_id').value = user.course_id || '';
                        document.getElementById('current_semester').value = user.current_semester || 1;
                        document.getElementById('batch_year').value = user.batch_year || new Date().getFullYear();
                    }
                    
                    // Set faculty fields
                    if (user.role === 'faculty') {
                        document.getElementById('department_id').value = user.department_id || '';
                        document.getElementById('designation').value = user.designation || 'Lecturer';
                    }
                    
                    openModal('edit');
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                showToast('Error loading user data', 'error');
            }
        }
        
        // Delete user
        function deleteUser(id, name) {
            deleteUserId = id;
            document.getElementById('deleteUserName').textContent = name;
            document.getElementById('deleteModal').classList.add('active');
            lucide.createIcons();
        }
        
        async function confirmDelete() {
            if (!deleteUserId) return;
            
            try {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'delete');
                formData.append('id', deleteUserId);
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                showToast('Error deleting user', 'error');
            }
            
            closeDeleteModal();
        }
        
        // Submit form
        async function submitForm(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            
            try {
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message, 'success');
                    closeModal();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (error) {
                showToast('Error saving user', 'error');
            }
        }
        
        // Filter by role
        function filterByRole(role) {
            const url = new URL(window.location.href);
            if (role) {
                url.searchParams.set('role', role);
            } else {
                url.searchParams.delete('role');
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }
        
        // Toast notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast ' + type + ' show';
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
        
        // Close modal on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
        
        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>
