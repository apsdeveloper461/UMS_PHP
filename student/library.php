<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('student');

$student_id = $_SESSION['user_id'];

// Get student's library card
$stmt = $pdo->prepare("
    SELECT lc.* FROM library_cards lc
    WHERE lc.user_id = ? AND lc.status = 'active'
");
$stmt->execute([$student_id]);
$library_card = $stmt->fetch();

// Get currently issued books
$stmt = $pdo->prepare("
    SELECT 
        bi.*,
        b.title, b.author, b.isbn, b.category, b.shelf_location,
        DATEDIFF(bi.due_date, CURDATE()) as days_remaining
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.book_id
    WHERE bi.user_id = ? AND bi.status = 'issued'
    ORDER BY bi.due_date ASC
");
$stmt->execute([$student_id]);
$issued_books = $stmt->fetchAll();

// Get history of returned books
$stmt = $pdo->prepare("
    SELECT 
        bi.*,
        b.title, b.author, b.isbn
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.book_id
    WHERE bi.user_id = ? AND bi.status = 'returned'
    ORDER BY bi.return_date DESC
    LIMIT 10
");
$stmt->execute([$student_id]);
$returned_books = $stmt->fetchAll();

// Calculate stats
$total_issued = count($issued_books);
$overdue = array_filter($issued_books, fn($b) => $b['days_remaining'] < 0);
$overdue_count = count($overdue);

// Calculate total fines
$fine_per_day = 5;
$total_fine = 0;
foreach ($issued_books as $book) {
    if ($book['days_remaining'] < 0) {
        $total_fine += abs($book['days_remaining']) * $fine_per_day;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library - UMS</title>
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
                        <a href="attendance.php">
                            <i data-lucide="calendar-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    <li>
                        <a href="marks.php">
                            <i data-lucide="file-text"></i>
                            <span>Marks</span>
                        </a>
                    </li>
                    <li>
                        <a href="notes.php">
                            <i data-lucide="book-open"></i>
                            <span>Notes</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="library.php">
                            <i data-lucide="library"></i>
                            <span>Library</span>
                        </a>
                    </li>
                    <li>
                        <a href="hostel.php">
                            <i data-lucide="home"></i>
                            <span>Hostel</span>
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
                        <h1>Library</h1>
                        <p class="text-muted">View your issued books and library card details</p>
                    </div>
                </div>
                
                <!-- Library Card -->
                <?php if ($library_card): ?>
                <div class="library-card-display mb-4">
                    <div class="library-card-inner">
                        <div class="card-header-row">
                            <div class="library-logo">
                                <i data-lucide="library"></i>
                            </div>
                            <div class="library-name">University Library</div>
                        </div>
                        <div class="card-number"><?= htmlspecialchars($library_card['card_number']) ?></div>
                        <div class="card-details">
                            <div class="card-detail">
                                <span class="label">Member</span>
                                <span class="value"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                            </div>
                            <div class="card-detail">
                                <span class="label">Issued</span>
                                <span class="value"><?= date('M Y', strtotime($library_card['issue_date'])) ?></span>
                            </div>
                            <div class="card-detail">
                                <span class="label">Valid Till</span>
                                <span class="value"><?= date('M Y', strtotime($library_card['expiry_date'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-warning mb-4">
                    <i data-lucide="alert-triangle"></i>
                    You don't have an active library card. Please visit the library to get one issued.
                </div>
                <?php endif; ?>
                
                <!-- Stats -->
                <div class="grid grid-cols-4 gap-4 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--primary-100); color: var(--primary);">
                            <i data-lucide="book-open"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_issued ?></span>
                            <span class="stat-label">Books Issued</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: <?= $overdue_count > 0 ? 'var(--error-100)' : 'var(--success-100)' ?>; color: <?= $overdue_count > 0 ? 'var(--error)' : 'var(--success)' ?>;">
                            <i data-lucide="<?= $overdue_count > 0 ? 'alert-triangle' : 'check-circle' ?>"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $overdue_count ?></span>
                            <span class="stat-label">Overdue</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--warning-100); color: var(--warning);">
                            <i data-lucide="indian-rupee"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value">₹<?= number_format($total_fine) ?></span>
                            <span class="stat-label">Pending Fine</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--secondary-100); color: var(--secondary);">
                            <i data-lucide="book-check"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= count($returned_books) ?></span>
                            <span class="stat-label">Recently Returned</span>
                        </div>
                    </div>
                </div>
                
                <!-- Currently Issued Books -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title">Currently Issued Books</h3>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($issued_books)): ?>
                        <div class="empty-state p-6">
                            <i data-lucide="book" style="width: 48px; height: 48px;"></i>
                            <h3>No Books Issued</h3>
                            <p class="text-muted">You don't have any books issued currently.</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Author</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Location</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($issued_books as $book): ?>
                                    <tr class="<?= $book['days_remaining'] < 0 ? 'overdue-row' : '' ?>">
                                        <td>
                                            <div class="book-info">
                                                <span class="book-title"><?= htmlspecialchars($book['title']) ?></span>
                                                <span class="book-meta">ISBN: <?= htmlspecialchars($book['isbn']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($book['author']) ?></td>
                                        <td><?= date('M d, Y', strtotime($book['issue_date'])) ?></td>
                                        <td class="<?= $book['days_remaining'] < 0 ? 'text-danger font-semibold' : '' ?>">
                                            <?= date('M d, Y', strtotime($book['due_date'])) ?>
                                        </td>
                                        <td>
                                            <?php if ($book['days_remaining'] < 0): ?>
                                            <span class="badge badge-danger">
                                                <?= abs($book['days_remaining']) ?> days overdue
                                            </span>
                                            <?php elseif ($book['days_remaining'] <= 3): ?>
                                            <span class="badge badge-warning">
                                                <?= $book['days_remaining'] ?> days left
                                            </span>
                                            <?php else: ?>
                                            <span class="badge badge-success">
                                                <?= $book['days_remaining'] ?> days left
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-muted"><?= htmlspecialchars($book['shelf_location']) ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Return History -->
                <?php if (!empty($returned_books)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Return History</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Author</th>
                                        <th>Issue Date</th>
                                        <th>Return Date</th>
                                        <th>Fine</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($returned_books as $book): ?>
                                    <tr>
                                        <td>
                                            <span class="font-medium"><?= htmlspecialchars($book['title']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($book['author']) ?></td>
                                        <td><?= date('M d, Y', strtotime($book['issue_date'])) ?></td>
                                        <td><?= date('M d, Y', strtotime($book['return_date'])) ?></td>
                                        <td>
                                            <?php if ($book['fine_amount'] > 0): ?>
                                            <span class="<?= $book['fine_paid'] ? 'text-success' : 'text-danger' ?>">
                                                ₹<?= number_format($book['fine_amount']) ?>
                                                <?= $book['fine_paid'] ? '(Paid)' : '(Unpaid)' ?>
                                            </span>
                                            <?php else: ?>
                                            <span class="text-muted">--</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <style>
        .library-card-display {
            perspective: 1000px;
        }
        
        .library-card-inner {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-700) 100%);
            border-radius: var(--radius-xl);
            padding: var(--spacing-6);
            color: var(--white);
            max-width: 450px;
            box-shadow: var(--shadow-lg);
        }
        
        .card-header-row {
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
            margin-bottom: var(--spacing-4);
        }
        
        .library-logo {
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .library-logo i {
            width: 24px;
            height: 24px;
        }
        
        .library-name {
            font-size: var(--text-lg);
            font-weight: var(--font-bold);
        }
        
        .card-number {
            font-size: var(--text-2xl);
            font-weight: var(--font-bold);
            letter-spacing: 4px;
            margin-bottom: var(--spacing-4);
            font-family: monospace;
        }
        
        .card-details {
            display: flex;
            gap: var(--spacing-6);
        }
        
        .card-detail {
            display: flex;
            flex-direction: column;
        }
        
        .card-detail .label {
            font-size: var(--text-xs);
            opacity: 0.8;
            text-transform: uppercase;
        }
        
        .card-detail .value {
            font-weight: var(--font-semibold);
        }
        
        .book-info {
            display: flex;
            flex-direction: column;
        }
        
        .book-title {
            font-weight: var(--font-medium);
        }
        
        .book-meta {
            font-size: var(--text-xs);
            color: var(--text-muted);
        }
        
        .overdue-row {
            background: rgba(239, 68, 68, 0.05);
        }
    </style>
    
    <script>
        lucide.createIcons();
        
        // Sidebar toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });
    </script>
</body>
</html>
