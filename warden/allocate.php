<?php
/**
 * UMS - Warden Room Allocation
 */

require_once __DIR__ . '/../config/config.php';
requireRole('warden');

$db = getDB();
$currentUser = getCurrentUser();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'allocate') {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $studentId = (int)($_POST['student_id'] ?? 0);
        $allocationDate = $_POST['allocation_date'] ?? date('Y-m-d');
        $academicYear = $_POST['academic_year'] ?? date('Y');
        
        if (!$roomId || !$studentId) {
            $error = 'Please select both room and student.';
        } else {
            try {
                // Check room availability
                $stmt = $db->prepare("SELECT * FROM hostel_rooms WHERE id = ? AND occupied < capacity");
                $stmt->execute([$roomId]);
                $room = $stmt->fetch();
                
                if (!$room) {
                    $error = 'Room is full or not available.';
                } else {
                    // Check if student already has allocation
                    $stmt = $db->prepare("SELECT * FROM room_allocations WHERE student_id = ? AND status = 'active'");
                    $stmt->execute([$studentId]);
                    if ($stmt->fetch()) {
                        $error = 'Student already has an active room allocation.';
                    } else {
                        $db->beginTransaction();
                        
                        // Create allocation
                        $stmt = $db->prepare("
                            INSERT INTO room_allocations (room_id, student_id, allocated_by, allocation_date, academic_year, status)
                            VALUES (?, ?, ?, ?, ?, 'active')
                        ");
                        $stmt->execute([$roomId, $studentId, $currentUser['id'], $allocationDate, $academicYear]);
                        
                        // Update room occupancy
                        $stmt = $db->prepare("UPDATE hostel_rooms SET occupied = occupied + 1 WHERE id = ?");
                        $stmt->execute([$roomId]);
                        
                        // Update room status if full
                        $stmt = $db->prepare("UPDATE hostel_rooms SET status = 'occupied' WHERE id = ? AND occupied >= capacity");
                        $stmt->execute([$roomId]);
                        
                        $db->commit();
                        $message = 'Room allocated successfully!';
                    }
                }
            } catch (PDOException $e) {
                $db->rollBack();
                $error = 'Error allocating room: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'vacate') {
        $allocationId = (int)($_POST['allocation_id'] ?? 0);
        
        try {
            $db->beginTransaction();
            
            // Get allocation details
            $stmt = $db->prepare("SELECT * FROM room_allocations WHERE id = ? AND status = 'active'");
            $stmt->execute([$allocationId]);
            $allocation = $stmt->fetch();
            
            if ($allocation) {
                // Update allocation
                $stmt = $db->prepare("UPDATE room_allocations SET status = 'vacated', vacate_date = CURDATE() WHERE id = ?");
                $stmt->execute([$allocationId]);
                
                // Update room occupancy
                $stmt = $db->prepare("UPDATE hostel_rooms SET occupied = GREATEST(0, occupied - 1), status = 'available' WHERE id = ?");
                $stmt->execute([$allocation['room_id']]);
                
                $db->commit();
                $message = 'Room vacated successfully!';
            } else {
                $error = 'Allocation not found or already vacated.';
            }
        } catch (PDOException $e) {
            $db->rollBack();
            $error = 'Error vacating room: ' . $e->getMessage();
        }
    }
}

// Get available rooms
$stmt = $db->query("
    SELECT hr.*, hb.building_name, hb.hostel_type,
           (hr.capacity - hr.occupied) as available_beds
    FROM hostel_rooms hr
    JOIN hostel_buildings hb ON hr.building_id = hb.id
    WHERE hr.occupied < hr.capacity AND hr.status = 'available'
    ORDER BY hb.building_name, hr.room_number
");
$availableRooms = $stmt->fetchAll();

// Get students without allocation
$stmt = $db->query("
    SELECT u.id, u.user_id, u.first_name, u.last_name, sd.gender
    FROM users u
    JOIN student_details sd ON u.id = sd.user_id
    WHERE u.role = 'student' AND u.status = 'active'
    AND u.id NOT IN (SELECT student_id FROM room_allocations WHERE status = 'active')
    ORDER BY u.first_name, u.last_name
");
$unallocatedStudents = $stmt->fetchAll();

// Get current allocations
$search = $_GET['search'] ?? '';
$buildingFilter = $_GET['building'] ?? '';

$where = "WHERE ra.status = 'active'";
$params = [];

if ($search) {
    $where .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.user_id LIKE ? OR hr.room_number LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}
if ($buildingFilter) {
    $where .= " AND hb.id = ?";
    $params[] = $buildingFilter;
}

$stmt = $db->prepare("
    SELECT ra.*, hr.room_number, hr.room_type, hb.building_name, hb.hostel_type,
           u.first_name, u.last_name, u.user_id as student_user_id
    FROM room_allocations ra
    JOIN hostel_rooms hr ON ra.room_id = hr.id
    JOIN hostel_buildings hb ON hr.building_id = hb.id
    JOIN users u ON ra.student_id = u.id
    $where
    ORDER BY hb.building_name, hr.room_number, u.first_name
");
$stmt->execute($params);
$allocations = $stmt->fetchAll();

// Get buildings for filter
$stmt = $db->query("SELECT * FROM hostel_buildings ORDER BY building_name");
$buildings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Allocation - UMS Warden</title>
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
            max-width: 500px;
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
                    <a href="allocate.php" class="nav-item active">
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
                            </svg>
                        </span>
                        <span class="nav-item-text">All Allocations</span>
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
                        <h1>Room Allocation</h1>
                        <p>Allocate rooms to students</p>
                    </div>
                    <div class="page-header-actions">
                        <button class="btn btn-primary" onclick="openModal('allocateModal')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" x2="12" y1="5" y2="19"/>
                                <line x1="5" x2="19" y1="12" y2="12"/>
                            </svg>
                            New Allocation
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="stats-grid stats-grid-4">
                    <div class="stat-card">
                        <div class="stat-content">
                            <div class="stat-label">Available Rooms</div>
                            <div class="stat-value"><?php echo count($availableRooms); ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-content">
                            <div class="stat-label">Students Without Room</div>
                            <div class="stat-value"><?php echo count($unallocatedStudents); ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-content">
                            <div class="stat-label">Current Allocations</div>
                            <div class="stat-value"><?php echo count($allocations); ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-content">
                            <div class="stat-label">Available Beds</div>
                            <div class="stat-value"><?php echo array_sum(array_column($availableRooms, 'available_beds')); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mt-6">
                    <div class="card-body">
                        <form class="flex flex-wrap gap-4 items-end" method="GET">
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-control" placeholder="Student name, ID, or room..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Building</label>
                                <select name="building" class="form-select">
                                    <option value="">All Buildings</option>
                                    <?php foreach ($buildings as $building): ?>
                                    <option value="<?php echo $building['id']; ?>" <?php echo $buildingFilter == $building['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($building['building_name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="allocate.php" class="btn btn-secondary">Reset</a>
                        </form>
                    </div>
                </div>

                <!-- Current Allocations Table -->
                <div class="card mt-6">
                    <div class="card-header">
                        <h3 class="card-title">Current Allocations</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Building</th>
                                        <th>Room</th>
                                        <th>Type</th>
                                        <th>Allocated On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allocations as $allocation): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <div class="font-medium"><?php echo htmlspecialchars($allocation['first_name'] . ' ' . $allocation['last_name']); ?></div>
                                                <div class="text-sm text-muted"><?php echo htmlspecialchars($allocation['student_user_id']); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($allocation['building_name']); ?>
                                            <span class="badge badge-<?php echo $allocation['hostel_type'] === 'boys' ? 'primary' : 'danger'; ?> badge-sm">
                                                <?php echo ucfirst($allocation['hostel_type']); ?>
                                            </span>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($allocation['room_number']); ?></strong></td>
                                        <td><span class="badge badge-gray"><?php echo ucfirst($allocation['room_type']); ?></span></td>
                                        <td><?php echo formatDate($allocation['allocation_date']); ?></td>
                                        <td>
                                            <form method="POST" class="inline" onsubmit="return confirm('Vacate this room allocation?');">
                                                <input type="hidden" name="action" value="vacate">
                                                <input type="hidden" name="allocation_id" value="<?php echo $allocation['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Vacate</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($allocations)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-8">No allocations found</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Allocate Modal -->
    <div class="modal" id="allocateModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Allocate Room</h3>
                <button class="btn btn-ghost btn-sm" onclick="closeModal('allocateModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="allocate">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Select Student *</label>
                        <select name="student_id" class="form-select" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($unallocatedStudents as $student): ?>
                            <option value="<?php echo $student['id']; ?>">
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> 
                                (<?php echo htmlspecialchars($student['user_id']); ?>)
                                <?php if (!empty($student['gender'])): ?> - <?php echo ucfirst($student['gender']); ?><?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($unallocatedStudents)): ?>
                        <small class="text-muted">No students without room allocation.</small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Select Room *</label>
                        <select name="room_id" class="form-select" required>
                            <option value="">-- Select Room --</option>
                            <?php foreach ($availableRooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>">
                                <?php echo htmlspecialchars($room['building_name'] . ' - Room ' . $room['room_number']); ?>
                                (<?php echo ucfirst($room['room_type']); ?>, <?php echo $room['available_beds']; ?> beds available)
                                - <?php echo ucfirst($room['hostel_type']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($availableRooms)): ?>
                        <small class="text-muted">No rooms available.</small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Allocation Date</label>
                        <input type="date" name="allocation_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Academic Year</label>
                        <input type="text" name="academic_year" class="form-control" value="<?php echo date('Y'); ?>" placeholder="e.g., 2024-2025">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('allocateModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary" <?php echo (empty($unallocatedStudents) || empty($availableRooms)) ? 'disabled' : ''; ?>>Allocate Room</button>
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

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('active');
        });
    });
    </script>
</body>
</html>
