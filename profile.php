<?php
/**
 * UMS - User Profile Page
 * Accessible by all authenticated users
 */

require_once __DIR__ . '/config/config.php';

// Check if logged in
requireLogin();

$db = getDB();
$user = getCurrentUser();

if (!$user) {
    redirect('login.php');
}

$errors = [];
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    // Validation
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Check if email is already used by another user
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user['id']]);
    if ($stmt->fetch()) {
        $errors[] = 'Email is already in use';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $db->prepare("UPDATE users SET email = ?, phone = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$email, $phone, $user['id']]);
            
            // Update session email
            $_SESSION['user_email'] = $email;
            
            // Refresh user data
            $user = getCurrentUser();
            
            $success = 'Profile updated successfully!';
        } catch (Exception $e) {
            $errors[] = 'Failed to update profile';
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($current_password)) {
        $errors[] = 'Current password is required';
    }
    if (empty($new_password)) {
        $errors[] = 'New password is required';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters';
    }
    if ($new_password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Verify current password
    if (empty($errors)) {
        if (!password_verify($current_password, $user['password'])) {
            $errors[] = 'Current password is incorrect';
        }
    }
    
    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashedPassword, $user['id']]);
            
            $success = 'Password changed successfully!';
        } catch (Exception $e) {
            $errors[] = 'Failed to change password';
        }
    }
}


