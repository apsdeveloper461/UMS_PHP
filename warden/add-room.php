<?php
/**
 * UMS - Warden Add Room
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('warden');

$pageTitle = 'Add Room';
$currentPage = 'add-room';

$message = '';
$error = '';

// Get warden's building
$stmt = $pdo->prepare("SELECT * FROM hostel_buildings WHERE warden_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$building = $stmt->fetch(PDO::FETCH_ASSOC);
$buildingId = $building['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $buildingId) {
    $roomNumber = trim($_POST['room_number'] ?? '');
    $floorNumber = (int)($_POST['floor_number'] ?? 0);
    $roomType = $_POST['room_type'] ?? 'double';
    $capacity = (int)($_POST['capacity'] ?? 2);
    $rentPerMonth = (float)($_POST['rent_per_month'] ?? 0);
    $facilities = trim($_POST['facilities'] ?? '');
    
    if (!$roomNumber) {
        $error = 'Room number is required.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO hostel_rooms (building_id, room_number, floor_number, room_type, capacity, rent_per_month, facilities)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$buildingId, $roomNumber, $floorNumber, $roomType, $capacity, $rentPerMonth, $facilities]);
            $message = 'Room added successfully!';
        } catch (PDOException $e) {
            $error = 'Error adding room. Room number may already exist.';
        }
    }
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
        .card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 8px; font-size: 0.95rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 18px; height: 18px; }
        .btn-primary { background: var(--role-warden); color: white; }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .alert.success { background: #dcfce7; color: #166534; }
        .alert.error { background: #fee2e2; color: #dc2626; }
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
                    <h1>Add New Room</h1>
                    <p>Add a room to <?php echo htmlspecialchars($building['building_name'] ?? 'your building'); ?></p>
                </div>
                
                <?php if ($message): ?><div class="alert success"><?php echo $message; ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>
                
                <div class="card">
                    <div class="card-header"><h3>Room Details</h3></div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="room_number">Room Number *</label>
                                    <input type="text" name="room_number" id="room_number" required placeholder="e.g., 101">
                                </div>
                                <div class="form-group">
                                    <label for="floor_number">Floor Number</label>
                                    <input type="number" name="floor_number" id="floor_number" value="0" min="0">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="room_type">Room Type</label>
                                    <select name="room_type" id="room_type">
                                        <option value="single">Single</option>
                                        <option value="double" selected>Double</option>
                                        <option value="triple">Triple</option>
                                        <option value="dormitory">Dormitory</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="capacity">Capacity</label>
                                    <input type="number" name="capacity" id="capacity" value="2" min="1">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="rent_per_month">Rent Per Month (₹)</label>
                                <input type="number" name="rent_per_month" id="rent_per_month" value="0" min="0" step="0.01">
                            </div>
                            
                            <div class="form-group">
                                <label for="facilities">Facilities</label>
                                <textarea name="facilities" id="facilities" placeholder="e.g., AC, Attached Bathroom, Study Table"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i data-lucide="plus"></i> Add Room
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>
