<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('admin');

$pageTitle = 'Settings';
$currentPage = 'settings';

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'update_profile':
                $first_name = trim($_POST['first_name'] ?? '');
                $last_name = trim($_POST['last_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                
                if (empty($first_name) || empty($last_name) || empty($email)) {
                    throw new Exception('First name, last name and email are required');
                }
                
                // Check if email is taken by another user
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $_SESSION['user_id']]);
                if ($stmt->fetch()) {
                    throw new Exception('Email already in use by another account');
                }
                
                $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->execute([$first_name, $last_name, $email, $phone, $_SESSION['user_id']]);
                
                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                $_SESSION['email'] = $email;
                
                $message = 'Profile updated successfully';
                $messageType = 'success';
                break;
                
            case 'change_password':
                $current_password = $_POST['current_password'] ?? '';
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                if (empty($current_password) || empty($new_password)) {
                    throw new Exception('All password fields are required');
                }
                
                if ($new_password !== $confirm_password) {
                    throw new Exception('New passwords do not match');
                }
                
                if (strlen($new_password) < 6) {
                    throw new Exception('Password must be at least 6 characters');
                }
                
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
                
                if (!password_verify($current_password, $user['password'])) {
                    throw new Exception('Current password is incorrect');
                }
                
                // Update password
                $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
                
                $message = 'Password changed successfully';
                $messageType = 'success';
                break;
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

// Get system statistics
$stats = [];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$stats['users'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM courses");
$stats['courses'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM departments");
$stats['departments'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM subjects");
$stats['subjects'] = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - UMS Admin</title>
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/base.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/utilities.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .card-header i {
            width: 24px;
            height: 24px;
            color: var(--primary-color);
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-group:last-child {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .form-group input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: border-color 0.2s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.1);
        }
        
        .form-group input:disabled {
            background: var(--bg-secondary);
            color: var(--text-secondary);
        }
        
        /* Password Toggle Styles */
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .password-wrapper input {
            padding-right: 45px;
        }
        
        .password-toggle {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .password-toggle:hover {
            color: var(--primary-color);
        }
        
        .password-toggle svg {
            width: 18px;
            height: 18px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-block {
            width: 100%;
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert i {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }
        
        .alert.success {
            background: #dcfce7;
            color: #166534;
        }
        
        .alert.error {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .stat-item {
            background: var(--bg-secondary);
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-item h3 {
            margin: 0;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .stat-item p {
            margin: 0.25rem 0 0;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .info-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .info-list li {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .info-list li:last-child {
            border-bottom: none;
        }
        
        .info-list .label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .info-list .value {
            font-weight: 500;
        }
        
        .divider {
            height: 1px;
            background: var(--border-color);
            margin: 1.5rem 0;
        }
        
        @media (max-width: 768px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Settings</h1>
                    <p>Manage your account settings and view system information</p>
                </div>
                
                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo $messageType; ?>">
                        <i data-lucide="<?php echo $messageType === 'success' ? 'check-circle' : 'alert-circle'; ?>"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="settings-grid">
                    <!-- Profile Settings -->
                    <div class="card">
                        <div class="card-header">
                            <i data-lucide="user"></i>
                            <h2>Profile Settings</h2>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_profile">
                                
                                <div class="form-group">
                                    <label for="user_id">User ID</label>
                                    <input type="text" id="user_id" value="<?php echo htmlspecialchars($currentUser['user_id'] ?? ''); ?>" disabled>
                                </div>
                                
                                <div class="form-group">
                                    <label for="first_name">First Name</label>
                                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($currentUser['first_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($currentUser['last_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email Address</label>
                                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i data-lucide="save"></i>
                                    Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Change Password -->
                    <div class="card">
                        <div class="card-header">
                            <i data-lucide="lock"></i>
                            <h2>Change Password</h2>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">
                                
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <div class="password-wrapper">
                                        <input type="password" id="current_password" name="current_password" required>
                                        <button type="button" class="password-toggle" onclick="togglePassword('current_password')">
                                            <i data-lucide="eye" id="current_password-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <div class="password-wrapper">
                                        <input type="password" id="new_password" name="new_password" required minlength="6">
                                        <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                            <i data-lucide="eye" id="new_password-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <div class="password-wrapper">
                                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                            <i data-lucide="eye" id="confirm_password-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i data-lucide="key"></i>
                                    Update Password
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- System Statistics -->
                    <div class="card">
                        <div class="card-header">
                            <i data-lucide="bar-chart-3"></i>
                            <h2>System Statistics</h2>
                        </div>
                        <div class="card-body">
                            <div class="stat-grid">
                                <div class="stat-item">
                                    <h3><?php echo number_format($stats['users']); ?></h3>
                                    <p>Total Users</p>
                                </div>
                                <div class="stat-item">
                                    <h3><?php echo number_format($stats['courses']); ?></h3>
                                    <p>Courses</p>
                                </div>
                                <div class="stat-item">
                                    <h3><?php echo number_format($stats['departments']); ?></h3>
                                    <p>Departments</p>
                                </div>
                                <div class="stat-item">
                                    <h3><?php echo number_format($stats['subjects']); ?></h3>
                                    <p>Subjects</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- System Information -->
                    <div class="card">
                        <div class="card-header">
                            <i data-lucide="info"></i>
                            <h2>System Information</h2>
                        </div>
                        <div class="card-body">
                            <ul class="info-list">
                                <li>
                                    <span class="label">PHP Version</span>
                                    <span class="value"><?php echo phpversion(); ?></span>
                                </li>
                                <li>
                                    <span class="label">Server</span>
                                    <span class="value"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'N/A'; ?></span>
                                </li>
                                <li>
                                    <span class="label">Database</span>
                                    <span class="value">MySQL</span>
                                </li>
                                <li>
                                    <span class="label">Server Time</span>
                                    <span class="value"><?php echo date('M d, Y h:i A'); ?></span>
                                </li>
                                <li>
                                    <span class="label">Your IP</span>
                                    <span class="value"><?php echo $_SERVER['REMOTE_ADDR']; ?></span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        lucide.createIcons();
        
        // Password toggle function
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const eyeIcon = document.getElementById(inputId + '-eye');
            
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                eyeIcon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
    </script>
</body>
</html>
