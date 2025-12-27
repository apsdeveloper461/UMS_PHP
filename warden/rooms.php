<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('warden');

// Get all buildings
$stmt = $pdo->query("SELECT * FROM hostel_buildings ORDER BY building_name");
$buildings = $stmt->fetchAll();

$selected_building = $_GET['building_id'] ?? '';
$selected_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query for rooms
$query = "
    SELECT 
        hr.*,
        hb.building_name, hb.hostel_type,
        (SELECT COUNT(*) FROM room_allocations ra WHERE ra.room_id = hr.room_id AND ra.status = 'active') as current_occupants
    FROM hostel_rooms hr
    JOIN hostel_buildings hb ON hr.building_id = hb.building_id
    WHERE 1=1
";
$params = [];

if ($selected_building) {
    $query .= " AND hr.building_id = ?";
    $params[] = $selected_building;
}

if ($selected_status) {
    $query .= " AND hr.status = ?";
    $params[] = $selected_status;
}

if ($search) {
    $query .= " AND hr.room_number LIKE ?";
    $params[] = "%$search%";
}

$query .= " ORDER BY hb.building_name, hr.floor, hr.room_number";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $room_id = $_POST['room_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE hostel_rooms SET status = ? WHERE room_id = ?");
        $stmt->execute([$new_status, $room_id]);
        $success = "Room status updated successfully!";
        
        // Refresh rooms list
        header("Location: rooms.php?" . http_build_query($_GET));
        exit;
    } catch (Exception $e) {
        $error = "Error updating status: " . $e->getMessage();
    }
}

