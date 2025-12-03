<?php
/**
 * Fix Student Division to B and Assign Faculty to Division B
 */
require_once 'php/config.php';

echo "Fixing student division and faculty assignments...\n\n";

$conn->begin_transaction();

try {
    // 1. Update student1 to Division B (division_id = 2)
    $conn->query("UPDATE students SET division_id = 2 WHERE username = 'student1'");
    echo "✓ Updated student1 to Division B\n";
    
    // 2. Get faculty ID
    $faculty = $conn->query("SELECT id, name, email FROM faculty WHERE username = 'faculty1'")->fetch_assoc();
    if (!$faculty) {
        throw new Exception("Faculty faculty1 not found");
    }
    $facultyId = $faculty['id'];
    echo "✓ Found faculty: " . $faculty['name'] . " (ID: $facultyId)\n";
    
    // 3. Get course ID
    $course = $conn->query("SELECT id, name FROM courses WHERE code = 'DBMS101'")->fetch_assoc();
    if (!$course) {
        // Create course if doesn't exist
        $conn->query("INSERT INTO courses (name, code) VALUES ('Database Management Systems', 'DBMS101')");
        $courseId = $conn->insert_id;
        echo "✓ Created course DBMS101 (ID: $courseId)\n";
    } else {
        $courseId = $course['id'];
        echo "✓ Found course: " . $course['name'] . " (ID: $courseId)\n";
    }
    
    // 4. Remove old assignment (Division A)
    $conn->query("DELETE FROM faculty_division_course WHERE faculty_id = $facultyId AND division_id = 1");
    echo "✓ Removed old assignment (Division A)\n";
    
    // 5. Assign faculty to Division B (division_id = 2)
    $conn->query("INSERT INTO faculty_division_course (faculty_id, division_id, course_id) 
                  VALUES ($facultyId, 2, $courseId) 
                  ON DUPLICATE KEY UPDATE faculty_id=VALUES(faculty_id)");
    echo "✓ Assigned faculty to Division B\n";
    
    $conn->commit();
    
    echo "\n========================================\n";
    echo "✅ Setup Complete!\n\n";
    
    // Verify
    $student = $conn->query("SELECT s.*, d.name as division_name FROM students s 
                            LEFT JOIN divisions d ON s.division_id = d.id 
                            WHERE s.username = 'student1'")->fetch_assoc();
    echo "STUDENT:\n";
    echo "  Username: " . $student['username'] . "\n";
    echo "  Division: " . $student['division_name'] . " (ID: " . $student['division_id'] . ")\n";
    
    $assignment = $conn->query("SELECT d.name as division_name, c.name as course_name 
                               FROM faculty_division_course fdc
                               JOIN divisions d ON fdc.division_id = d.id
                               JOIN courses c ON fdc.course_id = c.id
                               WHERE fdc.faculty_id = $facultyId")->fetch_assoc();
    echo "\nFACULTY ASSIGNMENT:\n";
    echo "  Faculty: " . $faculty['name'] . "\n";
    echo "  Division: " . $assignment['division_name'] . "\n";
    echo "  Course: " . $assignment['course_name'] . "\n";
    
    echo "\n========================================\n";
    echo "Now student1 can see and give feedback to faculty in Division B!\n";
    
} catch (Exception $e) {
    $conn->rollback();
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>

