<?php
/**
 * UMS - Librarian Issue Book
 */

require_once __DIR__ . '/../config/config.php';
requireRole('librarian');

$db = getDB();
$currentUser = getCurrentUser();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'issue') {
        $bookId = (int)($_POST['book_id'] ?? 0);
        $studentId = (int)($_POST['student_id'] ?? 0);
        $dueDate = $_POST['due_date'] ?? '';
        
        if (!$bookId || !$studentId || !$dueDate) {
            $error = 'Please fill all required fields.';
        } else {
            try {
                // Check book availability
                $stmt = $db->prepare("SELECT * FROM books WHERE id = ? AND available_copies > 0");
                $stmt->execute([$bookId]);
                $book = $stmt->fetch();
                
                if (!$book) {
                    $error = 'Book is not available for issue.';
                } else {
                    // Check if student already has this book
                    $stmt = $db->prepare("SELECT * FROM book_issues WHERE book_id = ? AND student_id = ? AND status = 'issued'");
                    $stmt->execute([$bookId, $studentId]);
                    if ($stmt->fetch()) {
                        $error = 'Student already has this book issued.';
                    } else {
                        $db->beginTransaction();
                        
                        // Create issue record
                        $stmt = $db->prepare("
                            INSERT INTO book_issues (book_id, student_id, issued_by, issue_date, due_date, status)
                            VALUES (?, ?, ?, CURDATE(), ?, 'issued')
                        ");
                        $stmt->execute([$bookId, $studentId, $currentUser['id'], $dueDate]);
                        
                        // Update book available copies
                        $stmt = $db->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
                        $stmt->execute([$bookId]);
                        
                        $db->commit();
                        $message = 'Book issued successfully!';
                    }
                }
            } catch (PDOException $e) {
                $db->rollBack();
                $error = 'Error issuing book: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'return') {
        $issueId = (int)($_POST['issue_id'] ?? 0);
        $fineAmount = (float)($_POST['fine_amount'] ?? 0);
        
        try {
            $db->beginTransaction();
            
            // Get issue details
            $stmt = $db->prepare("SELECT * FROM book_issues WHERE id = ? AND status = 'issued'");
            $stmt->execute([$issueId]);
            $issue = $stmt->fetch();
            
            if ($issue) {
                // Update issue record
                $stmt = $db->prepare("UPDATE book_issues SET status = 'returned', return_date = CURDATE(), fine_amount = ? WHERE id = ?");
                $stmt->execute([$fineAmount, $issueId]);
                
                // Update book available copies
                $stmt = $db->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
                $stmt->execute([$issue['book_id']]);
                
                $db->commit();
                $message = 'Book returned successfully!';
            } else {
                $error = 'Issue record not found.';
            }
        } catch (PDOException $e) {
            $db->rollBack();
            $error = 'Error returning book: ' . $e->getMessage();
        }
    }
}

// Get available books
$stmt = $db->query("SELECT id, book_code, title, author, available_copies FROM books WHERE available_copies > 0 AND status = 'available' ORDER BY title");
$availableBooks = $stmt->fetchAll();

// Get students
$stmt = $db->query("SELECT u.id, u.user_id, u.first_name, u.last_name FROM users u WHERE u.role = 'student' AND u.status = 'active' ORDER BY u.first_name");
$students = $stmt->fetchAll();

// Get current issues
$search = $_GET['search'] ?? '';

$where = "WHERE bi.status = 'issued'";
$params = [];

if ($search) {
    $where .= " AND (b.title LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.user_id LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

$stmt = $db->prepare("
    SELECT bi.*, b.title, b.book_code, u.first_name, u.last_name, u.user_id as student_user_id,
           DATEDIFF(CURDATE(), bi.due_date) as days_overdue
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    JOIN users u ON bi.student_id = u.id
    $where
    ORDER BY bi.due_date ASC
");
$stmt->execute($params);
$currentIssues = $stmt->fetchAll();

// Calculate default due date (14 days from today)
$defaultDueDate = date('Y-m-d', strtotime('+14 days'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue Book - UMS Library</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            max-width: 500px;
            width: 90%;
            box-shadow: var(--shadow-xl);
        }
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-body { padding: 1.5rem; }
        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        .overdue { color: var(--danger); font-weight: 600; }
    </style>
</head>
<body>
    <div class="app-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="sidebar-logo-icon" style="background: linear-gradient(135deg, var(--role-librarian) 0%, #b45309 100%);">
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
                    <a href="dashboard.php" class="nav-item">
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
                    <div class="nav-section-title">Library</div>
                    <a href="books.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Books</span>
                    </a>
                    <a href="issue.php" class="nav-item active">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="12" y1="18" x2="12" y2="12"/>
                                <line x1="9" y1="15" x2="15" y2="15"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Issue Book</span>
                    </a>
                    <a href="returns.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="9 10 4 15 9 20"/>
                                <path d="M20 4v7a4 4 0 0 1-4 4H4"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Returns</span>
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

        <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

        <main class="main-content">
            <?php include __DIR__ . '/../includes/components/header.php'; ?>

            <div class="page-content">
                <div class="page-header">
                    <div class="page-header-left">
                        <h1>Issue Book</h1>
                        <p>Issue books to students</p>
                    </div>
                    <div class="page-header-actions">
                        <button class="btn btn-primary" onclick="openModal('issueModal')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" x2="12" y1="5" y2="19"/>
                                <line x1="5" x2="19" y1="12" y2="12"/>
                            </svg>
                            New Issue
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="stats-grid stats-grid-3">
                    <div class="stat-card">
                        <div class="stat-content">
                            <div class="stat-label">Available Books</div>
                            <div class="stat-value"><?php echo count($availableBooks); ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-content">
                            <div class="stat-label">Currently Issued</div>
                            <div class="stat-value"><?php echo count($currentIssues); ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-content">
                            <div class="stat-label">Overdue Books</div>
                            <div class="stat-value"><?php echo count(array_filter($currentIssues, fn($i) => $i['days_overdue'] > 0)); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Search -->
                <div class="card mt-6">
                    <div class="card-body">
                        <form class="flex gap-4 items-end" method="GET">
                            <div class="form-group mb-0" style="flex: 1;">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-control" placeholder="Book title, student name or ID..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <button type="submit" class="btn btn-primary">Search</button>
                            <a href="issue.php" class="btn btn-secondary">Reset</a>
                        </form>
                    </div>
                </div>

                <!-- Current Issues -->
                <div class="card mt-6">
                    <div class="card-header">
                        <h3 class="card-title">Current Issues</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Student</th>
                                        <th>Issue Date</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($currentIssues as $issue): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <div class="font-medium"><?php echo htmlspecialchars($issue['title']); ?></div>
                                                <div class="text-sm text-muted"><?php echo htmlspecialchars($issue['book_code']); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <div class="font-medium"><?php echo htmlspecialchars($issue['first_name'] . ' ' . $issue['last_name']); ?></div>
                                                <div class="text-sm text-muted"><?php echo htmlspecialchars($issue['student_user_id']); ?></div>
                                            </div>
                                        </td>
                                        <td><?php echo formatDate($issue['issue_date']); ?></td>
                                        <td class="<?php echo $issue['days_overdue'] > 0 ? 'overdue' : ''; ?>">
                                            <?php echo formatDate($issue['due_date']); ?>
                                        </td>
                                        <td>
                                            <?php if ($issue['days_overdue'] > 0): ?>
                                            <span class="badge badge-danger"><?php echo $issue['days_overdue']; ?> days overdue</span>
                                            <?php else: ?>
                                            <span class="badge badge-success">On time</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-primary btn-sm" onclick="returnBook(<?php echo $issue['id']; ?>, <?php echo max(0, $issue['days_overdue'] * 5); ?>)">
                                                Return
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($currentIssues)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-8">No books currently issued</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Issue Modal -->
    <div class="modal" id="issueModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Issue Book</h3>
                <button class="btn btn-ghost btn-sm" onclick="closeModal('issueModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="issue">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Select Book *</label>
                        <select name="book_id" class="form-select" required>
                            <option value="">-- Select Book --</option>
                            <?php foreach ($availableBooks as $book): ?>
                            <option value="<?php echo $book['id']; ?>">
                                <?php echo htmlspecialchars($book['title']); ?> (<?php echo $book['book_code']; ?>) - <?php echo $book['available_copies']; ?> available
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Select Student *</label>
                        <select name="student_id" class="form-select" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['id']; ?>">
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> (<?php echo $student['user_id']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Due Date *</label>
                        <input type="date" name="due_date" class="form-control" required value="<?php echo $defaultDueDate; ?>" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('issueModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Issue Book</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Return Modal -->
    <div class="modal" id="returnModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Return Book</h3>
                <button class="btn btn-ghost btn-sm" onclick="closeModal('returnModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="return">
                <input type="hidden" name="issue_id" id="return_issue_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Fine Amount (Rs.)</label>
                        <input type="number" name="fine_amount" id="return_fine" class="form-control" min="0" step="1" value="0">
                        <small class="text-muted">Fine: Rs. 5 per day overdue</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('returnModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Confirm Return</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
    }

    function openModal(id) {
        document.getElementById(id).classList.add('active');
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
    }

    function returnBook(issueId, suggestedFine) {
        document.getElementById('return_issue_id').value = issueId;
        document.getElementById('return_fine').value = suggestedFine;
        openModal('returnModal');
    }

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('active');
        });
    });
    </script>
</body>
</html>
