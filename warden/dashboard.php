<?php
/**
 * UMS - Hostel Warden Dashboard
 */

require_once __DIR__ . '/../config/config.php';
requireRole('warden');

$db = getDB();
$userId = $_SESSION['user_id'];

// Get statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM hostel_buildings");
$totalBuildings = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM hostel_rooms");
$totalRooms = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as occupied FROM hostel_rooms WHERE occupied > 0");
$occupiedRooms = $stmt->fetch()['occupied'];

$stmt = $db->query("SELECT COUNT(*) as count FROM room_allocations WHERE status = 'active'");
$totalStudents = $stmt->fetch()['count'];

// Get buildings with stats
$stmt = $db->query("
    SELECT hb.*, 
           COUNT(hr.id) as total_rooms,
           SUM(hr.capacity) as total_capacity,
           SUM(hr.occupied) as current_occupancy
    FROM hostel_buildings hb
    LEFT JOIN hostel_rooms hr ON hb.id = hr.building_id
    GROUP BY hb.id
    ORDER BY hb.building_name
");
$buildings = $stmt->fetchAll();

// Get recent allocations
$stmt = $db->query("
    SELECT ra.*, hr.room_number, hb.building_name, u.first_name, u.last_name, u.user_id
    FROM room_allocations ra
    JOIN hostel_rooms hr ON ra.room_id = hr.id
    JOIN hostel_buildings hb ON hr.building_id = hb.id
    JOIN users u ON ra.student_id = u.id
    ORDER BY ra.allocation_date DESC
    LIMIT 10
");
$recentAllocations = $stmt->fetchAll();

// Get available rooms
$stmt = $db->query("
    SELECT hr.*, hb.building_name,
           (hr.capacity - hr.occupied) as available_beds
    FROM hostel_rooms hr
    JOIN hostel_buildings hb ON hr.building_id = hb.id
    WHERE hr.occupied < hr.capacity AND hr.status = 'available'
    ORDER BY available_beds DESC
    LIMIT 10
");
$availableRooms = $stmt->fetchAll();

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warden Dashboard - UMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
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
                    <a href="dashboard.php" class="nav-item active">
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
                    <a href="add-room.php" class="nav-item">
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
                    <a href="allocations.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">All Allocations</span>
                    </a>
                    <a href="students.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Hostel Students</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Reports</div>
                    <a href="reports.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3v18h18"/>
                                <path d="m19 9-5 5-4-4-3 3"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Reports</span>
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

        <!-- Sidebar Overlay -->
        <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

        <!-- Main Content -->
        <main class="main-content">
            <?php include __DIR__ . '/../includes/components/header.php'; ?>

            <div class="page-content">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="page-header-left">
                        <h1>Hostel Dashboard</h1>
                        <p>Manage rooms and student allocations</p>
                    </div>
                    <div class="page-header-actions">
                        <a href="add-room.php" class="btn btn-secondary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" x2="12" y1="5" y2="19"/>
                                <line x1="5" x2="19" y1="12" y2="12"/>
                            </svg>
                            Add Room
                        </a>
                        <a href="allocate.php" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <line x1="19" x2="19" y1="8" y2="14"/>
                                <line x1="22" x2="16" y1="11" y2="11"/>
                            </svg>
                            Allocate Room
                        </a>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card" style="--stat-color: var(--primary);">
                        <div class="stat-icon primary">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="16" height="20" x="4" y="2" rx="2" ry="2"/>
                                <path d="M9 22v-4h6v4"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Total Buildings</div>
                            <div class="stat-value"><?php echo $totalBuildings; ?></div>
                            <div class="stat-change">Hostel blocks</div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--role-faculty);">
                        <div class="stat-icon cyan">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Total Rooms</div>
                            <div class="stat-value"><?php echo $totalRooms; ?></div>
                            <div class="stat-change"><?php echo $occupiedRooms; ?> occupied</div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--success);">
                        <div class="stat-icon success">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                                <path d="M6 12v5c0 2 2 3 6 3s6-1 6-3v-5"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Students Residing</div>
                            <div class="stat-value"><?php echo $totalStudents; ?></div>
                            <div class="stat-change">Currently allocated</div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--warning);">
                        <div class="stat-icon warning">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Available Rooms</div>
                            <div class="stat-value"><?php echo $totalRooms - $occupiedRooms; ?></div>
                            <div class="stat-change">Ready to allocate</div>
                        </div>
                    </div>
                </div>

                <!-- Building Cards -->
                <div class="widgets-grid">
                    <?php foreach ($buildings as $building): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h4 class="font-semibold mb-1"><?php echo htmlspecialchars($building['building_name']); ?></h4>
                                    <span class="badge badge-<?php echo $building['hostel_type'] === 'boys' ? 'primary' : 'danger'; ?>">
                                        <?php echo ucfirst($building['hostel_type']); ?>
                                    </span>
                                </div>
                                <div class="text-right">
                                    <div class="text-2xl font-bold text-primary"><?php echo $building['total_rooms'] ?? 0; ?></div>
                                    <div class="text-sm text-muted">Rooms</div>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3 text-sm">
                                <div class="p-3 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-muted">Capacity</div>
                                    <div class="font-semibold"><?php echo $building['total_capacity'] ?? 0; ?></div>
                                </div>
                                <div class="p-3 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-muted">Occupied</div>
                                    <div class="font-semibold"><?php echo $building['current_occupancy'] ?? 0; ?></div>
                                </div>
                            </div>
                            <div class="mt-4">
                                <div class="flex justify-between text-sm mb-2">
                                    <span>Occupancy</span>
                                    <span><?php 
                                        $occupancyPercent = ($building['total_capacity'] > 0) 
                                            ? round(($building['current_occupancy'] / $building['total_capacity']) * 100) 
                                            : 0;
                                        echo $occupancyPercent . '%';
                                    ?></span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar <?php echo $occupancyPercent >= 90 ? 'danger' : ($occupancyPercent >= 70 ? 'warning' : 'success'); ?>" 
                                         style="width: <?php echo $occupancyPercent; ?>%"></div>
                                </div>
                            </div>
                            <a href="rooms.php?building=<?php echo $building['id']; ?>" class="btn btn-ghost btn-sm w-full mt-4">View Rooms</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Recent Allocations & Available Rooms -->
                <div class="widgets-grid widgets-grid-2 mt-6">
                    <!-- Recent Allocations -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Recent Allocations</h3>
                            <a href="allocations.php" class="btn btn-ghost btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentAllocations)): ?>
                            <div class="activity-list">
                                <?php foreach (array_slice($recentAllocations, 0, 5) as $allocation): ?>
                                <div class="activity-item">
                                    <div class="activity-icon success">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                            <circle cx="9" cy="7" r="4"/>
                                        </svg>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($allocation['first_name'] . ' ' . $allocation['last_name']); ?></div>
                                        <p class="activity-text">
                                            Room <?php echo htmlspecialchars($allocation['room_number']); ?> - <?php echo htmlspecialchars($allocation['building_name']); ?>
                                        </p>
                                        <span class="activity-time"><?php echo formatDate($allocation['allocation_date']); ?></span>
                                    </div>
                                    <span class="badge badge-<?php echo $allocation['status'] === 'active' ? 'success' : 'gray'; ?>">
                                        <?php echo ucfirst($allocation['status']); ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <div class="empty-state">
                                <p class="text-muted">No allocations yet</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Available Rooms -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Available Rooms</h3>
                            <a href="rooms.php?filter=available" class="btn btn-ghost btn-sm">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($availableRooms)): ?>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Room</th>
                                            <th>Building</th>
                                            <th>Type</th>
                                            <th>Beds</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($availableRooms, 0, 5) as $room): ?>
                                        <tr>
                                            <td class="font-medium"><?php echo htmlspecialchars($room['room_number']); ?></td>
                                            <td><?php echo htmlspecialchars($room['building_name']); ?></td>
                                            <td>
                                                <span class="badge badge-gray"><?php echo ucfirst($room['room_type']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge badge-success"><?php echo $room['available_beds']; ?> available</span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="empty-state">
                                <p class="text-muted">No rooms available</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
