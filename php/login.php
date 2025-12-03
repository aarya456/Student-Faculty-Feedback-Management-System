<?php
session_start();
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Accept usertype from either hidden field or select
    $usertype = $_POST['usertype'] ?? $_POST['usertype_select'] ?? '';
    
    // Basic input validation
    if (empty($_POST['username']) || empty($_POST['password']) || empty($usertype)) {
        header("Location: ../index.html?error=2");
        exit();
    }

    $usernameOrEmail = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Check if input is an email (contains @)
    $isEmail = strpos($usernameOrEmail, '@') !== false;
    
    switch ($usertype) {
        case 'admin':
            $table = 'admin';
            break;
        case 'faculty':
            $table = 'faculty';
            break;
        case 'student':
            $table = 'students';
            break;
        default:
            die("Invalid user type");
    }
    
    // Use parameterized query - support both username and email login
    if ($isEmail) {
        // Login with email
        $query = "SELECT * FROM `$table` WHERE email = ? AND username IS NOT NULL AND password IS NOT NULL";
    } else {
        // Login with username
        $query = "SELECT * FROM `$table` WHERE username = ? AND username IS NOT NULL AND password IS NOT NULL";
    }
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log("Login prepare failed: " . $conn->error);
        header("Location: ../index.html?error=1");
        exit();
    }
    
    $stmt->bind_param("s", $usernameOrEmail);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            // store display name for greetings
            $_SESSION['name'] = isset($user['name']) ? $user['name'] : $user['username'];
            $_SESSION['usertype'] = $usertype;
            
            switch ($usertype) {
                case 'admin':
                    header("Location: ../admin/dashboard.php");
                    break;
                case 'faculty':
                    header("Location: ../faculty/dashboard.php");
                    break;
                case 'student':
                    header("Location: ../student/feedback.php");
                    break;
            }
            exit();
        } else {
            // Password doesn't match
            error_log("Login failed: Password mismatch for " . ($isEmail ? "email" : "username") . ": $usernameOrEmail");
        }
    } else {
        // User not found
        error_log("Login failed: User not found - " . ($isEmail ? "email" : "username") . ": $usernameOrEmail, usertype: $usertype, table: $table");
    }
    
    // invalid credentials
    header("Location: ../index.html?error=1");
    exit();
}
?>