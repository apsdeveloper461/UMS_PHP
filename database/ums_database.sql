-- =====================================================
-- UNIVERSITY MANAGEMENT SYSTEM (UMS) DATABASE
-- Created: December 27, 2025
-- =====================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS ums_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ums_db;

-- =====================================================
-- 1. USERS TABLE (All user types)
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    profile_image VARCHAR(255) DEFAULT 'default.png',
    role ENUM('admin', 'faculty', 'student', 'librarian', 'warden') NOT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- 2. DEPARTMENTS TABLE
-- =====================================================
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dept_code VARCHAR(10) UNIQUE NOT NULL,
    dept_name VARCHAR(100) NOT NULL,
    description TEXT,
    hod_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hod_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- 3. COURSES TABLE
-- =====================================================
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    department_id INT NOT NULL,
    duration_years INT DEFAULT 4,
    total_semesters INT DEFAULT 8,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

-- =====================================================
-- 4. SUBJECTS TABLE
-- =====================================================
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) UNIQUE NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    course_id INT NOT NULL,
    semester INT NOT NULL,
    credits INT DEFAULT 3,
    subject_type ENUM('theory', 'practical', 'both') DEFAULT 'theory',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- =====================================================
-- 5. FACULTY DETAILS TABLE
-- =====================================================
CREATE TABLE faculty_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    department_id INT,
    designation VARCHAR(50),
    qualification VARCHAR(100),
    specialization VARCHAR(100),
    joining_date DATE,
    experience_years INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- =====================================================
-- 6. STUDENT DETAILS TABLE
-- =====================================================
CREATE TABLE student_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    roll_number VARCHAR(20) UNIQUE NOT NULL,
    course_id INT,
    current_semester INT DEFAULT 1,
    admission_date DATE,
    batch_year INT,
    guardian_name VARCHAR(100),
    guardian_phone VARCHAR(15),
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    blood_group VARCHAR(5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
);

-- =====================================================
-- 7. FACULTY-SUBJECT ASSIGNMENT TABLE
-- =====================================================
CREATE TABLE faculty_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT NOT NULL,
    subject_id INT NOT NULL,
    academic_year VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (faculty_id, subject_id, academic_year)
);

-- =====================================================
-- 8. ATTENDANCE TABLE
-- =====================================================
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    faculty_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') DEFAULT 'absent',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (student_id, subject_id, attendance_date)
);

-- =====================================================
-- 9. MARKS TABLE
-- =====================================================
CREATE TABLE marks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    exam_type ENUM('internal1', 'internal2', 'internal3', 'midterm', 'final', 'practical', 'assignment') NOT NULL,
    max_marks DECIMAL(5,2) DEFAULT 100,
    obtained_marks DECIMAL(5,2),
    academic_year VARCHAR(10),
    semester INT,
    uploaded_by INT,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_marks (student_id, subject_id, exam_type, academic_year)
);

-- =====================================================
-- 10. NOTES TABLE
-- =====================================================
CREATE TABLE notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    faculty_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    download_count INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- 11. LIBRARY BOOKS TABLE
-- =====================================================
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE,
    book_code VARCHAR(20) UNIQUE NOT NULL,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(100),
    publisher VARCHAR(100),
    publication_year INT,
    category VARCHAR(50),
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    shelf_location VARCHAR(50),
    description TEXT,
    cover_image VARCHAR(255),
    status ENUM('available', 'unavailable') DEFAULT 'available',
    added_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- 12. BOOK ISSUE TABLE
-- =====================================================
CREATE TABLE book_issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    student_id INT NOT NULL,
    issued_by INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE,
    fine_amount DECIMAL(10,2) DEFAULT 0,
    status ENUM('issued', 'returned', 'overdue', 'lost') DEFAULT 'issued',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- 13. HOSTEL BUILDINGS TABLE
