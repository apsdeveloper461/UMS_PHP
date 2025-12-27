<?php
/**
 * UMS - Authentication Handler
 */

require_once __DIR__ . '/../config/config.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Login user
     */
    public function login($email, $password, $role) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? AND role = ? AND status = 'active'");
            $stmt->execute([$email, $role]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Invalid credentials or account not found'];
            }
            
            if (!password_verify($password, $user['password'])) {
                return ['success' => false, 'message' => 'Invalid password'];
            }
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_email'] = $user['email'];
            
            // Log activity
            logActivity($user['id'], 'LOGIN', 'User logged in successfully');
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'redirect' => $this->getDashboardUrl($role)
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'An error occurred. Please try again.'];
        }
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'LOGOUT', 'User logged out');
        }
        
        session_unset();
        session_destroy();
        
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    /**
     * Register new user
     */
    public function register($data) {
        try {
            // Check if email exists
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$data['email']]);
            
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email already registered'];
            }
            
            // Generate user ID
            $userId = generateUserId($data['role']);
            
            // Hash password
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $this->db->prepare("
                INSERT INTO users (user_id, email, password, first_name, last_name, phone, role, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            
            $stmt->execute([
                $userId,
                $data['email'],
                $hashedPassword,
                $data['first_name'],
                $data['last_name'],
                $data['phone'] ?? null,
                $data['role']
            ]);
            
            $newUserId = $this->db->lastInsertId();
            
            // Insert role-specific details
            $this->insertRoleDetails($newUserId, $data);
            
            logActivity($newUserId, 'REGISTER', 'New user registered');
            
            return [
                'success' => true,
                'message' => 'User registered successfully',
                'user_id' => $userId
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Insert role-specific details
     */
    private function insertRoleDetails($userId, $data) {
        switch ($data['role']) {
            case 'faculty':
                $stmt = $this->db->prepare("
                    INSERT INTO faculty_details (user_id, employee_id, department_id, designation, qualification, joining_date)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $userId,
                    $data['employee_id'] ?? generateUserId('EMP'),
                    $data['department_id'] ?? null,
                    $data['designation'] ?? null,
                    $data['qualification'] ?? null,
                    $data['joining_date'] ?? date('Y-m-d')
                ]);
                break;
                
            case 'student':
                $stmt = $this->db->prepare("
                    INSERT INTO student_details (user_id, roll_number, course_id, current_semester, admission_date, batch_year, gender)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $userId,
                    $data['roll_number'] ?? generateUserId('STU'),
                    $data['course_id'] ?? null,
                    $data['current_semester'] ?? 1,
                    $data['admission_date'] ?? date('Y-m-d'),
                    $data['batch_year'] ?? date('Y'),
                    $data['gender'] ?? null
                ]);
                break;
        }
    }
    
    /**
     * Get dashboard URL based on role
     */
    private function getDashboardUrl($role) {
        $urls = [
            'admin' => 'admin/dashboard.php',
            'faculty' => 'faculty/dashboard.php',
            'student' => 'student/dashboard.php',
            'librarian' => 'librarian/dashboard.php',
            'warden' => 'warden/dashboard.php'
        ];
        
        return $urls[$role] ?? 'login.php';
    }
    
    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
            
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);
            
            logActivity($userId, 'PASSWORD_CHANGE', 'Password changed successfully');
            
            return ['success' => true, 'message' => 'Password changed successfully'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to change password'];
        }
    }
    
    /**
     * Update profile
     */
    public function updateProfile($userId, $data) {
        try {
            $stmt = $this->db->prepare("
                UPDATE users SET 
                    first_name = ?,
                    last_name = ?,
                    phone = ?,
                    address = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $data['first_name'],
                $data['last_name'],
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $userId
            ]);
            
            // Update session
            $_SESSION['user_name'] = $data['first_name'] . ' ' . $data['last_name'];
            
            logActivity($userId, 'PROFILE_UPDATE', 'Profile updated');
            
            return ['success' => true, 'message' => 'Profile updated successfully'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to update profile'];
        }
    }
}
