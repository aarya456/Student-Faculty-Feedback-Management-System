<?php
/**
 * Quick script to add student2 account to the database
 * Run this file in your browser or via command line
 */

require_once 'php/config.php';

$password = 'password123';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

echo "Adding student2 account...\n\n";

try {
    // Check if student2 already exists
    $check = $conn->query("SELECT id, username FROM students WHERE username = 'student2'");
    if ($check && $check->num_rows > 0) {
        $row = $check->fetch_assoc();
        if ($row['username'] === 'student2') {
            echo "⚠ Student2 account already exists!\n";
            echo "Attempting to update password...\n\n";
            
            // Update password
            $stmt = $conn->prepare("UPDATE students SET password = ? WHERE username = 'student2'");
            $stmt->bind_param("s", $passwordHash);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                echo "✓ Password updated successfully\n";
            } else {
                echo "⚠ Password may already be set correctly\n";
            }
            $stmt->close();
        }
    } else {
        // Insert new student2 account
        $stmt = $conn->prepare("INSERT INTO students (username, password, name, email, rollno, division_id) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $username = 'student2';
        $name = 'Bob Davis';
        $email = 'bob.davis@isquareit.edu.in';
        $rollno = 'STU002';
        $divisionId = 1; // Division A
        
        $stmt->bind_param("sssssi", $username, $passwordHash, $name, $email, $rollno, $divisionId);
        
        if ($stmt->execute()) {
            echo "✓ Student2 account created successfully!\n\n";
            echo "Login Credentials:\n";
            echo "  Username: student2\n";
            echo "  Password: password123\n";
            echo "  Division: A\n";
        } else {
            echo "✗ Error creating account: " . $stmt->error . "\n";
        }
        $stmt->close();
    }
    
    // Verify the account
    echo "\nVerifying account...\n";
    $verify = $conn->query("SELECT username, name, email, rollno, division_id FROM students WHERE username = 'student2'");
    if ($verify && $verify->num_rows > 0) {
        $student = $verify->fetch_assoc();
        echo "✓ Account verified:\n";
        echo "  Username: " . $student['username'] . "\n";
        echo "  Name: " . $student['name'] . "\n";
        echo "  Email: " . $student['email'] . "\n";
        echo "  Roll No: " . $student['rollno'] . "\n";
        echo "  Division ID: " . $student['division_id'] . " (Division A)\n";
        
        // Verify password
        $passCheck = $conn->query("SELECT password FROM students WHERE username = 'student2'");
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
    echo "  Username: student2\n";
    echo "  Password: password123\n";
    echo "  Role: Student\n";
    echo "========================================\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

$conn->close();
?>

