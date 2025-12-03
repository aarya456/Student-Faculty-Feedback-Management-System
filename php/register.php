<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $type = $_GET['type'] ?? '';
    if (!in_array($type, ['faculty', 'student'])) {
        header('Location: ../index.html');
        exit();
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Register - <?php echo ucfirst($type); ?></title>
        <link rel="stylesheet" href="../css/style.css">
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            .input-group {
                display: flex;
                gap: 0.5rem;
            }
            .input-group input {
                flex: 1;
            }
            .input-group .btn {
                white-space: nowrap;
            }
            .btn-secondary {
                background-color: #f3f4f6;
                color: var(--text-color);
            }
            .btn-secondary:hover {
                background-color: #e5e7eb;
            }
            .status-message {
                font-size: 0.875rem;
                margin-top: 0.25rem;
                min-height: 1.25rem;
            }
            .status-message.success {
                color: var(--success-color);
            }
            .status-message.error {
                color: var(--danger-color);
            }
            .form-group {
                margin-bottom: 1.5rem;
            }
        </style>
    </head>
    <body class="bg-gradient">
        <div class="login-container">
            <div class="login-form">
                <h2>Register as <?php echo ucfirst($type); ?></h2>
                <?php if (isset($_GET['success']) || isset($_SESSION['reg_success'])): ?>
                    <div class="alert alert-success" style="background:#e6ffe9;color:#157a1f;text-align:center;margin-bottom:1.5rem;padding:1rem;border-radius:0.5rem;border:1px solid #b7dfb9;">
                        <h3 style="margin-bottom:0.5rem;color:#157a1f;font-size:1.5rem;">Registration Successful! 🎉</h3>
                        Your account has been created successfully.<br>
                        <?php if (isset($_SESSION['reg_username'])): ?>
                            <div style="margin:1rem 0;padding:0.5rem;background:white;border-radius:0.5rem;display:inline-block;">
                                Username: <strong><?php echo htmlspecialchars($_SESSION['reg_username']); ?></strong>
                            </div><br>
                        <?php endif; ?>
                        <div style="margin-top:1rem;">
                            <a href="../index.html" style="display:inline-block;background:#157a1f;color:white;padding:0.5rem 1.5rem;border-radius:0.5rem;text-decoration:none;box-shadow:0 2px 4px rgba(0,0,0,0.1);">Back to Login</a>
                        </div>
                    </div>
                <?php 
                    unset($_SESSION['reg_username']); 
                    unset($_SESSION['reg_success']);
                endif; ?>
                
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">
                        <?php 
                        $err = $_GET['error'];
                        switch($err) {
                            case 'invalid_email':
                                    echo 'Email must be an @isquareit.edu.in address.';
                                    break;
                                case 'email_not_found':
                                    echo 'Your details do not match our records. Please contact administrator.';
                                    break;
                                case 'missing_fields':
                                    echo 'Please fill in all required fields.';
                                    break;
                                case 'email_registered':
                                    echo 'This email is already registered.';
                                    break;
                                case 'username_taken':
                                    echo 'This username is already taken. Please choose another.';
                                    break;
                                default:
                                    echo 'An error occurred. Please try again.';
                        }
                        ?>
                    </div>
                <?php endif; ?>
                
                <form action="register.php" method="POST" class="admin-form" <?php echo (isset($_GET['success']) || isset($_SESSION['reg_success'])) ? 'style="display:none;"' : ''; ?>>
                    <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
                        <?php if ($type === 'faculty'): ?>
                        <div class="form-group">
                            <label>Email</label>
                            <div class="input-group">
                                <input type="email" name="email" id="facultyEmail" required placeholder="Enter your @isquareit.edu.in email">
                                <button type="button" class="btn btn-secondary" onclick="verifyEmail('faculty')">Verify</button>
                            </div>
                            <div id="facultyEmailStatus" class="status-message"></div>
                        </div>
                    <?php endif; ?>
                    <?php if ($type === 'student'): ?>
                        <div class="form-group">
                            <label>Roll Number</label>
                            <input type="text" name="rollno" id="studentRollno" required placeholder="Enter your roll number">
                        </div>
                        <div class="form-group">
                            <label>Division</label>
                            <select name="division" id="studentDivision" required>
                                <option value="">Select Division</option>
                                <?php
                                $divisions = $conn->query("SELECT id, name FROM divisions ORDER BY name");
                                while($div = $divisions->fetch_assoc()):
                                ?>
                                <option value="<?php echo $div['id']; ?>"><?php echo htmlspecialchars($div['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <div class="input-group">
                                <input type="email" name="email" id="studentEmail" required placeholder="Enter your @isquareit.edu.in email">
                                <button type="button" class="btn btn-secondary" onclick="verifyEmail('student')">Verify</button>
                            </div>
                            <div id="studentEmailStatus" class="status-message"></div>
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required placeholder="Choose a username">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required placeholder="Choose a password">
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary" style="width:100%">Register</button>
                    </div>
                    <div style="text-align:center;margin-top:1rem;">
                        <a href="../index.html">Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
        <script>
            let emailVerified = false;
            const form = document.querySelector('form');

            form.addEventListener('submit', function(e) {
                if (!emailVerified) {
                    e.preventDefault();
                    alert('Please verify your email first.');
                    return false;
                }
            });

            async function verifyEmail(type) {
                const email = document.getElementById(type + 'Email').value;
                const statusDiv = document.getElementById(type + 'EmailStatus');
                const submitBtn = document.querySelector('button[type="submit"]');

                if (!email) {
                    statusDiv.textContent = 'Please enter an email address';
                    statusDiv.className = 'status-message error';
                    return;
                }

                if (!email.endsWith('@isquareit.edu.in')) {
                    statusDiv.textContent = 'Email must be an @isquareit.edu.in address';
                    statusDiv.className = 'status-message error';
                    return;
                }

                statusDiv.textContent = 'Verifying...';
                statusDiv.className = 'status-message';

                try {
                    const data = new FormData();
                    data.append('action', 'check_email');
                    data.append('email', email);
                    
                    if (type === 'student') {
                        data.append('rollno', document.getElementById('studentRollno').value);
                        data.append('division', document.getElementById('studentDivision').value);
                    }

                    const response = await fetch(type === 'faculty' ? 'add_faculty.php' : 'add_student.php', {
                        method: 'POST',
                        body: data
                    });
                    
                    const result = await response.json();
                    
                    if (result.exists) {
                        if (result.hasAccount) {
                            statusDiv.textContent = 'This email is already registered';
                            statusDiv.className = 'status-message error';
                            emailVerified = false;
                            submitBtn.disabled = true;
                        } else {
                            statusDiv.textContent = '✓ Email verified successfully';
                            statusDiv.className = 'status-message success';
                            emailVerified = true;
                            submitBtn.disabled = false;
                        }
                    } else {
                        statusDiv.textContent = 'This email is not registered by admin';
                        statusDiv.className = 'status-message error';
                        emailVerified = false;
                        submitBtn.disabled = true;
                    }
                } catch (error) {
                    statusDiv.textContent = 'Error verifying email. Please try again.';
                    statusDiv.className = 'status-message error';
                    emailVerified = false;
                    submitBtn.disabled = true;
                }
            }
        </script>
    </body>
    </html>
    <?php
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if this is an AJAX request
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    $isAjax = $isAjax || (isset($_POST['ajax']) && $_POST['ajax'] == '1');
    
    // Accept either 'type' (legacy) or 'usertype' (hidden input from index.html)
    $type = $_POST['type'] ?? $_POST['usertype'] ?? '';

    // Normalize field names: support both the standalone register page and the inline index form
    $email = $_POST['email'] ?? $_POST['regEmail'] ?? '';
    $usernameRaw = $_POST['username'] ?? $_POST['regUsername'] ?? '';
    $passwordRaw = $_POST['password'] ?? $_POST['regPassword'] ?? '';

    $username = $conn->real_escape_string($usernameRaw);
    $password = password_hash($passwordRaw, PASSWORD_DEFAULT);
    $email = $conn->real_escape_string($email);

    // Simple conditional logger for debugging: write request & DB errors when debug=1
    $debug = (isset($_REQUEST['debug']) && $_REQUEST['debug'] == '1');
    if ($debug) {
        $log = fopen('/tmp/register_debug.log', 'a');
        if ($log) {
            fwrite($log, "-----\n" . date('c') . "\n");
            fwrite($log, "GET: " . json_encode($_GET) . "\n");
            fwrite($log, "POST: " . json_encode($_POST) . "\n");
            fclose($log);
        }
    }

    // Validate @isquareit.edu.in email
    if (!preg_match('/@isquareit\.edu\.in$/', $email)) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'invalid_email', 'message' => 'Email must be an @isquareit.edu.in address.']);
            exit();
        }
        header("Location: register.php?type=$type&error=invalid_email");
        exit();
    }

    // Verify username is not taken
    $stmt = $conn->prepare("SELECT id FROM faculty WHERE username = ? UNION SELECT id FROM students WHERE username = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'username_taken', 'message' => 'This username is already taken. Please choose another.']);
            exit();
        }
        header("Location: register.php?type=$type&error=username_taken");
        exit();
    }

    // Handle data from inline form (optional fields)
    $division = isset($_POST['division']) ? (int)$_POST['division'] : null;
    $rollno = isset($_POST['rollno']) ? $conn->real_escape_string($_POST['rollno']) : null;

    // Get the type from either POST or GET (when redirected from index.html)
    $type = $type ?: ($_GET['type'] ?? '');
    if (!in_array($type, ['faculty', 'student'])) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'invalid_type', 'message' => 'Invalid user type.']);
            exit();
        }
        header('Location: ../index.html?error=3');
        exit();
    }

    // Validate required fields
    if (empty($email) || empty($usernameRaw) || empty($passwordRaw)) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'missing_fields', 'message' => 'Please fill in all required fields.']);
            exit();
        }
        header("Location: ../index.html?error=2&role=$type");
        exit();
    }

    // Start transaction
    $conn->begin_transaction();
    try {
        if ($type === 'faculty') {
            // Check if email exists in faculty table but no username (meaning admin added, not registered)
            $stmt = $conn->prepare("SELECT id FROM faculty WHERE email = ? AND username IS NULL");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                // Check if email exists at all
                $stmt2 = $conn->prepare("SELECT id, username FROM faculty WHERE email = ?");
                $stmt2->bind_param("s", $email);
                $stmt2->execute();
                $result2 = $stmt2->get_result();
                if ($result2->num_rows === 0) {
                    throw new Exception('email_not_found');
                } else {
                    // Email exists but already has username
                    throw new Exception('email_registered');
                }
            }

            // Update faculty record with credentials
            $stmt = $conn->prepare("UPDATE faculty SET username = ?, password = ? WHERE email = ? AND username IS NULL");
            $stmt->bind_param("sss", $username, $password, $email);
            $ok = $stmt->execute();
            
            if (!$ok) {
                error_log("Faculty registration UPDATE failed: " . $stmt->error);
                throw new Exception('registration_failed');
            }
            
            // Verify that the update actually affected a row
            $affectedRows = $stmt->affected_rows;
            if ($affectedRows === 0) {
                error_log("Faculty registration UPDATE affected 0 rows for email: $email");
                // Check if maybe it already has credentials
                $checkStmt = $conn->prepare("SELECT username FROM faculty WHERE email = ?");
                $checkStmt->bind_param("s", $email);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                if ($checkResult->num_rows > 0) {
                    $checkRow = $checkResult->fetch_assoc();
                    if ($checkRow['username']) {
                        throw new Exception('email_registered');
                    }
                }
                throw new Exception('registration_failed');
            }
            
            if ($debug) {
                file_put_contents('/tmp/register_debug.log', "UPDATE faculty execute: OK, affected rows: $affectedRows\n", FILE_APPEND);
            }

        } else if ($type === 'student') {
            if (!$rollno || !$division) {
                throw new Exception('missing_fields');
            }
            
            // Check if rollno+email+division exists in students table but no username
            $stmt = $conn->prepare("SELECT id FROM students WHERE email = ? AND rollno = ? AND division_id = ? AND username IS NULL");
            $stmt->bind_param("ssi", $email, $rollno, $division);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                // Check if email+rollno+division exists at all
                $stmt2 = $conn->prepare("SELECT id, username FROM students WHERE email = ? AND rollno = ? AND division_id = ?");
                $stmt2->bind_param("ssi", $email, $rollno, $division);
                $stmt2->execute();
                $result2 = $stmt2->get_result();
                if ($result2->num_rows === 0) {
                    throw new Exception('email_not_found'); // Email, rollno, or division don't match
                } else {
                    // Record exists but already has username
                    throw new Exception('email_registered');
                }
            }

            // Update student record with credentials
            $stmt = $conn->prepare("UPDATE students SET username = ?, password = ? WHERE email = ? AND rollno = ? AND division_id = ?");
            $stmt->bind_param("ssssi", $username, $password, $email, $rollno, $division);
            $ok = $stmt->execute();
            if ($debug) {
                file_put_contents('/tmp/register_debug.log', "UPDATE students execute: " . ($ok ? 'OK' : 'FAIL') . "\n", FILE_APPEND);
                if (!$ok) file_put_contents('/tmp/register_debug.log', "Stmt error: " . $stmt->error . "\n", FILE_APPEND);
            }
        }

    $conn->commit();
    
    // Verify the registration was successful by checking the database
    if ($type === 'faculty') {
        $verifyStmt = $conn->prepare("SELECT username FROM faculty WHERE email = ?");
        $verifyStmt->bind_param("s", $email);
        $verifyStmt->execute();
        $verifyResult = $verifyStmt->get_result();
        $verifyRow = $verifyResult->fetch_assoc();
        
        if (!$verifyRow || !$verifyRow['username'] || $verifyRow['username'] !== $usernameRaw) {
            error_log("Registration verification failed for email: $email");
            throw new Exception('registration_failed');
        }
    } else if ($type === 'student') {
        $verifyStmt = $conn->prepare("SELECT username FROM students WHERE email = ? AND rollno = ? AND division_id = ?");
        $verifyStmt->bind_param("ssi", $email, $rollno, $division);
        $verifyStmt->execute();
        $verifyResult = $verifyStmt->get_result();
        $verifyRow = $verifyResult->fetch_assoc();
        
        if (!$verifyRow || !$verifyRow['username'] || $verifyRow['username'] !== $usernameRaw) {
            error_log("Registration verification failed for student email: $email");
            throw new Exception('registration_failed');
        }
    }
    
    // Save registered username/role in session
    $_SESSION['reg_username'] = $usernameRaw;
    $_SESSION['reg_role'] = $type;
    
    // Return JSON for AJAX requests, otherwise redirect
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful!',
            'username' => $usernameRaw,
            'email' => $email  // Also return email so user can login with either
        ]);
        exit();
    }
    
    // Redirect to success page for non-AJAX requests
    header("Location: register_success.php");
    exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $errorMsg = $e->getMessage();
        
        // Return JSON for AJAX requests
        if ($isAjax) {
            header('Content-Type: application/json');
            $errorMessages = [
                'email_not_found' => ($type === 'student') 
                    ? 'Student record not found. Email, Roll Number, or Division does not match records. Please contact admin.'
                    : 'This email is not present in faculty records. Please contact admin.',
                'email_registered' => ($type === 'student')
                    ? 'This student already has an account. Please login.'
                    : 'This email already has an account. Please login.',
                'username_taken' => 'This username is already taken. Please choose another.',
                'invalid_email' => 'Email must be an @isquareit.edu.in address.',
                'missing_fields' => 'Please fill in all required fields.',
                'registration_failed' => 'Registration failed. The update may not have been applied. Please contact admin or try again.'
            ];
            
            $message = $errorMessages[$errorMsg] ?? 'Registration failed. Please try again.';
            echo json_encode([
                'success' => false,
                'error' => $errorMsg,
                'message' => $message
            ]);
            exit();
        }
        
        // Redirect to index.html with error for inline form
        header("Location: ../index.html?error=reg_failed&msg=" . urlencode($errorMsg) . "&role=$type");
        exit();
    }
}
?>