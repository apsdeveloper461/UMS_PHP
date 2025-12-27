<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('student');

$student_id = $_SESSION['user_id'];

// Get student's course info
$stmt = $pdo->prepare("
    SELECT s.*, c.course_name, c.course_code, d.department_name
    FROM students s
    JOIN courses c ON s.course_id = c.course_id
    JOIN departments d ON c.department_id = d.department_id
    WHERE s.user_id = ?
");
$stmt->execute([$student_id]);
$student_info = $stmt->fetch();

// Get all subjects for student's course
$stmt = $pdo->prepare("
    SELECT s.* FROM subjects s
    WHERE s.course_id = ?
    ORDER BY s.subject_name
");
$stmt->execute([$student_info['course_id']]);
$subjects = $stmt->fetchAll();

$selected_subject = $_GET['subject_id'] ?? '';

// Get notes for selected subject or all
if ($selected_subject) {
    $stmt = $pdo->prepare("
        SELECT n.*, s.subject_name, u.first_name, u.last_name
        FROM notes n
        JOIN subjects s ON n.subject_id = s.subject_id
        JOIN users u ON n.uploaded_by = u.user_id
        WHERE n.subject_id = ?
        ORDER BY n.created_at DESC
    ");
    $stmt->execute([$selected_subject]);
} else {
    $stmt = $pdo->prepare("
        SELECT n.*, s.subject_name, u.first_name, u.last_name
        FROM notes n
        JOIN subjects s ON n.subject_id = s.subject_id
        JOIN users u ON n.uploaded_by = u.user_id
        WHERE s.course_id = ?
        ORDER BY n.created_at DESC
    ");
    $stmt->execute([$student_info['course_id']]);
}
$notes = $stmt->fetchAll();

// File type icons
function getFileIcon($type) {
    $icons = [
        'pdf' => 'file-text',
        'doc' => 'file-text',
        'docx' => 'file-text',
        'ppt' => 'presentation',
        'pptx' => 'presentation',
        'txt' => 'file'
    ];
    return $icons[$type] ?? 'file';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Notes - UMS</title>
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
                    <li class="active">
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
                    <li>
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
                        <h1>Course Notes</h1>
                        <p class="text-muted">Download study materials uploaded by faculty</p>
                    </div>
                </div>
                
                <!-- Filter Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="flex gap-4 flex-wrap items-end">
                            <div class="form-group mb-0" style="flex: 1; min-width: 250px;">
                                <label class="form-label">Filter by Subject</label>
                                <select name="subject_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Subjects</option>
                                    <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= $subject['subject_id'] ?>" <?= $selected_subject == $subject['subject_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($subject['subject_name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Notes Grid -->
                <?php if (empty($notes)): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="folder-open" style="width: 48px; height: 48px;"></i>
                            <h3>No Notes Available</h3>
                            <p class="text-muted">No study materials have been uploaded for your course yet.</p>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-3 gap-4">
                    <?php foreach ($notes as $note): ?>
                    <div class="card note-card">
                        <div class="card-body">
                            <div class="note-icon">
                                <i data-lucide="<?= getFileIcon($note['file_type']) ?>"></i>
                            </div>
                            <h4 class="note-title"><?= htmlspecialchars($note['title']) ?></h4>
                            <?php if ($note['description']): ?>
                            <p class="note-description text-muted"><?= htmlspecialchars($note['description']) ?></p>
                            <?php endif; ?>
                            <div class="note-meta">
                                <span class="badge badge-primary"><?= htmlspecialchars($note['subject_name']) ?></span>
                                <span class="badge badge-secondary"><?= strtoupper($note['file_type']) ?></span>
                            </div>
                            <div class="note-footer">
                                <div class="note-author">
                                    <i data-lucide="user"></i>
                                    <span><?= htmlspecialchars($note['first_name'] . ' ' . $note['last_name']) ?></span>
                                </div>
                                <span class="note-date"><?= date('M d, Y', strtotime($note['created_at'])) ?></span>
                            </div>
                            <a href="../<?= htmlspecialchars($note['file_path']) ?>" target="_blank" class="btn btn-primary w-full mt-3">
                                <i data-lucide="download"></i>
                                Download
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <style>
        .note-card {
            transition: transform var(--transition-fast), box-shadow var(--transition-fast);
        }
        
        .note-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .note-icon {
            width: 60px;
            height: 60px;
            border-radius: var(--radius-lg);
            background: linear-gradient(135deg, var(--primary-50), var(--primary-100));
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: var(--spacing-3);
        }
        
        .note-icon i {
            width: 28px;
            height: 28px;
            color: var(--primary);
        }
        
        .note-title {
            font-size: var(--text-base);
            font-weight: var(--font-semibold);
            margin-bottom: var(--spacing-2);
            color: var(--text-primary);
        }
        
        .note-description {
            font-size: var(--text-sm);
            margin-bottom: var(--spacing-3);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .note-meta {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
            margin-bottom: var(--spacing-3);
            flex-wrap: wrap;
        }
        
        .note-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: var(--spacing-3);
            border-top: 1px solid var(--border-light);
            font-size: var(--text-sm);
        }
        
        .note-author {
            display: flex;
            align-items: center;
            gap: var(--spacing-1);
            color: var(--text-muted);
        }
        
        .note-author i {
            width: 14px;
            height: 14px;
        }
        
        .note-date {
            color: var(--text-muted);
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
