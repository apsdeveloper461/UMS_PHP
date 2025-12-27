# Password Hashing Guide for UMS

## 🔐 Overview

The UMS uses PHP's built-in password hashing functions for secure password storage. All passwords are hashed using **bcrypt** algorithm before storing in the database.

## 📝 Core Functions

### 1. **Generate Password Hash**
```php
// Basic usage
$password = "admin123";
$hash = password_hash($password, PASSWORD_DEFAULT);

// Example output:
// $2y$10$abcdefghijklmnopqrstuvwxyz1234567890ABCDEFGHIJKLMN
```

### 2. **Verify Password**
```php
// Check if password matches hash
$isValid = password_verify($password, $hash);

if ($isValid) {
    echo "Password is correct!";
} else {
    echo "Invalid password!";
}
```

### 3. **Custom Cost Factor** (Optional)
```php
// Higher cost = more secure but slower
$options = ['cost' => 12]; // Default is 10
$hash = password_hash($password, PASSWORD_BCRYPT, $options);
```

## 🛠️ Tools Available

### Method 1: Web Interface
Access: `http://localhost/UMS/generate-password-hash.php`
- User-friendly web interface
- Instant hash generation
- Copy to clipboard
- Shows SQL queries
- Verification testing

### Method 2: Command Line
```bash
# Navigate to UMS directory
cd /var/www/html/UMS

# Generate hash
php hash-password.php admin123

# Or interactive mode
php hash-password.php
```

### Method 3: Include Helper Functions
```php
// Include the helper file
require_once 'includes/PasswordHelper.php';

// Use the functions
$hash = hashPassword('mypassword');
$isValid = verifyPassword('mypassword', $hash);
```

## 📊 Database Usage

### Insert New User with Hashed Password
```sql
INSERT INTO users (
    user_id, 
    email, 
    password, 
    first_name, 
    last_name, 
    role, 
    status
) VALUES (
    'ADM2025001',
    'admin@ums.edu',
    '$2y$10$abcdefghijklmnopqrstuvwxyz...',  -- Use generated hash here
    'Admin',
    'User',
    'admin',
    'active'
);
```

### Update Existing User Password
```sql
-- Update by email
UPDATE users 
SET password = '$2y$10$abcdefghijklmnopqrstuvwxyz...' 
WHERE email = 'admin@ums.edu';

-- Update by ID
UPDATE users 
SET password = '$2y$10$abcdefghijklmnopqrstuvwxyz...' 
WHERE id = 1;
```

## 🔄 Login Flow (How it Works)

```php
// 1. User submits login form with plain password
$email = $_POST['email'];
$plainPassword = $_POST['password'];

// 2. Get user from database
$stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

// 3. Verify password against stored hash
if (password_verify($plainPassword, $user['password'])) {
    // ✅ Password is correct - login success
    $_SESSION['user_id'] = $user['id'];
    // ... set other session variables
} else {
    // ❌ Invalid password
    echo "Login failed!";
}
```

## 📖 Complete Example

### Create a New Admin User

```php
<?php
require_once 'config/config.php';

// 1. Generate hash for password
$plainPassword = 'admin123';
$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

// 2. Insert into database
$db = getDB();
$stmt = $db->prepare("
    INSERT INTO users (
        user_id, email, password, 
        first_name, last_name, 
        phone, role, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
");

$stmt->execute([
    'ADM2025001',              // user_id
    'admin@ums.edu',           // email
    $hashedPassword,           // hashed password
    'System',                  // first_name
    'Administrator',           // last_name
    '+92 300 1234567',        // phone
    'admin'                    // role
]);

echo "Admin user created successfully!";
echo "Email: admin@ums.edu";
echo "Password: admin123";
?>
```

## 🔒 Security Best Practices

1. **Never store plain passwords** - Always hash them first
2. **Use PASSWORD_DEFAULT** - It uses the strongest algorithm available
3. **Don't use MD5 or SHA1** - These are NOT secure for passwords
4. **Salt is automatic** - `password_hash()` handles salting automatically
5. **Always use password_verify()** - Never compare hashes directly

## 🎯 Quick Reference

| Task | Function | Example |
|------|----------|---------|
| Hash password | `password_hash()` | `password_hash('admin123', PASSWORD_DEFAULT)` |
| Verify password | `password_verify()` | `password_verify('admin123', $hash)` |
| Check if rehash needed | `password_needs_rehash()` | `password_needs_rehash($hash, PASSWORD_DEFAULT)` |
| Get hash info | `password_get_info()` | `password_get_info($hash)` |

## 📝 Default User Credentials (After Setup)

| Role | Email | Password | Hashed Password |
|------|-------|----------|-----------------|
| Admin | admin@ums.edu | password | Use generator tool |
| Faculty | faculty@ums.edu | password | Use generator tool |
| Student | student@ums.edu | password | Use generator tool |
| Librarian | librarian@ums.edu | password | Use generator tool |
| Warden | warden@ums.edu | password | Use generator tool |

## 🚀 Quick Start

1. **Generate hash for your password:**
   ```bash
   php hash-password.php yourpassword123
   ```

2. **Copy the generated hash**

3. **Update database:**
   ```sql
   UPDATE users SET password = 'PASTE_HASH_HERE' WHERE email = 'your@email.com';
   ```

4. **Login with plain password**
   - The system will automatically verify using `password_verify()`

## ⚠️ Important Notes

- **Hash length**: Always use VARCHAR(255) for password column
- **One-way encryption**: You cannot decrypt a hash back to plain text
- **Password reset**: Generate new hash, don't try to recover old password
- **Each hash is unique**: Same password will generate different hashes each time (due to random salt)

## 🔍 Example Hash Output

```
Plain Password: admin123
Generated Hash: $2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy

Breakdown:
- $2y$ = bcrypt algorithm identifier
- $10$ = cost factor (2^10 iterations)
- Rest = salt + hash combined (60 characters total)
```

---

For more information, see:
- PHP Manual: https://www.php.net/manual/en/function.password-hash.php
- Security: https://www.php.net/manual/en/faq.passwords.php
