
CREATE DATABASE IF NOT EXISTS feedback_system;
USE feedback_system;


CREATE TABLE admin (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL
);


CREATE TABLE divisions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL
);


CREATE TABLE faculty (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NULL,
    password VARCHAR(255) NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL
);


CREATE TABLE courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL
);


CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NULL,
    password VARCHAR(255) NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    division_id INT,
    rollno VARCHAR(50) DEFAULT NULL,
    FOREIGN KEY (division_id) REFERENCES divisions(id)
);


CREATE TABLE faculty_division_course (
    id INT PRIMARY KEY AUTO_INCREMENT,
    faculty_id INT,
    division_id INT,
    course_id INT,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id),
    FOREIGN KEY (division_id) REFERENCES divisions(id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    UNIQUE KEY unique_mapping (faculty_id, division_id, course_id)
);


CREATE TABLE feedback_questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question TEXT NOT NULL
);


CREATE TABLE feedback_responses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT,
    faculty_id INT,
    course_id INT,
    question_id INT,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (faculty_id) REFERENCES faculty(id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (question_id) REFERENCES feedback_questions(id)
);


INSERT INTO feedback_questions (question) VALUES
('How well did the teacher explain the course material?'),
('How accessible was the teacher for doubts and questions?'),
('How well was the course content organized?'),
('How effective were the teaching methods used?'),
('How fair was the assessment process?');


INSERT INTO divisions (name) VALUES
('A'),
('B'),
('C');