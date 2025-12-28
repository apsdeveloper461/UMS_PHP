<?php
/**
 * UMS - Faculty Notes Management
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('faculty');

$pageTitle = 'Notes';
$currentPage = 'notes';

$message = '';
$error = '';

// Get faculty's assigned subjects
$stmt = $pdo->prepare("
    SELECT fs.*, s.id as subject_id, s.subject_code, s.subject_name, c.course_name
    FROM faculty_subjects fs
    JOIN subjects s ON fs.subject_id = s.id
    JOIN courses c ON s.course_id = c.id
    WHERE fs.faculty_id = ?
    ORDER BY s.subject_name
");
$stmt->execute([$_SESSION['user_id']]);
$assignedSubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle note upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'upload_note') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (!$subjectId || !$title) {
            $error = 'Please fill all required fields.';
        } elseif (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
            ];
            $errorCode = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
            $error = 'Upload error: ' . ($uploadErrors[$errorCode] ?? 'Unknown error');
        } else {
            // Use absolute path for file operations
            $baseDir = dirname(__DIR__) . '/uploads/notes/';
            if (!is_dir($baseDir)) {
                mkdir($baseDir, 0775, true);
            }
            
            $fileName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['file']['name']));
            $filePath = $baseDir . $fileName;
            $dbPath = 'uploads/notes/' . $fileName; // Store relative URL path for download
            
            if (move_uploaded_file($_FILES['file']['tmp_name'], $filePath)) {
                try {
                    $fileType = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
                    $fileSize = $_FILES['file']['size'];
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO notes (faculty_id, subject_id, title, description, file_path, file_name, file_type, file_size)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$_SESSION['user_id'], $subjectId, $title, $description, $dbPath, $_FILES['file']['name'], $fileType, $fileSize]);
                    $message = 'Note uploaded successfully!';
                } catch (PDOException $e) {
                    $error = 'Error uploading note: ' . $e->getMessage();
                }
            } else {
                $error = 'Failed to move uploaded file. Check directory permissions.';
            }
        }
    }
    
    if ($action === 'delete_note') {
        $noteId = (int)($_POST['note_id'] ?? 0);
        
        try {
            $stmt = $pdo->prepare("DELETE FROM notes WHERE id = ? AND faculty_id = ?");
            $stmt->execute([$noteId, $_SESSION['user_id']]);
            $message = 'Note deleted successfully!';
        } catch (PDOException $e) {
            $error = 'Error deleting note.';
        }
    }
}

// Get faculty's notes
$stmt = $pdo->prepare("
    SELECT n.*, s.subject_name
    FROM notes n
    JOIN subjects s ON n.subject_id = s.id
    WHERE n.faculty_id = ?
    ORDER BY n.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Faculty</title>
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
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .page-header h1 { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 600; }
        .page-header p { margin: 0; color: var(--text-secondary); }
        .card { background: white; border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select, .form-group input, .form-group textarea { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 8px; font-size: 0.95rem; font-weight: 500; cursor: pointer; border: none; }
        .btn svg { width: 18px; height: 18px; }
        .btn-primary { background: var(--role-faculty); color: white; }
        .btn-primary:hover { background: #0e7490; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-sm { padding: 0.5rem 1rem; font-size: 0.85rem; }
        .alert { padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
        .alert.success { background: #dcfce7; color: #166534; }
        .alert.error { background: #fee2e2; color: #dc2626; }
        .notes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; }
        .note-card { background: var(--bg-secondary); border-radius: 8px; padding: 1.25rem; }
        .note-card h4 { margin: 0 0 0.5rem; font-size: 1rem; }
        .note-card p { margin: 0 0 0.75rem; font-size: 0.85rem; color: var(--text-secondary); }
        .note-meta { display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: var(--text-secondary); }
        .badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; background: var(--role-faculty-light); color: var(--role-faculty); }
        .empty-state { text-align: center; padding: 3rem; color: var(--text-secondary); }
        .modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .modal-overlay.active { display: flex; }
        .modal { background: white; border-radius: 12px; width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .modal-header h3 { margin: 0; }
        .modal-close { background: none; border: none; cursor: pointer; padding: 0.5rem; color: var(--text-secondary); }
        .modal-body { padding: 1.5rem; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem; border-top: 1px solid var(--border-color); }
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
                    <div>
                        <h1>Study Notes</h1>
                        <p>Upload and manage study materials</p>
                    </div>
                    <button class="btn btn-primary" onclick="openModal()">
                        <i data-lucide="upload"></i> Upload Note
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert success"><i data-lucide="check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert error"><i data-lucide="alert-circle"></i> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header"><h3>My Uploaded Notes (<?php echo count($notes); ?>)</h3></div>
                    <div class="card-body">
                        <?php if (empty($notes)): ?>
                            <div class="empty-state">
                                <i data-lucide="file-text"></i>
                                <p>No notes uploaded yet</p>
                            </div>
                        <?php else: ?>
                            <div class="notes-grid">
                                <?php foreach ($notes as $note): ?>
                                    <div class="note-card">
                                        <h4><?php echo htmlspecialchars($note['title']); ?></h4>
                                        <p><?php echo htmlspecialchars($note['description'] ?? 'No description'); ?></p>
                                        <span class="badge"><?php echo htmlspecialchars($note['subject_name']); ?></span>
                                        <div class="note-meta" style="margin-top: 0.75rem;">
                                            <span><?php echo date('M d, Y', strtotime($note['created_at'])); ?></span>
                                            <div style="display: flex; gap: 0.5rem;">
                                                <a href="../<?php echo htmlspecialchars($note['file_path']); ?>" target="_blank" class="btn btn-primary btn-sm" download>
                                                    <i data-lucide="download"></i>
                                                </a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this note?');">
                                                    <input type="hidden" name="action" value="delete_note">
                                                    <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm"><i data-lucide="trash-2"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Upload Modal -->
    <div class="modal-overlay" id="uploadModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Upload Note</h3>
                <button class="modal-close" onclick="closeModal()"><i data-lucide="x"></i></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="upload_note">
                    
                    <div class="form-group">
                        <label for="subject_id">Subject *</label>
                        <select name="subject_id" id="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($assignedSubjects as $subject): ?>
                                <option value="<?php echo $subject['subject_id']; ?>"><?php echo htmlspecialchars($subject['subject_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="title">Title *</label>
                        <input type="text" name="title" id="title" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea name="description" id="description"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="file">File *</label>
                        <input type="file" name="file" id="file" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i data-lucide="upload"></i> Upload</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        lucide.createIcons();
        
        function openModal() {
            document.getElementById('uploadModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('uploadModal').classList.remove('active');
        }
    </script>
</body>
</html>
