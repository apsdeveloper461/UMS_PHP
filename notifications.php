<?php
/**
 * UMS - Notifications Page
 * Accessible by all authenticated users
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/Auth.php';

$auth = new Auth();
$auth->requireAuth();

$db = Database::getInstance();
$user = $_SESSION['user'];

// Mark notification as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['mark_read'], $user['id']]);
    header('Location: notifications.php');
    exit;
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    header('Location: notifications.php');
    exit;
}

// Delete notification
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete'], $user['id']]);
    header('Location: notifications.php');
    exit;
}

// Get notifications
$filter = $_GET['filter'] ?? 'all';
$whereClause = "WHERE user_id = ?";
$params = [$user['id']];

if ($filter === 'unread') {
    $whereClause .= " AND is_read = 0";
} elseif ($filter === 'read') {
    $whereClause .= " AND is_read = 1";
}

$stmt = $db->prepare("
    SELECT * FROM notifications 
    $whereClause
    ORDER BY created_at DESC
    LIMIT 50
");
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Count unread
$stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user['id']]);
$unreadCount = $stmt->fetchColumn();

// Determine dashboard URL based on role
$dashboardUrl = SITE_URL . '/' . $user['role'] . '/dashboard.php';

// Notification icon mapping
function getNotificationIcon($type) {
    $icons = [
        'info' => 'info',
        'success' => 'check-circle',
        'warning' => 'alert-triangle',
        'error' => 'alert-circle',
        'announcement' => 'megaphone',
        'assignment' => 'file-text',
        'grade' => 'award',
        'attendance' => 'calendar-check',
        'library' => 'book',
        'hostel' => 'home',
        'fee' => 'credit-card'
    ];
    return $icons[$type] ?? 'bell';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/variables.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/dashboard.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i data-lucide="graduation-cap"></i>
                    <span>UMS</span>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="<?= $dashboardUrl ?>" class="nav-link">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Dashboard</span>
                </a>
                <a href="<?= SITE_URL ?>/notifications.php" class="nav-link active">
                    <i data-lucide="bell"></i>
                    <span>Notifications</span>
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge badge-error" style="margin-left: auto;"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= SITE_URL ?>/profile.php" class="nav-link">
                    <i data-lucide="user"></i>
                    <span>My Profile</span>
                </a>
                <a href="<?= SITE_URL ?>/api/auth/logout.php" class="nav-link">
                    <i data-lucide="log-out"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <button class="menu-toggle" id="menuToggle">
                    <i data-lucide="menu"></i>
                </button>
                <div class="header-right">
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars($user['full_name']) ?></span>
                        <span class="user-role"><?= ucfirst($user['role']) ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <h1><i data-lucide="bell"></i> Notifications</h1>
                    <p>View your notifications and announcements</p>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-between items-center flex-wrap gap-2">
                            <h3 class="card-title">
                                <i data-lucide="inbox"></i> 
                                All Notifications
                                <?php if ($unreadCount > 0): ?>
                                    <span class="badge badge-primary"><?= $unreadCount ?> unread</span>
                                <?php endif; ?>
                            </h3>
                            <div class="d-flex gap-2">
                                <!-- Filter -->
                                <select class="form-input" onchange="window.location.href='?filter='+this.value" style="width: auto;">
                                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All</option>
                                    <option value="unread" <?= $filter === 'unread' ? 'selected' : '' ?>>Unread</option>
                                    <option value="read" <?= $filter === 'read' ? 'selected' : '' ?>>Read</option>
                                </select>
                                <?php if ($unreadCount > 0): ?>
                                    <a href="?mark_all_read=1" class="btn btn-sm btn-secondary">
                                        <i data-lucide="check-check"></i> Mark All Read
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notifications)): ?>
                            <div class="empty-state">
                                <i data-lucide="bell-off" style="width: 48px; height: 48px; color: var(--text-secondary);"></i>
                                <h3>No notifications</h3>
                                <p class="text-muted">You're all caught up!</p>
                            </div>
                        <?php else: ?>
                            <div class="notification-list">
                                <?php foreach ($notifications as $notification): ?>
                                    <div class="notification-item <?= !$notification['is_read'] ? 'unread' : '' ?>">
                                        <div class="notification-icon <?= $notification['type'] ?? 'info' ?>">
                                            <i data-lucide="<?= getNotificationIcon($notification['type'] ?? 'info') ?>"></i>
                                        </div>
                                        <div class="notification-content">
                                            <div class="notification-title"><?= htmlspecialchars($notification['title']) ?></div>
                                            <div class="notification-message"><?= htmlspecialchars($notification['message']) ?></div>
                                            <div class="notification-time">
                                                <i data-lucide="clock"></i>
                                                <?= timeAgo($notification['created_at']) ?>
                                            </div>
                                        </div>
                                        <div class="notification-actions">
                                            <?php if (!$notification['is_read']): ?>
                                                <a href="?mark_read=<?= $notification['id'] ?>" class="btn btn-sm btn-secondary" title="Mark as read">
                                                    <i data-lucide="check"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="?delete=<?= $notification['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Delete" onclick="return confirm('Delete this notification?')">
                                                <i data-lucide="trash-2"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        .notification-list {
            display: flex;
            flex-direction: column;
            gap: 0;
        }
        
        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s;
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }
        
        .notification-item.unread {
            background: rgba(var(--primary-rgb), 0.05);
            border-left: 3px solid var(--primary);
        }
        
        .notification-item:hover {
            background: var(--bg-secondary);
        }
        
        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .notification-icon.info {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .notification-icon.success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }
        
        .notification-icon.warning {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }
        
        .notification-icon.error {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .notification-icon.announcement {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }
        
        .notification-content {
            flex: 1;
            min-width: 0;
        }
        
        .notification-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }
        
        .notification-message {
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        
        .notification-time {
            font-size: 0.75rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .notification-time svg {
            width: 12px;
            height: 12px;
        }
        
        .notification-actions {
            display: flex;
            gap: 0.5rem;
            flex-shrink: 0;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
        }
        
        .empty-state h3 {
            margin-top: 1rem;
            color: var(--text-primary);
        }

        @media (max-width: 576px) {
            .notification-item {
                flex-wrap: wrap;
            }
            
            .notification-actions {
                width: 100%;
                margin-top: 0.5rem;
            }
        }
    </style>

    <?php
    function timeAgo($datetime) {
        $now = new DateTime();
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
        if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
        if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
        if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
        if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
        return 'Just now';
    }
    ?>

    <script>
        lucide.createIcons();
        
        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>
