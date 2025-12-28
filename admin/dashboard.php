<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

$pageTitle = 'Admin Dashboard';
$currentPage = 'dashboard';

// Get statistics
$stats = [];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$stats['total_users'] = $stmt->fetchColumn();

// Total students
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
$stats['total_students'] = $stmt->fetchColumn();

// Total faculty
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'faculty'");
$stats['total_faculty'] = $stmt->fetchColumn();

// Total courses
$stmt = $pdo->query("SELECT COUNT(*) FROM courses");
$stats['total_courses'] = $stmt->fetchColumn();

// Total departments
$stmt = $pdo->query("SELECT COUNT(*) FROM departments");
$stats['total_departments'] = $stmt->fetchColumn();

// Total subjects
$stmt = $pdo->query("SELECT COUNT(*) FROM subjects");
$stats['total_subjects'] = $stmt->fetchColumn();

// Recent users
$stmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) as full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent activity log
$recentActivity = [];
try {
    $stmt = $pdo->query("SELECT al.*, CONCAT(u.first_name, ' ', u.last_name) as full_name FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 10");
    $recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Activity log table might not exist
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/base.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/utilities.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* Dashboard Specific Styles */
        .admin-layout {
            display: flex;
            min-height: 100vh;
            background: var(--bg-secondary);
        }
        
        .main-content {
            flex: 1;
            margin-left: 260px;
            display: flex;
            flex-direction: column;
        }
        
        .content-wrapper {
            padding: 1.5rem;
            flex: 1;
        }
        
        .page-header {
            margin-bottom: 1.5rem;
        }
        
        .page-header h1 {
            margin: 0 0 0.25rem;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .page-header p {
            margin: 0;
            color: var(--text-secondary);
        }
        
        /* Stats Grid - Admin Purple Theme */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .stat-icon svg {
            width: 24px;
            height: 24px;
        }
        
        .stat-icon.primary { background: var(--role-admin-light); color: var(--role-admin); }
        .stat-icon.success { background: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .stat-icon.warning { background: rgba(234, 179, 8, 0.1); color: #ca8a04; }
        .stat-icon.info { background: rgba(59, 130, 246, 0.1); color: #2563eb; }
        .stat-icon.orange { background: rgba(249, 115, 22, 0.1); color: #ea580c; }
        .stat-icon.teal { background: rgba(20, 184, 166, 0.1); color: #0d9488; }
        
        .stat-content { flex: 1; }
        
        .stat-label {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }
        
        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        
        .stat-change {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .card-header h2 {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .card-header h2 i {
            width: 20px;
            height: 20px;
            color: var(--role-admin);
        }
        
        .card-header a {
            font-size: 0.9rem;
            color: var(--role-admin);
            text-decoration: none;
        }
        
        .card-header a:hover {
            text-decoration: underline;
        }
        
        .card-body {
            padding: 1rem;
        }
        
        /* User List */
        .user-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .user-list li {
            display: flex;
            align-items: center;
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .user-list li:last-child {
            border-bottom: none;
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
            margin-right: 0.75rem;
            flex-shrink: 0;
        }
        
        .user-details {
            flex: 1;
            min-width: 0;
        }
        
        .user-details h4 {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .user-details p {
            margin: 0;
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        
        .role-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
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
        
        /* Activity List */
        .activity-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .activity-list li {
            display: flex;
            align-items: flex-start;
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid var(--border-color);
            gap: 0.75rem;
        }
        
        .activity-list li:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--bg-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .activity-icon i {
            width: 16px;
            height: 16px;
            color: var(--text-secondary);
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-details p {
            margin: 0;
            font-size: 0.9rem;
        }
        
        .activity-details .time {
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 1rem;
            padding: 0.5rem;
        }
        
        .quick-action {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.25rem 1rem;
            background: var(--bg-secondary);
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.2s;
            text-align: center;
        }
        
        .quick-action:hover {
            background: var(--role-admin);
            color: white;
            transform: translateY(-2px);
        }
        
        .quick-action i {
            width: 28px;
            height: 28px;
            margin-bottom: 0.5rem;
        }
        
        .quick-action span {
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            width: 48px;
            height: 48px;
            opacity: 0.5;
            margin-bottom: 0.5rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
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
                    <h1>Dashboard</h1>
                    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! Here's what's happening today.</p>
                </div>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary"><i data-lucide="users"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Total Users</div>
                            <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                            <div class="stat-change">All registered users</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon success"><i data-lucide="graduation-cap"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Students</div>
                            <div class="stat-value"><?php echo number_format($stats['total_students']); ?></div>
                            <div class="stat-change">Enrolled students</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon info"><i data-lucide="briefcase"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Faculty Members</div>
                            <div class="stat-value"><?php echo number_format($stats['total_faculty']); ?></div>
                            <div class="stat-change">Teaching staff</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon orange"><i data-lucide="book-open"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Courses</div>
                            <div class="stat-value"><?php echo number_format($stats['total_courses']); ?></div>
                            <div class="stat-change">Active courses</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon warning"><i data-lucide="building-2"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Departments</div>
                            <div class="stat-value"><?php echo number_format($stats['total_departments']); ?></div>
                            <div class="stat-change">Academic departments</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon teal"><i data-lucide="file-text"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Subjects</div>
                            <div class="stat-value"><?php echo number_format($stats['total_subjects']); ?></div>
                            <div class="stat-change">Total subjects</div>
                        </div>
                    </div>
                </div>
                
                <!-- Content Grid -->
                <div class="dashboard-grid">
                    <!-- Recent Users -->
                    <div class="card">
                        <div class="card-header">
                            <h2><i data-lucide="user-plus"></i> Recent Users</h2>
                            <a href="users.php">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentUsers)): ?>
                                <div class="empty-state">
                                    <i data-lucide="users"></i>
                                    <p>No users yet</p>
                                </div>
                            <?php else: ?>
                                <ul class="user-list">
                                    <?php foreach ($recentUsers as $user): ?>
                                        <li>
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                            </div>
                                            <div class="user-details">
                                                <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                                                <p><?php echo htmlspecialchars($user['email']); ?></p>
                                            </div>
                                            <span class="role-badge <?php echo $user['role']; ?>">
                                                <?php echo $user['role']; ?>
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h2><i data-lucide="zap"></i> Quick Actions</h2>
                        </div>
                        <div class="card-body">
                            <div class="quick-actions">
                                <a href="users.php" class="quick-action">
                                    <i data-lucide="user-plus"></i>
                                    <span>Add User</span>
                                </a>
                                <a href="courses.php" class="quick-action">
                                    <i data-lucide="book-plus"></i>
                                    <span>Add Course</span>
                                </a>
                                <a href="departments.php" class="quick-action">
                                    <i data-lucide="building-2"></i>
                                    <span>Departments</span>
                                </a>
                                <a href="subjects.php" class="quick-action">
                                    <i data-lucide="file-plus"></i>
                                    <span>Add Subject</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <div class="card">
                        <div class="card-header">
                            <h2><i data-lucide="activity"></i> Recent Activity</h2>
                            <a href="activity-logs.php">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentActivity)): ?>
                                <div class="empty-state">
                                    <i data-lucide="activity"></i>
                                    <p>No recent activity</p>
                                </div>
                            <?php else: ?>
                                <ul class="activity-list">
                                    <?php foreach ($recentActivity as $activity): ?>
                                        <li>
                                            <div class="activity-icon">
                                                <i data-lucide="clock"></i>
                                            </div>
                                            <div class="activity-details">
                                                <p>
                                                    <strong><?php echo htmlspecialchars($activity['full_name'] ?? 'System'); ?></strong>
                                                    <?php echo htmlspecialchars($activity['action']); ?>
                                                </p>
                                                <div class="time"><?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?></div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- System Info -->
                    <div class="card">
                        <div class="card-header">
                            <h2><i data-lucide="info"></i> System Information</h2>
                        </div>
                        <div class="card-body">
                            <ul class="activity-list">
                                <li>
                                    <div class="activity-icon">
                                        <i data-lucide="server"></i>
                                    </div>
                                    <div class="activity-details">
                                        <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                                    </div>
                                </li>
                                <li>
                                    <div class="activity-icon">
                                        <i data-lucide="database"></i>
                                    </div>
                                    <div class="activity-details">
                                        <p><strong>Database:</strong> MySQL</p>
                                    </div>
                                </li>
                                <li>
                                    <div class="activity-icon">
                                        <i data-lucide="clock"></i>
                                    </div>
                                    <div class="activity-details">
                                        <p><strong>Server Time:</strong> <?php echo date('M d, Y h:i A'); ?></p>
                                    </div>
                                </li>
                                <li>
                                    <div class="activity-icon">
                                        <i data-lucide="user"></i>
                                    </div>
                                    <div class="activity-details">
                                        <p><strong>Logged in as:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Initialize Lucide icons
        lucide.createIcons();
    </script>
</body>
</html>
