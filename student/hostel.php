<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('student');

$student_id = $_SESSION['user_id'];

// Get student info
$stmt = $pdo->prepare("
    SELECT u.*, s.roll_number, s.semester, s.gender
    FROM users u
    JOIN students s ON u.user_id = s.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$student_id]);
$student_info = $stmt->fetch();

// Get current room allocation
$stmt = $pdo->prepare("
    SELECT 
        ra.*,
        hr.room_number, hr.floor, hr.room_type, hr.capacity, hr.rent_per_month, hr.facilities,
        hb.building_name, hb.hostel_type, hb.address, hb.warden_contact
    FROM room_allocations ra
    JOIN hostel_rooms hr ON ra.room_id = hr.room_id
    JOIN hostel_buildings hb ON hr.building_id = hb.building_id
    WHERE ra.student_id = ? AND ra.status = 'active'
");
$stmt->execute([$student_id]);
$allocation = $stmt->fetch();

// Get roommates if allocated
$roommates = [];
if ($allocation) {
    $stmt = $pdo->prepare("
        SELECT u.first_name, u.last_name, u.email, u.phone, s.roll_number
        FROM room_allocations ra
        JOIN users u ON ra.student_id = u.user_id
        JOIN students s ON u.user_id = s.user_id
        WHERE ra.room_id = ? AND ra.status = 'active' AND ra.student_id != ?
    ");
    $stmt->execute([$allocation['room_id'], $student_id]);
    $roommates = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel - UMS</title>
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
                        <a href="attendance.php">
                            <i data-lucide="calendar-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    <li>
                        <a href="marks.php">
                            <i data-lucide="file-text"></i>
                            <span>Marks</span>
                        </a>
                    </li>
                    <li>
                        <a href="notes.php">
                            <i data-lucide="book-open"></i>
                            <span>Notes</span>
                        </a>
                    </li>
                    <li>
                        <a href="library.php">
                            <i data-lucide="library"></i>
                            <span>Library</span>
                        </a>
                    </li>
                    <li class="active">
                        <a href="hostel.php">
                            <i data-lucide="home"></i>
                            <span>Hostel</span>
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
                        <h1>Hostel Details</h1>
                        <p class="text-muted">View your room allocation and hostel information</p>
                    </div>
                </div>
                
                <?php if ($allocation): ?>
                <!-- Room Allocation Info -->
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <!-- Room Card -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i data-lucide="door-open" class="mr-2"></i>
                                Room Details
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="room-display">
                                <div class="room-number-large">
                                    <?= htmlspecialchars($allocation['room_number']) ?>
                                </div>
                                <div class="room-type-badge">
                                    <?= ucfirst($allocation['room_type']) ?> Room
                                </div>
                            </div>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <i data-lucide="building"></i>
                                    <div>
                                        <span class="info-label">Building</span>
                                        <span class="info-value"><?= htmlspecialchars($allocation['building_name']) ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i data-lucide="layers"></i>
                                    <div>
                                        <span class="info-label">Floor</span>
                                        <span class="info-value"><?= $allocation['floor'] == 0 ? 'Ground Floor' : 'Floor ' . $allocation['floor'] ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i data-lucide="users"></i>
                                    <div>
                                        <span class="info-label">Capacity</span>
                                        <span class="info-value"><?= $allocation['capacity'] ?> Person(s)</span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i data-lucide="indian-rupee"></i>
                                    <div>
                                        <span class="info-label">Rent</span>
                                        <span class="info-value">₹<?= number_format($allocation['rent_per_month']) ?>/month</span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i data-lucide="calendar"></i>
                                    <div>
                                        <span class="info-label">Allocated On</span>
                                        <span class="info-value"><?= date('M d, Y', strtotime($allocation['allocation_date'])) ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($allocation['facilities']): ?>
                            <div class="facilities-section">
                                <h4>Facilities</h4>
                                <div class="facilities-list">
                                    <?php foreach (explode(',', $allocation['facilities']) as $facility): ?>
                                    <span class="badge badge-secondary"><?= trim($facility) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Building Info -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i data-lucide="building-2" class="mr-2"></i>
                                Hostel Information
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="hostel-info">
                                <div class="hostel-name">
                                    <?= htmlspecialchars($allocation['building_name']) ?>
                                </div>
                                <span class="badge badge-<?= $allocation['hostel_type'] == 'boys' ? 'primary' : 'secondary' ?>">
                                    <?= ucfirst($allocation['hostel_type']) ?> Hostel
                                </span>
                            </div>
                            
                            <div class="info-grid mt-4">
                                <div class="info-item">
                                    <i data-lucide="map-pin"></i>
                                    <div>
                                        <span class="info-label">Address</span>
                                        <span class="info-value"><?= htmlspecialchars($allocation['address'] ?? 'Not specified') ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i data-lucide="phone"></i>
                                    <div>
                                        <span class="info-label">Warden Contact</span>
                                        <span class="info-value">
                                            <?php if ($allocation['warden_contact']): ?>
                                            <a href="tel:<?= htmlspecialchars($allocation['warden_contact']) ?>">
                                                <?= htmlspecialchars($allocation['warden_contact']) ?>
                                            </a>
                                            <?php else: ?>
                                            Not available
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Roommates -->
                <?php if (!empty($roommates)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i data-lucide="users" class="mr-2"></i>
                            Roommates
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="roommates-grid">
                            <?php foreach ($roommates as $roommate): ?>
                            <div class="roommate-card">
                                <div class="roommate-avatar">
                                    <?= strtoupper(substr($roommate['first_name'], 0, 1) . substr($roommate['last_name'], 0, 1)) ?>
                                </div>
                                <div class="roommate-info">
                                    <h4><?= htmlspecialchars($roommate['first_name'] . ' ' . $roommate['last_name']) ?></h4>
                                    <p class="text-muted"><?= htmlspecialchars($roommate['roll_number']) ?></p>
                                    <div class="roommate-contact">
                                        <?php if ($roommate['phone']): ?>
                                        <a href="tel:<?= htmlspecialchars($roommate['phone']) ?>" class="contact-link">
                                            <i data-lucide="phone"></i>
                                            <?= htmlspecialchars($roommate['phone']) ?>
                                        </a>
                                        <?php endif; ?>
                                        <a href="mailto:<?= htmlspecialchars($roommate['email']) ?>" class="contact-link">
                                            <i data-lucide="mail"></i>
                                            Email
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <!-- No Allocation -->
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="home" style="width: 64px; height: 64px;"></i>
                            <h3>No Room Allocated</h3>
                            <p class="text-muted">You have not been allocated a hostel room yet.</p>
                            <p class="text-muted">Please contact the hostel administration for room allocation.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <style>
        .room-display {
            text-align: center;
            padding: var(--spacing-6);
            background: linear-gradient(135deg, var(--primary-50), var(--primary-100));
            border-radius: var(--radius-lg);
            margin-bottom: var(--spacing-4);
        }
        
        .room-number-large {
            font-size: var(--text-4xl);
            font-weight: var(--font-bold);
            color: var(--primary);
        }
        
        .room-type-badge {
            display: inline-block;
            padding: var(--spacing-1) var(--spacing-3);
            background: var(--primary);
            color: var(--white);
            border-radius: var(--radius-full);
            font-size: var(--text-sm);
            margin-top: var(--spacing-2);
        }
        
        .info-grid {
            display: grid;
            gap: var(--spacing-3);
        }
        
        .info-item {
            display: flex;
            align-items: flex-start;
            gap: var(--spacing-3);
            padding: var(--spacing-3);
            background: var(--bg-secondary);
            border-radius: var(--radius-default);
        }
        
        .info-item i {
            width: 20px;
            height: 20px;
            color: var(--primary);
            flex-shrink: 0;
            margin-top: 2px;
        }
        
        .info-label {
            display: block;
            font-size: var(--text-xs);
            color: var(--text-muted);
        }
        
        .info-value {
            font-weight: var(--font-medium);
        }
        
        .facilities-section {
            margin-top: var(--spacing-4);
            padding-top: var(--spacing-4);
            border-top: 1px solid var(--border-light);
        }
        
        .facilities-section h4 {
            font-size: var(--text-sm);
            color: var(--text-muted);
            margin-bottom: var(--spacing-2);
        }
        
        .facilities-list {
            display: flex;
            flex-wrap: wrap;
            gap: var(--spacing-2);
        }
        
        .hostel-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: var(--spacing-4);
            border-bottom: 1px solid var(--border-light);
        }
        
        .hostel-name {
            font-size: var(--text-xl);
            font-weight: var(--font-bold);
        }
        
        .roommates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: var(--spacing-4);
        }
        
        .roommate-card {
            display: flex;
            align-items: center;
            gap: var(--spacing-4);
            padding: var(--spacing-4);
            background: var(--bg-secondary);
            border-radius: var(--radius-lg);
        }
        
        .roommate-avatar {
            width: 56px;
            height: 56px;
            border-radius: var(--radius-full);
            background: linear-gradient(135deg, var(--primary), var(--primary-600));
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-lg);
            font-weight: var(--font-bold);
            flex-shrink: 0;
        }
        
        .roommate-info h4 {
            margin: 0 0 var(--spacing-1);
        }
        
        .roommate-info p {
            margin: 0 0 var(--spacing-2);
            font-size: var(--text-sm);
        }
        
        .roommate-contact {
            display: flex;
            gap: var(--spacing-3);
        }
        
        .contact-link {
            display: flex;
            align-items: center;
            gap: var(--spacing-1);
            font-size: var(--text-sm);
            color: var(--primary);
            text-decoration: none;
        }
        
        .contact-link:hover {
            text-decoration: underline;
        }
        
        .contact-link i {
            width: 14px;
            height: 14px;
        }
        
        .mr-2 {
            margin-right: var(--spacing-2);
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
