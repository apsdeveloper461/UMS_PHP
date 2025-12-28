# 🎓 University Management System (UMS)

A comprehensive web-based University Management System built with PHP and MySQL. This system provides role-based access for managing academic activities, library services, and hostel facilities.

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=flat-square&logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)

---

## 📋 Table of Contents

- [Features](#-features)
- [System Architecture](#-system-architecture)
- [User Roles](#-user-roles)
- [Installation](#-installation)
- [Project Structure](#-project-structure)
- [Database Schema](#-database-schema)
- [Application Flow](#-application-flow)
- [Default Credentials](#-default-login-credentials)
- [Security Features](#-security-features)
- [Contributing](#-contributing)
- [License](#-license)

---

## ✨ Features

### 🔐 Authentication & Authorization
- Secure login system with password hashing (bcrypt)
- Role-based access control (RBAC)
- Session management with security
- Protected routes based on user roles

### 👨‍💼 Admin Panel
- **Dashboard**: Overview statistics, recent activities, quick actions
- **User Management**: Create, edit, delete users with role assignment
- **Department Management**: Manage academic departments with HOD assignment
- **Course Management**: Create and manage courses/degrees
- **Subject Management**: Subject CRUD with faculty assignment
- **System Settings**: Configure system-wide settings

### 👨‍🏫 Faculty Portal
- **Dashboard**: Quick stats for assigned subjects, recent activities
- **Take Attendance**: Mark attendance for assigned subjects by date
- **View Attendance**: View all attendance records with filters
- **Add Marks**: Enter marks for internal, midterm, final exams
- **View Marks**: View all marks with statistics (highest, lowest, average)
- **Notes Upload**: Upload study materials (PDF, DOC, PPT, etc.)
- **Student View**: View students enrolled in assigned subjects with attendance %

### 👨‍🎓 Student Portal
- **Dashboard**: Personal stats, attendance %, issued books, hostel info
- **My Subjects**: View enrolled subjects by semester
- **Attendance View**: Check personal attendance records
- **Marks View**: View marks for all subjects
- **Notes Download**: Access and download study materials
- **Hostel Information**: View allocated room details with building info

### 📚 Library Management (Librarian)
- **Dashboard**: Library statistics (books, members, issues)
- **Books Management**: Add, edit, delete books with ISBN tracking
- **Members Management**: View registered students
- **Issue Books**: Issue books to students with due date
- **Return Books**: Process book returns
- **Fine Management**: Track and manage overdue fines

### 🏠 Hostel Management (Warden)
- **Dashboard**: Building and room statistics
- **Room Management**: Add and manage hostel rooms
- **Room Allocation**: Assign rooms to students
- **Students View**: View students allocated to building

---

## 🏗 System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                      CLIENT BROWSER                          │
│              (Chrome, Firefox, Safari, Edge)                 │
└─────────────────────┬───────────────────────────────────────┘
                      │ HTTP/HTTPS Request
                      ▼
┌─────────────────────────────────────────────────────────────┐
│                    APACHE WEB SERVER                         │
│                    (mod_rewrite enabled)                     │
│                    Port: 80/443                              │
└─────────────────────┬───────────────────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────────────────┐
│                      PHP APPLICATION                         │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐         │
│  │   Includes  │  │  Role Pages │  │   Assets    │         │
│  │  - config   │  │  - admin    │  │  - css      │         │
│  │  - auth     │  │  - faculty  │  │  - js       │         │
│  │  - helpers  │  │  - student  │  │  - images   │         │
│  └─────────────┘  │  - librarian│  └─────────────┘         │
│                   │  - warden   │                           │
│                   └─────────────┘                           │
└─────────────────────┬───────────────────────────────────────┘
                      │ PDO Connection (Prepared Statements)
                      ▼
┌─────────────────────────────────────────────────────────────┐
│                    MySQL DATABASE                            │
│                      (ums_db)                                │
│                    Port: 3306                                │
└─────────────────────────────────────────────────────────────┘
```

---

## 👥 User Roles

| Role | Color Theme | Access Level | Key Functions |
|------|-------------|--------------|---------------|
| **Admin** | Purple (#8b5cf6) | Full System | User management, departments, courses, subjects, settings |
| **Faculty** | Cyan (#0891b2) | Academic | Attendance, marks, notes upload, view students |
| **Student** | Green (#059669) | Personal | View attendance, marks, download notes, hostel info |
| **Librarian** | Orange (#ea580c) | Library | Books, issues, returns, fines, members |
| **Warden** | Pink (#db2777) | Hostel | Rooms, allocations, view students |

---

## 🚀 Installation

> For detailed installation instructions, see **[INSTALLATION.md](INSTALLATION.md)**

### Quick Start

1. **Clone the repository**
   ```bash
   git clone https://github.com/apsdeveloper461/UMS_PHP.git
   ```

2. **Import database**
   ```bash
   mysql -u root -p < database/ums_database.sql
   ```

3. **Configure database** in `includes/config.php`

4. **Set permissions**
   ```bash
   chmod -R 775 uploads/
   chown -R www-data:www-data uploads/
   ```

5. **Access**: `http://localhost/UMS/login.php`

---

## 📁 Project Structure

```
UMS/
├── admin/                      # Admin panel
│   ├── includes/
│   │   ├── sidebar.php
│   │   └── header.php
│   ├── dashboard.php
│   ├── users.php
│   ├── departments.php
│   ├── courses.php
│   ├── subjects.php
│   └── settings.php
│
├── faculty/                    # Faculty portal
│   ├── includes/
│   ├── dashboard.php
│   ├── attendance.php          # Take attendance
│   ├── view-attendance.php     # View attendance records
│   ├── marks.php               # Add marks
│   ├── view-marks.php          # View marks records
│   ├── notes.php               # Upload notes
│   └── students.php            # View students
│
├── student/                    # Student portal
│   ├── includes/
│   ├── dashboard.php
│   ├── courses.php             # My subjects
│   ├── attendance.php
│   ├── marks.php
│   ├── notes.php               # Download notes
│   └── hostel.php
│
├── librarian/                  # Library management
│   ├── includes/
│   ├── dashboard.php
│   ├── books.php
│   ├── members.php
│   ├── issues.php
│   └── returns.php
│
├── warden/                     # Hostel management
│   ├── includes/
│   ├── dashboard.php
│   ├── rooms.php
│   ├── add-room.php
│   ├── allocate.php
│   └── students.php
│
├── includes/                   # Core files
│   ├── config.php              # Database config
│   ├── auth.php                # Authentication
│   └── helpers.php             # Helper functions
│
├── assets/                     # Static assets
│   ├── css/
│   │   ├── variables.css       # CSS variables
│   │   ├── base.css
│   │   ├── components.css
│   │   ├── style.css
│   │   └── login.css
│   └── js/
│
├── uploads/                    # User uploads
│   └── notes/
│
├── database/                   # Database files
│   └── ums_database.sql
│
├── login.php
├── logout.php
├── index.php
├── README.md
└── INSTALLATION.md
```

---

## 🗄 Database Schema

### Core Tables

| Table | Description |
|-------|-------------|
| `users` | All system users with roles |
| `departments` | Academic departments |
| `courses` | Degree programs |
| `subjects` | Course subjects |
| `student_details` | Extended student info |
| `faculty_subjects` | Faculty-subject mapping |
| `attendance` | Attendance records |
| `marks` | Student marks |
| `notes` | Study materials |
| `books` | Library inventory |
| `book_issues` | Issue/return records |
| `fines` | Library fines |
| `hostel_buildings` | Hostel buildings |
| `hostel_rooms` | Room details |
| `room_allocations` | Room assignments |

### Entity Relationships

```
users ─────┬───── student_details ───── courses ───── departments
           │             │
           │             └──────────── subjects ───── faculty_subjects
           │                              │
           ├───── attendance ─────────────┤
           │                              │
           ├───── marks ──────────────────┤
           │                              │
           ├───── notes ──────────────────┘
           │
           ├───── book_issues ───── books
           │           │
           │           └───── fines
           │
           └───── room_allocations ───── hostel_rooms ───── hostel_buildings
```

---

## 🔄 Application Flow

### Authentication Flow
```
login.php → Validate credentials → Check role → Redirect to dashboard
```

### Admin Workflow
```
Dashboard → Departments → Courses → Subjects → Users → Assign faculty/students
```

### Faculty Workflow
```
Dashboard → Select Subject → Take Attendance → Enter Marks → Upload Notes
```

### Student Workflow
```
Dashboard → View Subjects → Check Attendance → View Marks → Download Notes
```

### Librarian Workflow
```
Dashboard → Add Books → Issue to Students → Process Returns → Manage Fines
```

### Warden Workflow
```
Dashboard → Add Rooms → Allocate to Students → View Residents
```

---

## 🔑 Default Login Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@ums.edu | admin123 |
| Faculty | faculty@ums.edu | password |
| Student | hassan.raza@student.edu | password |
| Librarian | librarian@ums.edu | password |
| Warden | warden@hostel.edu | password |

> ⚠️ **Warning**: Change these passwords in production!

---

## 🔒 Security Features

- **Password Hashing**: bcrypt via `password_hash()`
- **SQL Injection Prevention**: PDO prepared statements
- **XSS Prevention**: `htmlspecialchars()` for output
- **CSRF Protection**: Session-based tokens
- **Role-based Access**: `requireRole()` function
- **File Upload Security**: Type validation, sanitized names

---

## 🎨 Theme Colors

```css
--role-admin: #8b5cf6;      /* Purple */
--role-faculty: #0891b2;    /* Cyan */
--role-student: #059669;    /* Green */
--role-librarian: #ea580c;  /* Orange */
--role-warden: #db2777;     /* Pink */
```

---

## 🤝 Contributing

1. Fork the repository
2. Create feature branch: `git checkout -b feature/NewFeature`
3. Commit changes: `git commit -m 'Add NewFeature'`
4. Push to branch: `git push origin feature/NewFeature`
5. Open Pull Request

---

## 📄 License

MIT License - see [LICENSE](LICENSE) file

---

## 👨‍💻 Author

**APS Developer** - [@apsdeveloper461](https://github.com/apsdeveloper461)

---

<p align="center">Made with ❤️ for educational purposes</p>
