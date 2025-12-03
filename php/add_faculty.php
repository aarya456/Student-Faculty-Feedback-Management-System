<?php
session_start();
require_once 'config.php';
// For AJAX endpoints, avoid leaking PHP notices/warnings into JSON responses
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

// Ajax request to check if the email already has account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'check_email') {
    header('Content-Type: application/json');
    
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    if (empty($email)) {
        echo json_encode(['error' => 'Email is required']);
        exit();
    }

    if (!preg_match('/@isquareit\.edu\.in$/', $email)) {
        echo json_encode(['error' => 'Invalid email domain. Must be @isquareit.edu.in']);
        exit();
    }
    
    $stmt = $conn->prepare("SELECT username FROM faculty WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode([
            'exists' => true, 
            'hasAccount' => !is_null($row['username']),
            'message' => is_null($row['username']) ? 'Email verified successfully' : 'This email already has an account'
        ]);
    } else {
        echo json_encode([
            'exists' => false,
            'message' => 'Email not found in faculty records'
        ]);
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
        header('Location: ../admin/login.php');
        exit();
    }

    $name = $conn->real_escape_string(isset($_POST['name']) ? $_POST['name'] : '');
    $email = $conn->real_escape_string(isset($_POST['email']) ? $_POST['email'] : '');
    $phone = $conn->real_escape_string(isset($_POST['phone']) ? $_POST['phone'] : '');
    $gender = $conn->real_escape_string(isset($_POST['gender']) ? $_POST['gender'] : '');
    $courses = isset($_POST['courses']) && is_array($_POST['courses']) ? $_POST['courses'] : [];
    $divisions = isset($_POST['divisions']) && is_array($_POST['divisions']) ? $_POST['divisions'] : [];

    // Validate @isquareit.edu.in email
    if (!preg_match('/@isquareit\.edu\.in$/', $email)) {
        header("Location: ../admin/dashboard.php?error=invalid_email");
        exit();
    }

    // Check duplicate email
    $chk = $conn->prepare("SELECT id FROM faculty WHERE email = ?");
    $chk->bind_param("s", $email);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
            exit();
        }
        header("Location: ../admin/dashboard.php?view=faculty&error=invalid_email");
        exit();
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert faculty without credentials (they will set these during registration)
        $stmt = $conn->prepare("INSERT INTO faculty (name, email) VALUES (?, ?)");
        if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
        $ok = $stmt->bind_param("ss", $name, $email);
        if ($ok === false) throw new Exception('Bind failed: ' . $stmt->error);
        $ok = $stmt->execute();
        if ($ok === false) throw new Exception('Execute failed: ' . $stmt->error);

        $faculty_id = $conn->insert_id;

        // Assign courses and divisions
        if (!empty($courses) && !empty($divisions)) {
            $stmtFdc = $conn->prepare("INSERT INTO faculty_division_course (faculty_id, division_id, course_id) VALUES (?, ?, ?)");
            if (!$stmtFdc) throw new Exception('Prepare failed (fdc): ' . $conn->error);
            foreach ($courses as $course_id) {
                foreach ($divisions as $division_id) {
                    $ok = $stmtFdc->bind_param("iii", $faculty_id, $division_id, $course_id);
                    if ($ok === false) throw new Exception('Bind failed (fdc): ' . $stmtFdc->error);
                    $ok = $stmtFdc->execute();
                    if ($ok === false) throw new Exception('Execute failed (fdc): ' . $stmtFdc->error);
                }
            }
            $stmtFdc->close();
        }

        $conn->commit();
        // prepare course/division names for response
        $courseNames = [];
        $divisionNames = [];
        if (!empty($courses)) {
            $ids = array_map('intval', $courses);
            $in = implode(',', $ids);
            $cres = $conn->query("SELECT name FROM courses WHERE id IN ($in)");
            while ($r = $cres->fetch_assoc()) $courseNames[] = $r['name'];
        }
        if (!empty($divisions)) {
            $ids = array_map('intval', $divisions);
            $in = implode(',', $ids);
            $dres = $conn->query("SELECT name FROM divisions WHERE id IN ($in)");
            while ($r = $dres->fetch_assoc()) $divisionNames[] = $r['name'];
        }

        // if AJAX request (frontend wants JSON), return JSON
        if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'id' => $faculty_id,
                'name' => $name,
                'email' => $email,
                'courses' => implode(', ', $courseNames),
                'divisions' => implode(', ', $divisionNames)
            ]);
            exit();
        }
        header("Location: ../admin/dashboard.php?view=faculty&success=1");

    } catch (Exception $e) {
        $conn->rollback();
        if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
            header('Content-Type: application/json');
            $msg = $e->getMessage();
            // include DB error for developer debugging, but keep concise
            echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . $msg]);
            exit();
        }
        header("Location: ../admin/dashboard.php?view=faculty&error=1");
    }
}

?>