<?php
session_start();
require_once '../php/config.php';

if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'student') {
    header("Location: ../index.html");
    exit();
}

$student_id = $_SESSION['user_id'];

// Get student's division ID and name
$division_query = "SELECT s.division_id, d.name as division_name 
                   FROM students s 
                   JOIN divisions d ON s.division_id = d.id 
                   WHERE s.id = ?";
$stmt = $conn->prepare($division_query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$division_result = $stmt->get_result();
$division_data = $division_result->fetch_assoc();
$division_id = $division_data['division_id'];
$division_name = $division_data['division_name'];
$stmt->close();

// Show all faculty assigned to the student's division (based on admin assignments)
// Match by division NAME to handle multiple division records with same name but different IDs
// This will automatically include any new faculty added by admin to this division
$teachers_query = "SELECT DISTINCT f.id, f.name, c.id as course_id, c.name as course_name 
                  FROM faculty f 
                  JOIN faculty_division_course fdc ON f.id = fdc.faculty_id 
                  JOIN divisions d ON fdc.division_id = d.id 
                  JOIN courses c ON fdc.course_id = c.id 
                  WHERE d.name = ?
                  ORDER BY f.name, c.name";
$stmt = $conn->prepare($teachers_query);
$stmt->bind_param("s", $division_name);
$stmt->execute();
$teachers_result = $stmt->get_result();

$questions_query = "SELECT * FROM feedback_questions ORDER BY id";
$questions_result = $conn->query($questions_query);
$questions = [];
while ($q = $questions_result->fetch_assoc()) {
    $questions[] = $q;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Feedback Form</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main-content">
        <div class="page-inner">
            <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Provide Feedback</h2>
                        <div style="display:flex;align-items:center;gap:1rem">
                            <div style="font-weight:600;color:var(--text-light);">Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></div>
                            <a href="../php/logout.php" class="btn" style="background:transparent;color:var(--primary-color);padding:0.25rem 0.5rem;border-radius:0.5rem;text-decoration:none;">Logout <i class="fas fa-sign-out-alt" style="margin-left:0.5rem;font-size:0.9rem;"></i></a>
                        </div>
                    </div>
                <form action="../php/submit_feedback.php" method="POST">
                <div class="form-group">
                    <label for="teacher_course">Select Teacher and Course (from your division only):</label>
                    <select name="teacher_course" id="teacher_course" required>
                        <option value="">Select Teacher and Course</option>
                        <?php 
                        if ($teachers_result->num_rows === 0): ?>
                            <option value="" disabled>No teachers assigned to your division</option>
                        <?php else: 
                            while($row = $teachers_result->fetch_assoc()): ?>
                            <option value="<?php echo $row['id'] . '_' . $row['course_id']; ?>">
                                <?php echo htmlspecialchars($row['name']) . ' - ' . htmlspecialchars($row['course_name']); ?>
                            </option>
                        <?php 
                            endwhile;
                        endif; ?>
                    </select>
                    <?php if ($teachers_result->num_rows === 0): ?>
                        <p style="color:#dc3545;margin-top:0.5rem;font-size:0.875rem;">No teachers are currently assigned to your division. Please contact your administrator.</p>
                    <?php endif; ?>
                </div>

                <?php foreach($questions as $question): ?>
                    <div class="form-group" style="margin-bottom:2rem;padding:1rem;background:#f8f9fa;border-radius:0.5rem;">
                        <label style="display:block;margin-bottom:0.75rem;font-weight:600;color:var(--text-color);"><?php echo htmlspecialchars($question['question']); ?></label>
                        <div class="rating" style="justify-content:center;">
                            <?php for($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating_<?php echo $question['id']; ?>" value="<?php echo $i; ?>" id="star<?php echo $question['id'] . '_' . $i; ?>" required>
                                <label for="star<?php echo $question['id'] . '_' . $i; ?>" title="<?php echo $i; ?> star<?php echo $i > 1 ? 's' : ''; ?>"></label>
                            <?php endfor; ?>
                        </div>
                        <div style="text-align:center;margin-top:0.5rem;font-size:0.875rem;color:var(--text-light);">
                            <span id="rating-label-<?php echo $question['id']; ?>">Select a rating (1-5 stars)</span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="form-group">
                    <label for="comment">Additional Comments</label>
                    <textarea name="comment" id="comment" rows="4" placeholder="Optional feedback or comments"></textarea>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Submit Feedback</button>
                </div>
                </form>
            </div>
        </div>
    </div>
    <script>
    // Update rating labels when stars are clicked
    (function(){
        // Add change listeners to all rating inputs
        document.querySelectorAll('input[type="radio"][name^="rating_"]').forEach(input => {
            input.addEventListener('change', function() {
                const questionId = this.name.split('_')[1];
                const rating = this.value;
                const label = document.getElementById('rating-label-' + questionId);
                if (label) {
                    label.textContent = `Selected: ${rating} star${rating > 1 ? 's' : ''} out of 5`;
                    label.style.color = 'var(--primary-color)';
                    label.style.fontWeight = '600';
                }
            });
        });
    })();

    // AJAX submit feedback so faculty polling sees updates quickly
    (function(){
        const form = document.querySelector('form');
        form.addEventListener('submit', async function(e){
            e.preventDefault();
            const btn = form.querySelector('button[type=submit]');
            const originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Submitting...';
            btn.style.opacity = '0.7';

            const formData = new FormData(form);
            try {
                const res = await fetch('../php/submit_feedback.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                if (!res.ok) throw new Error('Network');
                const data = await res.json();
                if (data.success) {
                    btn.textContent = '✓ Submitted Successfully!';
                    btn.style.backgroundColor = '#157a1f';
                    btn.style.opacity = '1';
                    
                    // Reset form after 2 seconds
                    setTimeout(()=>{ 
                        btn.textContent = originalText; 
                        btn.disabled = false; 
                        btn.style.backgroundColor = '';
                        btn.style.opacity = '1';
                        form.reset();
                        // Reset rating labels
                        document.querySelectorAll('[id^="rating-label-"]').forEach(label => {
                            label.textContent = 'Select a rating (1-5 stars)';
                            label.style.color = 'var(--text-light)';
                            label.style.fontWeight = 'normal';
                        });
                    }, 2000);
                } else {
                    btn.textContent = '✗ Error - Try Again';
                    btn.style.backgroundColor = '#dc3545';
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    setTimeout(()=>{
                        btn.textContent = originalText;
                        btn.style.backgroundColor = '';
                    }, 3000);
                }
            } catch (err) {
                console.error(err);
                btn.textContent = '✗ Error - Try Again';
                btn.style.backgroundColor = '#dc3545';
                btn.disabled = false;
                btn.style.opacity = '1';
                setTimeout(()=>{
                    btn.textContent = originalText;
                    btn.style.backgroundColor = '';
                }, 3000);
            }
        });
    })();
    </script>
</body>
</html>