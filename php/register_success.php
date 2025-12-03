<?php
session_start();
$username = isset($_SESSION['reg_username']) ? $_SESSION['reg_username'] : '';
$role = isset($_SESSION['reg_role']) ? $_SESSION['reg_role'] : '';
// clear session values to avoid reuse
unset($_SESSION['reg_username']);
unset($_SESSION['reg_role']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Success</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gradient">
    <div class="login-container">
        <div class="login-form">
            <h2 style="color:#157a1f;text-align:center;">✓ Registration Successful!</h2>
            <div style="text-align:center;margin:1.25rem 0;padding:1.5rem;background:#e6ffe9;border-radius:0.5rem;color:#157a1f;border:2px solid #b7dfb9;">
                <strong style="font-size:1.1rem;">Your account has been created successfully.</strong>
                <?php if ($role): ?>
                    <div style="margin-top:0.75rem;">Role: <strong><?php echo htmlspecialchars(ucfirst($role)); ?></strong></div>
                <?php endif; ?>
                <?php if ($username): ?>
                    <div style="margin-top:0.5rem;">Username: <strong><?php echo htmlspecialchars($username); ?></strong></div>
                <?php endif; ?>
                <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid #b7dfb9;">
                    <p style="margin:0;color:#157a1f;">You can now login with your credentials.</p>
                </div>
            </div>
            <div style="text-align:center;margin-top:1.5rem;">
                <a href="../index.html" class="btn btn-primary" style="text-decoration:none;background-color:#ff6a3d;border-color:#ff6a3d;padding:0.75rem 2rem;font-weight:600;">Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>