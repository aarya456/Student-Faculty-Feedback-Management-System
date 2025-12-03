<?php
/**
 * Quick script to add faculty3 account (Division A only) to the database
 * Run this file in your browser or via command line
 */

require_once 'php/config.php';

$password = 'password123';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

echo "Adding faculty3 account (Division A only)...\n\n";

try {
    // Ensure course exists
    $conn->query("INSERT INTO courses (name, code) VALUES ('Database Management Systems', 'DBMS101') ON DUPLICATE KEY UPDATE code=code");
    $courseResult = $conn->query("SELECT id FROM courses WHERE code = 'DBMS101' LIMIT 1");
    $courseRow = $courseResult->fetch_assoc();
    $courseId = $courseRow['id'];
    
    // Check if faculty3 already exists
    $check = $conn->query("SELECT id, username FROM faculty WHERE username = 'faculty3'");
    if ($check && $check->num_rows > 0) {
        $row = $check->fetch_assoc();
        if ($row['username'] === 'faculty3') {
            echo "⚠ Faculty3 account already exists!\n";
            echo "Attempting to update password and division assignment...\n\n";
            
            $faculty3Id = $row['id'];
            
            // Update password
            $stmt = $conn->prepare("UPDATE faculty SET password = ? WHERE username = 'faculty3'");
            $stmt->bind_param("s", $passwordHash);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                echo "✓ Password updated successfully\n";
            }
            $stmt->close();
        }
    } else {
        // Insert new faculty3 account
        $stmt = $conn->prepare("INSERT INTO faculty (username, password, name, email) 
                               VALUES (?, ?, ?, ?)");
        $username = 'faculty3';
        $name = 'Dr. Michael Brown';
        $email = 'michael.brown@isquareit.edu.in';
        
        $stmt->bind_param("ssss", $username, $passwordHash, $name, $email);
        
        if ($stmt->execute()) {
            echo "✓ Faculty3 account created successfully!\n\n";
            $faculty3Id = $conn->insert_id;
        } else {
            echo "✗ Error creating account: " . $stmt->error . "\n";
            $stmt->close();
            exit(1);
        }
        $stmt->close();
    }
    
    // Get faculty3 ID if it wasn't set above
    if (!isset($faculty3Id)) {
        $faculty3IdResult = $conn->query("SELECT id FROM faculty WHERE username = 'faculty3' LIMIT 1");
        $faculty3Id = $faculty3IdResult->fetch_assoc()['id'];
    }
    
    // Assign faculty3 to Division A only (remove any Division B assignments if they exist)
    $divisionAId = 1; // Division A
    
    // Remove any existing Division B assignments
    $conn->query("DELETE FROM faculty_division_course WHERE faculty_id = $faculty3Id AND division_id = 2");
    
    // Assign to Division A
    $stmt = $conn->prepare("INSERT INTO faculty_division_course (faculty_id, division_id, course_id) 
                           VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE faculty_id=VALUES(faculty_id)");
    $stmt->bind_param("iii", $faculty3Id, $divisionAId, $courseId);
    $stmt->execute();
    
    echo "✓ Faculty3 assigned to Division A and DBMS101 course\n";
    echo "✓ Confirmed: Faculty3 is NOT assigned to Division B\n\n";
    
    // Verify the account
    echo "Verifying account...\n";
    $verify = $conn->query("SELECT username, name, email FROM faculty WHERE username = 'faculty3'");
    if ($verify && $verify->num_rows > 0) {
        $faculty = $verify->fetch_assoc();
        echo "✓ Account verified:\n";
        echo "  Username: " . $faculty['username'] . "\n";
        echo "  Name: " . $faculty['name'] . "\n";
        echo "  Email: " . $faculty['email'] . "\n";
        
        // Check division assignments
        $divCheck = $conn->query("SELECT d.name, d.id FROM divisions d 
                                  JOIN faculty_division_course fdc ON d.id = fdc.division_id 
                                  WHERE fdc.faculty_id = $faculty3Id");
        echo "  Divisions assigned: ";
        $divisions = [];
        while ($div = $divCheck->fetch_assoc()) {
            $divisions[] = $div['name'];
        }
        echo implode(', ', $divisions) . "\n";
        
        // Verify password
        $passCheck = $conn->query("SELECT password FROM faculty WHERE username = 'faculty3'");
        $passRow = $passCheck->fetch_assoc();
        if (password_verify($password, $passRow['password'])) {
            echo "✓ Password hash verified correctly\n";
        } else {
            echo "✗ Password verification failed!\n";
        }
    } else {
        echo "✗ Account verification failed!\n";
    }
    
    echo "\n========================================\n";
    echo "✅ Setup complete! You can now login with:\n";
    echo "  Username: faculty3\n";
    echo "  Password: password123\n";
    echo "  Role: Faculty\n";
    echo "  Division: A (only)\n";
    echo "========================================\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

$conn->close();
?>

