<?php
/**
 * UMS - Warden Room Allocation
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('warden');

$pageTitle = 'Allocate Room';
$currentPage = 'allocate';

$message = '';
$error = '';

// Get warden's building
$stmt = $pdo->prepare("SELECT * FROM hostel_buildings WHERE warden_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$building = $stmt->fetch(PDO::FETCH_ASSOC);
$buildingId = $building['id'] ?? 0;

// Get available rooms
$stmt = $pdo->prepare("
    SELECT * FROM hostel_rooms 
    WHERE building_id = ? AND status = 'available' AND occupied < capacity
    ORDER BY floor_number, room_number
");
$stmt->execute([$buildingId]);
$availableRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get students
$stmt = $pdo->query("
    SELECT sd.user_id, sd.roll_number, u.first_name, u.last_name
    FROM student_details sd
    JOIN users u ON sd.user_id = u.id
    ORDER BY u.first_name
");
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle allocation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $roomId = (int)($_POST['room_id'] ?? 0);
    
    if (!$studentId || !$roomId) {
        $error = 'Please select both student and room.';
    } else {
        try {
            // Check if student already has an active allocation
            $stmt = $pdo->prepare("SELECT id FROM room_allocations WHERE student_id = ? AND status = 'active'");
            $stmt->execute([$studentId]);
            if ($stmt->fetch()) {
                $error = 'This student already has an active room allocation.';
            } else {
                $pdo->beginTransaction();
                
                // Update room occupancy
                $stmt = $pdo->prepare("UPDATE hostel_rooms SET occupied = occupied + 1 WHERE id = ? AND building_id = ? AND occupied < capacity");
                $stmt->execute([$roomId, $buildingId]);
                
                if ($stmt->rowCount() > 0) {
                    // Insert room allocation record
                    $stmt = $pdo->prepare("
                        INSERT INTO room_allocations (room_id, student_id, allocated_by, allocation_date, academic_year, status)
                        VALUES (?, ?, ?, CURDATE(), ?, 'active')
                    ");
                    $academicYear = date('Y');
                    $stmt->execute([$roomId, $studentId, $_SESSION['user_id'], $academicYear]);
                    
                    $pdo->commit();
                    $message = 'Room allocated successfully!';
                } else {
                    $pdo->rollBack();
                    $error = 'Room is full or not available.';
                }
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Error allocating room: ' . $e->getMessage();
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
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select, .form-group input { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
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
                    <h1>Allocate Room</h1>
                    <p>Assign a room to a student</p>
                </div>
                
                <?php if ($message): ?><div class="alert success"><?php echo $message; ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>
                
                <div class="card">
                    <div class="card-header"><h3>Room Allocation Form</h3></div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="student_id">Select Student</label>
                                <select name="student_id" id="student_id" required>
                                    <option value="">Choose Student</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?php echo $student['user_id']; ?>">
                                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['roll_number'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="room_id">Select Room</label>
                                <select name="room_id" id="room_id" required>
                                    <option value="">Choose Room</option>
                                    <?php foreach ($availableRooms as $room): ?>
                                        <option value="<?php echo $room['id']; ?>">
                                            Room <?php echo htmlspecialchars($room['room_number']); ?> 
                                            (Floor <?php echo $room['floor_number']; ?>, 
                                            <?php echo ucfirst($room['room_type']); ?>, 
                                            <?php echo $room['capacity'] - $room['occupied']; ?> beds available)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i data-lucide="user-plus"></i> Allocate Room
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
