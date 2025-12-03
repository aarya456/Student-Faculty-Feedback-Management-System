<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
    header('Location: ../index.html');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // show edit form
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { header('Location: ../admin/dashboard.php?view=faculty'); exit(); }
    $res = $conn->query("SELECT * FROM faculty WHERE id = $id");
    $faculty = $res->fetch_assoc();
    $courses = $conn->query("SELECT * FROM courses");
    // Only show divisions A, B, and C
    $divisions = $conn->query("SELECT * FROM divisions WHERE name IN ('A', 'B', 'C') ORDER BY name");
    // fetch mappings
    $mapRes = $conn->query("SELECT course_id, division_id FROM faculty_division_course WHERE faculty_id = $id");
    $mapped = [];
    while($m = $mapRes->fetch_assoc()) {
        $mapped['c'. $m['course_id']] = true;
        $mapped['d'. $m['division_id']] = true;
    }
    ?>
    <!doctype html>
    <html>
    <head>
        <meta charset="utf-8">
        <title>Edit Faculty</title>
        <link rel="stylesheet" href="../css/style.css">
        <link rel="stylesheet" href="../css/checkbox.css">
    </head>
    <body>
    <div class="main-content"><div class="page-inner"><div class="card">
    <div class="card-header"><h3>Edit Faculty</h3></div>
    <div style="padding:1rem;">
    <form method="POST" action="edit_faculty.php">
        <input type="hidden" name="id" value="<?php echo $faculty['id']; ?>">
        <div class="form-group"><label>Name</label><input type="text" name="name" value="<?php echo htmlspecialchars($faculty['name']); ?>" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($faculty['email']); ?>" required></div>
        <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?php echo htmlspecialchars($faculty['phone'] ?? ''); ?>"></div>
        <div class="form-group"><label>Gender</label>
            <select name="gender">
                <option value="M" <?php echo ($faculty['gender'] ?? '') === 'M' ? 'selected' : ''; ?>>Male</option>
                <option value="F" <?php echo ($faculty['gender'] ?? '') === 'F' ? 'selected' : ''; ?>>Female</option>
                <option value="O" <?php echo ($faculty['gender'] ?? '') === 'O' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div class="form-group"><label>Courses</label>
            <div class="checkbox-group">
            <?php while($c = $courses->fetch_assoc()): ?>
                <label class="checkbox-label">
                    <input type="checkbox" name="courses[]" value="<?php echo $c['id']; ?>" <?php echo isset($mapped['c'.$c['id']])?'checked':''; ?>>
                    <?php echo htmlspecialchars($c['name']); ?>
                </label>
            <?php endwhile; ?>
            </div>
        </div>
        <div class="form-group"><label>Divisions</label>
            <div class="checkbox-group">
            <?php $divisions->data_seek(0); while($d = $divisions->fetch_assoc()): ?>
                <label class="checkbox-label">
                    <input type="checkbox" name="divisions[]" value="<?php echo $d['id']; ?>" <?php echo isset($mapped['d'.$d['id']])?'checked':''; ?>>
                    <?php echo htmlspecialchars($d['name']); ?>
                </label>
            <?php endwhile; ?>
            </div>
        </div>
        <div class="form-group"><button class="btn btn-primary">Save Changes</button> <a class="btn" href="../admin/dashboard.php?view=faculty">Cancel</a></div>
    </form>
    </div></div></div></div>
    </body>
    </html>
    <?php
    exit();
}

// POST -> update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $courses = isset($_POST['courses']) ? $_POST['courses'] : [];
    $divisions = isset($_POST['divisions']) ? $_POST['divisions'] : [];

    // Validate @isquareit.edu.in email
    if (!preg_match('/@isquareit\.edu\.in$/', $email)) {
        header('Location: ../admin/dashboard.php?view=faculty&error=invalid_email');
        exit();
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("UPDATE faculty SET name=?, email=?, phone=?, gender=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $email, $phone, $gender, $id);
        $stmt->execute();

        // remove old mappings
        $conn->query("DELETE FROM faculty_division_course WHERE faculty_id = $id");
        foreach ($courses as $course_id) {
            foreach ($divisions as $division_id) {
                $stmt2 = $conn->prepare("INSERT IGNORE INTO faculty_division_course (faculty_id, division_id, course_id) VALUES (?, ?, ?)");
                $stmt2->bind_param("iii", $id, $division_id, $course_id);
                $stmt2->execute();
            }
        }

        $conn->commit();
        header('Location: ../admin/dashboard.php?view=faculty');
    } catch (Exception $e) {
        $conn->rollback();
        header('Location: ../admin/dashboard.php?view=faculty&error=1');
    }
}

?>
