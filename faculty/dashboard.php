<?php
session_start();
require_once '../php/config.php';

if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'faculty') {
    header("Location: ../index.html");
    exit();
}

$faculty_id = $_SESSION['user_id'];

$courses_query = "SELECT DISTINCT c.id, c.name, d.name as division_name
                 FROM courses c 
                 JOIN faculty_division_course fdc ON c.id = fdc.course_id
                 JOIN divisions d ON fdc.division_id = d.id
                 WHERE fdc.faculty_id = $faculty_id";
$courses_result = $conn->query($courses_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main-content">
        <div class="page-inner">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Feedback Overview</h2>
                    <div style="display:flex;align-items:center;gap:1rem">
                        <div style="font-weight:600;color:var(--text-light);">Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></div>
                        <a href="../php/logout.php" class="btn" style="background:transparent;color:var(--primary-color);padding:0.25rem 0.5rem;border-radius:0.5rem;text-decoration:none;">Logout <i class="fas fa-sign-out-alt" style="margin-left:0.5rem;font-size:0.9rem;"></i></a>
                    </div>
                </div>

                <!-- feedback placeholder: will be populated by JS polling -->
                <div id="feedback-container">
                    <p class="text-muted">Loading feedback...</p>
                </div>
                <script>
                // Poll feedback endpoint every 3 seconds and render per-course sections
                let lastSnapshot = null;
                async function fetchFeedback() {
                    try {
                        const res = await fetch('../php/get_feedback.php');
                        if (!res.ok) throw new Error('Network');
                        const data = await res.json();
                        const container = document.getElementById('feedback-container');
                        if (!data.courses || data.courses.length === 0) {
                            container.innerHTML = '<p>No assigned courses or feedback yet.</p>';
                            return;
                        }

                        // Build HTML per course
                        let html = '';
                        data.courses.forEach(course => {
                            html += `<div class="card" style="margin-bottom:1rem;"><div class="card-header"><h3 class="card-title">${course.course_name}</h3></div>`;
                            html += '<div class="card" style="padding:1rem;">';
                            html += '<div class="feedback-summary">';
                            course.questions.forEach(q => {
                                html += `<div class="feedback-item" style="margin-bottom:0.6rem;"><p class="question">${q.question}</p><p class="rating">Average Rating: ${q.avg_rating}/5</p><p class="responses">(${q.response_count} responses)</p></div>`;
                            });
                            html += '</div>';
                            if (course.comments && course.comments.length) {
                                html += '<div class="comments-section" style="margin-top:0.75rem;"><h4 style="margin-bottom:0.5rem;">Anonymous Comments:</h4>';
                                course.comments.forEach(c => {
                                    const safe = (c.comment||'').replace(/</g,'&lt;').replace(/>/g,'&gt;');
                                    html += `<p class="comment" style="background:#fff8f5;padding:0.75rem;border-radius:0.5rem;margin-bottom:0.5rem">${safe}</p>`;
                                });
                                html += '</div>';
                            }
                            html += '</div></div>';
                        });

                        // show a small new-feedback highlight if changed
                        const snapshot = JSON.stringify(data);
                        if (lastSnapshot && lastSnapshot !== snapshot) {
                            // flash the container border briefly
                            container.style.boxShadow = '0 0 0 4px rgba(255,106,61,0.08)';
                            setTimeout(()=> container.style.boxShadow = '', 900);
                        }
                        lastSnapshot = snapshot;

                        container.innerHTML = html;
                    } catch (e) {
                        console.error('Failed to fetch feedback', e);
                    }
                }
                fetchFeedback();
                setInterval(fetchFeedback, 3000);
                </script>
            </div>
        </div>
    </div>
</body>
</html>