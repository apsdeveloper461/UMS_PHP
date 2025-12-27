<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('librarian');

// Get all library members (students and faculty with library cards)
$stmt = $pdo->query("
    SELECT 
        u.user_id, u.first_name, u.last_name, u.email, u.phone, u.role,
        lc.card_id, lc.card_number, lc.issue_date, lc.expiry_date, lc.status as card_status,
        s.roll_number,
        (SELECT COUNT(*) FROM book_issues bi WHERE bi.user_id = u.user_id AND bi.status = 'issued') as books_issued
    FROM users u
    LEFT JOIN library_cards lc ON u.user_id = lc.user_id
    LEFT JOIN students s ON u.user_id = s.user_id
    WHERE u.role IN ('student', 'faculty') AND u.status = 'active'
    ORDER BY u.first_name, u.last_name
");
$members = $stmt->fetchAll();

$search = $_GET['search'] ?? '';
$filter_role = $_GET['role'] ?? '';
$filter_card = $_GET['card_status'] ?? '';

// Apply filters
if ($search) {
    $members = array_filter($members, function($m) use ($search) {
        $search_lower = strtolower($search);
        return strpos(strtolower($m['first_name'] . ' ' . $m['last_name']), $search_lower) !== false ||
               strpos(strtolower($m['email']), $search_lower) !== false ||
               strpos(strtolower($m['roll_number'] ?? ''), $search_lower) !== false ||
               strpos(strtolower($m['card_number'] ?? ''), $search_lower) !== false;
    });
}

if ($filter_role) {
    $members = array_filter($members, fn($m) => $m['role'] === $filter_role);
}

if ($filter_card === 'has_card') {
    $members = array_filter($members, fn($m) => $m['card_id'] !== null);
} elseif ($filter_card === 'no_card') {
    $members = array_filter($members, fn($m) => $m['card_id'] === null);
}

// Handle library card issuance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_card'])) {
    $user_id = $_POST['user_id'];
    
    try {
        // Check if user already has a card
        $stmt = $pdo->prepare("SELECT card_id FROM library_cards WHERE user_id = ?");
        $stmt->execute([$user_id]);
        if ($stmt->fetch()) {
            $error = "User already has a library card.";
        } else {
            // Generate card number
            $card_number = 'LIB' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            $stmt = $pdo->prepare("
                INSERT INTO library_cards (user_id, card_number, issue_date, expiry_date, status)
                VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'active')
            ");
            $stmt->execute([$user_id, $card_number]);
            
            $success = "Library card issued successfully! Card Number: " . $card_number;
            
            // Refresh members list
            header("Location: members.php?success=1");
            exit;
        }
    } catch (Exception $e) {
        $error = "Error issuing card: " . $e->getMessage();
    }
}

// Handle card status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_card_status'])) {
    $card_id = $_POST['card_id'];
    $new_status = $_POST['card_status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE library_cards SET status = ? WHERE card_id = ?");
        $stmt->execute([$new_status, $card_id]);
        $success = "Card status updated successfully!";
        header("Location: members.php?success=1");
        exit;
    } catch (Exception $e) {
        $error = "Error updating card status: " . $e->getMessage();
    }
}

