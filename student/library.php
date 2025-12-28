<?php
/**
 * UMS - Student Library View
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');

$pageTitle = 'Library';
$currentPage = 'library';

// Get student's issued books
$stmt = $pdo->prepare("
    SELECT bi.*, b.title, b.author, b.isbn, b.book_code, b.category, b.shelf_location
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    WHERE bi.student_id = ?
    ORDER BY bi.issue_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$issuedBooks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available books in library
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$sql = "SELECT * FROM books WHERE status = 'available' AND available_copies > 0";
$params = [];

if ($search) {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam];
}

if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

$sql .= " ORDER BY title";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$availableBooks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$stmt = $pdo->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Count currently issued books
$currentlyIssued = array_filter($issuedBooks, fn($b) => $b['status'] === 'issued');
$overdueBooks = array_filter($issuedBooks, fn($b) => $b['status'] === 'overdue' || ($b['status'] === 'issued' && strtotime($b['due_date']) < time()));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Student</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card { background: white; border-radius: 12px; padding: 1.25rem; box-shadow: var(--shadow-sm); text-align: center; }
        .stat-card h3 { margin: 0; font-size: 1.75rem; font-weight: 700; }
        .stat-card p { margin: 0.25rem 0 0; font-size: 0.85rem; color: var(--text-secondary); }
        .stat-card.cyan h3 { color: var(--role-student); }
        .stat-card.red h3 { color: #dc2626; }
        .stat-card.green h3 { color: #16a34a; }
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem; }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .search-form { display: flex; gap: 0.75rem; flex-wrap: wrap; }
        .search-form input, .search-form select { padding: 0.5rem 1rem; border: 1px solid var(--border-color); border-radius: 6px; font-size: 0.9rem; }
        .search-form input { width: 200px; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.85rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 16px; height: 16px; }
        .btn-primary { background: var(--role-student); color: white; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: var(--role-student-light); color: var(--role-student); }
        .books-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; }
        .book-card { background: var(--bg-secondary); border-radius: 8px; padding: 1.25rem; }
        .book-card h4 { margin: 0 0 0.5rem; font-size: 1rem; }
        .book-card p { margin: 0 0 0.25rem; font-size: 0.85rem; color: var(--text-secondary); }
        .book-meta { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.75rem; }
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
                    <h1>Library</h1>
                    <p>View issued books and browse library catalog</p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card cyan">
                        <h3><?php echo count($currentlyIssued); ?></h3>
                        <p>Currently Issued</p>
                    </div>
                    <div class="stat-card red">
                        <h3><?php echo count($overdueBooks); ?></h3>
                        <p>Overdue</p>
                    </div>
                    <div class="stat-card green">
                        <h3><?php echo count($issuedBooks) - count($currentlyIssued); ?></h3>
                        <p>Returned</p>
                    </div>
                </div>
                
                <!-- My Issued Books -->
                <div class="card">
                    <div class="card-header"><h3>My Issued Books</h3></div>
                    <div class="card-body">
                        <?php if (empty($issuedBooks)): ?>
                            <div class="empty-state"><p>No books issued yet</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Book</th>
                                            <th>Author</th>
                                            <th>Issue Date</th>
                                            <th>Due Date</th>
                                            <th>Status</th>
                                            <th>Fine</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($issuedBooks as $book): 
                                            $isOverdue = $book['status'] === 'issued' && strtotime($book['due_date']) < time();
                                            $statusClass = match($book['status']) {
                                                'issued' => $isOverdue ? 'badge-danger' : 'badge-info',
                                                'returned' => 'badge-success',
                                                'overdue' => 'badge-danger',
                                                'lost' => 'badge-warning',
                                                default => 'badge-info'
                                            };
                                        ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                                    <br><small><?php echo htmlspecialchars($book['book_code']); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($book['author'] ?? '-'); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($book['issue_date'])); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($book['due_date'])); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $statusClass; ?>">
                                                        <?php echo $isOverdue ? 'Overdue' : ucfirst($book['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $book['fine_amount'] > 0 ? '₹' . number_format($book['fine_amount'], 2) : '-'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Browse Library -->
                <div class="card">
                    <div class="card-header">
                        <h3>Browse Library (<?php echo count($availableBooks); ?> books)</h3>
                        <form method="GET" class="search-form">
                            <input type="text" name="search" placeholder="Search books..." value="<?php echo htmlspecialchars($search); ?>">
                            <select name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary"><i data-lucide="search"></i> Search</button>
                        </form>
                    </div>
                    <div class="card-body">
                        <?php if (empty($availableBooks)): ?>
                            <div class="empty-state"><p>No books found</p></div>
                        <?php else: ?>
                            <div class="books-grid">
                                <?php foreach ($availableBooks as $book): ?>
                                    <div class="book-card">
                                        <h4><?php echo htmlspecialchars($book['title']); ?></h4>
                                        <p><strong>Author:</strong> <?php echo htmlspecialchars($book['author'] ?? 'Unknown'); ?></p>
                                        <p><strong>ISBN:</strong> <?php echo htmlspecialchars($book['isbn'] ?? '-'); ?></p>
                                        <p><strong>Shelf:</strong> <?php echo htmlspecialchars($book['shelf_location'] ?? '-'); ?></p>
                                        <div class="book-meta">
                                            <?php if ($book['category']): ?>
                                                <span class="badge badge-info"><?php echo htmlspecialchars($book['category']); ?></span>
                                            <?php endif; ?>
                                            <span class="badge badge-success"><?php echo $book['available_copies']; ?> available</span>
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
    
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
