<?php
/**
 * UMS - Student Notes View
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');

$pageTitle = 'Notes';
$currentPage = 'notes';

// Get student details
$stmt = $pdo->prepare("SELECT * FROM student_details WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$studentDetails = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all notes for student's course
$stmt = $pdo->prepare("
    SELECT n.*, s.subject_name, s.subject_code, u.first_name as faculty_name
    FROM notes n
    JOIN subjects s ON n.subject_id = s.id
    LEFT JOIN users u ON n.faculty_id = u.id
    WHERE s.course_id = ? AND n.status = 'active'
    ORDER BY n.created_at DESC
");
$stmt->execute([$studentDetails['course_id'] ?? 0]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get subjects for filter
$stmt = $pdo->prepare("SELECT * FROM subjects WHERE course_id = ? ORDER BY semester, subject_name");
$stmt->execute([$studentDetails['course_id'] ?? 0]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selectedSubject = $_GET['subject_id'] ?? '';

// Filter notes if subject selected
if ($selectedSubject) {
    $notes = array_filter($notes, fn($note) => $note['subject_id'] == $selectedSubject);
}

// Handle download tracking
if (isset($_GET['download']) && is_numeric($_GET['download'])) {
    $noteId = (int)$_GET['download'];
    $stmt = $pdo->prepare("UPDATE notes SET download_count = download_count + 1 WHERE id = ?");
    $stmt->execute([$noteId]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Student</title>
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
        .card-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
        .card-body { padding: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select { width: 100%; max-width: 300px; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; }
        .notes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; }
        .note-card { background: var(--bg-secondary); border-radius: 8px; padding: 1.25rem; transition: transform 0.2s, box-shadow 0.2s; }
        .note-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .note-card h4 { margin: 0 0 0.5rem; font-size: 1rem; }
        .note-card p { margin: 0 0 0.75rem; font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5; }
        .note-meta { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem; }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 500; }
        .badge-info { background: var(--role-student-light); color: var(--role-student); }
        .badge-secondary { background: #e5e7eb; color: #4b5563; }
        .note-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 0.75rem; border-top: 1px solid var(--border-color); }
        .note-date { font-size: 0.75rem; color: var(--text-secondary); }
        .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.85rem; font-weight: 500; cursor: pointer; border: none; text-decoration: none; }
        .btn svg { width: 16px; height: 16px; }
        .btn-primary { background: var(--role-student); color: white; }
        .btn-primary:hover { background: #047857; }
        .empty-state { text-align: center; padding: 3rem; color: var(--text-secondary); }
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
                    <h1>Study Notes</h1>
                    <p>Download study materials uploaded by faculty</p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Available Notes (<?php echo count($notes); ?>)</h3>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="form-group">
                            <label for="subject_id">Filter by Subject</label>
                            <select name="subject_id" id="subject_id" onchange="this.form.submit()">
                                <option value="">All Subjects</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>" <?php echo ($selectedSubject == $subject['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($subject['subject_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        
                        <?php if (empty($notes)): ?>
                            <div class="empty-state">
                                <i data-lucide="file-text"></i>
                                <p>No notes available</p>
                            </div>
                        <?php else: ?>
                            <div class="notes-grid">
                                <?php foreach ($notes as $note): ?>
                                    <div class="note-card">
                                        <h4><?php echo htmlspecialchars($note['title']); ?></h4>
                                        <p><?php echo htmlspecialchars($note['description'] ?? 'No description provided'); ?></p>
                                        <div class="note-meta">
                                            <span class="badge badge-info"><?php echo htmlspecialchars($note['subject_name']); ?></span>
                                            <span class="badge badge-secondary">
                                                <i data-lucide="download" style="width: 12px; height: 12px; display: inline;"></i>
                                                <?php echo $note['download_count']; ?> downloads
                                            </span>
                                        </div>
                                        <div class="note-footer">
                                            <span class="note-date">
                                                <?php echo date('M d, Y', strtotime($note['created_at'])); ?>
                                                <?php if ($note['faculty_name']): ?>
                                                    • By <?php echo htmlspecialchars($note['faculty_name']); ?>
                                                <?php endif; ?>
                                            </span>
                                            <a href="<?php echo htmlspecialchars($note['file_path']); ?>?download=<?php echo $note['id']; ?>" 
                                               target="_blank" class="btn btn-primary">
                                                <i data-lucide="download"></i> Download
                                            </a>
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
    
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
