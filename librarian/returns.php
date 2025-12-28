<?php
/**
 * UMS - Librarian Returns
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('librarian');

$pageTitle = 'Returns';
$currentPage = 'returns';

$message = '';
$error = '';

// Handle return
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issueId = (int)($_POST['issue_id'] ?? 0);
    $fineAmount = (float)($_POST['fine_amount'] ?? 0);
    
    try {
        $pdo->beginTransaction();
        
        // Get issue details
        $stmt = $pdo->prepare("SELECT * FROM book_issues WHERE id = ? AND status = 'issued'");
        $stmt->execute([$issueId]);
        $issue = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$issue) {
            throw new Exception('Invalid issue record.');
        }
        
        // Update issue record
        $stmt = $pdo->prepare("UPDATE book_issues SET status = 'returned', return_date = CURDATE(), fine_amount = ? WHERE id = ?");
        $stmt->execute([$fineAmount, $issueId]);
        
        // Update book availability
        $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
        $stmt->execute([$issue['book_id']]);
        
        $pdo->commit();
        $message = 'Book returned successfully!';
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Error processing return: ' . $e->getMessage();
    }
}

// Get issued books (pending returns)
$stmt = $pdo->query("
    SELECT bi.*, b.title, b.book_code, u.first_name, u.last_name, sd.roll_number
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    JOIN users u ON bi.student_id = u.id
    LEFT JOIN student_details sd ON u.id = sd.user_id
    WHERE bi.status = 'issued'
    ORDER BY bi.due_date ASC
");
$issuedBooks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate fine (example: ₹5 per day after due date)
$finePerDay = 5;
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
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.85rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 16px; height: 16px; }
        .btn-primary { background: var(--role-librarian); color: white; }
        .btn-sm { padding: 0.375rem 0.75rem; font-size: 0.8rem; }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert.success { background: #dcfce7; color: #166534; }
        .alert.error { background: #fee2e2; color: #dc2626; }
        .empty-state { text-align: center; padding: 2rem; color: var(--text-secondary); }
        .fine-input { width: 80px; padding: 0.25rem 0.5rem; border: 1px solid var(--border-color); border-radius: 4px; }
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
                    <h1>Book Returns</h1>
                    <p>Process book returns and calculate fines</p>
                </div>
                
                <?php if ($message): ?><div class="alert success"><?php echo $message; ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>
                
                <div class="card">
                    <div class="card-header"><h3>Pending Returns (<?php echo count($issuedBooks); ?>)</h3></div>
                    <div class="card-body">
                        <?php if (empty($issuedBooks)): ?>
                            <div class="empty-state"><p>No pending returns</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Book</th>
                                            <th>Student</th>
                                            <th>Issue Date</th>
                                            <th>Due Date</th>
                                            <th>Status</th>
                                            <th>Fine (₹)</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($issuedBooks as $issue): 
                                            $dueDate = strtotime($issue['due_date']);
                                            $today = strtotime('today');
                                            $isOverdue = $today > $dueDate;
                                            $daysOverdue = $isOverdue ? ceil(($today - $dueDate) / 86400) : 0;
                                            $calculatedFine = $daysOverdue * $finePerDay;
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($issue['title']); ?></strong>
                                                <br><small><?php echo $issue['book_code']; ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($issue['first_name'] . ' ' . $issue['last_name']); ?><br><small><?php echo $issue['roll_number']; ?></small></td>
                                            <td><?php echo date('M d, Y', strtotime($issue['issue_date'])); ?></td>
                                            <td><?php echo date('M d, Y', $dueDate); ?></td>
                                            <td>
                                                <?php if ($isOverdue): ?>
                                                    <span class="badge badge-danger"><?php echo $daysOverdue; ?> days overdue</span>
                                                <?php else: ?>
                                                    <span class="badge badge-success">On time</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <form method="POST" style="display: inline;" id="form-<?php echo $issue['id']; ?>">
                                                    <input type="hidden" name="issue_id" value="<?php echo $issue['id']; ?>">
                                                    <input type="number" name="fine_amount" class="fine-input" value="<?php echo $calculatedFine; ?>" min="0" step="1">
                                                </form>
                                            </td>
                                            <td>
                                                <button type="submit" form="form-<?php echo $issue['id']; ?>" class="btn btn-primary btn-sm">
                                                    <i data-lucide="check"></i> Return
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
    <script>lucide.createIcons();</script>
</body>
</html>