// Stats
$total_members = count($members);
$with_cards = count(array_filter($members, fn($m) => $m['card_id'] !== null));
$active_cards = count(array_filter($members, fn($m) => $m['card_status'] === 'active'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Members - UMS</title>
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
                    <span class="logo-text">UMS</span>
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
                        <a href="books.php">
                            <i data-lucide="book"></i>
                            <span>Books</span>
                        </a>
                    </li>
                    <li>
                        <a href="issue.php">
                            <i data-lucide="book-plus"></i>
                            <span>Issue Book</span>
                        </a>
                    </li>
                    <li>
                        <a href="returns.php">
                            <i data-lucide="book-minus"></i>
                            <span>Returns</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="members.php">
                            <i data-lucide="users"></i>
                            <span>Members</span>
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
                        <h1>Library Members</h1>
                        <p class="text-muted">Manage library cards and members</p>
                    </div>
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
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-4 gap-4 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--primary-100); color: var(--primary);">
                            <i data-lucide="users"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_members ?></span>
                            <span class="stat-label">Total Members</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--success-100); color: var(--success);">
                            <i data-lucide="credit-card"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $with_cards ?></span>
                            <span class="stat-label">With Cards</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--warning-100); color: var(--warning);">
                            <i data-lucide="check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $active_cards ?></span>
                            <span class="stat-label">Active Cards</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--error-100); color: var(--error);">
                            <i data-lucide="x-circle"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_members - $with_cards ?></span>
                            <span class="stat-label">Without Cards</span>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="flex gap-4 flex-wrap items-end">
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-input" 
                                       placeholder="Name, Email, Roll No, Card No..." 
                                       value="<?= htmlspecialchars($search) ?>">
                            </div>
                            <div class="form-group mb-0" style="min-width: 150px;">
                                <label class="form-label">Role</label>
                                <select name="role" class="form-select">
                                    <option value="">All Roles</option>
                                    <option value="student" <?= $filter_role === 'student' ? 'selected' : '' ?>>Student</option>
                                    <option value="faculty" <?= $filter_role === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                                </select>
                            </div>
                            <div class="form-group mb-0" style="min-width: 150px;">
                                <label class="form-label">Card Status</label>
                                <select name="card_status" class="form-select">
                                    <option value="">All</option>
                                    <option value="has_card" <?= $filter_card === 'has_card' ? 'selected' : '' ?>>Has Card</option>
                                    <option value="no_card" <?= $filter_card === 'no_card' ? 'selected' : '' ?>>No Card</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i data-lucide="search"></i>
                                Filter
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Members Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Members List</h3>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($members)): ?>
                        <div class="empty-state p-6">
                            <i data-lucide="users" style="width: 48px; height: 48px;"></i>
                            <h3>No Members Found</h3>
                            <p class="text-muted">No members match your search criteria.</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th>Role</th>
                                        <th>Card Number</th>
                                        <th>Card Status</th>
                                        <th>Books Issued</th>
                                        <th>Expiry</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($members as $member): ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar-sm">
                                                    <?= strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <span class="user-name"><?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></span>
                                                    <span class="user-email"><?= htmlspecialchars($member['roll_number'] ?? $member['email']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= $member['role'] === 'student' ? 'primary' : 'secondary' ?>">
                                                <?= ucfirst($member['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($member['card_number']): ?>
                                            <code><?= htmlspecialchars($member['card_number']) ?></code>
                                            <?php else: ?>
                                            <span class="text-muted">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($member['card_status']): ?>
                                            <span class="badge badge-<?= $member['card_status'] === 'active' ? 'success' : ($member['card_status'] === 'suspended' ? 'warning' : 'danger') ?>">
                                                <?= ucfirst($member['card_status']) ?>
                                            </span>
                                            <?php else: ?>
                                            <span class="badge badge-secondary">No Card</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="<?= $member['books_issued'] > 0 ? 'font-semibold' : 'text-muted' ?>">
                                                <?= $member['books_issued'] ?> books
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($member['expiry_date']): ?>
                                            <?php 
                                            $expiry = new DateTime($member['expiry_date']);
                                            $today = new DateTime();
                                            $is_expired = $expiry < $today;
                                            ?>
                                            <span class="<?= $is_expired ? 'text-danger' : '' ?>">
                                                <?= date('M d, Y', strtotime($member['expiry_date'])) ?>
                                            </span>
                                            <?php else: ?>
                                            <span class="text-muted">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($member['card_id']): ?>
                                            <button class="btn btn-sm btn-secondary" 
                                                    onclick="openStatusModal(<?= $member['card_id'] ?>, '<?= $member['card_status'] ?>')">
                                                <i data-lucide="edit-2"></i>
                                                Status
                                            </button>
                                            <?php else: ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="user_id" value="<?= $member['user_id'] ?>">
                                                <button type="submit" name="issue_card" class="btn btn-sm btn-primary">
                                                    <i data-lucide="credit-card"></i>
                                                    Issue Card
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </td>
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
    
    <!-- Status Modal -->
    <div class="modal-overlay" id="statusModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Update Card Status</h3>
                <button class="modal-close" onclick="closeModal('statusModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="card_id" id="statusCardId">
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="card_status" id="statusSelect" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                            <option value="expired">Expired</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('statusModal')">Cancel</button>
                    <button type="submit" name="update_card_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
        .user-info {
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
        }
        
        .user-avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: var(--radius-full);
            background: linear-gradient(135deg, var(--primary), var(--primary-600));
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-xs);
            font-weight: var(--font-semibold);
            flex-shrink: 0;
        }
        
        .user-info .user-name {
            display: block;
            font-weight: var(--font-medium);
        }
        
        .user-info .user-email {
            display: block;
            font-size: var(--text-xs);
            color: var(--text-muted);
        }
        
        code {
            padding: var(--spacing-1) var(--spacing-2);
            background: var(--bg-secondary);
            border-radius: var(--radius-default);
            font-family: monospace;
            font-size: var(--text-sm);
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
        
        // Status modal
        function openStatusModal(cardId, currentStatus) {
            document.getElementById('statusCardId').value = cardId;
            document.getElementById('statusSelect').value = currentStatus;
            openModal('statusModal');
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
