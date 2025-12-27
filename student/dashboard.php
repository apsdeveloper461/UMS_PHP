<?php
/**
 * UMS - Student Dashboard
 */

require_once __DIR__ . '/../config/config.php';
requireRole('student');

$db = getDB();
$userId = $_SESSION['user_id'];

// Get student details
$stmt = $db->prepare("
    SELECT u.*, sd.*, c.course_name, c.course_code, d.dept_name
    FROM users u
    JOIN student_details sd ON u.id = sd.user_id
    LEFT JOIN courses c ON sd.course_id = c.id
    LEFT JOIN departments d ON c.department_id = d.id
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$student = $stmt->fetch();

// Get attendance summary
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_classes,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
    FROM attendance WHERE student_id = ?
");
$stmt->execute([$userId]);
$attendance = $stmt->fetch();
$attendancePercent = $attendance['total_classes'] > 0 
    ? round(($attendance['present'] / $attendance['total_classes']) * 100) 
    : 0;

// Get current semester subjects
$stmt = $db->prepare("
    SELECT s.*, 
        (SELECT COUNT(*) FROM notes WHERE subject_id = s.id AND status = 'active') as notes_count
    FROM subjects s 
    WHERE s.course_id = ? AND s.semester = ?
");
$stmt->execute([$student['course_id'] ?? 0, $student['current_semester'] ?? 1]);
$subjects = $stmt->fetchAll();

// Get recent marks
$stmt = $db->prepare("
    SELECT m.*, s.subject_name, s.subject_code
    FROM marks m
    JOIN subjects s ON m.subject_id = s.id
    WHERE m.student_id = ?
    ORDER BY m.created_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentMarks = $stmt->fetchAll();

// Get issued books
$stmt = $db->prepare("
    SELECT bi.*, b.title, b.author
    FROM book_issues bi
    JOIN books b ON bi.book_id = b.id
    WHERE bi.student_id = ? AND bi.status = 'issued'
");
$stmt->execute([$userId]);
$issuedBooks = $stmt->fetchAll();

// Get hostel allocation
$stmt = $db->prepare("
    SELECT ra.*, hr.room_number, hr.room_type, hb.building_name
    FROM room_allocations ra
    JOIN hostel_rooms hr ON ra.room_id = hr.id
    JOIN hostel_buildings hb ON hr.building_id = hb.id
    WHERE ra.student_id = ? AND ra.status = 'active'
");
$stmt->execute([$userId]);
$hostelRoom = $stmt->fetch();

// Get recent notes
$stmt = $db->prepare("
    SELECT n.*, s.subject_name, u.first_name as faculty_name
    FROM notes n
    JOIN subjects s ON n.subject_id = s.id
    JOIN users u ON n.faculty_id = u.id
    WHERE s.course_id = ? AND s.semester = ? AND n.status = 'active'
    ORDER BY n.created_at DESC
    LIMIT 5
");
$stmt->execute([$student['course_id'] ?? 0, $student['current_semester'] ?? 1]);
$recentNotes = $stmt->fetchAll();

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - UMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="sidebar-logo-icon" style="background: linear-gradient(135deg, var(--role-student) 0%, var(--success-600) 100%);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                            <path d="M6 12v5c0 2 2 3 6 3s6-1 6-3v-5"/>
                        </svg>
                    </div>
                    <div class="sidebar-logo-text">
                        <h1>UMS</h1>
                        <span>Student Portal</span>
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
                    <div class="nav-section-title">Academic</div>
                    <a href="subjects.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">My Subjects</span>
                    </a>
                    <a href="attendance.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/>
                                <line x1="16" x2="16" y1="2" y2="6"/>
                                <line x1="8" x2="8" y1="2" y2="6"/>
                                <line x1="3" x2="21" y1="10" y2="10"/>
                                <path d="m9 16 2 2 4-4"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Attendance</span>
                    </a>
                    <a href="marks.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Marks & Results</span>
                    </a>
                    <a href="notes.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" x2="12" y1="15" y2="3"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Notes & Materials</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Services</div>
                    <a href="library.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Library</span>
                        <?php if (count($issuedBooks) > 0): ?>
                        <span class="nav-item-badge"><?php echo count($issuedBooks); ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="hostel.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Hostel</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Account</div>
                    <a href="profile.php" class="nav-item">
                        <span class="nav-item-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <span class="nav-item-text">Profile</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <img src="../assets/images/default-avatar.png" alt="Student" class="sidebar-user-avatar">
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name"><?php echo htmlspecialchars($currentUser['first_name']); ?></div>
                        <div class="sidebar-user-role">Student</div>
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
                <!-- Welcome Card -->
                <div class="card mb-6" style="background: linear-gradient(135deg, var(--role-student) 0%, var(--success-600) 100%); color: white;">
                    <div class="card-body">
                        <div class="flex justify-between items-center flex-wrap gap-4">
                            <div>
                                <h2 style="color: white; margin-bottom: var(--spacing-2);">
                                    Welcome back, <?php echo htmlspecialchars($currentUser['first_name']); ?>! 👋
                                </h2>
                                <p style="color: rgba(255,255,255,0.9); margin: 0;">
                                    <?php echo htmlspecialchars($student['course_name'] ?? 'N/A'); ?> - Semester <?php echo $student['current_semester'] ?? 1; ?>
                                </p>
                                <p style="color: rgba(255,255,255,0.8); margin-top: var(--spacing-1); font-size: var(--text-sm);">
                                    Roll Number: <?php echo htmlspecialchars($student['roll_number'] ?? 'N/A'); ?>
                                </p>
                            </div>
                            <div class="text-right hidden-mobile">
                                <div style="font-size: var(--text-sm); opacity: 0.9;">Current Session</div>
                                <div style="font-size: var(--text-2xl); font-weight: var(--font-bold);">
                                    <?php echo date('Y') . '-' . (date('Y') + 1); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card" style="--stat-color: var(--success);">
                        <div class="stat-icon success">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Attendance</div>
                            <div class="stat-value"><?php echo $attendancePercent; ?>%</div>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar <?php echo $attendancePercent >= 75 ? 'success' : ($attendancePercent >= 60 ? 'warning' : 'danger'); ?>" 
                                     style="width: <?php echo $attendancePercent; ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--primary);">
                        <div class="stat-icon primary">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Subjects</div>
                            <div class="stat-value"><?php echo count($subjects); ?></div>
                            <div class="stat-change">This semester</div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--role-librarian);">
                        <div class="stat-icon warning">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Books Issued</div>
                            <div class="stat-value"><?php echo count($issuedBooks); ?></div>
                            <div class="stat-change">Currently borrowed</div>
                        </div>
                    </div>

                    <div class="stat-card" style="--stat-color: var(--role-warden);">
                        <div class="stat-icon" style="background: var(--role-warden-light); color: var(--role-warden);">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Hostel Room</div>
                            <div class="stat-value"><?php echo $hostelRoom ? htmlspecialchars($hostelRoom['room_number']) : 'N/A'; ?></div>
                            <div class="stat-change"><?php echo $hostelRoom ? htmlspecialchars($hostelRoom['building_name']) : 'Not allocated'; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Main Grid -->
                <div class="widgets-grid widgets-grid-2">
                    <!-- Current Subjects -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Current Subjects</h3>
                            <a href="subjects.php" class="btn btn-ghost btn-sm">View All</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($subjects)): ?>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Subject</th>
                                            <th>Credits</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($subjects as $subject): ?>
                                        <tr>
                                            <td>
                                                <div class="font-medium"><?php echo htmlspecialchars($subject['subject_name']); ?></div>
                                                <div class="text-sm text-muted"><?php echo htmlspecialchars($subject['subject_code']); ?></div>
                                            </td>
                                            <td><?php echo $subject['credits']; ?></td>
                                            <td>
                                                <?php if ($subject['notes_count'] > 0): ?>
                                                <a href="notes.php?subject=<?php echo $subject['id']; ?>" class="badge badge-primary">
                                                    <?php echo $subject['notes_count']; ?> files
                                                </a>
                                                <?php else: ?>
                                                <span class="badge badge-gray">No notes</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                                    </svg>
                                </div>
                                <h4 class="empty-state-title">No Subjects Found</h4>
                                <p class="empty-state-text">Subjects will appear here once assigned.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Notes -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Recent Notes</h3>
                            <a href="notes.php" class="btn btn-ghost btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentNotes)): ?>
                            <div class="activity-list">
                                <?php foreach ($recentNotes as $note): ?>
                                <div class="activity-item">
                                    <div class="activity-icon primary">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                            <polyline points="14 2 14 8 20 8"/>
                                        </svg>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($note['title']); ?></div>
                                        <p class="activity-text">
                                            <?php echo htmlspecialchars($note['subject_name']); ?> - 
                                            by <?php echo htmlspecialchars($note['faculty_name']); ?>
                                        </p>
                                        <span class="activity-time"><?php echo timeAgo($note['created_at']); ?></span>
                                    </div>
                                    <a href="download.php?id=<?php echo $note['id']; ?>" class="btn btn-ghost btn-icon btn-sm">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="7 10 12 15 17 10"/>
                                            <line x1="12" x2="12" y1="15" y2="3"/>
                                        </svg>
                                    </a>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <div class="empty-state">
                                <p class="text-muted">No notes available yet</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Library Status -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Library - Issued Books</h3>
                            <a href="library.php" class="btn btn-ghost btn-sm">Browse Library</a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($issuedBooks)): ?>
                            <div class="activity-list">
                                <?php foreach ($issuedBooks as $book): ?>
                                <div class="activity-item">
                                    <div class="activity-icon warning">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                                        </svg>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($book['title']); ?></div>
                                        <p class="activity-text">by <?php echo htmlspecialchars($book['author']); ?></p>
                                        <span class="activity-time">
                                            Due: <?php echo formatDate($book['due_date']); ?>
                                            <?php if (strtotime($book['due_date']) < time()): ?>
                                            <span class="badge badge-danger ml-2">Overdue</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                                    </svg>
                                </div>
                                <h4 class="empty-state-title">No Books Issued</h4>
                                <p class="empty-state-text">Visit the library to borrow books</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Hostel Info -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Hostel Information</h3>
                        </div>
                        <div class="card-body">
                            <?php if ($hostelRoom): ?>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="p-4 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-sm text-muted mb-1">Building</div>
                                    <div class="font-semibold"><?php echo htmlspecialchars($hostelRoom['building_name']); ?></div>
                                </div>
                                <div class="p-4 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-sm text-muted mb-1">Room Number</div>
                                    <div class="font-semibold"><?php echo htmlspecialchars($hostelRoom['room_number']); ?></div>
                                </div>
                                <div class="p-4 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-sm text-muted mb-1">Room Type</div>
                                    <div class="font-semibold"><?php echo ucfirst($hostelRoom['room_type']); ?></div>
                                </div>
                                <div class="p-4 rounded-lg" style="background: var(--bg-secondary);">
                                    <div class="text-sm text-muted mb-1">Allocation Date</div>
                                    <div class="font-semibold"><?php echo formatDate($hostelRoom['allocation_date']); ?></div>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                        <polyline points="9 22 9 12 15 12 15 22"/>
                                    </svg>
                                </div>
                                <h4 class="empty-state-title">No Room Allocated</h4>
                                <p class="empty-state-text">Contact hostel office for room allocation</p>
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
