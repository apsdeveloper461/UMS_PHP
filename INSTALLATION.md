# 📦 Installation Guide - University Management System (UMS)

This guide provides detailed installation instructions for both **Windows** and **Ubuntu/Linux** users.

---

## 📋 Prerequisites

### Software Requirements

| Software | Minimum Version | Recommended |
|----------|-----------------|-------------|
| PHP | 7.4 | 8.1+ |
| MySQL | 5.7 | 8.0+ |
| Apache | 2.4 | 2.4+ |
| Web Browser | Any modern browser | Chrome, Firefox, Edge |

### Required PHP Extensions
- PDO
- PDO_MySQL
- mbstring
- fileinfo
- openssl
- json

---

# 🪟 Windows Installation

## Option 1: Using XAMPP (Recommended)

### Step 1: Install XAMPP

1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Run the installer and select:
   - ✅ Apache
   - ✅ MySQL
   - ✅ PHP
   - ✅ phpMyAdmin
3. Install to default location: `C:\xampp`
4. Start XAMPP Control Panel

### Step 2: Start Services

1. Open XAMPP Control Panel (run as Administrator)
2. Click **Start** next to Apache
3. Click **Start** next to MySQL
4. Both should show green "Running" status

### Step 3: Clone/Download Project

**Option A: Using Git**
```cmd
cd C:\xampp\htdocs
git clone https://github.com/apsdeveloper461/UMS_PHP.git UMS
```

**Option B: Manual Download**
1. Download ZIP from GitHub
2. Extract to `C:\xampp\htdocs\UMS`

### Step 4: Import Database

**Using phpMyAdmin (GUI):**
1. Open browser: `http://localhost/phpmyadmin`
2. Click **New** in left sidebar
3. Enter database name: `ums_db`
4. Click **Create**
5. Select `ums_db` database
6. Click **Import** tab
7. Click **Choose File** → Select `database/ums_database.sql`
8. Click **Go** at bottom

**Using Command Line:**
```cmd
cd C:\xampp\mysql\bin
mysql -u root -p < C:\xampp\htdocs\UMS\database\ums_database.sql
```

### Step 5: Configure Database Connection

Edit `C:\xampp\htdocs\UMS\includes\config.php`:

```php
<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'ums_db');
define('DB_USER', 'root');
define('DB_PASS', '');  // Empty for XAMPP default

// Create PDO connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application settings
define('APP_NAME', 'University Management System');
define('APP_URL', 'http://localhost/UMS');
?>
```

### Step 6: Test Installation

1. Open browser: `http://localhost/UMS/login.php`
2. Login with: `admin@ums.edu` / `admin123`

---

## Option 2: Using WampServer

### Step 1: Install WampServer

1. Download from [https://www.wampserver.com/](https://www.wampserver.com/)
2. Install (choose 64-bit if available)
3. Wait for icon to turn green in system tray

### Step 2: Setup Project

1. Copy project to `C:\wamp64\www\UMS`
2. Left-click WAMP icon → phpMyAdmin
3. Import `database/ums_database.sql`
4. Configure `includes/config.php`

### Step 3: Access

Open: `http://localhost/UMS/login.php`

---

# 🐧 Ubuntu/Linux Installation

## Option 1: LAMP Stack (Recommended)

### Step 1: Update System

```bash
sudo apt update && sudo apt upgrade -y
```

### Step 2: Install Apache

```bash
sudo apt install apache2 -y
sudo systemctl start apache2
sudo systemctl enable apache2
```

Verify: Open `http://localhost` in browser

### Step 3: Install MySQL

```bash
sudo apt install mysql-server -y
sudo systemctl start mysql
sudo systemctl enable mysql
```

Secure MySQL installation:
```bash
sudo mysql_secure_installation
```
- Set root password
- Remove anonymous users: Y
- Disallow root login remotely: Y
- Remove test database: Y
- Reload privilege tables: Y

### Step 4: Install PHP

```bash
sudo apt install php libapache2-mod-php php-mysql php-mbstring php-xml php-curl php-zip -y
```

Verify PHP:
```bash
php -v
```

### Step 5: Clone Project

```bash
cd /var/www/html
sudo git clone https://github.com/apsdeveloper461/UMS_PHP.git UMS
```

Or download and extract:
```bash
cd /var/www/html
sudo wget https://github.com/apsdeveloper461/UMS_PHP/archive/main.zip
sudo unzip main.zip
sudo mv UMS_PHP-main UMS
```

### Step 6: Set Permissions

```bash
# Set ownership
sudo chown -R www-data:www-data /var/www/html/UMS

# Set directory permissions
sudo find /var/www/html/UMS -type d -exec chmod 755 {} \;

# Set file permissions
sudo find /var/www/html/UMS -type f -exec chmod 644 {} \;

# Make uploads writable
sudo chmod -R 775 /var/www/html/UMS/uploads
```

### Step 7: Create Database

```bash
sudo mysql -u root -p
```

In MySQL prompt:
```sql
CREATE DATABASE ums_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ums_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON ums_db.* TO 'ums_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Step 8: Import Database

```bash
sudo mysql -u root -p ums_db < /var/www/html/UMS/database/ums_database.sql
```

### Step 9: Configure Database Connection

```bash
sudo nano /var/www/html/UMS/includes/config.php
```

Update with your credentials:
```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ums_db');
define('DB_USER', 'ums_user');
define('DB_PASS', 'your_secure_password');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'University Management System');
define('APP_URL', 'http://localhost/UMS');
?>
```

Save: `Ctrl + O`, Exit: `Ctrl + X`

### Step 10: Enable Apache mod_rewrite

```bash
sudo a2enmod rewrite
```

Edit Apache config:
```bash
sudo nano /etc/apache2/apache2.conf
```

Find the `<Directory /var/www/>` section and change:
```apache
<Directory /var/www/>
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

