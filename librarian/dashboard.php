<?php
/**
 * UMS - Librarian Dashboard
 */

require_once __DIR__ . '/../config/config.php';
requireRole('librarian');

$db = getDB();
$userId = $_SESSION['user_id'];

// Get statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM books");
$totalBooks = $stmt->fetch()['total'];

$stmt = $db->query("SELECT SUM(available_copies) as available FROM books");
$availableBooks = $stmt->fetch()['available'] ?? 0;

$stmt = $db->query("SELECT COUNT(*) as issued FROM book_issues WHERE status = 'issued'");
$issuedBooks = $stmt->fetch()['issued'];

$stmt = $db->query("SELECT COUNT(*) as overdue FROM book_issues WHERE status = 'issued' AND due_date < CURDATE()");
$overdueBooks = $stmt->fetch()['overdue'];

// Get recent issues
$stmt = $db->query("
    SELECT bi.*, b.title, b.author, u.first_name, u.last_name, u.user_id as student_id
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    JOIN users u ON bi.student_id = u.id
    ORDER BY bi.issue_date DESC
    LIMIT 10
");
$recentIssues = $stmt->fetchAll();

// Get overdue books
$stmt = $db->query("
    SELECT bi.*, b.title, u.first_name, u.last_name, u.email,
           DATEDIFF(CURDATE(), bi.due_date) as days_overdue
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    JOIN users u ON bi.student_id = u.id
    WHERE bi.status = 'issued' AND bi.due_date < CURDATE()
    ORDER BY bi.due_date ASC
    LIMIT 5
");
$overdueList = $stmt->fetchAll();

// Get popular books
$stmt = $db->query("
    SELECT b.*, COUNT(bi.id) as issue_count
    FROM books b
    LEFT JOIN book_issues bi ON b.id = bi.book_id
    GROUP BY b.id
    ORDER BY issue_count DESC
    LIMIT 5
");
$popularBooks = $stmt->fetchAll();

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Librarian Dashboard - UMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="sidebar-logo-icon" style="background: linear-gradient(135deg, var(--role-librarian) 0%, #c2410c 100%);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                        </svg>
                    </div>
                    <div class="sidebar-logo-text">
                        <h1>UMS</h1>
                        <span>Library Portal</span>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <a href="dashboard.php" class="nav-item active">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="7" height="9" x="3" y="3" rx="1"/>
                                <rect width="7" height="5" x="14" y="3" rx="1"/>
                                <rect width="7" height="9" x="14" y="12" rx="1"/>
                                <rect width="7" height="5" x="3" y="16" rx="1"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Dashboard</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Book Management</div>
                    <a href="books.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">All Books</span>
                    </a>
                    <a href="add-book.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                                <line x1="12" x2="12" y1="6" y2="14"/>
                                <line x1="8" x2="16" y1="10" y2="10"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Add New Book</span>
                    </a>
                    <a href="categories.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3h7v9H3z"/>
                                <path d="M14 3h7v5h-7z"/>
                                <path d="M14 12h7v9h-7z"/>
                                <path d="M3 16h7v5H3z"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Categories</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Circulation</div>
                    <a href="issue-book.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Issue Book</span>
                    </a>
                    <a href="return-book.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="9 10 4 15 9 20"/>
                                <path d="M20 4v7a4 4 0 0 1-4 4H4"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Return Book</span>
                    </a>
                    <a href="issued-books.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Issued Books</span>
                        <?php if ($overdueBooks > 0): ?>
                        <span class="nav-item-badge"><?php echo $overdueBooks; ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Reports</div>
                    <a href="reports.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3v18h18"/>
                                <path d="m19 9-5 5-4-4-3 3"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Reports</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <img src="../assets/images/default-avatar.png" alt="Librarian" class="sidebar-user-avatar">
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name"><?php echo htmlspecialchars($currentUser['first_name']); ?></div>
                        <div class="sidebar-user-role">Librarian</div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Sidebar Overlay -->
        <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

        <!-- Main Content -->
        <main class="main-content">
            <?php include __DIR__ . '/../includes/components/header.php'; ?>

            <div class="page-content">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="page-header-left">
                        <h1>Library Dashboard</h1>
                        <p>Manage books, issues, and returns</p>
                    </div>
                    <div class="page-header-actions">
                        <a href="add-book.php" class="btn btn-secondary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" x2="12" y1="5" y2="19"/>
                                <line x1="5" x2="19" y1="12" y2="12"/>
                            </svg>
                            Add Book
                        </a>
                        <a href="issue-book.php" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                            </svg>
                            Issue Book
                        </a>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card" style="--stat-color: var(--primary);">
                        <div class="stat-icon primary">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Total Books</div>
                            <div class="stat-value"><?php echo number_format($totalBooks); ?></div>
                            <div class="stat-change">In library catalog</div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--success);">
                        <div class="stat-icon success">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Available</div>
                            <div class="stat-value"><?php echo number_format($availableBooks); ?></div>
                            <div class="stat-change">Ready to issue</div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--warning);">
                        <div class="stat-icon warning">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Currently Issued</div>
                            <div class="stat-value"><?php echo number_format($issuedBooks); ?></div>
                            <div class="stat-change">Books with students</div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--error);">
                        <div class="stat-icon error">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" x2="12" y1="8" y2="12"/>
                                <line x1="12" x2="12.01" y1="16" y2="16"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Overdue</div>
                            <div class="stat-value"><?php echo number_format($overdueBooks); ?></div>
                            <div class="stat-change">Need attention</div>
                        </div>
                    </div>
                </div>

                <!-- Content Grid -->
                <div class="widgets-grid widgets-grid-2">
                    <!-- Overdue Books Alert -->
                    <?php if (!empty($overdueList)): ?>
                    <div class="card widget-full">
                        <div class="card-header" style="background: var(--error-50); border-color: var(--error-100);">
                            <h3 class="card-title" style="color: var(--error-700);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" x2="12" y1="8" y2="12"/>
                                    <line x1="12" x2="12.01" y1="16" y2="16"/>
                                </svg>
                                Overdue Books - Action Required
                            </h3>
                            <a href="issued-books.php?filter=overdue" class="btn btn-danger btn-sm">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Book Title</th>
                                            <th>Student</th>
                                            <th>Due Date</th>
                                            <th>Days Overdue</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($overdueList as $book): ?>
                                        <tr>
                                            <td class="font-medium"><?php echo htmlspecialchars($book['title']); ?></td>
                                            <td>
                                                <div><?php echo htmlspecialchars($book['first_name'] . ' ' . $book['last_name']); ?></div>
                                                <div class="text-sm text-muted"><?php echo htmlspecialchars($book['email']); ?></div>
                                            </td>
                                            <td><?php echo formatDate($book['due_date']); ?></td>
                                            <td>
                                                <span class="badge badge-danger"><?php echo $book['days_overdue']; ?> days</span>
                                            </td>
                                            <td>
                                                <a href="return-book.php?id=<?php echo $book['id']; ?>" class="btn btn-primary btn-sm">Return</a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Recent Issues -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Recent Book Issues</h3>
                            <a href="issued-books.php" class="btn btn-ghost btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="activity-list">
                                <?php foreach (array_slice($recentIssues, 0, 5) as $issue): ?>
                                <div class="activity-item">
                                    <div class="activity-icon <?php echo $issue['status'] === 'returned' ? 'success' : 'warning'; ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                                        </svg>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($issue['title']); ?></div>
                                        <p class="activity-text">
                                            <?php echo $issue['status'] === 'issued' ? 'Issued to' : 'Returned by'; ?>
                                            <?php echo htmlspecialchars($issue['first_name'] . ' ' . $issue['last_name']); ?>
                                        </p>
                                        <span class="activity-time"><?php echo formatDate($issue['issue_date']); ?></span>
                                    </div>
                                    <span class="badge badge-<?php echo $issue['status'] === 'returned' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($issue['status']); ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Popular Books -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Popular Books</h3>
                            <a href="books.php?sort=popular" class="btn btn-ghost btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="activity-list">
                                <?php foreach ($popularBooks as $index => $book): ?>
                                <div class="activity-item">
                                    <div class="activity-icon primary" style="width: 36px; height: 36px; font-weight: bold;">
                                        <?php echo $index + 1; ?>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($book['title']); ?></div>
                                        <p class="activity-text"><?php echo htmlspecialchars($book['author']); ?></p>
                                    </div>
                                    <span class="badge badge-primary"><?php echo $book['issue_count']; ?> issues</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
