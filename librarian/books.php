<?php
/**
 * UMS - Librarian Book Management
 */

require_once __DIR__ . '/../config/config.php';
requireRole('librarian');

$db = getDB();
$currentUser = getCurrentUser();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $isbn = trim($_POST['isbn'] ?? '');
        $bookCode = trim($_POST['book_code'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $publisher = trim($_POST['publisher'] ?? '');
        $publicationYear = (int)($_POST['publication_year'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        $totalCopies = (int)($_POST['total_copies'] ?? 1);
        $shelfLocation = trim($_POST['shelf_location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($bookCode) || empty($title)) {
            $error = 'Book code and title are required.';
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO books (isbn, book_code, title, author, publisher, publication_year, category, total_copies, available_copies, shelf_location, description, added_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$isbn ?: null, $bookCode, $title, $author, $publisher, $publicationYear ?: null, $category, $totalCopies, $totalCopies, $shelfLocation, $description, $currentUser['id']]);
                $message = 'Book added successfully!';
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = 'Book code or ISBN already exists.';
                } else {
                    $error = 'Error adding book: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $publisher = trim($_POST['publisher'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $totalCopies = (int)($_POST['total_copies'] ?? 1);
        $shelfLocation = trim($_POST['shelf_location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'available';
        
        try {
            // Get current book data to calculate available copies
            $stmt = $db->prepare("SELECT total_copies, available_copies FROM books WHERE id = ?");
            $stmt->execute([$id]);
            $book = $stmt->fetch();
            
            $issuedCopies = $book['total_copies'] - $book['available_copies'];
            $newAvailable = max(0, $totalCopies - $issuedCopies);
            
            $stmt = $db->prepare("
                UPDATE books SET title = ?, author = ?, publisher = ?, category = ?, 
                total_copies = ?, available_copies = ?, shelf_location = ?, description = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([$title, $author, $publisher, $category, $totalCopies, $newAvailable, $shelfLocation, $description, $status, $id]);
            $message = 'Book updated successfully!';
        } catch (PDOException $e) {
            $error = 'Error updating book: ' . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        try {
            // Check if book has active issues
            $stmt = $db->prepare("SELECT COUNT(*) FROM book_issues WHERE book_id = ? AND status = 'issued'");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'Cannot delete book with active issues.';
            } else {
                $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
                $stmt->execute([$id]);
                $message = 'Book deleted successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error deleting book: ' . $e->getMessage();
        }
    }
}

// Filters
$search = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (title LIKE ? OR author LIKE ? OR book_code LIKE ? OR isbn LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}
if ($categoryFilter) {
    $where .= " AND category = ?";
    $params[] = $categoryFilter;
}
if ($statusFilter) {
    $where .= " AND status = ?";
    $params[] = $statusFilter;
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$countStmt = $db->prepare("SELECT COUNT(*) FROM books $where");
$countStmt->execute($params);
$totalBooks = $countStmt->fetchColumn();
$totalPages = ceil($totalBooks / $perPage);

$stmt = $db->prepare("SELECT * FROM books $where ORDER BY title LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$books = $stmt->fetchAll();

// Get categories
$stmt = $db->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Management - UMS Library</title>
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
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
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
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        @media (max-width: 640px) {
            .form-row { grid-template-columns: 1fr; }
        }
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
                    <a href="books.php" class="nav-item active">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Books</span>
                    </a>
                    <a href="issue.php" class="nav-item">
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
                        <h1>Book Management</h1>
                        <p>Manage library books</p>
                    </div>
                    <div class="page-header-actions">
                        <button class="btn btn-primary" onclick="openModal('createModal')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" x2="12" y1="5" y2="19"/>
                                <line x1="5" x2="19" y1="12" y2="12"/>
                            </svg>
                            Add Book
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="card">
                    <div class="card-body">
                        <form class="flex flex-wrap gap-4 items-end" method="GET">
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-control" placeholder="Title, Author, ISBN..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Category</label>
                                <select name="category" class="form-select">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $categoryFilter === $cat ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="">All Status</option>
                                    <option value="available" <?php echo $statusFilter === 'available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="unavailable" <?php echo $statusFilter === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="books.php" class="btn btn-secondary">Reset</a>
                        </form>
                    </div>
                </div>

                <!-- Books Table -->
                <div class="card mt-6">
                    <div class="card-body p-0">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Code</th>
                                        <th>Category</th>
                                        <th>Copies</th>
                                        <th>Available</th>
                                        <th>Shelf</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($books as $book): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <div class="font-medium"><?php echo htmlspecialchars($book['title']); ?></div>
                                                <div class="text-sm text-muted"><?php echo htmlspecialchars($book['author'] ?: 'Unknown Author'); ?></div>
                                            </div>
                                        </td>
                                        <td><code><?php echo htmlspecialchars($book['book_code']); ?></code></td>
                                        <td>
                                            <?php if ($book['category']): ?>
                                            <span class="badge badge-gray"><?php echo htmlspecialchars($book['category']); ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $book['total_copies']; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $book['available_copies'] > 0 ? 'success' : 'danger'; ?>">
                                                <?php echo $book['available_copies']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($book['shelf_location'] ?: '-'); ?></td>
                                        <td>
                                            <div class="flex gap-2">
                                                <button class="btn btn-ghost btn-sm" onclick="editBook(<?php echo htmlspecialchars(json_encode($book)); ?>)">Edit</button>
                                                <form method="POST" class="inline" onsubmit="return confirm('Delete this book?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo $book['id']; ?>">
                                                    <button type="submit" class="btn btn-ghost btn-sm text-danger">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($books)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-8">No books found</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="flex justify-center mt-6">
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($categoryFilter); ?>&status=<?php echo urlencode($statusFilter); ?>" class="btn btn-secondary btn-sm">Prev</a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($categoryFilter); ?>&status=<?php echo urlencode($statusFilter); ?>" 
                           class="btn btn-<?php echo $i === $page ? 'primary' : 'secondary'; ?> btn-sm"><?php echo $i; ?></a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($categoryFilter); ?>&status=<?php echo urlencode($statusFilter); ?>" class="btn btn-secondary btn-sm">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Create Book Modal -->
    <div class="modal" id="createModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Book</h3>
                <button class="btn btn-ghost btn-sm" onclick="closeModal('createModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Book Code *</label>
                            <input type="text" name="book_code" class="form-control" required placeholder="e.g., BK001">
                        </div>
                        <div class="form-group">
                            <label class="form-label">ISBN</label>
                            <input type="text" name="isbn" class="form-control" placeholder="ISBN-13">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Author</label>
                            <input type="text" name="author" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Publisher</label>
                            <input type="text" name="publisher" class="form-control">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Publication Year</label>
                            <input type="number" name="publication_year" class="form-control" min="1900" max="<?php echo date('Y'); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" placeholder="e.g., Fiction, Science">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Total Copies</label>
                            <input type="number" name="total_copies" class="form-control" value="1" min="1">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Shelf Location</label>
                            <input type="text" name="shelf_location" class="form-control" placeholder="e.g., A-12">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Book</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Book Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Book</h3>
                <button class="btn btn-ghost btn-sm" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" id="edit_title" class="form-control" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Author</label>
                            <input type="text" name="author" id="edit_author" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Publisher</label>
                            <input type="text" name="publisher" id="edit_publisher" class="form-control">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" id="edit_category" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Total Copies</label>
                            <input type="number" name="total_copies" id="edit_total_copies" class="form-control" min="1">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Shelf Location</label>
                            <input type="text" name="shelf_location" id="edit_shelf_location" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="available">Available</option>
                                <option value="unavailable">Unavailable</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Book</button>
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

    function editBook(book) {
        document.getElementById('edit_id').value = book.id;
        document.getElementById('edit_title').value = book.title;
        document.getElementById('edit_author').value = book.author || '';
        document.getElementById('edit_publisher').value = book.publisher || '';
        document.getElementById('edit_category').value = book.category || '';
        document.getElementById('edit_total_copies').value = book.total_copies;
        document.getElementById('edit_shelf_location').value = book.shelf_location || '';
        document.getElementById('edit_description').value = book.description || '';
        document.getElementById('edit_status').value = book.status;
        openModal('editModal');
    }

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('active');
        });
    });
    </script>
</body>
</html>
