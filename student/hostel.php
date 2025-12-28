<?php
/**
 * UMS - Student Hostel View
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');

$pageTitle = 'Hostel';
$currentPage = 'hostel';

// Get student details
$stmt = $pdo->prepare("
    SELECT sd.*, u.first_name, u.last_name
    FROM student_details sd
    JOIN users u ON sd.user_id = u.id
    WHERE sd.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$studentDetails = $stmt->fetch(PDO::FETCH_ASSOC);

// Get hostel buildings
$stmt = $pdo->query("
    SELECT hb.*, 
           (SELECT COUNT(*) FROM hostel_rooms hr WHERE hr.building_id = hb.id) as total_rooms,
           (SELECT SUM(hr.capacity) FROM hostel_rooms hr WHERE hr.building_id = hb.id) as total_capacity,
           (SELECT SUM(hr.occupied) FROM hostel_rooms hr WHERE hr.building_id = hb.id) as total_occupied
    FROM hostel_buildings hb
    WHERE hb.status = 'active'
    ORDER BY hb.building_name
");
$buildings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available rooms
$selectedBuilding = $_GET['building_id'] ?? '';
$rooms = [];

if ($selectedBuilding) {
    $stmt = $pdo->prepare("
        SELECT hr.*, hb.building_name
        FROM hostel_rooms hr
        JOIN hostel_buildings hb ON hr.building_id = hb.id
        WHERE hr.building_id = ? AND hr.status = 'available' AND hr.occupied < hr.capacity
        ORDER BY hr.floor_number, hr.room_number
    ");
    $stmt->execute([$selectedBuilding]);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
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
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .buildings-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; }
        .building-card { background: var(--bg-secondary); border-radius: 8px; padding: 1.25rem; transition: transform 0.2s; }
        .building-card:hover { transform: translateY(-2px); }
        .building-card h4 { margin: 0 0 0.5rem; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem; }
        .building-card p { margin: 0 0 0.25rem; font-size: 0.85rem; color: var(--text-secondary); }
        .building-stats { display: flex; gap: 1rem; margin-top: 0.75rem; }
        .building-stat { text-align: center; }
        .building-stat span { display: block; font-size: 1.25rem; font-weight: 700; color: var(--role-student); }
        .building-stat small { font-size: 0.7rem; color: var(--text-secondary); }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-boys { background: rgba(59, 130, 246, 0.1); color: #2563eb; }
        .badge-girls { background: rgba(236, 72, 153, 0.1); color: #db2777; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-info { background: var(--role-student-light); color: var(--role-student); }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select { width: 100%; max-width: 300px; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.875rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--bg-secondary); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); }
        .empty-state { text-align: center; padding: 2rem; color: var(--text-secondary); }
        .info-box { background: var(--role-student-light); border-radius: 8px; padding: 1rem; margin-bottom: 1rem; }
        .info-box p { margin: 0; font-size: 0.9rem; color: var(--role-student); }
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
                    <h1>Hostel</h1>
                    <p>View hostel buildings and available rooms</p>
                </div>
                
                <div class="info-box">
                    <p><i data-lucide="info" style="width: 16px; height: 16px; display: inline; vertical-align: middle;"></i> 
                    To apply for hostel accommodation, please visit the hostel office with required documents.</p>
                </div>
                
                <!-- Hostel Buildings -->
                <div class="card">
                    <div class="card-header"><h3>Hostel Buildings</h3></div>
                    <div class="card-body">
                        <?php if (empty($buildings)): ?>
                            <div class="empty-state"><p>No hostel buildings available</p></div>
                        <?php else: ?>
                            <div class="buildings-grid">
                                <?php foreach ($buildings as $building): 
                                    $available = ($building['total_capacity'] ?? 0) - ($building['total_occupied'] ?? 0);
                                ?>
                                    <div class="building-card">
                                        <h4>
                                            <i data-lucide="building-2"></i>
                                            <?php echo htmlspecialchars($building['building_name']); ?>
                                        </h4>
                                        <p><strong>Code:</strong> <?php echo htmlspecialchars($building['building_code']); ?></p>
                                        <p><strong>Floors:</strong> <?php echo $building['total_floors']; ?></p>
                                        <div style="margin-top: 0.5rem;">
                                            <span class="badge <?php echo $building['hostel_type'] === 'boys' ? 'badge-boys' : 'badge-girls'; ?>">
                                                <?php echo ucfirst($building['hostel_type']); ?> Hostel
                                            </span>
                                        </div>
                                        <div class="building-stats">
                                            <div class="building-stat">
                                                <span><?php echo $building['total_rooms'] ?? 0; ?></span>
                                                <small>Total Rooms</small>
                                            </div>
                                            <div class="building-stat">
                                                <span><?php echo $building['total_capacity'] ?? 0; ?></span>
                                                <small>Capacity</small>
                                            </div>
                                            <div class="building-stat">
                                                <span><?php echo $available; ?></span>
                                                <small>Available</small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Available Rooms -->
                <div class="card">
                    <div class="card-header"><h3>Available Rooms</h3></div>
                    <div class="card-body">
                        <form method="GET" class="form-group">
                            <label for="building_id">Select Building</label>
                            <select name="building_id" id="building_id" onchange="this.form.submit()">
                                <option value="">Select Building</option>
                                <?php foreach ($buildings as $building): ?>
                                    <option value="<?php echo $building['id']; ?>" <?php echo ($selectedBuilding == $building['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($building['building_name']); ?> (<?php echo ucfirst($building['hostel_type']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        
                        <?php if ($selectedBuilding): ?>
                            <?php if (empty($rooms)): ?>
                                <div class="empty-state"><p>No available rooms in this building</p></div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Room No</th>
                                                <th>Floor</th>
                                                <th>Type</th>
                                                <th>Capacity</th>
                                                <th>Available Beds</th>
                                                <th>Rent/Month</th>
                                                <th>Facilities</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rooms as $room): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($room['room_number']); ?></strong></td>
                                                    <td>Floor <?php echo $room['floor_number']; ?></td>
                                                    <td><span class="badge badge-info"><?php echo ucfirst($room['room_type']); ?></span></td>
                                                    <td><?php echo $room['capacity']; ?></td>
                                                    <td>
                                                        <span class="badge badge-success">
                                                            <?php echo $room['capacity'] - $room['occupied']; ?> beds
                                                        </span>
                                                    </td>
                                                    <td>₹<?php echo number_format($room['rent_per_month'] ?? 0); ?></td>
                                                    <td><?php echo htmlspecialchars($room['facilities'] ?? '-'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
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
