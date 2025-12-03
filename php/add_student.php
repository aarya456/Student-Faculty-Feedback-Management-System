<?php
session_start();
require_once 'config.php';
// For AJAX endpoints, avoid leaking PHP notices/warnings into JSON responses
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

// Ajax request to check if the student info already has account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'check_student') {
    header('Content-Type: application/json');
    
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $rollno = isset($_POST['rollno']) ? trim($_POST['rollno']) : '';
    $division = isset($_POST['division']) ? (int)$_POST['division'] : 0;
    
    if (empty($email) || empty($rollno) || empty($division)) {
        echo json_encode(['error' => 'All fields are required']);
        exit();
    }

    if (!preg_match('/@isquareit\.edu\.in$/', $email)) {
        echo json_encode(['error' => 'Invalid email domain. Must be @isquareit.edu.in']);
        exit();
    }
    
    $stmt = $conn->prepare("SELECT username FROM students WHERE email = ? AND rollno = ? AND division_id = ?");
    $stmt->bind_param("ssi", $email, $rollno, $division);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode([
            'exists' => true, 
            'hasAccount' => !is_null($row['username']),
            'message' => is_null($row['username']) ? 'Student details verified successfully' : 'This student already has an account'
        ]);
    } else {
        echo json_encode([
            'exists' => false,
            'message' => 'Student details not found in our records'
        ]);
    }
    exit();
}

// Handle student record creation (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
        header('Location: ../admin/login.php');
        exit();
    }

    $name = $conn->real_escape_string(isset($_POST['name']) ? $_POST['name'] : '');
    $rollno = $conn->real_escape_string(isset($_POST['rollno']) ? $_POST['rollno'] : '');
    $email = $conn->real_escape_string(isset($_POST['email']) ? $_POST['email'] : '');
    $division = isset($_POST['division']) ? (int)$_POST['division'] : 0;

    // Validate @isquareit.edu.in email
    if (!preg_match('/@isquareit\.edu\.in$/', $email)) {
        header("Location: ../admin/dashboard.php?error=invalid_email");
        exit();
    }

    // Check duplicate by email
    $chk = $conn->prepare("SELECT id FROM students WHERE email = ?");
    $chk->bind_param("s", $email);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
            exit();
        }
        header("Location: ../admin/dashboard.php?view=students&error=1");
        exit();
    }

    // Check duplicate rollno in same division
    $chk2 = $conn->prepare("SELECT id FROM students WHERE rollno = ? AND division_id = ?");
    $chk2->bind_param("si", $rollno, $division);
    $chk2->execute();
    if ($chk2->get_result()->num_rows > 0) {
        if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Roll number already exists in selected division']);
            exit();
        }
        header("Location: ../admin/dashboard.php?view=students&error=1");
        exit();
    }

    $conn->begin_transaction();
    
    try {
        // Insert into students table without credentials (they will set these during registration)
        $stmt = $conn->prepare("INSERT INTO students (name, rollno, email, division_id) VALUES (?, ?, ?, ?)");
        if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
        $ok = $stmt->bind_param("sssi", $name, $rollno, $email, $division);
        if ($ok === false) throw new Exception('Bind failed: ' . $stmt->error);
        $ok = $stmt->execute();
        if ($ok === false) throw new Exception('Execute failed: ' . $stmt->error);

        $student_id = $conn->insert_id;
        $conn->commit();

        // fetch division name for response
        $divName = '';
        $dres = $conn->query("SELECT name FROM divisions WHERE id = " . (int)$division);
        if ($drow = $dres->fetch_assoc()) $divName = $drow['name'];

        if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'id' => $student_id, 'name' => $name, 'rollno' => $rollno, 'email' => $email, 'division' => $divName]);
            exit();
        }
        header("Location: ../admin/dashboard.php?view=students&success=1");

    } catch (Exception $e) {
    $conn->rollback();
    if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . $e->getMessage()]);
        exit();
    }
    header("Location: ../admin/dashboard.php?view=students&error=1");
    }
}
?>