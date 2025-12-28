<?php
/**
 * UMS - Librarian Members View
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('librarian');

$pageTitle = 'Members';
$currentPage = 'members';

$search = $_GET['search'] ?? '';

// Get students with their book issue stats
$sql = "
    SELECT u.id, u.first_name, u.last_name, u.email, sd.roll_number, c.course_name,
           (SELECT COUNT(*) FROM book_issues bi WHERE bi.student_id = u.id AND bi.status = 'issued') as current_issues,
           (SELECT COUNT(*) FROM book_issues bi WHERE bi.student_id = u.id) as total_issues
    FROM users u
    JOIN student_details sd ON u.id = sd.user_id
    LEFT JOIN courses c ON sd.course_id = c.id
    WHERE u.role = 'student'
";

$params = [];
if ($search) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR sd.roll_number LIKE ?)";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam];
}

$sql .= " ORDER BY u.first_name, u.last_name LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem; }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .search-form { display: flex; gap: 0.5rem; }
        .search-form input { padding: 0.5rem 1rem; border: 1px solid var(--border-color); border-radius: 6px; font-size: 0.9rem; width: 200px; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.85rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 16px; height: 16px; }
        .btn-primary { background: var(--role-librarian); color: white; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-info { background: var(--role-librarian-light); color: var(--role-librarian); }
        .badge-success { background: #dcfce7; color: #166534; }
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
                    <h1>Library Members</h1>
                    <p>View students and their borrowing history</p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>All Members (<?php echo count($members); ?>)</h3>
                        <form method="GET" class="search-form">
                            <input type="text" name="search" placeholder="Search by name or roll..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-primary"><i data-lucide="search"></i></button>
                        </form>
                    </div>
                    <div class="card-body">
                        <?php if (empty($members)): ?>
                            <div class="empty-state"><p>No members found</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Name</th>
                                            <th>Roll Number</th>
                                            <th>Email</th>
                                            <th>Course</th>
                                            <th>Current Issues</th>
                                            <th>Total Issues</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($members as $index => $member): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($member['roll_number'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($member['email']); ?></td>
                                            <td><?php echo htmlspecialchars($member['course_name'] ?? '-'); ?></td>
                                            <td><span class="badge badge-info"><?php echo $member['current_issues']; ?></span></td>
                                            <td><span class="badge badge-success"><?php echo $member['total_issues']; ?></span></td>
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
