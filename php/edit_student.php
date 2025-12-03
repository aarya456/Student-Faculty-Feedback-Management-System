<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
    header('Location: ../index.html');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { header('Location: ../admin/dashboard.php?view=students'); exit(); }
    $res = $conn->query("SELECT * FROM students WHERE id = $id");
    $student = $res->fetch_assoc();
    $divisions = $conn->query("SELECT * FROM divisions");
    ?>
    <!doctype html>
    <html>
    <head>
        <meta charset="utf-8">
        <title>Edit Student</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
    <div class="main-content"><div class="page-inner"><div class="card">
    <div class="card-header"><h3>Edit Student</h3></div>
    <div style="padding:1rem;">
    <form method="POST" action="edit_student.php">
        <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
        <div class="form-group"><input type="text" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required></div>
        <div class="form-group"><input type="text" name="rollno" value="<?php echo htmlspecialchars($student['rollno']); ?>" required></div>
        <div class="form-group"><input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required></div>
    <!-- Admin should not set student credentials here -->
        <div class="form-group"><label>Division</label>
            <select name="division" required>
                <?php while($d = $divisions->fetch_assoc()): ?>
                    <option value="<?php echo $d['id']; ?>" <?php echo ($student['division_id']==$d['id'])?'selected':''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group"><button class="btn btn-primary">Save Changes</button> <a class="btn" href="../admin/dashboard.php?view=students">Cancel</a></div>
    </form>
    </div></div></div></div>
    </body>
    </html>
    <?php
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $name = $conn->real_escape_string($_POST['name']);
    $rollno = $conn->real_escape_string($_POST['rollno']);
    $email = $conn->real_escape_string($_POST['email']);
    $division = (int)$_POST['division'];

    try {
        // Admin updates only basic student info; credentials are managed by student registration
        $stmt = $conn->prepare("UPDATE students SET name=?, rollno=?, email=?, division_id=? WHERE id=?");
        $stmt->bind_param("sssii", $name, $rollno, $email, $division, $id);
        $stmt->execute();
        header('Location: ../admin/dashboard.php?view=students');
    } catch (Exception $e) {
        header('Location: ../admin/dashboard.php?view=students&error=1');
    }
}

?>
