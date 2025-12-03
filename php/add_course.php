<?php
session_start();
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['name']);
    $code = $conn->real_escape_string($_POST['code']);

    try {
        $sql = "INSERT INTO courses (name, code) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $code);
        $stmt->execute();
        header("Location: ../admin/dashboard.php?success=1");
    } catch (Exception $e) {
        header("Location: ../admin/dashboard.php?error=1");
    }
}
?>