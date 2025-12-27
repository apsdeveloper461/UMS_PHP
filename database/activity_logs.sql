-- Activity Logs Table
-- Run this SQL to create the activity_logs table

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add index for faster queries
CREATE INDEX idx_activity_logs_user_id ON activity_logs(user_id);
CREATE INDEX idx_activity_logs_created_at ON activity_logs(created_at);
CREATE INDEX idx_activity_logs_action ON activity_logs(action);

-- Insert some sample data
INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES
(1, 'User Login', 'Admin logged in successfully', '127.0.0.1'),
(1, 'Created User', 'Created new user: John Doe', '127.0.0.1'),
(1, 'Updated Course', 'Updated course: CS101', '127.0.0.1'),
(1, 'Deleted Subject', 'Deleted subject: Introduction to Programming', '127.0.0.1'),
(1, 'Created Department', 'Created department: Computer Science', '127.0.0.1');
