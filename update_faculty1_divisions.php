<?php
/**
 * Script to assign faculty1 (John Smith) to both Division A and Division B
 */

require_once 'php/config.php';

echo "Assigning faculty1 (John Smith) to both Division A and Division B...\n\n";

try {
    // Get faculty1 ID
    $faculty1Result = $conn->query("SELECT id FROM faculty WHERE username = 'faculty1' LIMIT 1");
    if ($faculty1Result->num_rows === 0) {
        echo "✗ Error: faculty1 not found!\n";
        exit(1);
    }
    $faculty1Id = $faculty1Result->fetch_assoc()['id'];
    
    // Get course ID
    $courseResult = $conn->query("SELECT id FROM courses WHERE code = 'DBMS101' LIMIT 1");
    if ($courseResult->num_rows === 0) {
        echo "✗ Error: Course DBMS101 not found!\n";
        exit(1);
    }
    $courseId = $courseResult->fetch_assoc()['id'];
    
    // Assign to Division A
    $divisionAId = 1;
    $stmt = $conn->prepare("INSERT INTO faculty_division_course (faculty_id, division_id, course_id) 
                           VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE faculty_id=VALUES(faculty_id)");
    $stmt->bind_param("iii", $faculty1Id, $divisionAId, $courseId);
    $stmt->execute();
    echo "✓ Faculty1 assigned to Division A\n";
    
    // Assign to Division B
    $divisionBId = 2;
    $stmt->bind_param("iii", $faculty1Id, $divisionBId, $courseId);
    $stmt->execute();
    echo "✓ Faculty1 assigned to Division B\n";
    
    $stmt->close();
    
    // Verify assignments
    echo "\nVerifying assignments...\n";
    $verifyResult = $conn->query("SELECT d.name, d.id FROM divisions d 
                                 JOIN faculty_division_course fdc ON d.id = fdc.division_id 
                                 WHERE fdc.faculty_id = $faculty1Id");
    $divisions = [];
    while ($row = $verifyResult->fetch_assoc()) {
        $divisions[] = $row['name'];
    }
    echo "✓ Faculty1 is now assigned to: " . implode(', ', $divisions) . "\n";
    
    echo "\n========================================\n";
    echo "✅ Faculty1 (John Smith) now teaches both Division A and Division B!\n";
    echo "========================================\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

$conn->close();
?>