### Step 11: Restart Apache

```bash
sudo systemctl restart apache2
```

### Step 12: Test Installation

Open: `http://localhost/UMS/login.php`

---

## Option 2: Using Docker (Advanced)

### Step 1: Install Docker

```bash
sudo apt install docker.io docker-compose -y
sudo systemctl start docker
sudo systemctl enable docker
```

### Step 2: Create docker-compose.yml

```yaml
version: '3.8'
services:
  web:
    image: php:8.1-apache
    ports:
      - "80:80"
    volumes:
      - ./:/var/www/html
    depends_on:
      - db
    environment:
      - APACHE_DOCUMENT_ROOT=/var/www/html
      
  db:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: rootpassword
      MYSQL_DATABASE: ums_db
    volumes:
      - mysql_data:/var/lib/mysql
      - ./database/ums_database.sql:/docker-entrypoint-initdb.d/init.sql
    ports:
      - "3306:3306"

volumes:
  mysql_data:
```

### Step 3: Run Docker

```bash
docker-compose up -d
```

---

# 🔧 Troubleshooting

## Common Issues

### 1. "Access Denied" Database Error

**Windows:**
- Check MySQL is running in XAMPP
- Verify credentials in config.php
- Try empty password for root

**Ubuntu:**
```bash
sudo mysql -u root -p
ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY 'newpassword';
FLUSH PRIVILEGES;
```

### 2. "404 Not Found" Error

**Windows:**
- Ensure project is in `htdocs` folder
- Check folder name matches URL

**Ubuntu:**
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### 3. "Permission Denied" Upload Error

**Ubuntu:**
```bash
sudo chown -R www-data:www-data /var/www/html/UMS/uploads
sudo chmod -R 775 /var/www/html/UMS/uploads
```

### 4. Blank Page / PHP Errors

Enable error display (development only):
```bash
sudo nano /etc/php/8.1/apache2/php.ini
```
Set:
```ini
display_errors = On
error_reporting = E_ALL
```
```bash
sudo systemctl restart apache2
```

### 5. "Class PDO not found"

**Ubuntu:**
```bash
sudo apt install php-mysql php-pdo -y
sudo systemctl restart apache2
```

### 6. Session Not Working

Check PHP session directory permissions:
```bash
sudo chmod 733 /var/lib/php/sessions
```

---

# ✅ Post-Installation Checklist

- [ ] Apache running
- [ ] MySQL running
- [ ] Database imported successfully
- [ ] config.php configured
- [ ] Upload folder permissions set
- [ ] Login page loads
- [ ] Can login as admin
- [ ] All role dashboards accessible

---

# 🔐 Security Recommendations (Production)

1. **Change all default passwords**
2. **Use HTTPS** with SSL certificate
3. **Set secure file permissions**:
   ```bash
   find /var/www/html/UMS -type f -exec chmod 644 {} \;
   find /var/www/html/UMS -type d -exec chmod 755 {} \;
   chmod -R 775 /var/www/html/UMS/uploads
   ```
4. **Disable directory listing** in Apache
5. **Create dedicated database user** (not root)
6. **Enable firewall**:
   ```bash
   sudo ufw enable
   sudo ufw allow 80/tcp
   sudo ufw allow 443/tcp
   ```
7. **Regular backups** of database and uploads

---

# 📞 Support

If you encounter issues:
1. Check this troubleshooting guide
2. Search existing GitHub issues
3. Create a new issue with:
   - OS version
   - PHP version (`php -v`)
   - MySQL version (`mysql --version`)
   - Error message/screenshot

---

<p align="center">Happy Coding! 🚀</p>