-- =====================================================
CREATE TABLE hostel_buildings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    building_name VARCHAR(100) NOT NULL,
    building_code VARCHAR(20) UNIQUE NOT NULL,
    hostel_type ENUM('boys', 'girls') NOT NULL,
    total_floors INT DEFAULT 1,
    warden_id INT,
    address TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (warden_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- 14. HOSTEL ROOMS TABLE
-- =====================================================
CREATE TABLE hostel_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    building_id INT NOT NULL,
    room_number VARCHAR(20) NOT NULL,
    floor_number INT DEFAULT 0,
    room_type ENUM('single', 'double', 'triple', 'dormitory') DEFAULT 'double',
    capacity INT DEFAULT 2,
    occupied INT DEFAULT 0,
    rent_per_month DECIMAL(10,2),
    facilities TEXT,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (building_id) REFERENCES hostel_buildings(id) ON DELETE CASCADE,
    UNIQUE KEY unique_room (building_id, room_number)
);

-- =====================================================
-- 15. ROOM ALLOCATION TABLE
-- =====================================================
CREATE TABLE room_allocations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    student_id INT NOT NULL,
    allocated_by INT,
    allocation_date DATE NOT NULL,
    vacate_date DATE,
    academic_year VARCHAR(10),
    status ENUM('active', 'vacated', 'transferred') DEFAULT 'active',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES hostel_rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (allocated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- 16. NOTIFICATIONS TABLE
-- =====================================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- 17. ACTIVITY LOGS TABLE
-- =====================================================
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- INSERT DEFAULT ADMIN USER
-- Password: admin123 (hashed)
-- =====================================================
INSERT INTO users (user_id, email, password, first_name, last_name, role, status)
VALUES ('ADMIN001', 'admin@ums.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System', 'Administrator', 'admin', 'active');

-- =====================================================
-- INSERT SAMPLE DEPARTMENTS
-- =====================================================
INSERT INTO departments (dept_code, dept_name, description) VALUES
('CSE', 'Computer Science & Engineering', 'Department of Computer Science and Engineering'),
('ECE', 'Electronics & Communication', 'Department of Electronics and Communication Engineering'),
('ME', 'Mechanical Engineering', 'Department of Mechanical Engineering'),
('CE', 'Civil Engineering', 'Department of Civil Engineering'),
('EE', 'Electrical Engineering', 'Department of Electrical Engineering');

-- =====================================================
-- INSERT SAMPLE COURSES
-- =====================================================
INSERT INTO courses (course_code, course_name, department_id, duration_years, total_semesters) VALUES
('BTECH-CSE', 'B.Tech Computer Science', 1, 4, 8),
('BTECH-ECE', 'B.Tech Electronics', 2, 4, 8),
('BTECH-ME', 'B.Tech Mechanical', 3, 4, 8),
('BTECH-CE', 'B.Tech Civil', 4, 4, 8),
('MCA', 'Master of Computer Applications', 1, 2, 4),
('MBA', 'Master of Business Administration', 1, 2, 4);

-- =====================================================
-- INSERT SAMPLE SUBJECTS
-- =====================================================
INSERT INTO subjects (subject_code, subject_name, course_id, semester, credits, subject_type) VALUES
('CS101', 'Introduction to Programming', 1, 1, 4, 'both'),
('CS102', 'Data Structures', 1, 2, 4, 'both'),
('CS201', 'Database Management Systems', 1, 3, 3, 'both'),
('CS202', 'Operating Systems', 1, 3, 3, 'theory'),
('CS301', 'Computer Networks', 1, 5, 3, 'both'),
('CS302', 'Software Engineering', 1, 5, 3, 'theory'),
('CS401', 'Machine Learning', 1, 7, 4, 'both'),
('CS402', 'Web Development', 1, 7, 3, 'both'),
('MA101', 'Engineering Mathematics I', 1, 1, 4, 'theory'),
('PH101', 'Engineering Physics', 1, 1, 3, 'both');

-- =====================================================
-- CREATE INDEXES FOR BETTER PERFORMANCE
-- =====================================================
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_status ON users(status);
CREATE INDEX idx_attendance_date ON attendance(attendance_date);
CREATE INDEX idx_attendance_student ON attendance(student_id);
CREATE INDEX idx_marks_student ON marks(student_id);
CREATE INDEX idx_book_issues_student ON book_issues(student_id);
CREATE INDEX idx_book_issues_status ON book_issues(status);
CREATE INDEX idx_room_allocations_student ON room_allocations(student_id);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);

