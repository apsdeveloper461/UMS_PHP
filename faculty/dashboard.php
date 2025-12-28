<?php
/**
 * UMS - Faculty Dashboard
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('faculty');

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

// Get faculty details with department info
$stmt = $pdo->prepare("
    SELECT u.*, fd.employee_id, fd.designation, fd.qualification, fd.specialization, 
           fd.joining_date, fd.experience_years, d.dept_name, d.dept_code
    FROM users u
    LEFT JOIN faculty_details fd ON u.id = fd.user_id
    LEFT JOIN departments d ON fd.department_id = d.id
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$faculty = $stmt->fetch(PDO::FETCH_ASSOC);

// Get assigned subjects count
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count FROM faculty_subjects WHERE faculty_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$subjectsCount = $stmt->fetch()['count'];

// Get today's attendance count
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT subject_id) as count 
    FROM attendance 
    WHERE faculty_id = ? AND attendance_date = CURDATE()
");
$stmt->execute([$_SESSION['user_id']]);
$todayAttendance = $stmt->fetch()['count'];

// Get total students under this faculty
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT student_id) as count 
    FROM attendance 
    WHERE faculty_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$studentsCount = $stmt->fetch()['count'];

// Get uploaded notes count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notes WHERE faculty_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$notesCount = $stmt->fetch()['count'];

// Get assigned subjects list
$stmt = $pdo->prepare("
    SELECT s.*, c.course_name, fs.academic_year
    FROM faculty_subjects fs
    JOIN subjects s ON fs.subject_id = s.id
    JOIN courses c ON s.course_id = c.id
    WHERE fs.faculty_id = ?
    ORDER BY s.semester, s.subject_name
");
$stmt->execute([$_SESSION['user_id']]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent activity
$stmt = $pdo->prepare("
    SELECT * FROM activity_logs 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Faculty</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/base.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/utilities.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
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
        
        /* Stats Grid */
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
        
        .stat-icon.primary { background: var(--role-faculty-light); color: var(--role-faculty); }
        .stat-icon.success { background: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .stat-icon.warning { background: rgba(234, 179, 8, 0.1); color: #ca8a04; }
        .stat-icon.info { background: rgba(59, 130, 246, 0.1); color: #2563eb; }
        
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
            grid-template-columns: 2fr 1fr;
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
        
        .card-header h3 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* Subject List */
        .subject-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .subject-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--bg-secondary);
            border-radius: 8px;
            transition: transform 0.2s;
        }
        
        .subject-item:hover {
            transform: translateX(5px);
        }
        
        .subject-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: var(--role-faculty-light);
            color: var(--role-faculty);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .subject-icon svg {
            width: 20px;
            height: 20px;
        }
        
        .subject-info { flex: 1; }
        
        .subject-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }
        
        .subject-meta {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            background: var(--role-faculty-light);
            color: var(--role-faculty);
            text-decoration: none;
        }
        
        /* Activity List */
        .activity-list {
            display: flex;
            flex-direction: column;
        }
        
        .activity-item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--role-faculty);
            margin-top: 6px;
            flex-shrink: 0;
        }
        
        .activity-content { flex: 1; }
        
        .activity-text {
            color: var(--text-primary);
            font-size: 0.9rem;
        }
        
        .activity-time {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: var(--text-secondary);
        }
        
        .empty-state svg {
            width: 48px;
            height: 48px;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }
        
        .quick-action {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: var(--bg-secondary);
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.2s;
        }
        
        .quick-action:hover {
            background: var(--role-faculty-light);
            color: var(--role-faculty);
        }
        
        .quick-action svg {
            width: 20px;
            height: 20px;
        }
        
        .quick-action span {
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
            }
            
            .dashboard-grid {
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
                    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
                    <p><?php echo $faculty['designation'] ?? 'Faculty Member'; ?> - <?php echo $faculty['dept_name'] ?? 'Department'; ?></p>
                </div>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary">
                            <i data-lucide="book-open"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Assigned Subjects</div>
                            <div class="stat-value"><?php echo $subjectsCount; ?></div>
                            <div class="stat-change">Current semester</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i data-lucide="calendar-check"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Today's Attendance</div>
                            <div class="stat-value"><?php echo $todayAttendance; ?></div>
                            <div class="stat-change">Classes marked today</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i data-lucide="users"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Total Students</div>
                            <div class="stat-value"><?php echo $studentsCount; ?></div>
                            <div class="stat-change">Under your guidance</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon info">
                            <i data-lucide="file-text"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Uploaded Notes</div>
                            <div class="stat-value"><?php echo $notesCount; ?></div>
                            <div class="stat-change">Study materials</div>
                        </div>
                    </div>
                </div>
                
                <!-- Dashboard Grid -->
                <div class="dashboard-grid">
                    <!-- My Subjects -->
                    <div class="card">
                        <div class="card-header">
                            <h3>My Subjects</h3>
                            <a href="attendance.php" class="badge">Mark Attendance</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($subjects)): ?>
                                <div class="empty-state">
                                    <i data-lucide="book-open"></i>
                                    <p>No subjects assigned yet</p>
                                </div>
                            <?php else: ?>
                                <div class="subject-list">
                                    <?php foreach (array_slice($subjects, 0, 5) as $subject): ?>
                                        <div class="subject-item">
                                            <div class="subject-icon">
                                                <i data-lucide="book"></i>
                                            </div>
                                            <div class="subject-info">
                                                <div class="subject-name"><?php echo htmlspecialchars($subject['subject_name']); ?></div>
                                                <div class="subject-meta">
                                                    <?php echo htmlspecialchars($subject['course_name']); ?> | 
                                                    Semester <?php echo $subject['semester']; ?> |
                                                    <?php echo $subject['credits']; ?> Credits
                                                </div>
                                            </div>
                                            <span class="badge"><?php echo ucfirst($subject['subject_type'] ?? 'Theory'); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Sidebar Column -->
                    <div>
                        <!-- Quick Actions -->
                        <div class="card" style="margin-bottom: 1.5rem;">
                            <div class="card-header">
                                <h3>Quick Actions</h3>
                            </div>
                            <div class="card-body">
                                <div class="quick-actions">
                                    <a href="attendance.php" class="quick-action">
                                        <i data-lucide="calendar-check"></i>
                                        <span>Attendance</span>
                                    </a>
                                    <a href="marks.php" class="quick-action">
                                        <i data-lucide="file-text"></i>
                                        <span>Marks</span>
                                    </a>
                                    <a href="notes.php" class="quick-action">
                                        <i data-lucide="upload"></i>
                                        <span>Upload Notes</span>
                                    </a>
                                    <a href="students.php" class="quick-action">
                                        <i data-lucide="users"></i>
                                        <span>Students</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Recent Activity -->
                        <div class="card">
                            <div class="card-header">
                                <h3>Recent Activity</h3>
                            </div>
                            <div class="card-body">
                                <?php if (empty($activities)): ?>
                                    <div class="empty-state">
                                        <i data-lucide="activity"></i>
                                        <p>No recent activity</p>
                                    </div>
                                <?php else: ?>
                                    <div class="activity-list">
                                        <?php foreach ($activities as $activity): ?>
                                            <div class="activity-item">
                                                <div class="activity-dot"></div>
                                                <div class="activity-content">
                                                    <div class="activity-text"><?php echo htmlspecialchars($activity['action']); ?></div>
                                                    <div class="activity-time"><?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
