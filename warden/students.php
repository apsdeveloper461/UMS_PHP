<?php
/**
 * UMS - Warden Students View
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('warden');

$pageTitle = 'Students';
$currentPage = 'students';

// Get warden's building
$stmt = $pdo->prepare("SELECT * FROM hostel_buildings WHERE warden_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$building = $stmt->fetch(PDO::FETCH_ASSOC);
$buildingId = $building['id'] ?? 0;

// Get students allocated to this building
$stmt = $pdo->prepare("
    SELECT ra.*, sd.roll_number, u.first_name, u.last_name, u.email, c.course_name,
           hr.room_number, hr.floor_number, hr.room_type
    FROM room_allocations ra
    JOIN users u ON ra.student_id = u.id
    LEFT JOIN student_details sd ON ra.student_id = sd.user_id
    LEFT JOIN courses c ON sd.course_id = c.id
    JOIN hostel_rooms hr ON ra.room_id = hr.id
    WHERE hr.building_id = ? AND ra.status = 'active'
    ORDER BY hr.room_number, u.first_name
");
$stmt->execute([$buildingId]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$search = $_GET['search'] ?? '';
if ($search) {
    $students = array_filter($students, function($s) use ($search) {
        $searchLower = strtolower($search);
        return str_contains(strtolower($s['first_name'] ?? ''), $searchLower) ||
               str_contains(strtolower($s['last_name'] ?? ''), $searchLower) ||
               str_contains(strtolower($s['roll_number'] ?? ''), $searchLower) ||
               str_contains(strtolower($s['room_number'] ?? ''), $searchLower);
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Warden</title>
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
        .btn-primary { background: var(--role-warden); color: white; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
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
                    <h1>Hostel Students</h1>
                    <p>Students allocated to <?php echo htmlspecialchars($building['building_name'] ?? 'your building'); ?></p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Allocated Students (<?php echo count($students); ?>)</h3>
                        <form method="GET" class="search-form">
                            <input type="text" name="search" placeholder="Search by name, roll, room..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-primary"><i data-lucide="search"></i></button>
                        </form>
                    </div>
                    <div class="card-body">
                        <?php if (empty($students)): ?>
                            <div class="empty-state"><p>No students allocated to this building yet</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Name</th>
                                            <th>Roll Number</th>
                                            <th>Room</th>
                                            <th>Floor</th>
                                            <th>Course</th>
                                            <th>Allocated On</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $index => $student): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo htmlspecialchars(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')); ?></strong></td>
                                            <td><?php echo htmlspecialchars($student['roll_number'] ?? '-'); ?></td>
                                            <td><span class="badge" style="background: var(--role-warden-light); color: var(--role-warden);"><?php echo htmlspecialchars($student['room_number']); ?></span></td>
                                            <td>Floor <?php echo $student['floor_number']; ?></td>
                                            <td><?php echo htmlspecialchars($student['course_name'] ?? '-'); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($student['allocation_date'])); ?></td>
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
