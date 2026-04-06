-- RFID Attendance Monitoring System
-- Database: rfid_attendance

CREATE DATABASE IF NOT EXISTS rfid_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rfid_attendance;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(200) NOT NULL,
    role ENUM('admin','teacher','guard') NOT NULL,
    email VARCHAR(200),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Sections Table
CREATE TABLE IF NOT EXISTS sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_name VARCHAR(100) NOT NULL,
    grade_level VARCHAR(50),
    teacher_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Students Table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfid_uid VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(200) NOT NULL,
    student_id_no VARCHAR(50) UNIQUE,
    section_id INT,
    photo VARCHAR(255) DEFAULT 'default.png',
    parent_email VARCHAR(200),
    parent_phone VARCHAR(50),
    status ENUM('active','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL
);

-- Attendance Table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    section_id INT,
    date DATE NOT NULL,
    time_in TIME NOT NULL,
    status ENUM('present','late','suspended') NOT NULL,
    scanned_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL,
    FOREIGN KEY (scanned_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    attendance_id INT,
    type ENUM('email','sms','both') DEFAULT 'both',
    message TEXT,
    status ENUM('pending','sent','failed') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (attendance_id) REFERENCES attendance(id) ON DELETE SET NULL
);

-- System Settings Table
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Default Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('cutoff_time', '07:30:00'),
('duplicate_scan_minutes', '5'),
('smtp_host', 'smtp.gmail.com'),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_from', ''),
('smtp_from_name', 'RFID Attendance System'),
('twilio_sid', ''),
('twilio_token', ''),
('twilio_from', ''),
('school_name', 'My School'),
('school_logo', ''),
('notifications_enabled', '1'),
('sms_enabled', '0'),
('email_enabled', '1')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Default Users — password for all accounts is: password
-- Stored as plain-text; auth.php will auto-rehash to bcrypt on first login
INSERT INTO users (username, password, full_name, role, email) VALUES
('admin',    'password', 'System Administrator', 'admin',   'admin@school.edu'),
('teacher1', 'password', 'Maria Santos',         'teacher', 'teacher1@school.edu'),
('guard1',   'password', 'Jose Cruz',             'guard',   'guard1@school.edu')
ON DUPLICATE KEY UPDATE password = VALUES(password);

-- Default Sections
INSERT INTO sections (section_name, grade_level, teacher_id) VALUES
('Grade 7 - Orchid', 'Grade 7', 2),
('Grade 8 - Rose', 'Grade 8', 2),
('Grade 9 - Lily', 'Grade 9', NULL)
ON DUPLICATE KEY UPDATE section_name = VALUES(section_name);

-- Sample Students
INSERT INTO students (rfid_uid, full_name, student_id_no, section_id, parent_email, parent_phone, status) VALUES
('A1B2C3D4', 'Juan Dela Cruz', '2024-0001', 1, 'parent1@email.com', '+639171234567', 'active'),
('E5F6G7H8', 'Maria Garcia', '2024-0002', 1, 'parent2@email.com', '+639179876543', 'active'),
('I9J0K1L2', 'Pedro Reyes', '2024-0003', 2, 'parent3@email.com', '+639175551234', 'suspended'),
('M3N4O5P6', 'Ana Lopez', '2024-0004', 2, 'parent4@email.com', '+639174449876', 'active')
ON DUPLICATE KEY UPDATE rfid_uid = VALUES(rfid_uid);
