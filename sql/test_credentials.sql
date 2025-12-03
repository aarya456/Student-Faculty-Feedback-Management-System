-- Test Credentials SQL Script
-- Run this script to add sample faculty and student accounts that you can login with

USE feedback_system;

-- Insert test faculty (must be added first by admin, then they register)
-- For testing, we'll add one with credentials pre-set
-- Password for faculty1: password123
INSERT INTO faculty (username, password, name, email) 
VALUES (
    'faculty1',
    '$2y$12$xV5Kkr3ncRpymdnYi1pnsulU2YudKsTNiVoHWMewNUvW.7lST7mOS', -- password: "password123"
    'Dr. John Smith',
    'john.smith@isquareit.edu.in'
)
ON DUPLICATE KEY UPDATE username=username;

-- Ensure faculty is assigned to a course and division for feedback to work
-- First, ensure we have a course (if not exists)
INSERT INTO courses (name, code) 
VALUES ('Database Management Systems', 'DBMS101')
ON DUPLICATE KEY UPDATE code=code;

-- Get course ID (assuming it exists or was just created)
SET @course_id = (SELECT id FROM courses WHERE code = 'DBMS101' LIMIT 1);
SET @faculty_id = (SELECT id FROM faculty WHERE email = 'john.smith@isquareit.edu.in' LIMIT 1);
SET @division_a_id = 1; -- Division A
SET @division_b_id = 2; -- Division B

-- Assign faculty1 to both Division A and Division B
INSERT INTO faculty_division_course (faculty_id, division_id, course_id)
VALUES (@faculty_id, @division_a_id, @course_id)
ON DUPLICATE KEY UPDATE faculty_id=faculty_id;

INSERT INTO faculty_division_course (faculty_id, division_id, course_id)
VALUES (@faculty_id, @division_b_id, @course_id)
ON DUPLICATE KEY UPDATE faculty_id=faculty_id;

-- Insert second test faculty (Division B)
-- Password for faculty2: password123
INSERT INTO faculty (username, password, name, email) 
VALUES (
    'faculty2',
    '$2y$12$xV5Kkr3ncRpymdnYi1pnsulU2YudKsTNiVoHWMewNUvW.7lST7mOS', -- password: "password123"
    'Dr. Sarah Williams',
    'sarah.williams@isquareit.edu.in'
)
ON DUPLICATE KEY UPDATE username=username;

-- Get faculty2 ID and assign to Division B
SET @faculty2_id = (SELECT id FROM faculty WHERE email = 'sarah.williams@isquareit.edu.in' LIMIT 1);
SET @division_b_id = 2; -- Division B

-- Assign faculty2 to course and Division B
INSERT INTO faculty_division_course (faculty_id, division_id, course_id)
VALUES (@faculty2_id, @division_b_id, @course_id)
ON DUPLICATE KEY UPDATE faculty_id=faculty_id;

-- Insert third test faculty (Division A only)
-- Password for faculty3: password123
INSERT INTO faculty (username, password, name, email) 
VALUES (
    'faculty3',
    '$2y$12$xV5Kkr3ncRpymdnYi1pnsulU2YudKsTNiVoHWMewNUvW.7lST7mOS', -- password: "password123"
    'Dr. Michael Brown',
    'michael.brown@isquareit.edu.in'
)
ON DUPLICATE KEY UPDATE username=username;

-- Get faculty3 ID and assign to Division A only (remove any Division B assignments)
SET @faculty3_id = (SELECT id FROM faculty WHERE email = 'michael.brown@isquareit.edu.in' LIMIT 1);

-- Remove any Division B assignments for faculty3
DELETE FROM faculty_division_course WHERE faculty_id = @faculty3_id AND division_id = 2;

-- Assign faculty3 to course and Division A only
INSERT INTO faculty_division_course (faculty_id, division_id, course_id)
VALUES (@faculty3_id, @division_id, @course_id)
ON DUPLICATE KEY UPDATE faculty_id=faculty_id;

-- Insert test student 1 (Division A)
-- Password for student1: password123
INSERT INTO students (username, password, name, email, rollno, division_id)
VALUES (
    'student1',
    '$2y$12$xV5Kkr3ncRpymdnYi1pnsulU2YudKsTNiVoHWMewNUvW.7lST7mOS', -- password: "password123"
    'Alice Johnson',
    'alice.johnson@isquareit.edu.in',
    'STU001',
    1  -- Division A
)
ON DUPLICATE KEY UPDATE username=username;

-- Insert test student 2 (Division A)
-- Password for student2: password123
INSERT INTO students (username, password, name, email, rollno, division_id)
VALUES (
    'student2',
    '$2y$12$xV5Kkr3ncRpymdnYi1pnsulU2YudKsTNiVoHWMewNUvW.7lST7mOS', -- password: "password123"
    'Bob Davis',
    'bob.davis@isquareit.edu.in',
    'STU002',
    1  -- Division A (can only see Division A faculty, not Division B)
)
ON DUPLICATE KEY UPDATE username=username;

-- Display created accounts
SELECT 'Faculty 1 (Division A) Account Created:' as Info;
SELECT username, name, email FROM faculty WHERE username = 'faculty1';

SELECT 'Faculty 2 (Division B) Account Created:' as Info;
SELECT username, name, email FROM faculty WHERE username = 'faculty2';

SELECT 'Faculty 3 (Division A only) Account Created:' as Info;
SELECT username, name, email FROM faculty WHERE username = 'faculty3';

SELECT 'Student 1 (Division A) Account Created:' as Info;
SELECT username, name, email, rollno FROM students WHERE username = 'student1';

SELECT 'Student 2 (Division A) Account Created:' as Info;
SELECT username, name, email, rollno FROM students WHERE username = 'student2';