// Stats
$total_rooms = count($rooms);
$available_rooms = count(array_filter($rooms, fn($r) => $r['status'] === 'available'));
$occupied_rooms = count(array_filter($rooms, fn($r) => $r['current_occupants'] > 0));
$maintenance_rooms = count(array_filter($rooms, fn($r) => $r['status'] === 'under_maintenance'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rooms - UMS</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="logo">
                    <div class="logo-icon">
                        <i data-lucide="graduation-cap"></i>
                    </div>
                    <span class="logo-text">UMS</span>
                </a>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="dashboard.php">
                            <i data-lucide="layout-dashboard"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="rooms.php">
                            <i data-lucide="door-open"></i>
                            <span>Rooms</span>
                        </a>
                    </li>
                    <li>
                        <a href="allocate.php">
                            <i data-lucide="user-plus"></i>
                            <span>Allocate Room</span>
                        </a>
                    </li>
                    <li>
                        <a href="add-room.php">
                            <i data-lucide="plus-circle"></i>
                            <span>Add Room</span>
                        </a>
                    </li>
                    <li>
                        <a href="students.php">
                            <i data-lucide="users"></i>
                            <span>Hostel Students</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../api/auth/logout.php" class="logout-btn">
                    <i data-lucide="log-out"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <button class="menu-toggle" id="menuToggle">
                    <i data-lucide="menu"></i>
                </button>
                
                <div class="header-right">
                    <div class="user-menu">
                        <img src="../assets/images/default-avatar.png" alt="User" class="user-avatar">
                        <span class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    </div>
                </div>
            </header>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>All Rooms</h1>
                        <p class="text-muted">Manage hostel rooms</p>
                    </div>
                    <a href="add-room.php" class="btn btn-primary">
                        <i data-lucide="plus"></i>
                        Add Room
                    </a>
                </div>
                
                <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i data-lucide="check-circle"></i>
                    <?= $success ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i data-lucide="alert-circle"></i>
                    <?= $error ?>
                </div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-4 gap-4 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--primary-100); color: var(--primary);">
                            <i data-lucide="door-closed"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_rooms ?></span>
                            <span class="stat-label">Total Rooms</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--success-100); color: var(--success);">
                            <i data-lucide="door-open"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $available_rooms ?></span>
                            <span class="stat-label">Available</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--warning-100); color: var(--warning);">
                            <i data-lucide="users"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $occupied_rooms ?></span>
                            <span class="stat-label">Occupied</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--error-100); color: var(--error);">
                            <i data-lucide="wrench"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $maintenance_rooms ?></span>
                            <span class="stat-label">Maintenance</span>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="flex gap-4 flex-wrap items-end">
                            <div class="form-group mb-0" style="min-width: 180px;">
                                <label class="form-label">Building</label>
                                <select name="building_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Buildings</option>
                                    <?php foreach ($buildings as $building): ?>
                                    <option value="<?= $building['building_id'] ?>" <?= $selected_building == $building['building_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($building['building_name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group mb-0" style="min-width: 150px;">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Status</option>
                                    <option value="available" <?= $selected_status === 'available' ? 'selected' : '' ?>>Available</option>
                                    <option value="occupied" <?= $selected_status === 'occupied' ? 'selected' : '' ?>>Occupied</option>
                                    <option value="under_maintenance" <?= $selected_status === 'under_maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                </select>
                            </div>
                            <div class="form-group mb-0" style="flex: 1; min-width: 180px;">
                                <label class="form-label">Search</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-input" 
                                           placeholder="Room number..." value="<?= htmlspecialchars($search) ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Rooms Grid -->
                <?php if (empty($rooms)): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="door-closed" style="width: 48px; height: 48px;"></i>
                            <h3>No Rooms Found</h3>
                            <p class="text-muted">No rooms match your filters.</p>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-3 gap-4">
                    <?php foreach ($rooms as $room): ?>
                    <?php 
                    $occupancy_percentage = ($room['current_occupants'] / $room['capacity']) * 100;
                    $is_full = $room['current_occupants'] >= $room['capacity'];
                    ?>
                    <div class="card room-card">
                        <div class="card-body">
                            <div class="room-header">
                                <div class="room-number"><?= htmlspecialchars($room['room_number']) ?></div>
                                <span class="badge badge-<?= $room['status'] === 'available' ? 'success' : ($room['status'] === 'occupied' ? 'warning' : 'danger') ?>">
                                    <?= ucfirst(str_replace('_', ' ', $room['status'])) ?>
                                </span>
                            </div>
                            
                            <div class="room-building">
                                <i data-lucide="building"></i>
                                <?= htmlspecialchars($room['building_name']) ?>
                                <span class="badge badge-secondary"><?= ucfirst($room['hostel_type']) ?></span>
                            </div>
                            
                            <div class="room-details">
                                <div class="detail">
                                    <i data-lucide="layers"></i>
                                    Floor <?= $room['floor'] ?>
                                </div>
                                <div class="detail">
                                    <i data-lucide="bed-double"></i>
                                    <?= ucfirst($room['room_type']) ?>
                                </div>
                                <div class="detail">
                                    <i data-lucide="indian-rupee"></i>
                                    ₹<?= number_format($room['rent_per_month']) ?>/mo
                                </div>
                            </div>
                            
                            <div class="occupancy-bar">
                                <div class="occupancy-header">
                                    <span>Occupancy</span>
                                    <span><?= $room['current_occupants'] ?>/<?= $room['capacity'] ?></span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill <?= $is_full ? 'bg-danger' : 'bg-success' ?>" 
                                         style="width: <?= $occupancy_percentage ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="room-actions">
                                <button class="btn btn-sm btn-secondary" onclick="viewRoom(<?= $room['room_id'] ?>)">
                                    <i data-lucide="eye"></i>
                                    View
                                </button>
                                <button class="btn btn-sm btn-secondary" onclick="openStatusModal(<?= $room['room_id'] ?>, '<?= $room['status'] ?>')">
                                    <i data-lucide="edit-2"></i>
                                    Status
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Status Modal -->
    <div class="modal-overlay" id="statusModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Update Room Status</h3>
                <button class="modal-close" onclick="closeModal('statusModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="room_id" id="statusRoomId">
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="statusSelect" class="form-select" required>
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="under_maintenance">Under Maintenance</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('statusModal')">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
        .room-card {
            transition: transform var(--transition-fast), box-shadow var(--transition-fast);
        }
        
        .room-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .room-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-3);
        }
        
        .room-number {
            font-size: var(--text-2xl);
            font-weight: var(--font-bold);
            color: var(--primary);
        }
        
        .room-building {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
            color: var(--text-secondary);
            font-size: var(--text-sm);
            margin-bottom: var(--spacing-3);
        }
        
        .room-building i {
            width: 16px;
            height: 16px;
        }
        
        .room-details {
            display: flex;
            flex-wrap: wrap;
            gap: var(--spacing-3);
            margin-bottom: var(--spacing-4);
            padding-bottom: var(--spacing-3);
            border-bottom: 1px solid var(--border-light);
        }
        
        .room-details .detail {
            display: flex;
            align-items: center;
            gap: var(--spacing-1);
            font-size: var(--text-sm);
            color: var(--text-muted);
        }
        
        .room-details .detail i {
            width: 14px;
            height: 14px;
        }
        
        .occupancy-bar {
            margin-bottom: var(--spacing-4);
        }
        
        .occupancy-header {
            display: flex;
            justify-content: space-between;
            font-size: var(--text-sm);
            margin-bottom: var(--spacing-1);
        }
        
        .progress-bar {
            height: 8px;
            background: var(--gray-200);
            border-radius: var(--radius-full);
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: var(--radius-full);
            transition: width var(--transition-normal);
        }
        
        .room-actions {
            display: flex;
            gap: var(--spacing-2);
        }
        
        .input-group {
            display: flex;
            gap: var(--spacing-2);
        }
        
        .input-group .form-input {
            flex: 1;
        }
    </style>
    
    <script>
        lucide.createIcons();
        
        // Sidebar toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });
        
        // Modal functions
        function openModal(id) {
            document.getElementById(id).classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Status modal
        function openStatusModal(roomId, currentStatus) {
            document.getElementById('statusRoomId').value = roomId;
            document.getElementById('statusSelect').value = currentStatus;
            openModal('statusModal');
        }
        
        // View room (placeholder)
        function viewRoom(roomId) {
            // Could open a modal with room details
            alert('View room details for Room ID: ' + roomId);
        }
        
        // Close modal on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });
    </script>
</body>
</html>
