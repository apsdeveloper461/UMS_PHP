<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('librarian');

// Get issued books that are not yet returned
$stmt = $pdo->query("
    SELECT 
        bi.*,
        b.title, b.isbn, b.author,
        u.first_name, u.last_name, u.email,
        s.roll_number,
        DATEDIFF(CURDATE(), bi.due_date) as days_overdue
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.book_id
    JOIN users u ON bi.user_id = u.user_id
    LEFT JOIN students s ON u.user_id = s.user_id
    WHERE bi.status = 'issued'
    ORDER BY bi.due_date ASC
");
$issued_books = $stmt->fetchAll();

// Handle return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_book'])) {
    $issue_id = $_POST['issue_id'];
    $fine_amount = $_POST['fine_amount'] ?? 0;
    $fine_paid = isset($_POST['fine_paid']) ? true : false;
    
    try {
        $pdo->beginTransaction();
        
        // Get issue details
        $stmt = $pdo->prepare("SELECT * FROM book_issues WHERE issue_id = ?");
        $stmt->execute([$issue_id]);
        $issue = $stmt->fetch();
        
        if ($issue) {
            // Update issue record
            $stmt = $pdo->prepare("
                UPDATE book_issues 
                SET status = 'returned', 
                    return_date = CURDATE(),
                    fine_amount = ?,
                    fine_paid = ?
                WHERE issue_id = ?
            ");
            $stmt->execute([$fine_amount, $fine_paid ? 1 : 0, $issue_id]);
            
            // Update book available copies
            $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE book_id = ?");
            $stmt->execute([$issue['book_id']]);
            
            $pdo->commit();
            $success = "Book returned successfully!";
            
            // Refresh issued books list
            $stmt = $pdo->query("
                SELECT 
                    bi.*,
                    b.title, b.isbn, b.author,
                    u.first_name, u.last_name, u.email,
                    s.roll_number,
                    DATEDIFF(CURDATE(), bi.due_date) as days_overdue
                FROM book_issues bi
                JOIN books b ON bi.book_id = b.book_id
                JOIN users u ON bi.user_id = u.user_id
                LEFT JOIN students s ON u.user_id = s.user_id
                WHERE bi.status = 'issued'
                ORDER BY bi.due_date ASC
            ");
            $issued_books = $stmt->fetchAll();
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error processing return: " . $e->getMessage();
    }
}

// Fine per day (configurable)
$fine_per_day = 5; // Rs. 5 per day
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Returns - UMS</title>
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
                    <li class="active">
                        <a href="returns.php">
                            <i data-lucide="book-minus"></i>
                            <span>Returns</span>
                        </a>
                    </li>
                    <li>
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
                        <h1>Book Returns</h1>
                        <p class="text-muted">Process book returns and fines</p>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i data-lucide="check-circle"></i>
                    <?= $success ?>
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
                    <?php
                    $total_issued = count($issued_books);
                    $overdue = array_filter($issued_books, fn($b) => $b['days_overdue'] > 0);
                    $overdue_count = count($overdue);
                    $total_fine = array_sum(array_map(fn($b) => max(0, $b['days_overdue']) * $fine_per_day, $issued_books));
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--primary-100); color: var(--primary);">
                            <i data-lucide="book-open"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_issued ?></span>
                            <span class="stat-label">Currently Issued</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--error-100); color: var(--error);">
                            <i data-lucide="alert-triangle"></i>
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
                            <span class="stat-label">Pending Fines</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--success-100); color: var(--success);">
                            <i data-lucide="wallet"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value">₹<?= $fine_per_day ?>/day</span>
                            <span class="stat-label">Fine Rate</span>
                        </div>
                    </div>
                </div>
                
                <!-- Issued Books Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Issued Books</h3>
                        <div class="card-actions">
                            <input type="text" id="searchInput" class="form-input" placeholder="Search..." style="width: 200px;">
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($issued_books)): ?>
                        <div class="empty-state p-6">
                            <i data-lucide="book-check" style="width: 48px; height: 48px;"></i>
                            <h3>No Books to Return</h3>
                            <p class="text-muted">All books have been returned.</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table" id="issuedTable">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Student</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Fine</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($issued_books as $issue): ?>
                                    <?php 
                                    $is_overdue = $issue['days_overdue'] > 0;
                                    $fine = $is_overdue ? $issue['days_overdue'] * $fine_per_day : 0;
                                    ?>
                                    <tr class="<?= $is_overdue ? 'overdue-row' : '' ?>">
                                        <td>
                                            <div class="book-info">
                                                <span class="book-title"><?= htmlspecialchars($issue['title']) ?></span>
                                                <span class="book-meta">ISBN: <?= htmlspecialchars($issue['isbn']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="user-info">
                                                <span class="user-name"><?= htmlspecialchars($issue['first_name'] . ' ' . $issue['last_name']) ?></span>
                                                <span class="user-email"><?= htmlspecialchars($issue['roll_number'] ?? $issue['email']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($issue['issue_date'])) ?></td>
                                        <td>
                                            <span class="<?= $is_overdue ? 'text-danger font-semibold' : '' ?>">
                                                <?= date('M d, Y', strtotime($issue['due_date'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($is_overdue): ?>
                                            <span class="badge badge-danger">
                                                <?= $issue['days_overdue'] ?> days overdue
                                            </span>
                                            <?php else: ?>
                                            <span class="badge badge-success">
                                                <?= abs($issue['days_overdue']) ?> days left
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($fine > 0): ?>
                                            <span class="text-danger font-semibold">₹<?= number_format($fine) ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" 
                                                    onclick="openReturnModal(<?= $issue['issue_id'] ?>, '<?= htmlspecialchars($issue['title']) ?>', '<?= htmlspecialchars($issue['first_name'] . ' ' . $issue['last_name']) ?>', <?= $fine ?>)">
                                                <i data-lucide="corner-down-left"></i>
                                                Return
                                            </button>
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
    
    <!-- Return Modal -->
    <div class="modal-overlay" id="returnModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Process Return</h3>
                <button class="modal-close" onclick="closeModal('returnModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="issue_id" id="returnIssueId">
                    
                    <div class="return-details mb-4">
                        <div class="detail-row">
                            <span class="detail-label">Book:</span>
                            <span class="detail-value" id="returnBookTitle"></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Student:</span>
                            <span class="detail-value" id="returnStudentName"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Fine Amount (₹)</label>
                        <input type="number" name="fine_amount" id="fineAmount" class="form-input" min="0" value="0">
                        <p class="form-hint text-muted">Fine rate: ₹<?= $fine_per_day ?> per day overdue</p>
                    </div>
                    
                    <div class="form-group" id="finePaidGroup" style="display: none;">
                        <label class="checkbox-label">
                            <input type="checkbox" name="fine_paid" value="1">
                            <span>Fine has been paid</span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('returnModal')">Cancel</button>
                    <button type="submit" name="return_book" class="btn btn-primary">
                        <i data-lucide="check"></i>
                        Confirm Return
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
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
        
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: var(--font-medium);
        }
        
        .user-email {
            font-size: var(--text-xs);
            color: var(--text-muted);
        }
        
        .overdue-row {
            background: rgba(239, 68, 68, 0.05);
        }
        
        .return-details {
            background: var(--bg-secondary);
            padding: var(--spacing-4);
            border-radius: var(--radius-lg);
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: var(--spacing-2) 0;
        }
        
        .detail-row:not(:last-child) {
            border-bottom: 1px solid var(--border-light);
        }
        
        .detail-label {
            color: var(--text-muted);
        }
        
        .detail-value {
            font-weight: var(--font-medium);
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
            cursor: pointer;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .form-hint {
            font-size: var(--text-xs);
            margin-top: var(--spacing-1);
        }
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
        
        // Open return modal
        function openReturnModal(issueId, bookTitle, studentName, fine) {
            document.getElementById('returnIssueId').value = issueId;
            document.getElementById('returnBookTitle').textContent = bookTitle;
            document.getElementById('returnStudentName').textContent = studentName;
            document.getElementById('fineAmount').value = fine;
            
            if (fine > 0) {
                document.getElementById('finePaidGroup').style.display = 'block';
            } else {
                document.getElementById('finePaidGroup').style.display = 'none';
            }
            
            openModal('returnModal');
        }
        
        // Fine amount change
        document.getElementById('fineAmount').addEventListener('input', function() {
            const fine = parseFloat(this.value) || 0;
            document.getElementById('finePaidGroup').style.display = fine > 0 ? 'block' : 'none';
        });
        
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const search = this.value.toLowerCase();
            const rows = document.querySelectorAll('#issuedTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(search) ? '' : 'none';
            });
        });
        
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
