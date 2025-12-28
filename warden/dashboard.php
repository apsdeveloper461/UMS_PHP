<?php
/**
 * UMS - Warden Dashboard
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('warden');

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

// Get warden's assigned building
$stmt = $pdo->prepare("
    SELECT hb.* FROM hostel_buildings hb WHERE hb.warden_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$building = $stmt->fetch(PDO::FETCH_ASSOC);

$buildingId = $building['id'] ?? 0;

// Get room stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_rooms,
        SUM(capacity) as total_capacity,
        SUM(occupied) as total_occupied,
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available_rooms,
        SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance_rooms
    FROM hostel_rooms WHERE building_id = ?
");
$stmt->execute([$buildingId]);
$roomStats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent allocations (simplified - you can expand based on your allocation table)
$stmt = $pdo->prepare("
    SELECT hr.*, hb.building_name
    FROM hostel_rooms hr
    JOIN hostel_buildings hb ON hr.building_id = hb.id
    WHERE hr.building_id = ? AND hr.occupied > 0
    ORDER BY hr.updated_at DESC
    LIMIT 5
");
$stmt->execute([$buildingId]);
$recentAllocations = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        .page-header h1 { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 600; color: var(--text-primary); }
        .page-header p { margin: 0; color: var(--text-secondary); }
        
        /* Stats Grid - Faculty Design */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem; }
        .stat-card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: var(--shadow-sm); display: flex; align-items: flex-start; gap: 1rem; }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .stat-icon svg { width: 24px; height: 24px; }
        .stat-icon.primary { background: var(--role-warden-light); color: var(--role-warden); }
        .stat-icon.success { background: rgba(34, 197, 94, 0.1); color: #16a34a; }
        .stat-icon.warning { background: rgba(234, 179, 8, 0.1); color: #ca8a04; }
        .stat-icon.info { background: rgba(59, 130, 246, 0.1); color: #2563eb; }
        .stat-content { flex: 1; }
        .stat-label { font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.25rem; }
        .stat-value { font-size: 1.75rem; font-weight: 700; color: var(--text-primary); }
        .stat-change { font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem; }
        
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .info-item label { display: block; font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 0.25rem; }
        .info-item span { font-weight: 500; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; color: var(--text-secondary); }
        .badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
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
                    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
                    <p>Hostel Warden - <?php echo htmlspecialchars($building['building_name'] ?? 'Not Assigned'); ?></p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary"><i data-lucide="door-open"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Total Rooms</div>
                            <div class="stat-value"><?php echo $roomStats['total_rooms'] ?? 0; ?></div>
                            <div class="stat-change">In your building</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success"><i data-lucide="users"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Occupied Beds</div>
                            <div class="stat-value"><?php echo $roomStats['total_occupied'] ?? 0; ?></div>
                            <div class="stat-change">of <?php echo $roomStats['total_capacity'] ?? 0; ?> total capacity</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon info"><i data-lucide="bed"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Available Beds</div>
                            <div class="stat-value"><?php echo ($roomStats['total_capacity'] ?? 0) - ($roomStats['total_occupied'] ?? 0); ?></div>
                            <div class="stat-change">Ready for allocation</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon warning"><i data-lucide="wrench"></i></div>
                        <div class="stat-content">
                            <div class="stat-label">Maintenance</div>
                            <div class="stat-value"><?php echo $roomStats['maintenance_rooms'] ?? 0; ?></div>
                            <div class="stat-change">Rooms under repair</div>
                        </div>
                    </div>
                </div>
                
                <?php if ($building): ?>
                <div class="card">
                    <div class="card-header"><h3>Building Information</h3></div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Building Name</label>
                                <span><?php echo htmlspecialchars($building['building_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Building Code</label>
                                <span><?php echo htmlspecialchars($building['building_code']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Hostel Type</label>
                                <span><?php echo ucfirst($building['hostel_type']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Total Floors</label>
                                <span><?php echo $building['total_floors']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header"><h3>Recent Room Activity</h3></div>
                    <div class="card-body">
                        <?php if (empty($recentAllocations)): ?>
                            <div class="empty-state"><p>No recent activity</p></div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr><th>Room</th><th>Type</th><th>Occupied</th><th>Capacity</th><th>Status</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentAllocations as $room): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($room['room_number']); ?></strong></td>
                                            <td><?php echo ucfirst($room['room_type']); ?></td>
                                            <td><?php echo $room['occupied']; ?></td>
                                            <td><?php echo $room['capacity']; ?></td>
                                            <td><span class="badge <?php echo $room['status'] === 'available' ? 'badge-success' : 'badge-warning'; ?>"><?php echo ucfirst($room['status']); ?></span></td>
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
