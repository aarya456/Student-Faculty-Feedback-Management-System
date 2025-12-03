<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
    header('Location: ../index.html');
    exit();
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ../admin/dashboard.php?view=students'); exit(); }

try {
    $conn->query("DELETE FROM feedback_responses WHERE student_id = $id");
    $conn->query("DELETE FROM students WHERE id = $id");
    header('Location: ../admin/dashboard.php?view=students');
} catch (Exception $e) {
    header('Location: ../admin/dashboard.php?view=students&error=1');
}
?>
