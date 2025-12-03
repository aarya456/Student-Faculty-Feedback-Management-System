<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
    header('Location: ../index.html');
    exit();
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ../admin/dashboard.php?view=faculty'); exit(); }

// delete faculty and mappings
$conn->begin_transaction();
try {
    $conn->query("DELETE FROM faculty_division_course WHERE faculty_id = $id");
    $conn->query("DELETE FROM faculty WHERE id = $id");
    $conn->commit();
    header('Location: ../admin/dashboard.php?view=faculty');
} catch (Exception $e) {
    $conn->rollback();
    header('Location: ../admin/dashboard.php?view=faculty&error=1');
}
?>
