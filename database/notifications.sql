-- UMS - Notifications Table
-- Run this SQL to add notifications functionality

CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('info', 'success', 'warning', 'error', 'announcement', 'assignment', 'grade', 'attendance', 'library', 'hostel', 'fee') DEFAULT 'info',
    `is_read` BOOLEAN DEFAULT FALSE,
    `link` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create index for faster queries
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_unread ON notifications(user_id, is_read);

-- Sample notifications
INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`) VALUES
(3, 'Welcome to UMS', 'Welcome to the University Management System! Check out your dashboard to get started.', 'success'),
(3, 'New Assignment Posted', 'Prof. Ahmed has posted a new assignment in Data Structures.', 'assignment'),
(3, 'Attendance Alert', 'Your attendance in Database Systems is below 75%. Please ensure regular attendance.', 'warning'),
(3, 'Library Due Date', 'Book "Introduction to Algorithms" is due in 3 days.', 'library'),
(4, 'Welcome to UMS', 'Welcome to the University Management System!', 'success'),
(4, 'New Announcement', 'Mid-term examinations will begin from next week.', 'announcement'),
(2, 'New Student Enrolled', 'A new student has enrolled in your Computer Networks course.', 'info'),
(2, 'Grade Submission Reminder', 'Please submit grades for Programming Fundamentals by Friday.', 'warning');