-- =====================================================
-- VIEWS FOR COMMON QUERIES
-- =====================================================

-- View: Student Details with Course Info
CREATE VIEW v_student_details AS
SELECT 
    u.id, u.user_id, u.email, u.first_name, u.last_name, u.phone, u.profile_image, u.status,
    sd.roll_number, sd.current_semester, sd.admission_date, sd.batch_year, sd.gender,
    c.course_code, c.course_name,
    d.dept_name
FROM users u
JOIN student_details sd ON u.id = sd.user_id
LEFT JOIN courses c ON sd.course_id = c.id
LEFT JOIN departments d ON c.department_id = d.id
WHERE u.role = 'student';

-- View: Faculty Details with Department Info
CREATE VIEW v_faculty_details AS
SELECT 
    u.id, u.user_id, u.email, u.first_name, u.last_name, u.phone, u.profile_image, u.status,
    fd.employee_id, fd.designation, fd.qualification, fd.specialization, fd.joining_date,
    d.dept_code, d.dept_name
FROM users u
JOIN faculty_details fd ON u.id = fd.user_id
LEFT JOIN departments d ON fd.department_id = d.id
WHERE u.role = 'faculty';

-- View: Book Availability
CREATE VIEW v_book_availability AS
SELECT 
    b.*,
    (b.total_copies - b.available_copies) AS issued_copies
FROM books b;

-- View: Student Attendance Summary
CREATE VIEW v_attendance_summary AS
SELECT 
    a.student_id,
    a.subject_id,
    s.subject_name,
    COUNT(*) AS total_classes,
    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) AS present_count,
    SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent_count,
    ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) AS attendance_percentage
FROM attendance a
JOIN subjects s ON a.subject_id = s.id
GROUP BY a.student_id, a.subject_id, s.subject_name;

-- =====================================================
-- STORED PROCEDURES
-- =====================================================

DELIMITER //

-- Procedure: Get Student Dashboard Stats
CREATE PROCEDURE sp_get_student_dashboard(IN p_student_id INT)
BEGIN
    -- Attendance percentage
    SELECT 
        ROUND(AVG(
            (SELECT COUNT(*) FROM attendance WHERE student_id = p_student_id AND status = 'present') /
            NULLIF((SELECT COUNT(*) FROM attendance WHERE student_id = p_student_id), 0) * 100
        ), 2) AS overall_attendance;
    
    -- Books issued
    SELECT COUNT(*) AS books_issued FROM book_issues WHERE student_id = p_student_id AND status = 'issued';
    
    -- Room allocation
    SELECT r.room_number, hb.building_name 
    FROM room_allocations ra
    JOIN hostel_rooms r ON ra.room_id = r.id
    JOIN hostel_buildings hb ON r.building_id = hb.id
    WHERE ra.student_id = p_student_id AND ra.status = 'active';
END //

-- Procedure: Mark Attendance
CREATE PROCEDURE sp_mark_attendance(
    IN p_student_id INT,
    IN p_subject_id INT,
    IN p_faculty_id INT,
    IN p_date DATE,
    IN p_status VARCHAR(20)
)
BEGIN
    INSERT INTO attendance (student_id, subject_id, faculty_id, attendance_date, status)
    VALUES (p_student_id, p_subject_id, p_faculty_id, p_date, p_status)
    ON DUPLICATE KEY UPDATE status = p_status;
END //

-- Procedure: Issue Book
CREATE PROCEDURE sp_issue_book(
    IN p_book_id INT,
    IN p_student_id INT,
    IN p_librarian_id INT,
    IN p_due_days INT
)
BEGIN
    DECLARE v_available INT;
    
    SELECT available_copies INTO v_available FROM books WHERE id = p_book_id;
    
    IF v_available > 0 THEN
        INSERT INTO book_issues (book_id, student_id, issued_by, issue_date, due_date)
        VALUES (p_book_id, p_student_id, p_librarian_id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL p_due_days DAY));
        
        UPDATE books SET available_copies = available_copies - 1 WHERE id = p_book_id;
        
        SELECT 'Book issued successfully' AS message, TRUE AS success;
    ELSE
        SELECT 'Book not available' AS message, FALSE AS success;
    END IF;
