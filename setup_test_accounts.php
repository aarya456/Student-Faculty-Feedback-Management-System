<?php
/**
 * Setup Test Accounts Script
 * Run this file in your browser or via command line to create test faculty and student accounts
 * 
 * Usage: 
 *   1. Open in browser: http://localhost/your-project/setup_test_accounts.php
 *   2. Or run: php setup_test_accounts.php
 */

require_once 'php/config.php';

$password = 'password123';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

echo "Setting up test accounts...\n\n";

// Start transaction
$conn->begin_transaction();

try {
    // 1. Ensure divisions exist
    $conn->query("INSERT INTO divisions (name) VALUES ('A'), ('B'), ('C') ON DUPLICATE KEY UPDATE name=name");
    
    // 2. Ensure course exists
    $conn->query("INSERT INTO courses (name, code) VALUES ('Database Management Systems', 'DBMS101') ON DUPLICATE KEY UPDATE code=code");
    
    // 3. Create/Update Faculty
    $stmt = $conn->prepare("INSERT INTO faculty (username, password, name, email) VALUES (?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE username=VALUES(username), password=VALUES(password), name=VALUES(name)");
    $facultyUsername = 'faculty1';
    $facultyName = 'Dr. John Smith';
    $facultyEmail = 'john.smith@isquareit.edu.in';
    $stmt->bind_param("ssss", $facultyUsername, $passwordHash, $facultyName, $facultyEmail);
    $stmt->execute();
    $facultyId = $conn->insert_id ?: $conn->query("SELECT id FROM faculty WHERE email = '$facultyEmail'")->fetch_assoc()['id'];
    
    echo "✓ Faculty account created/updated\n";
    echo "   Username: $facultyUsername\n";
    echo "   Password: $password\n";
    echo "   Email: $facultyEmail\n\n";
    
    // 4. Assign faculty to course and both divisions A and B
    $courseId = $conn->query("SELECT id FROM courses WHERE code = 'DBMS101'")->fetch_assoc()['id'];
    $divisionAId = 1; // Division A
    $divisionBId = 2; // Division B
    
    // Assign to Division A
    $stmt = $conn->prepare("INSERT INTO faculty_division_course (faculty_id, division_id, course_id) 
                            VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE faculty_id=VALUES(faculty_id)");
    $stmt->bind_param("iii", $facultyId, $divisionAId, $courseId);
    $stmt->execute();
    
    // Assign to Division B
    $stmt->bind_param("iii", $facultyId, $divisionBId, $courseId);
    $stmt->execute();
    
    echo "✓ Faculty assigned to Division A, Division B, and DBMS101 course\n\n";
    
    // 3b. Create/Update Second Faculty (Division B)
    $faculty2Username = 'faculty2';
    $faculty2Name = 'Dr. Sarah Williams';
    $faculty2Email = 'sarah.williams@isquareit.edu.in';
    $stmt->bind_param("ssss", $faculty2Username, $passwordHash, $faculty2Name, $faculty2Email);
    $stmt->execute();
    $faculty2Id = $conn->insert_id ?: $conn->query("SELECT id FROM faculty WHERE email = '$faculty2Email'")->fetch_assoc()['id'];
    
    echo "✓ Faculty 2 account created/updated\n";
    echo "   Username: $faculty2Username\n";
    echo "   Password: $password\n";
    echo "   Email: $faculty2Email\n\n";
    
    // 4b. Assign faculty2 to course and Division B
    $divisionBId = 2; // Division B
    $stmt = $conn->prepare("INSERT INTO faculty_division_course (faculty_id, division_id, course_id) 
                            VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE faculty_id=VALUES(faculty_id)");
    $stmt->bind_param("iii", $faculty2Id, $divisionBId, $courseId);
    $stmt->execute();
    
    echo "✓ Faculty 2 assigned to Division B and DBMS101 course\n\n";
    
    // 3c. Create/Update Third Faculty (Division A only)
    $faculty3Username = 'faculty3';
    $faculty3Name = 'Dr. Michael Brown';
    $faculty3Email = 'michael.brown@isquareit.edu.in';
    $stmt->bind_param("ssss", $faculty3Username, $passwordHash, $faculty3Name, $faculty3Email);
    $stmt->execute();
    $faculty3Id = $conn->insert_id ?: $conn->query("SELECT id FROM faculty WHERE email = '$faculty3Email'")->fetch_assoc()['id'];
    
    echo "✓ Faculty 3 account created/updated\n";
    echo "   Username: $faculty3Username\n";
    echo "   Password: $password\n";
    echo "   Email: $faculty3Email\n\n";
    
    // 4c. Assign faculty3 to course and Division A only (remove any Division B assignments)
    $conn->query("DELETE FROM faculty_division_course WHERE faculty_id = $faculty3Id AND division_id = 2");
    $stmt = $conn->prepare("INSERT INTO faculty_division_course (faculty_id, division_id, course_id) 
                            VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE faculty_id=VALUES(faculty_id)");
    $stmt->bind_param("iii", $faculty3Id, $divisionId, $courseId);
    $stmt->execute();
    
    echo "✓ Faculty 3 assigned to Division A and DBMS101 course\n";
    echo "✓ Confirmed: Faculty 3 is NOT assigned to Division B\n\n";
    
    // 5. Create/Update Student 1
    $stmt = $conn->prepare("INSERT INTO students (username, password, name, email, rollno, division_id) 
                            VALUES (?, ?, ?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE username=VALUES(username), password=VALUES(password), 
                            name=VALUES(name), rollno=VALUES(rollno), division_id=VALUES(division_id)");
    $studentUsername = 'student1';
    $studentName = 'Alice Johnson';
    $studentEmail = 'alice.johnson@isquareit.edu.in';
    $studentRollno = 'STU001';
    $stmt->bind_param("sssssi", $studentUsername, $passwordHash, $studentName, $studentEmail, $studentRollno, $divisionId);
    $stmt->execute();
    
    echo "✓ Student 1 account created/updated\n";
    echo "   Username: $studentUsername\n";
    echo "   Password: $password\n";
    echo "   Email: $studentEmail\n";
    echo "   Roll No: $studentRollno\n";
    echo "   Division: A\n\n";
    
    // 5b. Create/Update Student 2 (Division A)
    $student2Username = 'student2';
    $student2Name = 'Bob Davis';
    $student2Email = 'bob.davis@isquareit.edu.in';
    $student2Rollno = 'STU002';
    $stmt->bind_param("sssssi", $student2Username, $passwordHash, $student2Name, $student2Email, $student2Rollno, $divisionId);
    $stmt->execute();
    
    echo "✓ Student 2 account created/updated\n";
    echo "   Username: $student2Username\n";
    echo "   Password: $password\n";
    echo "   Email: $student2Email\n";
    echo "   Roll No: $student2Rollno\n";
    echo "   Division: A\n\n";
    
    $conn->commit();
    
    echo "========================================\n";
    echo "✅ Test accounts setup completed!\n\n";
    echo "LOGIN CREDENTIALS:\n";
    echo "----------------------------------------\n";
    echo "FACULTY (Division A):\n";
    echo "  Role: Faculty\n";
    echo "  Username: $facultyUsername\n";
    echo "  Password: $password\n\n";
    echo "FACULTY (Division B):\n";
    echo "  Role: Faculty\n";
    echo "  Username: $faculty2Username\n";
    echo "  Password: $password\n\n";
    echo "FACULTY (Division A only):\n";
    echo "  Role: Faculty\n";
    echo "  Username: $faculty3Username\n";
    echo "  Password: $password\n";
    echo "  Note: Faculty 3 is assigned ONLY to Division A, not Division B\n\n";
    echo "STUDENT 1 (Division A):\n";
    echo "  Role: Student\n";
    echo "  Username: $studentUsername\n";
    echo "  Password: $password\n\n";
    echo "STUDENT 2 (Division A):\n";
    echo "  Role: Student\n";
    echo "  Username: $student2Username\n";
    echo "  Password: $password\n";
    echo "  Note: Student 2 can only see Division A faculty (faculty1), not Division B faculty (faculty2)\n";
    echo "========================================\n";
    
    // Verify the accounts
    echo "\nVerifying accounts...\n";
    $facultyCheck = $conn->query("SELECT username, name, email FROM faculty WHERE username = '$facultyUsername'")->fetch_assoc();
    $faculty2Check = $conn->query("SELECT username, name, email FROM faculty WHERE username = '$faculty2Username'")->fetch_assoc();
    $faculty3Check = $conn->query("SELECT username, name, email FROM faculty WHERE username = '$faculty3Username'")->fetch_assoc();
    $studentCheck = $conn->query("SELECT username, name, email, rollno FROM students WHERE username = '$studentUsername'")->fetch_assoc();
    $student2Check = $conn->query("SELECT username, name, email, rollno FROM students WHERE username = '$student2Username'")->fetch_assoc();
    
    if ($facultyCheck) {
        echo "✓ Faculty 1 account verified: " . $facultyCheck['name'] . "\n";
    } else {
        echo "✗ Faculty 1 account verification failed!\n";
    }
    
    if ($faculty2Check) {
        echo "✓ Faculty 2 account verified: " . $faculty2Check['name'] . "\n";
    } else {
        echo "✗ Faculty 2 account verification failed!\n";
    }
    
    if ($faculty3Check) {
        echo "✓ Faculty 3 account verified: " . $faculty3Check['name'] . "\n";
    } else {
        echo "✗ Faculty 3 account verification failed!\n";
    }
    
    if ($studentCheck) {
        echo "✓ Student 1 account verified: " . $studentCheck['name'] . "\n";
    } else {
        echo "✗ Student 1 account verification failed!\n";
    }
    
    if ($student2Check) {
        echo "✓ Student 2 account verified: " . $student2Check['name'] . "\n";
    } else {
        echo "✗ Student 2 account verification failed!\n";
    }
    
    // Test password verification
    $facultyPasswordCheck = $conn->query("SELECT password FROM faculty WHERE username = '$facultyUsername'")->fetch_assoc();
    if ($facultyPasswordCheck && password_verify($password, $facultyPasswordCheck['password'])) {
        echo "✓ Faculty 1 password hash verified correctly\n";
    } else {
        echo "✗ Faculty 1 password verification failed!\n";
    }
    
    $faculty2PasswordCheck = $conn->query("SELECT password FROM faculty WHERE username = '$faculty2Username'")->fetch_assoc();
    if ($faculty2PasswordCheck && password_verify($password, $faculty2PasswordCheck['password'])) {
        echo "✓ Faculty 2 password hash verified correctly\n";
    } else {
        echo "✗ Faculty 2 password verification failed!\n";
    }
    
    $faculty3PasswordCheck = $conn->query("SELECT password FROM faculty WHERE username = '$faculty3Username'")->fetch_assoc();
    if ($faculty3PasswordCheck && password_verify($password, $faculty3PasswordCheck['password'])) {
        echo "✓ Faculty 3 password hash verified correctly\n";
    } else {
        echo "✗ Faculty 3 password verification failed!\n";
    }
    
    $studentPasswordCheck = $conn->query("SELECT password FROM students WHERE username = '$studentUsername'")->fetch_assoc();
    if ($studentPasswordCheck && password_verify($password, $studentPasswordCheck['password'])) {
        echo "✓ Student 1 password hash verified correctly\n";
    } else {
        echo "✗ Student 1 password verification failed!\n";
    }
    
    $student2PasswordCheck = $conn->query("SELECT password FROM students WHERE username = '$student2Username'")->fetch_assoc();
    if ($student2PasswordCheck && password_verify($password, $student2PasswordCheck['password'])) {
        echo "✓ Student 2 password hash verified correctly\n";
    } else {
        echo "✗ Student 2 password verification failed!\n";
    }
    
} catch (Exception $e) {
    $conn->rollback();
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
?>

