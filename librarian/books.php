<?php
/**
 * UMS - Librarian Books Management
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('librarian');

$pageTitle = 'Books';
$currentPage = 'books';

$message = '';
$error = '';

// Handle add/edit book
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_book') {
        $bookCode = trim($_POST['book_code'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $publisher = trim($_POST['publisher'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $totalCopies = (int)($_POST['total_copies'] ?? 1);
        $shelfLocation = trim($_POST['shelf_location'] ?? '');
        
        if (!$bookCode || !$title) {
            $error = 'Book code and title are required.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO books (book_code, title, author, isbn, publisher, category, total_copies, available_copies, shelf_location, added_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$bookCode, $title, $author, $isbn, $publisher, $category, $totalCopies, $totalCopies, $shelfLocation, $_SESSION['user_id']]);
                $message = 'Book added successfully!';
            } catch (PDOException $e) {
                $error = 'Error adding book. Book code may already exist.';
            }
        }
    }
    
    if ($action === 'delete_book') {
        $bookId = (int)($_POST['book_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
            $stmt->execute([$bookId]);
            $message = 'Book deleted successfully!';
        } catch (PDOException $e) {
            $error = 'Cannot delete book. It may have active issues.';
        }
    }
}

// Get books
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$sql = "SELECT * FROM books WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR book_code LIKE ? OR isbn LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
}

if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

$sql .= " ORDER BY title";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$stmt = $pdo->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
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
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem; }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .filter-form { display: flex; gap: 0.5rem; flex-wrap: wrap; }
        .filter-form input, .filter-form select { padding: 0.5rem 1rem; border: 1px solid var(--border-color); border-radius: 6px; font-size: 0.9rem; }
        .filter-form input { width: 200px; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.85rem; font-weight: 500; cursor: pointer; border: none; text-decoration: none; }
        .btn svg { width: 16px; height: 16px; }
        .btn-primary { background: var(--role-librarian); color: white; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-sm { padding: 0.375rem 0.75rem; font-size: 0.8rem; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-info { background: var(--role-librarian-light); color: var(--role-librarian); }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert.success { background: #dcfce7; color: #166534; }
        .alert.error { background: #fee2e2; color: #dc2626; }
        .modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .modal-overlay.active { display: flex; }
        .modal { background: white; border-radius: 12px; width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .modal-header h3 { margin: 0; }
        .modal-close { background: none; border: none; cursor: pointer; padding: 0.5rem; }
        .modal-body { padding: 1.5rem; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem; border-top: 1px solid var(--border-color); }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .empty-state { text-align: center; padding: 2rem; color: var(--text-secondary); }
        @media (max-width: 992px) { .main-content { margin-left: 0; } .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Books Management</h1>
                    <button class="btn btn-primary" onclick="openModal()"><i data-lucide="plus"></i> Add Book</button>
                </div>
                
                <?php if ($message): ?><div class="alert success"><?php echo $message; ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3>All Books (<?php echo count($books); ?>)</h3>
                        <form method="GET" class="filter-form">
                            <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                            <select name="category" onchange="this.form.submit()">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary"><i data-lucide="search"></i></button>
                        </form>
                    </div>
                    <div class="card-body">
                        <?php if (empty($books)): ?>
                            <div class="empty-state"><p>No books found</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr><th>Code</th><th>Title</th><th>Author</th><th>Category</th><th>Available</th><th>Status</th><th>Actions</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($books as $book): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($book['book_code']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($book['title']); ?></td>
                                            <td><?php echo htmlspecialchars($book['author'] ?? '-'); ?></td>
                                            <td><span class="badge badge-info"><?php echo htmlspecialchars($book['category'] ?? 'N/A'); ?></span></td>
                                            <td><?php echo $book['available_copies']; ?>/<?php echo $book['total_copies']; ?></td>
                                            <td><span class="badge <?php echo $book['available_copies'] > 0 ? 'badge-success' : 'badge-danger'; ?>"><?php echo $book['available_copies'] > 0 ? 'Available' : 'Out of Stock'; ?></span></td>
                                            <td>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this book?');">
                                                    <input type="hidden" name="action" value="delete_book">
                                                    <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm"><i data-lucide="trash-2"></i></button>
                                                </form>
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
    
    <!-- Add Book Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New Book</h3>
                <button class="modal-close" onclick="closeModal()"><i data-lucide="x"></i></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_book">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Book Code *</label>
                            <input type="text" name="book_code" required>
                        </div>
                        <div class="form-group">
                            <label>ISBN</label>
                            <input type="text" name="isbn">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>Author</label>
                        <input type="text" name="author">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Publisher</label>
                            <input type="text" name="publisher">
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <input type="text" name="category">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Copies</label>
                            <input type="number" name="total_copies" value="1" min="1">
                        </div>
                        <div class="form-group">
                            <label>Shelf Location</label>
                            <input type="text" name="shelf_location">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i data-lucide="plus"></i> Add Book</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        lucide.createIcons();
        function openModal() { document.getElementById('addModal').classList.add('active'); }
        function closeModal() { document.getElementById('addModal').classList.remove('active'); }
    </script>
</body>
</html>
