-- =============================================
-- CampusOne — Attendance Feature Add-on
-- Run this in phpMyAdmin AFTER db_setup.sql
-- =============================================

USE campusone;

-- TEACHERS table
CREATE TABLE IF NOT EXISTS teachers (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id VARCHAR(10) UNIQUE NOT NULL,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) UNIQUE NOT NULL,
    password   VARCHAR(255) NOT NULL,
    subject    VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ATTENDANCE SESSIONS — one row per class session teacher starts
CREATE TABLE IF NOT EXISTS attendance_sessions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    session_key  VARCHAR(64) UNIQUE NOT NULL,   -- unique random key for this session
    teacher_id   VARCHAR(10) NOT NULL,
    subject      VARCHAR(150) NOT NULL,
    branch       VARCHAR(100),
    started_at   DATETIME NOT NULL,
    expires_at   DATETIME NOT NULL,             -- timer deadline
    closed_at    DATETIME DEFAULT NULL,         -- NULL = still open, set when teacher closes
    is_active    TINYINT(1) DEFAULT 1,
    FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) ON DELETE CASCADE
);

-- ATTENDANCE RECORDS — one row per student per session
CREATE TABLE IF NOT EXISTS attendance_records (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    session_id   INT NOT NULL,
    student_id   VARCHAR(10) NOT NULL,
    marked_at    DATETIME NOT NULL,
    cookie_token VARCHAR(128),                  -- cookie fingerprint to prevent duplicates
    UNIQUE KEY one_per_student (session_id, student_id),
    FOREIGN KEY (session_id) REFERENCES attendance_sessions(id) ON DELETE CASCADE
);

-- SUBJECT ATTENDANCE SUMMARY (for student history view)
-- This is a view — auto-calculated, no manual inserts needed
CREATE OR REPLACE VIEW attendance_summary AS
SELECT
    ar.student_id,
    ats.subject,
    ats.branch,
    COUNT(ar.id)                          AS present_count,
    (SELECT COUNT(*) FROM attendance_sessions s2
     WHERE s2.subject = ats.subject
       AND s2.branch  = ats.branch
       AND s2.is_active = 0 OR s2.closed_at IS NOT NULL OR NOW() > s2.expires_at
    )                                     AS total_sessions,
    ROUND(COUNT(ar.id) * 100.0 /
        NULLIF((SELECT COUNT(*) FROM attendance_sessions s3
                WHERE s3.subject = ats.subject AND s3.branch = ats.branch), 0), 1
    )                                     AS percentage
FROM attendance_records ar
JOIN attendance_sessions ats ON ats.id = ar.session_id
GROUP BY ar.student_id, ats.subject, ats.branch;

-- =============================================
-- SAMPLE TEACHERS
-- =============================================
INSERT INTO teachers (teacher_id, name, email, password, subject) VALUES
('T001', 'Prof. Meera Shah',   'meera@campus.com',  'meera123',  'Web Technologies'),
('T002', 'Prof. Rajan Verma',  'rajan@campus.com',  'rajan123',  'Data Structures'),
('T003', 'Prof. Sunita Nair',  'sunita@campus.com', 'sunita123', 'PHP & MySQL');
