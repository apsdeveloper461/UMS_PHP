<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

$pageTitle = 'Activity Logs';
$currentPage = 'activity-logs';

// Fetch activity logs with pagination
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$userFilter = $_GET['user'] ?? '';

$where = "1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (al.action LIKE ? OR al.details LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($userFilter)) {
    $where .= " AND al.user_id = ?";
    $params[] = $userFilter;
}

// Get total count
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs al WHERE $where");
    $stmt->execute($params);
    $totalLogs = $stmt->fetchColumn();
} catch (Exception $e) {
    $totalLogs = 0;
}
$totalPages = ceil($totalLogs / $limit);

// Get activity logs
$logs = [];
try {
    $stmt = $pdo->prepare("
        SELECT al.*, CONCAT(u.first_name, ' ', u.last_name) as full_name, u.email, u.role 
        FROM activity_logs al 
        LEFT JOIN users u ON al.user_id = u.id 
        WHERE $where 
        ORDER BY al.created_at DESC 
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Table might not exist
}

// Get users for filter dropdown
$users = [];
try {
    $stmt = $pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) as full_name FROM users ORDER BY first_name, last_name");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Function to get icon for action
function getActionIcon($action) {
    $icons = [
        'login' => 'log-in',
        'logout' => 'log-out',
        'create' => 'plus-circle',
        'update' => 'edit',
        'delete' => 'trash-2',
        'view' => 'eye',
        'download' => 'download',
        'upload' => 'upload',
    ];
    
    foreach ($icons as $key => $icon) {
        if (stripos($action, $key) !== false) {
            return $icon;
        }
    }
    return 'activity';
}

// Function to get color for action
function getActionColor($action) {
    if (stripos($action, 'login') !== false) return '#22c55e';
    if (stripos($action, 'logout') !== false) return '#6b7280';
    if (stripos($action, 'create') !== false) return '#3b82f6';
    if (stripos($action, 'update') !== false) return '#f59e0b';
    if (stripos($action, 'delete') !== false) return '#ef4444';
    return '#8b5cf6';
}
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
        
        .filter-select {
            padding: 0.625rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: white;
            font-size: 0.9rem;
        }
        
        .activity-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .activity-item {
            display: flex;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            gap: 1rem;
            transition: background 0.2s;
        }
        
        .activity-item:hover {
            background: var(--bg-secondary);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .activity-icon i {
            width: 20px;
            height: 20px;
            color: white;
        }
        
        .activity-content {
            flex: 1;
            min-width: 0;
        }
        
        .activity-content h4 {
            margin: 0 0 0.25rem;
            font-size: 0.95rem;
            font-weight: 500;
        }
        
        .activity-content .action {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .activity-content p {
            margin: 0;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .activity-meta {
            text-align: right;
            flex-shrink: 0;
        }
        
        .activity-time {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .activity-ip {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }
        
        .user-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.5rem;
            background: var(--bg-secondary);
            border-radius: 6px;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }
        
        .user-badge .avatar {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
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
            text-decoration: none;
        }
        
        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        
        @media (max-width: 768px) {
            .activity-item {
                flex-wrap: wrap;
            }
            
            .activity-meta {
                text-align: left;
                width: 100%;
                margin-top: 0.5rem;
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
                    <h1>Activity Logs</h1>
                    <p>Monitor all system activities and user actions</p>
                </div>
                
                <div class="table-container">
                    <div class="table-header">
                        <h2>Recent Activity (<?php echo $totalLogs; ?> total)</h2>
                        <div class="table-actions">
                            <form action="" method="GET" class="search-box">
                                <i data-lucide="search"></i>
                                <input type="text" name="search" placeholder="Search activities..." value="<?php echo htmlspecialchars($search); ?>">
                                <?php if (!empty($userFilter)): ?>
                                    <input type="hidden" name="user" value="<?php echo htmlspecialchars($userFilter); ?>">
                                <?php endif; ?>
                            </form>
                            <select class="filter-select" onchange="filterByUser(this.value)">
                                <option value="">All Users</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo $userFilter == $user['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($search) || !empty($userFilter)): ?>
                                <a href="activity-logs.php" class="btn btn-secondary">
                                    <i data-lucide="x"></i> Clear
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (empty($logs)): ?>
                        <div class="empty-state">
                            <i data-lucide="activity"></i>
                            <h3>No activity logs found</h3>
                            <p>Activity will appear here as users interact with the system</p>
                        </div>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach ($logs as $log): ?>
                                <li class="activity-item">
                                    <div class="activity-icon" style="background: <?php echo getActionColor($log['action']); ?>">
                                        <i data-lucide="<?php echo getActionIcon($log['action']); ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <h4>
                                            <span class="action"><?php echo htmlspecialchars($log['action']); ?></span>
                                        </h4>
                                        <?php if (!empty($log['details'])): ?>
                                            <p><?php echo htmlspecialchars($log['details']); ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($log['full_name'])): ?>
                                            <div class="user-badge">
                                                <span class="avatar"><?php echo strtoupper(substr($log['full_name'], 0, 1)); ?></span>
                                                <?php echo htmlspecialchars($log['full_name']); ?>
                                                (@<?php echo htmlspecialchars($log['username']); ?>)
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="activity-meta">
                                        <div class="activity-time"><?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?></div>
                                        <?php if (!empty($log['ip_address'])): ?>
                                            <div class="activity-ip">IP: <?php echo htmlspecialchars($log['ip_address']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        
                        <?php if ($totalPages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&user=<?php echo urlencode($userFilter); ?>">
                                        <i data-lucide="chevron-left"></i>
                                    </a>
                                <?php endif; ?>
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="active"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&user=<?php echo urlencode($userFilter); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&user=<?php echo urlencode($userFilter); ?>">
                                        <i data-lucide="chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        lucide.createIcons();
        
        function filterByUser(userId) {
            const url = new URL(window.location.href);
            if (userId) {
                url.searchParams.set('user', userId);
            } else {
                url.searchParams.delete('user');
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }
    </script>
</body>
</html>
