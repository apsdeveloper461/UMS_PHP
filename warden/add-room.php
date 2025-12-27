<?php
/**
 * UMS - Warden Add Room
 */

require_once __DIR__ . '/../config/config.php';
requireRole('warden');

$db = getDB();
$currentUser = getCurrentUser();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_building') {
        $buildingName = trim($_POST['building_name'] ?? '');
        $buildingCode = trim($_POST['building_code'] ?? '');
        $hostelType = $_POST['hostel_type'] ?? 'boys';
        $totalFloors = (int)($_POST['total_floors'] ?? 1);
        $address = trim($_POST['address'] ?? '');
        
        if (empty($buildingName) || empty($buildingCode)) {
            $error = 'Building name and code are required.';
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO hostel_buildings (building_name, building_code, hostel_type, total_floors, warden_id, address)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$buildingName, $buildingCode, $hostelType, $totalFloors, $currentUser['id'], $address]);
                $message = 'Building added successfully!';
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = 'Building code already exists.';
                } else {
                    $error = 'Error adding building: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'add_room') {
        $buildingId = (int)($_POST['building_id'] ?? 0);
        $roomNumber = trim($_POST['room_number'] ?? '');
        $floorNumber = (int)($_POST['floor_number'] ?? 0);
        $roomType = $_POST['room_type'] ?? 'double';
        $capacity = (int)($_POST['capacity'] ?? 2);
        $rentPerMonth = (float)($_POST['rent_per_month'] ?? 0);
        $facilities = trim($_POST['facilities'] ?? '');
        
        if (!$buildingId || empty($roomNumber)) {
            $error = 'Building and room number are required.';
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO hostel_rooms (building_id, room_number, floor_number, room_type, capacity, rent_per_month, facilities)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$buildingId, $roomNumber, $floorNumber, $roomType, $capacity, $rentPerMonth, $facilities]);
                $message = 'Room added successfully!';
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error = 'Room number already exists in this building.';
                } else {
                    $error = 'Error adding room: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'bulk_add') {
        $buildingId = (int)($_POST['building_id'] ?? 0);
        $floorNumber = (int)($_POST['floor_number'] ?? 0);
        $roomType = $_POST['room_type'] ?? 'double';
        $capacity = (int)($_POST['capacity'] ?? 2);
        $rentPerMonth = (float)($_POST['rent_per_month'] ?? 0);
        $prefix = trim($_POST['room_prefix'] ?? '');
        $startNumber = (int)($_POST['start_number'] ?? 1);
        $count = (int)($_POST['room_count'] ?? 1);
        
        if (!$buildingId || $count < 1) {
            $error = 'Building and number of rooms are required.';
        } else {
            try {
                $db->beginTransaction();
                $added = 0;
                for ($i = 0; $i < $count; $i++) {
                    $roomNumber = $prefix . str_pad($startNumber + $i, 2, '0', STR_PAD_LEFT);
                    $stmt = $db->prepare("
                        INSERT INTO hostel_rooms (building_id, room_number, floor_number, room_type, capacity, rent_per_month)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$buildingId, $roomNumber, $floorNumber, $roomType, $capacity, $rentPerMonth]);
                    $added++;
                }
                $db->commit();
                $message = "$added rooms added successfully!";
            } catch (PDOException $e) {
                $db->rollBack();
                $error = 'Error adding rooms: ' . $e->getMessage();
            }
        }
    }
}