END //

-- Procedure: Return Book
CREATE PROCEDURE sp_return_book(IN p_issue_id INT)
BEGIN
    DECLARE v_book_id INT;
    DECLARE v_due_date DATE;
    DECLARE v_fine DECIMAL(10,2);
    
    SELECT book_id, due_date INTO v_book_id, v_due_date FROM book_issues WHERE id = p_issue_id;
    
    -- Calculate fine (10 per day for late return)
    SET v_fine = GREATEST(0, DATEDIFF(CURDATE(), v_due_date) * 10);
    
    UPDATE book_issues SET return_date = CURDATE(), status = 'returned', fine_amount = v_fine WHERE id = p_issue_id;
    UPDATE books SET available_copies = available_copies + 1 WHERE id = v_book_id;
    
    SELECT 'Book returned successfully' AS message, v_fine AS fine_amount, TRUE AS success;
END //

DELIMITER ;

-- =====================================================
-- SAMPLE DATA
-- =====================================================

-- Insert Departments
INSERT INTO departments (dept_code, dept_name, description) VALUES
('CS', 'Computer Science', 'Department of Computer Science and Engineering'),
('EE', 'Electrical Engineering', 'Department of Electrical Engineering'),
('ME', 'Mechanical Engineering', 'Department of Mechanical Engineering'),
('CE', 'Civil Engineering', 'Department of Civil Engineering'),
('BA', 'Business Administration', 'Department of Business Administration');

-- Insert Courses
INSERT INTO courses (course_code, course_name, department_id, duration_years, total_semesters) VALUES
('BSCS', 'Bachelor of Science in Computer Science', 1, 4, 8),
('BSEE', 'Bachelor of Science in Electrical Engineering', 2, 4, 8),
('BSME', 'Bachelor of Science in Mechanical Engineering', 3, 4, 8),
('BSCE', 'Bachelor of Science in Civil Engineering', 4, 4, 8),
('BBA', 'Bachelor of Business Administration', 5, 4, 8);

-- Insert Subjects
INSERT INTO subjects (subject_code, subject_name, course_id, semester, credits, subject_type) VALUES
('CS101', 'Introduction to Programming', 1, 1, 3, 'both'),
('CS102', 'Data Structures', 1, 2, 3, 'both'),
('CS201', 'Database Systems', 1, 3, 3, 'both'),
('CS202', 'Web Development', 1, 4, 3, 'both'),
('EE101', 'Circuit Analysis', 2, 1, 3, 'both'),
('EE102', 'Digital Electronics', 2, 2, 3, 'both'),
('ME101', 'Engineering Mechanics', 3, 1, 3, 'theory'),
('CE101', 'Structural Engineering', 4, 1, 3, 'theory'),
('BA101', 'Principles of Management', 5, 1, 3, 'theory');

-- Insert Sample Users (Password is 'password123' for all)
-- Admin already exists from triggers

-- Faculty Users
INSERT INTO users (user_id, email, password, first_name, last_name, phone, role, status) VALUES
('FAC001', 'john.doe@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Doe', '03001234567', 'faculty', 'active'),
('FAC002', 'jane.smith@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Smith', '03001234568', 'faculty', 'active');

-- Student Users
INSERT INTO users (user_id, email, password, first_name, last_name, phone, role, status) VALUES
('STU001', 'ahmed.khan@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmed', 'Khan', '03011234567', 'student', 'active'),
('STU002', 'sara.ali@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sara', 'Ali', '03011234568', 'student', 'active'),
('STU003', 'hassan.raza@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Hassan', 'Raza', '03011234569', 'student', 'active');

