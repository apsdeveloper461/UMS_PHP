# University Management System (UMS)

A comprehensive, modern University Management System built with PHP, MySQL, and a responsive frontend design. This system provides role-based access for Admin, Faculty, Students, Librarians, and Hostel Wardens.

![UMS Preview](assets/images/preview.png)

## 🎯 Features

### Admin Portal
- **User Management**: Add, edit, delete users with role assignment
- **Course Management**: Manage courses, departments, and subjects
- **Department Management**: Create and manage academic departments
- **System Overview**: Dashboard with key metrics and statistics

### Faculty Portal
- **Attendance Management**: Mark and track student attendance
- **Marks Management**: Enter and manage student grades
- **Course Notes**: Upload and share course materials
- **Student View**: View enrolled students per subject

### Student Portal
- **View Attendance**: Check attendance records by subject
- **View Marks/Grades**: Access grades and academic performance
- **Download Notes**: Access course materials uploaded by faculty
- **Library Status**: View borrowed books and due dates
- **Hostel Information**: Check room allocation details

### Librarian Portal
- **Book Management**: Add, edit, and manage library inventory
- **Issue Books**: Process book checkouts
- **Return Books**: Process returns with automatic fine calculation
- **Member Management**: Manage library members

### Hostel Warden Portal
- **Room Management**: Add and manage hostel rooms
- **Student Allocation**: Allocate rooms to students
- **View Students**: View all hostel residents
- **Building Management**: Manage hostel buildings

## 🛠️ Tech Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Frontend**: HTML5, CSS3, JavaScript
- **CSS Architecture**: Custom CSS with CSS Variables
- **Icons**: Lucide Icons (CDN)
- **Server**: Apache with mod_rewrite

## 📁 Project Structure

```
UMS/
├── admin/                  # Admin dashboard and pages
│   ├── dashboard.php
│   ├── users.php
│   ├── courses.php
│   ├── subjects.php
│   └── departments.php
├── api/                    # REST API endpoints
│   ├── auth/
│   │   ├── login.php
│   │   └── logout.php
│   ├── courses/
│   ├── dashboard/
│   ├── hostel/
│   ├── notifications/
│   ├── students/
│   └── subjects/
├── assets/
│   ├── css/
│   │   ├── variables.css   # CSS custom properties
│   │   ├── style.css       # Main stylesheet
│   │   ├── dashboard.css   # Dashboard styles
│   │   └── login.css       # Login page styles
│   └── images/
├── config/
│   └── config.php          # Database & app configuration
├── database/
│   ├── schema.sql          # Main database schema
│   └── notifications.sql   # Notifications table
├── faculty/                # Faculty dashboard and pages
│   ├── dashboard.php
│   ├── attendance.php
│   ├── marks.php
│   ├── notes.php
│   └── students.php
├── includes/
│   ├── Auth.php            # Authentication class
│   ├── FileUploader.php    # File upload handler
│   └── components/
│       └── header.php
├── librarian/              # Librarian dashboard and pages
│   ├── dashboard.php
│   ├── books.php
│   ├── issue.php
│   ├── returns.php
│   └── members.php
├── student/                # Student dashboard and pages
│   ├── dashboard.php
│   ├── attendance.php
│   ├── marks.php
│   ├── notes.php
│   ├── library.php
│   └── hostel.php
├── uploads/                # User uploaded files
│   ├── notes/
│   ├── assignments/
│   └── images/
├── warden/                 # Warden dashboard and pages
│   ├── dashboard.php
│   ├── rooms.php
│   ├── add-room.php
│   ├── allocate.php
│   └── students.php
├── index.php               # Landing/redirect page
├── login.php               # Login page
├── profile.php             # User profile page
├── notifications.php       # Notifications page
└── README.md
```

## 🚀 Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache web server with mod_rewrite enabled
- Git (optional)

### Step 1: Clone/Download

```bash
# Clone the repository
git clone https://github.com/your-username/ums.git /var/www/html/UMS

# Or download and extract to /var/www/html/UMS
```

### Step 2: Database Setup

```bash
# Login to MySQL
mysql -u root -p

# Create database and import schema
CREATE DATABASE ums_db;
USE ums_db;
SOURCE /var/www/html/UMS/database/schema.sql;
SOURCE /var/www/html/UMS/database/notifications.sql;
```

### Step 3: Configuration

Edit `config/config.php` and update database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'ums_db');
define('SITE_URL', 'http://localhost/UMS');
```

### Step 4: Set Permissions

```bash
# Set proper permissions for uploads
chmod -R 755 /var/www/html/UMS
chmod -R 777 /var/www/html/UMS/uploads
```

### Step 5: Apache Configuration (if needed)

Ensure mod_rewrite is enabled:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

## 🔐 Default Login Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | admin123 |
| Faculty | faculty1 | faculty123 |
| Student | student1 | student123 |
| Librarian | librarian1 | librarian123 |
| Warden | warden1 | warden123 |

**⚠️ Important**: Change default passwords after installation!

## 🎨 Customization

### Theme Colors

Edit `assets/css/variables.css` to customize the theme:

```css
:root {
    --primary: #4f46e5;      /* Primary brand color */
    --secondary: #6366f1;    /* Secondary color */
    --success: #10b981;      /* Success state */
    --warning: #f59e0b;      /* Warning state */
    --error: #ef4444;        /* Error state */
    /* ... more variables */
}
```

### Adding New Features

1. Create new PHP file in appropriate directory
2. Include required files at the top:
```php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Auth.php';
```
3. Use `requireRole()` for access control
4. Follow existing page structure for consistency

## 📱 Responsive Design

The system is fully responsive and works on:
- Desktop (1200px+)
- Tablet (768px - 1199px)
- Mobile (< 768px)

## 🔒 Security Features

- Password hashing using `password_hash()`
- PDO prepared statements (SQL injection prevention)
- Session-based authentication
- Role-based access control
- CSRF protection on forms
- Secure file upload handling
- XSS prevention with `htmlspecialchars()`

## 📄 API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/auth/login.php` | POST | User login |
| `/api/auth/logout.php` | GET | User logout |
| `/api/students/get.php` | GET | Get students |
| `/api/subjects/get.php` | GET | Get subjects |
| `/api/courses/get.php` | GET | Get courses |
| `/api/notifications/get.php` | GET | Get notifications |
| `/api/dashboard/stats.php` | GET | Get dashboard stats |
| `/api/hostel/rooms.php` | GET | Get hostel rooms |
| `/api/hostel/buildings.php` | GET | Get hostel buildings |

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit changes (`git commit -m 'Add AmazingFeature'`)
4. Push to branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- [Lucide Icons](https://lucide.dev/) - Beautiful open source icons
- [PHP](https://www.php.net/) - Server-side scripting
- [MySQL](https://www.mysql.com/) - Database management

## 📞 Support

For support, email support@example.com or create an issue in the repository.

---

Made with ❤️ for educational purposes
