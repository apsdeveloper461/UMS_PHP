<?php
/**
 * UMS - Librarian Issue Book
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('librarian');

$pageTitle = 'Issue Book';
$currentPage = 'issue';

$message = '';
$error = '';

// Get available books
$stmt = $pdo->query("SELECT * FROM books WHERE available_copies > 0 ORDER BY title");
$availableBooks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get students
$stmt = $pdo->query("
    SELECT u.id, u.first_name, u.last_name, sd.roll_number
    FROM users u
    JOIN student_details sd ON u.id = sd.user_id
    WHERE u.role = 'student'
    ORDER BY u.first_name
");
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle issue
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookId = (int)($_POST['book_id'] ?? 0);
    $studentId = (int)($_POST['student_id'] ?? 0);
    $dueDate = $_POST['due_date'] ?? date('Y-m-d', strtotime('+14 days'));
    
    if (!$bookId || !$studentId) {
        $error = 'Please select both book and student.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Check book availability
            $stmt = $pdo->prepare("SELECT available_copies FROM books WHERE id = ? FOR UPDATE");
            $stmt->execute([$bookId]);
            $book = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($book['available_copies'] < 1) {
                throw new Exception('Book not available.');
            }
            
            // Create issue record
            $stmt = $pdo->prepare("
                INSERT INTO book_issues (book_id, student_id, issued_by, issue_date, due_date, status)
                VALUES (?, ?, ?, CURDATE(), ?, 'issued')
            ");
            $stmt->execute([$bookId, $studentId, $_SESSION['user_id'], $dueDate]);
            
            // Update book availability
            $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
            $stmt->execute([$bookId]);
            
            $pdo->commit();
            $message = 'Book issued successfully!';
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error issuing book: ' . $e->getMessage();
        }
    }
}

// Recent issues by this librarian
$stmt = $pdo->prepare("
    SELECT bi.*, b.title, b.book_code, u.first_name, u.last_name
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    JOIN users u ON bi.student_id = u.id
    WHERE bi.issued_by = ?
    ORDER BY bi.created_at DESC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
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
        .page-header h1 { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 600; }
        .page-header p { margin: 0; color: var(--text-secondary); }
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select, .form-group input { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 8px; font-size: 0.95rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 18px; height: 18px; }
        .btn-primary { background: var(--role-librarian); color: white; }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert.success { background: #dcfce7; color: #166534; }
        .alert.error { background: #fee2e2; color: #dc2626; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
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
                    <h1>Issue Book</h1>
                    <p>Issue a book to a student</p>
                </div>
                
                <?php if ($message): ?><div class="alert success"><?php echo $message; ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>
                
                <div class="card">
                    <div class="card-header"><h3>Issue Form</h3></div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="book_id">Select Book *</label>
                                <select name="book_id" id="book_id" required>
                                    <option value="">Choose a Book</option>
                                    <?php foreach ($availableBooks as $book): ?>
                                        <option value="<?php echo $book['id']; ?>">
                                            <?php echo htmlspecialchars($book['book_code'] . ' - ' . $book['title'] . ' (' . $book['available_copies'] . ' available)'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="student_id">Select Student *</label>
                                <select name="student_id" id="student_id" required>
                                    <option value="">Choose a Student</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?php echo $student['id']; ?>">
                                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['roll_number'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="due_date">Due Date</label>
                                <input type="date" name="due_date" id="due_date" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>">
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i data-lucide="book-down"></i> Issue Book
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header"><h3>My Recent Issues</h3></div>
                    <div class="card-body">
                        <?php if (empty($recentIssues)): ?>
                            <div class="empty-state"><p>No recent issues</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead><tr><th>Book</th><th>Student</th><th>Issue Date</th><th>Due Date</th><th>Status</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($recentIssues as $issue): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($issue['title']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($issue['first_name'] . ' ' . $issue['last_name']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($issue['issue_date'])); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($issue['due_date'])); ?></td>
                                            <td><span class="badge badge-info"><?php echo ucfirst($issue['status']); ?></span></td>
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