// Get user details based on role
$roleDetails = null;
switch ($user['role']) {
    case 'student':
        $stmt = $db->prepare("
            SELECT sd.*, c.course_name, d.dept_name as department_name
            FROM student_details sd
            LEFT JOIN courses c ON sd.course_id = c.id
            LEFT JOIN departments d ON c.department_id = d.id
            WHERE sd.user_id = ?
        ");
        $stmt->execute([$user['id']]);
        $roleDetails = $stmt->fetch();
        break;
        
    case 'faculty':
        $stmt = $db->prepare("
            SELECT fd.*, d.dept_name as department_name
            FROM faculty_details fd
            LEFT JOIN departments d ON fd.department_id = d.id
            WHERE fd.user_id = ?
        ");
        $stmt->execute([$user['id']]);
        $roleDetails = $stmt->fetch();
        break;
        
    case 'librarian':
        $stmt = $db->prepare("SELECT * FROM librarian_details WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $roleDetails = $stmt->fetch();
        break;
        
    case 'warden':
        $stmt = $db->prepare("
            SELECT wd.*, hb.building_name
            FROM warden_details wd
            LEFT JOIN hostel_buildings hb ON wd.building_id = hb.id
            WHERE wd.user_id = ?
        ");
        $stmt->execute([$user['id']]);
        $roleDetails = $stmt->fetch();
        break;
}

// Determine dashboard URL based on role
$dashboardUrl = SITE_URL . '/' . $user['role'] . '/dashboard.php';
$userName = $user['first_name'] . ' ' . $user['last_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/variables.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/dashboard.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i data-lucide="graduation-cap"></i>
                    <span>UMS</span>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="<?= $dashboardUrl ?>" class="nav-link">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Dashboard</span>
                </a>
                <a href="<?= SITE_URL ?>/profile.php" class="nav-link active">
                    <i data-lucide="user"></i>
                    <span>My Profile</span>
                </a>
                <a href="<?= SITE_URL ?>/api/auth/logout.php" class="nav-link">
                    <i data-lucide="log-out"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header">
                <button class="menu-toggle" id="menuToggle">
                    <i data-lucide="menu"></i>
                </button>
                <div class="header-right">
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars($userName) ?></span>
                        <span class="user-role"><?= ucfirst($user['role']) ?></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <h1><i data-lucide="user"></i> My Profile</h1>
                    <p>Manage your account settings and profile information</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i data-lucide="alert-circle"></i>
                        <ul style="margin: 0; padding-left: 20px;">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i data-lucide="check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <div class="grid grid-2">
                    <!-- Profile Information -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i data-lucide="user-circle"></i> Profile Information
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label class="form-label">User ID</label>
                                    <input type="text" class="form-input" value="<?= htmlspecialchars($user['user_id']) ?>" disabled>
                                    <small class="text-muted">User ID cannot be changed</small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-input" value="<?= htmlspecialchars($userName) ?>" disabled>
                                    <small class="text-muted">Contact admin to change your name</small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-input" value="<?= htmlspecialchars($user['email']) ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-input" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Role</label>
                                    <input type="text" class="form-input" value="<?= ucfirst($user['role']) ?>" disabled>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i data-lucide="save"></i> Update Profile
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Role-Specific Information -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i data-lucide="info"></i> <?= ucfirst($user['role']) ?> Details
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if ($roleDetails): ?>
                                <?php if ($user['role'] === 'student'): ?>
                                    <div class="info-grid">
                                        <div class="info-item">
                                            <span class="info-label">Roll Number</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['roll_number'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Course</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['course_name'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Department</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['department_name'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Semester</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['current_semester'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Admission Date</span>
                                            <span class="info-value"><?= $roleDetails['admission_date'] ? date('d M Y', strtotime($roleDetails['admission_date'])) : 'N/A' ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Batch Year</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['batch_year'] ?? 'N/A') ?></span>
                                        </div>
                                    </div>
                                <?php elseif ($user['role'] === 'faculty'): ?>
                                    <div class="info-grid">
                                        <div class="info-item">
                                            <span class="info-label">Employee ID</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['employee_id'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Department</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['department_name'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Designation</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['designation'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Qualification</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['qualification'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Joining Date</span>
                                            <span class="info-value"><?= $roleDetails['joining_date'] ? date('d M Y', strtotime($roleDetails['joining_date'])) : 'N/A' ?></span>
                                        </div>
                                    </div>
                                <?php elseif ($user['role'] === 'librarian'): ?>
                                    <div class="info-grid">
                                        <div class="info-item">
                                            <span class="info-label">Employee ID</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['employee_id'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Designation</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['designation'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Joining Date</span>
                                            <span class="info-value"><?= $roleDetails['joining_date'] ? date('d M Y', strtotime($roleDetails['joining_date'])) : 'N/A' ?></span>
                                        </div>
                                    </div>
                                <?php elseif ($user['role'] === 'warden'): ?>
                                    <div class="info-grid">
                                        <div class="info-item">
                                            <span class="info-label">Employee ID</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['employee_id'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Building</span>
                                            <span class="info-value"><?= htmlspecialchars($roleDetails['building_name'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Joining Date</span>
                                            <span class="info-value"><?= $roleDetails['joining_date'] ? date('d M Y', strtotime($roleDetails['joining_date'])) : 'N/A' ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <p class="text-muted">No additional details available</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i data-lucide="lock"></i> Change Password
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label class="form-label">Current Password *</label>
                                    <input type="password" name="current_password" class="form-input" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">New Password *</label>
                                    <input type="password" name="new_password" class="form-input" required minlength="6">
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Confirm New Password *</label>
                                    <input type="password" name="confirm_password" class="form-input" required>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-warning">
                                    <i data-lucide="key"></i> Change Password
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Account Information -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i data-lucide="calendar"></i> Account Information
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label">Account Created</span>
                                    <span class="info-value"><?= date('d M Y, h:i A', strtotime($user['created_at'])) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Last Updated</span>
                                    <span class="info-value"><?= date('d M Y, h:i A', strtotime($user['updated_at'] ?? $user['created_at'])) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Account Status</span>
                                    <span class="badge badge-<?= $user['status'] === 'active' ? 'success' : 'error' ?>">
                                        <?= ucfirst($user['status']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        .info-grid {
            display: grid;
            gap: 1rem;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            padding: 0.75rem;
            background: var(--bg-secondary);
            border-radius: var(--radius);
        }
        
        .info-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: var(--text-secondary);
            font-weight: 600;
        }
        
        .info-value {
            font-size: 1rem;
            color: var(--text-primary);
            font-weight: 500;
        }
    </style>

    <script>
        lucide.createIcons();
        
        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>
