<?php
require_once '../config.php';
require_once '../includes/Auth.php';

$auth = new Auth();
$auth->requireRole('faculty');

$faculty_id = $_SESSION['user_id'];

// Get faculty's subjects
$stmt = $pdo->prepare("
    SELECT s.*, c.course_name, d.department_name 
    FROM subjects s
    JOIN courses c ON s.course_id = c.course_id
    JOIN departments d ON c.department_id = d.department_id
    JOIN faculty_details fd ON fd.department_id = d.department_id
    WHERE fd.user_id = ?
    ORDER BY s.subject_name
");
$stmt->execute([$faculty_id]);
$subjects = $stmt->fetchAll();

$selected_subject = $_GET['subject_id'] ?? '';
$notes = [];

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
    $notes = $stmt->fetchAll();
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_note'])) {
    $subject_id = $_POST['subject_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    
    if (empty($title)) {
        $error = "Title is required.";
    } elseif (!isset($_FILES['note_file']) || $_FILES['note_file']['error'] !== UPLOAD_ERR_OK) {
        $error = "Please select a file to upload.";
    } else {
        $file = $_FILES['note_file'];
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'text/plain'];
        $allowed_extensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt'];
        
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $error = "Invalid file type. Allowed: PDF, DOC, DOCX, PPT, PPTX, TXT";
        } elseif ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
            $error = "File size must be less than 10MB.";
        } else {
            // Create uploads directory if not exists
            $upload_dir = '../uploads/notes/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $new_filename = uniqid('note_') . '_' . time() . '.' . $file_extension;
            $file_path = 'uploads/notes/' . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_filename)) {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO notes (subject_id, uploaded_by, title, description, file_path, file_type)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$subject_id, $faculty_id, $title, $description, $file_path, $file_extension]);
                    
                    $success = "Note uploaded successfully!";
                    $selected_subject = $subject_id;
                    
                    // Refresh notes list
                    $stmt = $pdo->prepare("
                        SELECT n.*, s.subject_name, u.first_name, u.last_name
                        FROM notes n
                        JOIN subjects s ON n.subject_id = s.subject_id
                        JOIN users u ON n.uploaded_by = u.user_id
                        WHERE n.subject_id = ?
                        ORDER BY n.created_at DESC
                    ");
                    $stmt->execute([$selected_subject]);
                    $notes = $stmt->fetchAll();
                    
                } catch (Exception $e) {
                    $error = "Error saving note: " . $e->getMessage();
                    unlink($upload_dir . $new_filename); // Remove uploaded file
                }
            } else {
                $error = "Failed to upload file.";
            }
        }
    }
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_note'])) {
    $note_id = $_POST['note_id'];
    
    try {
        // Get file path first
        $stmt = $pdo->prepare("SELECT file_path FROM notes WHERE note_id = ? AND uploaded_by = ?");
        $stmt->execute([$note_id, $faculty_id]);
        $note = $stmt->fetch();
        
        if ($note) {
            // Delete file
            $file_full_path = '../' . $note['file_path'];
            if (file_exists($file_full_path)) {
                unlink($file_full_path);
            }
            
            // Delete record
            $stmt = $pdo->prepare("DELETE FROM notes WHERE note_id = ?");
            $stmt->execute([$note_id]);
            
            $success = "Note deleted successfully!";
            
            // Refresh notes list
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
                $notes = $stmt->fetchAll();
            }
        }
    } catch (Exception $e) {
        $error = "Error deleting note: " . $e->getMessage();
    }
}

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
    <title>Notes Management - UMS</title>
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
                        <a href="students.php">
                            <i data-lucide="users"></i>
                            <span>Students</span>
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
                        <h1>Notes & Materials</h1>
                        <p class="text-muted">Upload and manage course materials</p>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('uploadModal')">
                        <i data-lucide="upload"></i>
                        Upload Note
                    </button>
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
                                        <?= htmlspecialchars($subject['subject_name']) ?> (<?= htmlspecialchars($subject['course_name']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Notes Grid -->
                <?php if ($selected_subject && !empty($notes)): ?>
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
                                <span class="badge badge-secondary"><?= strtoupper($note['file_type']) ?></span>
                                <span class="text-muted text-sm"><?= date('M d, Y', strtotime($note['created_at'])) ?></span>
                            </div>
                            <div class="note-actions">
                                <a href="../<?= htmlspecialchars($note['file_path']) ?>" target="_blank" class="btn btn-sm btn-secondary">
                                    <i data-lucide="download"></i>
                                    Download
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this note?')">
                                    <input type="hidden" name="note_id" value="<?= $note['note_id'] ?>">
                                    <input type="hidden" name="subject_id" value="<?= $selected_subject ?>">
                                    <button type="submit" name="delete_note" class="btn btn-sm btn-danger">
                                        <i data-lucide="trash-2"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php elseif ($selected_subject): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="folder-open" style="width: 48px; height: 48px;"></i>
                            <h3>No Notes Found</h3>
                            <p class="text-muted">No notes have been uploaded for this subject yet.</p>
                            <button class="btn btn-primary" onclick="openModal('uploadModal')">
                                <i data-lucide="upload"></i>
                                Upload First Note
                            </button>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i data-lucide="book-open" style="width: 48px; height: 48px;"></i>
                            <h3>Select a Subject</h3>
                            <p class="text-muted">Please select a subject to view or upload notes.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Upload Modal -->
    <div class="modal-overlay" id="uploadModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Upload Note</h3>
                <button class="modal-close" onclick="closeModal('uploadModal')">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Subject</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                            <option value="<?= $subject['subject_id'] ?>" <?= $selected_subject == $subject['subject_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subject['subject_name']) ?> (<?= htmlspecialchars($subject['course_name']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Title</label>
                        <input type="text" name="title" class="form-input" placeholder="Enter note title" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-textarea" rows="3" placeholder="Brief description of the content"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">File</label>
                        <div class="file-upload-area" id="fileUploadArea">
                            <input type="file" name="note_file" id="noteFile" class="file-input" 
                                   accept=".pdf,.doc,.docx,.ppt,.pptx,.txt" required>
                            <div class="file-upload-content">
                                <i data-lucide="upload-cloud" style="width: 48px; height: 48px;"></i>
                                <p>Click to upload or drag and drop</p>
                                <span class="text-muted text-sm">PDF, DOC, DOCX, PPT, PPTX, TXT (Max 10MB)</span>
                            </div>
                            <div class="file-selected hidden" id="fileSelected">
                                <i data-lucide="file"></i>
                                <span id="fileName"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('uploadModal')">Cancel</button>
                    <button type="submit" name="upload_note" class="btn btn-primary">
                        <i data-lucide="upload"></i>
                        Upload
                    </button>
                </div>
            </form>
        </div>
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
        }
        
        .note-actions {
            display: flex;
            gap: var(--spacing-2);
        }
        
        .file-upload-area {
            border: 2px dashed var(--border-light);
            border-radius: var(--radius-lg);
            padding: var(--spacing-6);
            text-align: center;
            cursor: pointer;
            transition: var(--transition-fast);
            position: relative;
        }
        
        .file-upload-area:hover {
            border-color: var(--primary);
            background: var(--primary-50);
        }
        
        .file-upload-area .file-input {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }
        
        .file-upload-content i {
            color: var(--text-muted);
            margin-bottom: var(--spacing-2);
        }
        
        .file-upload-content p {
            margin: 0;
            font-weight: var(--font-medium);
        }
        
        .file-selected {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
            color: var(--success);
        }
        
        .file-selected i {
            width: 20px;
            height: 20px;
        }
        
        .inline {
            display: inline;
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
        
        // File upload preview
        document.getElementById('noteFile').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                document.querySelector('.file-upload-content').classList.add('hidden');
                document.getElementById('fileSelected').classList.remove('hidden');
                document.getElementById('fileName').textContent = file.name;
                lucide.createIcons();
            }
        });
        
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
