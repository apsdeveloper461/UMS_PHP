<?php
/**
 * UMS - Warden Rooms Management
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('warden');

$pageTitle = 'Rooms';
$currentPage = 'rooms';

$message = '';
$error = '';

// Get warden's building
$stmt = $pdo->prepare("SELECT * FROM hostel_buildings WHERE warden_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$building = $stmt->fetch(PDO::FETCH_ASSOC);
$buildingId = $building['id'] ?? 0;

// Handle room update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        
        try {
            $stmt = $pdo->prepare("UPDATE hostel_rooms SET status = ? WHERE id = ? AND building_id = ?");
            $stmt->execute([$status, $roomId, $buildingId]);
            $message = 'Room status updated successfully!';
        } catch (PDOException $e) {
            $error = 'Error updating room status.';
        }
    }
}

// Get rooms
$stmt = $pdo->prepare("
    SELECT hr.* FROM hostel_rooms hr
    WHERE hr.building_id = ?
    ORDER BY hr.floor_number, hr.room_number
");
$stmt->execute([$buildingId]);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filter
$filterFloor = $_GET['floor'] ?? '';
$filterStatus = $_GET['status'] ?? '';

if ($filterFloor !== '') {
    $rooms = array_filter($rooms, fn($r) => $r['floor_number'] == $filterFloor);
}
if ($filterStatus) {
    $rooms = array_filter($rooms, fn($r) => $r['status'] === $filterStatus);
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
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .page-header h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem; }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .filter-form { display: flex; gap: 0.75rem; flex-wrap: wrap; }
        .filter-form select { padding: 0.5rem 1rem; border: 1px solid var(--border-color); border-radius: 6px; font-size: 0.9rem; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.85rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 16px; height: 16px; }
        .btn-primary { background: var(--role-warden); color: white; }
        .btn-sm { padding: 0.375rem 0.75rem; font-size: 0.8rem; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-info { background: var(--role-warden-light); color: var(--role-warden); }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert.success { background: #dcfce7; color: #166534; }
        .alert.error { background: #fee2e2; color: #dc2626; }
        .empty-state { text-align: center; padding: 2rem; color: var(--text-secondary); }
        .progress-bar { height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden; width: 80px; }
        .progress-fill { height: 100%; background: var(--role-warden); }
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
                    <h1>Rooms Management</h1>
                    <a href="add-room.php" class="btn btn-primary"><i data-lucide="plus"></i> Add Room</a>
                </div>
                
                <?php if ($message): ?><div class="alert success"><?php echo $message; ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3>All Rooms (<?php echo count($rooms); ?>)</h3>
                        <form method="GET" class="filter-form">
                            <select name="floor" onchange="this.form.submit()">
                                <option value="">All Floors</option>
                                <?php for ($i = 0; $i <= ($building['total_floors'] ?? 5); $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($filterFloor !== '' && $filterFloor == $i) ? 'selected' : ''; ?>>Floor <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="status" onchange="this.form.submit()">
                                <option value="">All Status</option>
                                <option value="available" <?php echo ($filterStatus === 'available') ? 'selected' : ''; ?>>Available</option>
                                <option value="occupied" <?php echo ($filterStatus === 'occupied') ? 'selected' : ''; ?>>Occupied</option>
                                <option value="maintenance" <?php echo ($filterStatus === 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                            </select>
                        </form>
                    </div>
                    <div class="card-body">
                        <?php if (empty($rooms)): ?>
                            <div class="empty-state"><p>No rooms found</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Room No</th>
                                            <th>Floor</th>
                                            <th>Type</th>
                                            <th>Occupancy</th>
                                            <th>Rent</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rooms as $room): 
                                            $occupancyPercent = $room['capacity'] > 0 ? round(($room['occupied'] / $room['capacity']) * 100) : 0;
                                        ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($room['room_number']); ?></strong></td>
                                            <td>Floor <?php echo $room['floor_number']; ?></td>
                                            <td><span class="badge badge-info"><?php echo ucfirst($room['room_type']); ?></span></td>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                                    <?php echo $room['occupied']; ?>/<?php echo $room['capacity']; ?>
                                                    <div class="progress-bar">
                                                        <div class="progress-fill" style="width: <?php echo $occupancyPercent; ?>%;"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>₹<?php echo number_format($room['rent_per_month'] ?? 0); ?></td>
                                            <td>
                                                <?php
                                                $statusClass = match($room['status']) {
                                                    'available' => 'badge-success',
                                                    'occupied' => 'badge-info',
                                                    'maintenance' => 'badge-warning',
                                                    default => 'badge-info'
                                                };
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($room['status']); ?></span>
                                            </td>
                                            <td>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                                    <select name="status" onchange="this.form.submit()" class="btn btn-sm">
                                                        <option value="available" <?php echo $room['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                                                        <option value="occupied" <?php echo $room['status'] === 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                                        <option value="maintenance" <?php echo $room['status'] === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                                    </select>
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
    <script>lucide.createIcons();</script>
</body>
</html>