// Get buildings
$stmt = $db->query("SELECT * FROM hostel_buildings ORDER BY building_name");
$buildings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Room - UMS Warden</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .form-section {
            background: var(--bg-secondary);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .form-section-title {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
    </style>
</head>
<body>
    <div class="app-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="sidebar-logo-icon" style="background: linear-gradient(135deg, var(--role-warden) 0%, #be185d 100%);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                    </div>
                    <div class="sidebar-logo-text">
                        <h1>UMS</h1>
                        <span>Hostel Portal</span>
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
                    <div class="nav-section-title">Hostel Management</div>
                    <a href="buildings.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="16" height="20" x="4" y="2" rx="2" ry="2"/>
                                <path d="M9 22v-4h6v4"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Buildings</span>
                    </a>
                    <a href="rooms.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3v18h18"/>
                                <rect width="4" height="7" x="7" y="10" rx="1"/>
                                <rect width="4" height="12" x="15" y="5" rx="1"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">All Rooms</span>
                    </a>
                    <a href="add-room.php" class="nav-item active">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <line x1="12" x2="12" y1="9" y2="15"/>
                                <line x1="9" x2="15" y1="12" y2="12"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Add Room</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Allocation</div>
                    <a href="allocate.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <line x1="19" x2="19" y1="8" y2="14"/>
                                <line x1="22" x2="16" y1="11" y2="11"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Allocate Room</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <img src="../assets/images/default-avatar.png" alt="Warden" class="sidebar-user-avatar">
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name"><?php echo htmlspecialchars($currentUser['first_name']); ?></div>
                        <div class="sidebar-user-role">Hostel Warden</div>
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
                        <h1>Add Room / Building</h1>
                        <p>Add new hostel buildings and rooms</p>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="widgets-grid widgets-grid-2">
                    <!-- Add Building -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;">
                                    <rect width="16" height="20" x="4" y="2" rx="2" ry="2"/>
                                    <path d="M9 22v-4h6v4"/>
                                </svg>
                                Add New Building
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="add_building">
                                <div class="form-group">
                                    <label class="form-label">Building Name *</label>
                                    <input type="text" name="building_name" class="form-control" required placeholder="e.g., Boys Hostel A">
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Building Code *</label>
                                        <input type="text" name="building_code" class="form-control" required placeholder="e.g., BHA">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Hostel Type *</label>
                                        <select name="hostel_type" class="form-select" required>
                                            <option value="boys">Boys</option>
                                            <option value="girls">Girls</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Total Floors</label>
                                    <input type="number" name="total_floors" class="form-control" value="3" min="1" max="20">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Address</label>
                                    <textarea name="address" class="form-control" rows="2" placeholder="Building location"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary w-full">Add Building</button>
                            </form>
                        </div>
                    </div>

                    <!-- Add Single Room -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;">
                                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                    <polyline points="9 22 9 12 15 12 15 22"/>
                                </svg>
                                Add Single Room
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="add_room">
                                <div class="form-group">
                                    <label class="form-label">Building *</label>
                                    <select name="building_id" class="form-select" required>
                                        <option value="">Select Building</option>
                                        <?php foreach ($buildings as $building): ?>
                                        <option value="<?php echo $building['id']; ?>">
                                            <?php echo htmlspecialchars($building['building_name']); ?> (<?php echo ucfirst($building['hostel_type']); ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Room Number *</label>
                                        <input type="text" name="room_number" class="form-control" required placeholder="e.g., 101">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Floor</label>
                                        <input type="number" name="floor_number" class="form-control" value="1" min="0" max="20">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Room Type</label>
                                        <select name="room_type" class="form-select">
                                            <option value="single">Single</option>
                                            <option value="double" selected>Double</option>
                                            <option value="triple">Triple</option>
                                            <option value="dormitory">Dormitory</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Capacity</label>
                                        <input type="number" name="capacity" class="form-control" value="2" min="1" max="10">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Rent per Month</label>
                                    <input type="number" name="rent_per_month" class="form-control" value="5000" min="0" step="100">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Facilities</label>
                                    <textarea name="facilities" class="form-control" rows="2" placeholder="e.g., AC, Attached Bathroom, WiFi"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary w-full">Add Room</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Bulk Add Rooms -->
                <div class="card mt-6">
                    <div class="card-header">
                        <h3 class="card-title">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem;">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <path d="M3 9h18"/>
                                <path d="M3 15h18"/>
                                <path d="M9 3v18"/>
                                <path d="M15 3v18"/>
                            </svg>
                            Bulk Add Rooms
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="bulk_add">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Building *</label>
                                    <select name="building_id" class="form-select" required>
                                        <option value="">Select Building</option>
                                        <?php foreach ($buildings as $building): ?>
                                        <option value="<?php echo $building['id']; ?>">
                                            <?php echo htmlspecialchars($building['building_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Floor Number</label>
                                    <input type="number" name="floor_number" class="form-control" value="1" min="0" max="20">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Room Type</label>
                                    <select name="room_type" class="form-select">
                                        <option value="single">Single</option>
                                        <option value="double" selected>Double</option>
                                        <option value="triple">Triple</option>
                                        <option value="dormitory">Dormitory</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Capacity</label>
                                    <input type="number" name="capacity" class="form-control" value="2" min="1" max="10">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Room Prefix</label>
                                    <input type="text" name="room_prefix" class="form-control" placeholder="e.g., 1 for 101, 102...">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Start Number</label>
                                    <input type="number" name="start_number" class="form-control" value="1" min="1">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Number of Rooms *</label>
                                    <input type="number" name="room_count" class="form-control" value="10" min="1" max="100">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Rent per Month</label>
                                    <input type="number" name="rent_per_month" class="form-control" value="5000" min="0" step="100">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Add Multiple Rooms</button>
                        </form>
                    </div>
                </div>

                <!-- Existing Buildings -->
                <?php if (!empty($buildings)): ?>
                <div class="card mt-6">
                    <div class="card-header">
                        <h3 class="card-title">Existing Buildings</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Building</th>
                                        <th>Code</th>
                                        <th>Type</th>
                                        <th>Floors</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($buildings as $building): ?>
                                    <tr>
                                        <td class="font-medium"><?php echo htmlspecialchars($building['building_name']); ?></td>
                                        <td><code><?php echo htmlspecialchars($building['building_code']); ?></code></td>
                                        <td>
                                            <span class="badge badge-<?php echo $building['hostel_type'] === 'boys' ? 'primary' : 'danger'; ?>">
                                                <?php echo ucfirst($building['hostel_type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $building['total_floors']; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $building['status'] === 'active' ? 'success' : 'gray'; ?>">
                                                <?php echo ucfirst($building['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
    }
    </script>
</body>
</html>
