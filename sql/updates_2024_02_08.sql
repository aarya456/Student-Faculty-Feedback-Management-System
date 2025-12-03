-- Update faculty table to support registration
ALTER TABLE faculty 
    MODIFY COLUMN username VARCHAR(50) NULL,
    MODIFY COLUMN password VARCHAR(255) NULL,
    ADD COLUMN phone VARCHAR(15) NULL AFTER email,
    ADD COLUMN gender ENUM('M','F','O') NULL AFTER phone;

-- Update students table to support registration
ALTER TABLE students 
    MODIFY COLUMN username VARCHAR(50) NULL,
    MODIFY COLUMN password VARCHAR(255) NULL,
    ADD COLUMN phone VARCHAR(15) NULL AFTER email,
    ADD COLUMN gender ENUM('M','F','O') NULL AFTER phone,
    ADD COLUMN semester INT NULL AFTER division_id;

-- Create index for email lookup
ALTER TABLE faculty ADD INDEX idx_faculty_email (email);
ALTER TABLE students ADD INDEX idx_student_email (email);