-- Librarian
INSERT INTO users (user_id, email, password, first_name, last_name, phone, role, status) VALUES
('LIB001', 'librarian@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Muhammad', 'Akbar', '03021234567', 'librarian', 'active');

-- Warden
INSERT INTO users (user_id, email, password, first_name, last_name, phone, role, status) VALUES
('WAR001', 'warden@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Khalid', 'Mahmood', '03031234567', 'warden', 'active');

-- Faculty Details
INSERT INTO faculty_details (user_id, employee_id, department_id, designation, qualification, specialization, joining_date) VALUES
(2, 'EMP001', 1, 'Assistant Professor', 'PhD Computer Science', 'Artificial Intelligence', '2020-01-15'),
(3, 'EMP002', 2, 'Associate Professor', 'PhD Electrical Engineering', 'Power Systems', '2018-06-01');

-- Student Details
INSERT INTO student_details (user_id, roll_number, course_id, current_semester, admission_date, batch_year, guardian_name, guardian_phone, gender) VALUES
(4, '2024-CS-001', 1, 2, '2024-01-15', 2024, 'Imran Khan', '03001111111', 'male'),
(5, '2024-CS-002', 1, 2, '2024-01-15', 2024, 'Ali Ahmad', '03002222222', 'female'),
(6, '2024-EE-001', 2, 2, '2024-01-15', 2024, 'Tariq Shah', '03003333333', 'male');

-- Faculty Subject Assignments
INSERT INTO faculty_subjects (faculty_id, subject_id, academic_year) VALUES
(2, 1, '2024'),
(2, 2, '2024'),
(3, 5, '2024'),
(3, 6, '2024');

-- Hostel Buildings
INSERT INTO hostel_buildings (building_name, building_code, hostel_type, total_floors, warden_id) VALUES
('Boys Hostel A', 'BHA', 'boys', 4, 8),
('Boys Hostel B', 'BHB', 'boys', 3, 8),
('Girls Hostel A', 'GHA', 'girls', 3, 8);

-- Hostel Rooms
INSERT INTO hostel_rooms (building_id, room_number, floor_number, room_type, capacity, rent_per_month) VALUES
(1, '101', 1, 'double', 2, 5000),
(1, '102', 1, 'double', 2, 5000),
(1, '103', 1, 'single', 1, 7000),
(1, '201', 2, 'double', 2, 5000),
(1, '202', 2, 'triple', 3, 4000),
(2, '101', 1, 'double', 2, 5000),
(2, '102', 1, 'double', 2, 5000),
(3, '101', 1, 'double', 2, 5500),
(3, '102', 1, 'single', 1, 7500);

-- Books
INSERT INTO books (isbn, book_code, title, author, publisher, publication_year, category, total_copies, available_copies, shelf_location, added_by) VALUES
('978-0132350884', 'BK001', 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 'Programming', 5, 5, 'A-12', 7),
('978-0201633610', 'BK002', 'Design Patterns', 'Gang of Four', 'Addison-Wesley', 1994, 'Programming', 3, 3, 'A-13', 7),
('978-0596007126', 'BK003', 'Head First Design Patterns', 'Eric Freeman', 'OReilly', 2004, 'Programming', 4, 4, 'A-14', 7),
('978-0134685991', 'BK004', 'Effective Java', 'Joshua Bloch', 'Addison-Wesley', 2018, 'Programming', 3, 3, 'A-15', 7),
('978-0132350886', 'BK005', 'Introduction to Algorithms', 'Thomas H. Cormen', 'MIT Press', 2009, 'Computer Science', 5, 5, 'B-01', 7),
('978-0596517748', 'BK006', 'JavaScript: The Good Parts', 'Douglas Crockford', 'OReilly', 2008, 'Web Development', 4, 4, 'C-01', 7);

-- =====================================================
-- END OF DATABASE SCRIPT
-- =====================================================
CREATE TABLE IF NOT EXISTS student_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('enrolled', 'dropped', 'completed') DEFAULT 'enrolled',
    UNIQUE KEY unique_enrollment (student_id, subject_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);
" 2>/dev/null