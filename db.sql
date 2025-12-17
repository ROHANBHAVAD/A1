-- Create database
CREATE DATABASE IF NOT EXISTS academic_portal;
USE academic_portal;

-- Users table for authentication
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('student', 'teacher', 'admin') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    department VARCHAR(100),
    roll_number VARCHAR(20),
    phone VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive') DEFAULT 'active'
);

-- Notices table
CREATE TABLE notices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    posted_by INT,
    user_type ENUM('student', 'teacher', 'admin') NOT NULL,
    target_audience ENUM('all', 'students', 'teachers', 'specific') DEFAULT 'all',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Assignments table
CREATE TABLE assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    subject VARCHAR(100) NOT NULL,
    deadline DATE NOT NULL,
    file_path VARCHAR(255),
    posted_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Events table
CREATE TABLE events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    event_date DATE NOT NULL,
    event_time TIME,
    venue VARCHAR(200),
    organizer INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer) REFERENCES users(id) ON DELETE SET NULL
);

-- Assignment submissions table
CREATE TABLE assignment_submissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    assignment_id INT,
    student_id INT,
    submission_text TEXT,
    file_path VARCHAR(255),
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    grade DECIMAL(5,2),
    feedback TEXT,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample data with CORRECT PASSWORDS (plain text for demo)
INSERT INTO users (username, email, password, user_type, full_name, department, roll_number, phone) VALUES
-- Admin
('admin', 'admin@academicportal.edu', 'password123', 'admin', 'System Administrator', 'Administration', NULL, '1234567890'),

-- Teachers
('prof.smith', 'smith@academicportal.edu', 'password123', 'teacher', 'Professor John Smith', 'Computer Science', NULL, '1234567891'),
('dr.jones', 'jones@academicportal.edu', 'password123', 'teacher', 'Dr. Sarah Jones', 'Mathematics', NULL, '1234567892'),

-- Students
('student001', 'student1@academicportal.edu', 'password123', 'student', 'Alice Johnson', 'Computer Science', 'CS2021001', '1234567893'),
('student002', 'student2@academicportal.edu', 'password123', 'student', 'Bob Williams', 'Mathematics', 'MATH2021002', '1234567894');

-- Insert sample notices
INSERT INTO notices (title, content, posted_by, user_type, target_audience) VALUES
('Mid-Term Exams Schedule', 'The schedule for mid-term exams has been published. Please check the notice board for details.', 2, 'teacher', 'all'),
('Library Closure', 'The central library will remain closed this Saturday for maintenance work.', 1, 'admin', 'all'),
('Project Submission Deadline', 'Final year project submission deadline extended to 30th November.', 2, 'teacher', 'students'),
('Important: Web Development Lab Schedule Change', 'Web Development lab scheduled for Friday has been moved to Thursday at the same time. Please make a note of this change.', 2, 'teacher', 'students'),
('Guest Lecture on AI', 'There will be a guest lecture on Artificial Intelligence by Dr. Alex Brown on December 15th at 2 PM in Auditorium Hall.', 2, 'teacher', 'all');

-- Insert sample assignments
INSERT INTO assignments (title, description, subject, deadline, posted_by) VALUES
('Web Development Assignment', 'Create a responsive website using HTML, CSS, and JavaScript. The website should have at least 5 pages.', 'Computer Science', '2024-12-15', 2),
('Calculus Problem Set', 'Solve the problems from chapters 5 to 8. Show all your work clearly.', 'Mathematics', '2024-12-10', 3),
('Database Design Project', 'Design and implement a database for a library management system. Include ER diagram and SQL scripts.', 'Computer Science', '2024-12-20', 2),
('Physics Lab Report', 'Submit the lab report for experiment 5: Measurement of gravitational acceleration.', 'Physics', '2024-12-05', 3);

-- Insert sample events
INSERT INTO events (title, description, event_date, event_time, venue, organizer) VALUES
('Annual Tech Fest', 'Annual technical festival with various competitions and workshops.', '2024-12-20', '10:00:00', 'Main Auditorium', 2),
('Career Counseling Session', 'Career guidance session for final year students.', '2024-12-05', '14:00:00', 'Room 301', 3),
('Sports Day', 'Annual sports day competition for all students.', '2024-12-12', '09:00:00', 'Sports Ground', 2),
('Cultural Festival', 'Annual cultural festival with music, dance and drama performances.', '2024-12-18', '16:00:00', 'Auditorium', 2);

-- Insert sample submissions
INSERT INTO assignment_submissions (assignment_id, student_id, submission_text, grade) VALUES
(1, 4, 'Submitted my website project. The files are uploaded on the portal.', 85.5),
(2, 5, 'Completed the calculus problem set. Please find the scanned copy attached.', 92.0);

-- Ensure table exists
CREATE TABLE IF NOT EXISTS assignment_submissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    submission_text TEXT,
    file_path VARCHAR(255),
    file_name VARCHAR(255),
    file_size INT,
    file_type VARCHAR(100),
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    grade DECIMAL(5,2),
    feedback TEXT,
    status ENUM('submitted', 'graded', 'late') DEFAULT 'submitted',
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create index for faster queries
CREATE INDEX IF NOT EXISTS idx_submission_assignment ON assignment_submissions(assignment_id);
CREATE INDEX IF NOT EXISTS idx_submission_student ON assignment_submissions(student_id);

-- Update submissions table with status column
ALTER TABLE assignment_submissions 
ADD COLUMN IF NOT EXISTS status ENUM('submitted', 'graded', 'late') DEFAULT 'submitted';

-- Add file metadata columns
ALTER TABLE assignment_submissions 
ADD COLUMN IF NOT EXISTS file_name VARCHAR(255),
ADD COLUMN IF NOT EXISTS file_size INT,
ADD COLUMN IF NOT EXISTS file_type VARCHAR(100);