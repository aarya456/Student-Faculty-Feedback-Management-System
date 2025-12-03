<?php
session_start();
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_SESSION['user_id']) || $_SESSION['usertype'] !== 'student') {
        die("Unauthorized access");
    }

    $student_id = $_SESSION['user_id'];
    list($faculty_id, $course_id) = explode('_', $_POST['teacher_course']);
    $comment = $conn->real_escape_string($_POST['comment']);

    // Begin transaction
    $conn->begin_transaction();

    try {
        $questions_query = "SELECT id FROM feedback_questions";
        $questions_result = $conn->query($questions_query);

        while ($question = $questions_result->fetch_assoc()) {
            $question_id = $question['id'];
            $rating = $_POST["rating_$question_id"];

            $sql = "INSERT INTO feedback_responses (student_id, faculty_id, course_id, question_id, rating, comment) 
                   VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiiss", $student_id, $faculty_id, $course_id, $question_id, $rating, $comment);
            $stmt->execute();
        }

        $conn->commit();
        // If request was AJAX, return JSON; otherwise redirect
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit();
        } else {
            header("Location: ../student/feedback.php?success=1");
        }
    } catch (Exception $e) {
        $conn->rollback();
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json', true, 500);
            echo json_encode(['success' => false, 'error' => 'db']);
            exit();
        } else {
            header("Location: ../student/feedback.php?error=1");
        }
    }
}
?>