-- =============================================
-- CampusOne Database Setup
-- Run this ONCE in phpMyAdmin
-- =============================================

CREATE DATABASE IF NOT EXISTS campusone;
USE campusone;

-- STUDENTS (login users)
CREATE TABLE IF NOT EXISTS students (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(10) UNIQUE NOT NULL,
    name     VARCHAR(100) NOT NULL,
    email    VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    branch   VARCHAR(100),
    year     VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- RESULTS
CREATE TABLE IF NOT EXISTS results (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(10),
    subject    VARCHAR(150) NOT NULL,
    marks      INT NOT NULL,
    max_marks  INT DEFAULT 100,
    grade      VARCHAR(2),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
);

-- EVENTS
CREATE TABLE IF NOT EXISTS events (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(200) NOT NULL,
    description TEXT,
    event_day   VARCHAR(5),
    event_month VARCHAR(10),
    venue       VARCHAR(150),
    event_time  VARCHAR(20),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- EVENT REGISTRATIONS
CREATE TABLE IF NOT EXISTS event_registrations (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(10),
    event_id   INT,
    reg_name   VARCHAR(100),
    reg_email  VARCHAR(100),
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reg (student_id, event_id),
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- =============================================
-- SAMPLE DATA
-- =============================================

-- Students (passwords are plain text for simplicity — password_hash used in PHP)
INSERT INTO students (student_id, name, email, password, branch, year) VALUES
('S001', 'Rahul Sharma', 'rahul@campus.com', 'rahul123', 'Computer Science', '2nd Year'),
('S002', 'Priya Patel',  'priya@campus.com', 'priya123', 'Information Tech', '3rd Year'),
('S003', 'Amit Desai',   'amit@campus.com',  'amit123',  'Electronics',      '1st Year');

-- Results for S001
INSERT INTO results (student_id, subject, marks, max_marks, grade) VALUES
('S001','Web Technologies',    78, 100, 'B'),
('S001','Data Structures',     91, 100, 'A'),
('S001','Database Management', 85, 100, 'A'),
('S001','Computer Networks',   62, 100, 'C'),
('S001','Maths III',           88, 100, 'A');

-- Results for S002
INSERT INTO results (student_id, subject, marks, max_marks, grade) VALUES
('S002','Software Engineering', 82, 100, 'A'),
('S002','Operating Systems',    74, 100, 'B'),
('S002','PHP & MySQL',          90, 100, 'A'),
('S002','Cloud Computing',      55, 100, 'C'),
('S002','Statistics',           78, 100, 'B');

-- Results for S003
INSERT INTO results (student_id, subject, marks, max_marks, grade) VALUES
('S003','Engineering Physics', 68, 100, 'B'),
('S003','Basic Electronics',   72, 100, 'B'),
('S003','Maths I',             59, 100, 'C'),
('S003','Programming Basics',  88, 100, 'A'),
('S003','Workshop Practice',   95, 100, 'A');

-- Events
INSERT INTO events (title, description, event_day, event_month, venue, event_time) VALUES
('Annual Tech Fest 2025',   'Competitions, workshops & exhibitions in tech.',          '12', 'APR', 'Main Auditorium', '9:00 AM'),
('Coding Hackathon',        '24-hour coding challenge. Build something amazing!',      '20', 'APR', 'CS Lab Block',   '10:00 AM'),
('Cultural Night',          'Music, dance and drama performances by students.',        '28', 'APR', 'Open Air Stage',  '6:00 PM'),
('Career Guidance Seminar', 'Industry experts share insights on placements & career.', '05', 'MAY', 'Conference Hall', '11:00 AM'),
('Sports Day',              'Intercollegiate sports events and prize ceremony.',        '15', 'MAY', 'Sports Ground',  '8:00 AM');
