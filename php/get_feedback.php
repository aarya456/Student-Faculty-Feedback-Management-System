<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'faculty') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit();
}

$faculty_id = (int)$_SESSION['user_id'];

// Get list of courses this faculty is mapped to (distinct)
$courses_query = "SELECT DISTINCT c.id, c.name FROM courses c
    JOIN faculty_division_course fdc ON c.id = fdc.course_id
    WHERE fdc.faculty_id = $faculty_id";
$cres = $conn->query($courses_query);
$result = ['courses' => []];

while ($course = $cres->fetch_assoc()) {
    $course_id = (int)$course['id'];
    $course_name = $course['name'];

    // For each course, fetch per-question averages and counts
    $q = "SELECT fq.id, fq.question, IFNULL(ROUND(AVG(fr.rating),2),0) as avg_rating, COUNT(fr.id) as response_count
          FROM feedback_questions fq
          LEFT JOIN feedback_responses fr ON fq.id = fr.question_id AND fr.faculty_id = $faculty_id AND fr.course_id = $course_id
          GROUP BY fq.id, fq.question";
    $qres = $conn->query($q);
    $questions = [];
    while ($r = $qres->fetch_assoc()) {
        $questions[] = $r;
    }

    // fetch recent anonymous comments for this course (limit 20)
    $comments_q = "SELECT comment, created_at FROM feedback_responses WHERE faculty_id = $faculty_id AND course_id = $course_id AND comment IS NOT NULL AND comment != '' ORDER BY created_at DESC LIMIT 20";
    $cmres = $conn->query($comments_q);
    $comments = [];
    while ($crow = $cmres->fetch_assoc()) {
        $comments[] = $crow;
    }

    $result['courses'][] = [
        'course_id' => $course_id,
        'course_name' => $course_name,
        'questions' => $questions,
        'comments' => $comments
    ];
}

echo json_encode($result);
?>
