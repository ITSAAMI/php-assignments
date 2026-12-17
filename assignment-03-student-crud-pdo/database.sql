-- ============================================
-- Student Management System (PDO) - Database Setup
-- ============================================

-- Create the database if it does not already exist
CREATE DATABASE IF NOT EXISTS student_management
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Select the database
USE student_management;

-- Create the students table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample student records (safe to re-run without duplicate errors)
INSERT IGNORE INTO students (name, email, phone, address) VALUES
('Ayesha Khan', 'ayesha.khan@example.com', '+1 555-0101', '123 Maple Street, Springfield'),
('Daniel Rivera', 'daniel.rivera@example.com', '+1 555-0102', '456 Oak Avenue, Austin'),
('Priya Sharma', 'priya.sharma@example.com', '+1 555-0103', '789 Pine Road, Seattle');
