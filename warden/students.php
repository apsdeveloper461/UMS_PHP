<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('warden');

// Get all buildings for filter
$buildings = $pdo->query("SELECT * FROM hostel_buildings ORDER BY building_name")->fetchAll();

$selected_building = $_GET['building_id'] ?? '';
$search = $_GET['search'] ?? '';

// Get all students with room allocations
$query = "
    SELECT 
        u.user_id, u.first_name, u.last_name, u.email, u.phone,
        s.roll_number, s.semester,
        c.course_name,
        ra.allocation_id, ra.allocation_date, ra.status as allocation_status,
        hr.room_number, hr.floor, hr.room_type,
        hb.building_id, hb.building_name, hb.hostel_type
    FROM room_allocations ra
    JOIN users u ON ra.student_id = u.user_id
    JOIN students s ON u.user_id = s.user_id
    JOIN courses c ON s.course_id = c.course_id
    JOIN hostel_rooms hr ON ra.room_id = hr.room_id
    JOIN hostel_buildings hb ON hr.building_id = hb.building_id
    WHERE ra.status = 'active'
";
$params = [];

if ($selected_building) {
    $query .= " AND hb.building_id = ?";
    $params[] = $selected_building;
}

if ($search) {
    $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.roll_number LIKE ? OR hr.room_number LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

$query .= " ORDER BY hb.building_name, hr.room_number, u.first_name";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Stats
$total_students = count($students);
$boys_count = count(array_filter($students, fn($s) => $s['hostel_type'] === 'boys'));
$girls_count = count(array_filter($students, fn($s) => $s['hostel_type'] === 'girls'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Students - UMS</title>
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
                    <li>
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
                    <li class="active">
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
                        <h1>Hostel Students</h1>
                        <p class="text-muted">Students residing in hostels</p>
                    </div>
                    <a href="allocate.php" class="btn btn-primary">
                        <i data-lucide="user-plus"></i>
                        Allocate Room
                    </a>
                </div>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-3 gap-4 mb-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--primary-100); color: var(--primary);">
                            <i data-lucide="users"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $total_students ?></span>
                            <span class="stat-label">Total Students</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--info-100); color: var(--info, #3B82F6);">
                            <i data-lucide="user"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $boys_count ?></span>
                            <span class="stat-label">Boys Hostel</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--secondary-100); color: var(--secondary);">
                            <i data-lucide="user"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-value"><?= $girls_count ?></span>
                            <span class="stat-label">Girls Hostel</span>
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
                            <div class="form-group mb-0" style="flex: 1; min-width: 200px;">
                                <label class="form-label">Search</label>
                                <div class="input-group">
                                    <input type="text" name="search" class="form-input" 
                                           placeholder="Name, Roll No, Room No..." 
                                           value="<?= htmlspecialchars($search) ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i data-lucide="search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Students Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Students List</h3>
                        <span class="badge badge-primary"><?= count($students) ?> students</span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($students)): ?>
                        <div class="empty-state p-6">
                            <i data-lucide="users" style="width: 48px; height: 48px;"></i>
                            <h3>No Students Found</h3>
                            <p class="text-muted">No students match your search criteria.</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Roll No</th>
                                        <th>Course</th>
                                        <th>Room</th>
                                        <th>Building</th>
                                        <th>Contact</th>
                                        <th>Allocated On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar-sm">
                                                    <?= strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <span class="user-name"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></span>
                                                    <span class="user-email"><?= htmlspecialchars($student['email']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="font-medium"><?= htmlspecialchars($student['roll_number']) ?></span>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($student['course_name']) ?>
                                            <br>
                                            <small class="text-muted">Sem <?= $student['semester'] ?></small>
                                        </td>
                                        <td>
                                            <span class="room-badge">
                                                <?= htmlspecialchars($student['room_number']) ?>
                                            </span>
                                            <br>
                                            <small class="text-muted"><?= ucfirst($student['room_type']) ?>, Floor <?= $student['floor'] ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($student['building_name']) ?>
                                            <br>
                                            <span class="badge badge-<?= $student['hostel_type'] === 'boys' ? 'primary' : 'secondary' ?>">
                                                <?= ucfirst($student['hostel_type']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($student['phone']): ?>
                                            <a href="tel:<?= htmlspecialchars($student['phone']) ?>">
                                                <?= htmlspecialchars($student['phone']) ?>
                                            </a>
                                            <?php else: ?>
                                            <span class="text-muted">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($student['allocation_date'])) ?></td>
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
    
    <style>
        .user-info {
            display: flex;
            align-items: center;
            gap: var(--spacing-3);
        }
        
        .user-avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: var(--radius-full);
            background: linear-gradient(135deg, var(--primary), var(--primary-600));
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-xs);
            font-weight: var(--font-semibold);
            flex-shrink: 0;
        }
        
        .user-info .user-name {
            display: block;
            font-weight: var(--font-medium);
        }
        
        .user-info .user-email {
            display: block;
            font-size: var(--text-xs);
            color: var(--text-muted);
        }
        
        .room-badge {
            display: inline-block;
            padding: var(--spacing-1) var(--spacing-2);
            background: var(--primary-100);
            color: var(--primary);
            border-radius: var(--radius-default);
            font-weight: var(--font-semibold);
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
    </script>
</body>
</html>
