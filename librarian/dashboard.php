<?php
/**
 * UMS - Librarian Dashboard
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('librarian');

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

// Get stats
$stmt = $pdo->query("SELECT COUNT(*) as total, SUM(total_copies) as copies, SUM(available_copies) as available FROM books");
$bookStats = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE status = 'issued'");
$issuedCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE status = 'issued' AND due_date < CURDATE()");
$overdueCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM book_issues");
$memberCount = $stmt->fetchColumn();

// Recent issues
$stmt = $pdo->query("
    SELECT bi.*, b.title, b.book_code, u.first_name, u.last_name
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    JOIN users u ON bi.student_id = u.id
    ORDER BY bi.created_at DESC
    LIMIT 5
");
$recentIssues = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Library</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/base.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/utilities.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .admin-layout { display: flex; min-height: 100vh; background: var(--bg-secondary); }
        .main-content { flex: 1; margin-left: 260px; display: flex; flex-direction: column; }
        .content-wrapper { padding: 1.5rem; flex: 1; }
        .page-header { margin-bottom: 1.5rem; }
        .page-header h1 { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 600; color: var(--text-primary); }
        .page-header p { margin: 0; color: var(--text-secondary); }
        
        /* Stats Grid - Faculty Design */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem; }
        .stat-card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: var(--shadow-sm); display: flex; align-items: flex-start; gap: 1rem; }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .stat-icon svg { width: 24px; height: 24px; }
        .stat-icon.primary { background: var(--role-librarian-light); color: var(--role-librarian); }
        .stat-icon.success { background: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .stat-icon.warning { background: rgba(234, 179, 8, 0.1); color: #ca8a04; }
        .stat-icon.danger { background: rgba(239, 68, 68, 0.1); color: #dc2626; }
        .stat-content { flex: 1; }
        .stat-label { font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.25rem; }
        .stat-value { font-size: 1.75rem; font-weight: 700; color: var(--text-primary); }
        .stat-change { font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem; }
        
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-info { background: var(--role-librarian-light); color: var(--role-librarian); }
        .empty-state { text-align: center; padding: 2rem; color: var(--text-secondary); }
        @media (max-width: 992px) { .main-content { margin-left: 0; } }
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
                    <p>Library Management System - <?php echo $memberCount; ?> Active Members</p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary"><i data-lucide="book"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Total Books</div>
                            <div class="stat-value"><?php echo $bookStats['total'] ?? 0; ?></div>
                            <div class="stat-change"><?php echo $bookStats['copies'] ?? 0; ?> total copies</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success"><i data-lucide="book-copy"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Available Copies</div>
                            <div class="stat-value"><?php echo $bookStats['available'] ?? 0; ?></div>
                            <div class="stat-change">Ready to issue</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon warning"><i data-lucide="book-down"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Currently Issued</div>
                            <div class="stat-value"><?php echo $issuedCount; ?></div>
                            <div class="stat-change">Books with students</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon danger"><i data-lucide="alert-triangle"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Overdue</div>
                            <div class="stat-value"><?php echo $overdueCount; ?></div>
                            <div class="stat-change">Requires attention</div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header"><h3>Recent Issues</h3></div>
                    <div class="card-body">
                        <?php if (empty($recentIssues)): ?>
                            <div class="empty-state"><p>No recent issues</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr><th>Book</th><th>Student</th><th>Issue Date</th><th>Due Date</th><th>Status</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentIssues as $issue): 
                                            $isOverdue = $issue['status'] === 'issued' && strtotime($issue['due_date']) < time();
                                            $statusClass = $issue['status'] === 'returned' ? 'badge-success' : ($isOverdue ? 'badge-danger' : 'badge-info');
                                        ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($issue['title']); ?></strong><br><small><?php echo $issue['book_code']; ?></small></td>
                                            <td><?php echo htmlspecialchars($issue['first_name'] . ' ' . $issue['last_name']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($issue['issue_date'])); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($issue['due_date'])); ?></td>
                                            <td><span class="badge <?php echo $statusClass; ?>"><?php echo $isOverdue ? 'Overdue' : ucfirst($issue['status']); ?></span></td>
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
    <script>lucide.createIcons();</script>
</body>
</html>
