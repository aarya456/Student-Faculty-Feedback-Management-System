<?php
session_start();
require_once '../php/config.php';

if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
    header("Location: ../index.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dialog.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="../js/dialog.js"></script>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h1>Admin Dashboard</h1>
            </div>
            <ul class="nav-menu">
                <li class="nav-item <?php echo (isset($_GET['view']) && $_GET['view'] === 'faculty' ? 'active' : ''); ?>">
                    <a href="?view=faculty" style="display:flex;align-items:center;gap:.75rem;color:inherit;text-decoration:none;">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Faculty Management</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (isset($_GET['view']) && $_GET['view'] === 'students' ? 'active' : ''); ?>">
                    <a href="?view=students" style="display:flex;align-items:center;gap:.75rem;color:inherit;text-decoration:none;">
                        <i class="fas fa-user-graduate"></i>
                        <span>Student Management</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (isset($_GET['view']) && $_GET['view'] === 'courses' ? 'active' : ''); ?>">
                    <a href="?view=courses" style="display:flex;align-items:center;gap:.75rem;color:inherit;text-decoration:none;">
                        <i class="fas fa-book"></i>
                        <span>Course Management</span>
                    </a>
                </li>
                <li class="nav-item <?php echo (isset($_GET['view']) && $_GET['view'] === 'analytics' ? 'active' : ''); ?>">
                    <a href="?view=analytics" style="display:flex;align-items:center;gap:.75rem;color:inherit;text-decoration:none;">
                        <i class="fas fa-star"></i>
                        <span>Feedback Analytics</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="../php/logout.php" style="display:flex;align-items:center;gap:.75rem;color:inherit;text-decoration:none;">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-inner">
            <div class="stats-container">
                <?php
                $faculty_count = $conn->query("SELECT COUNT(*) as count FROM faculty")->fetch_assoc()['count'];
                $student_count = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
                $course_count = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
                $feedback_count = $conn->query("SELECT COUNT(*) as count FROM feedback_responses")->fetch_assoc()['count'];
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $faculty_count; ?></div>
                    <div class="stat-label">Faculty Members</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $student_count; ?></div>
                    <div class="stat-label">Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $course_count; ?></div>
                    <div class="stat-label">Courses</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $feedback_count; ?></div>
                    <div class="stat-label">Feedback Responses</div>
                </div>
            </div>

            <div class="grid-container">
                <?php
                // decide which admin panel to show via ?view=overview|faculty|students|courses
                $view = isset($_GET['view']) ? $_GET['view'] : 'faculty';
                ?>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <?php
                            switch($view) {
                                case 'faculty':
                                    echo 'Faculty Management';
                                    break;
                                case 'students':
                                    echo 'Student Management';
                                    break;
                                case 'courses':
                                    echo 'Course Management';
                                    break;
                                case 'analytics':
                                    echo 'Feedback Analytics';
                                    break;
                                default:
                                    echo 'Dashboard Overview';
                            }
                            ?>
                        </h3>
                    </div>

                    <div style="padding:1rem;">
                        <?php
                        // show simple feedback messages from actions
                        if (isset($_GET['success'])): ?>
                            <div class="alert alert-success">Action completed successfully.</div>
                        <?php elseif (isset($_GET['error'])):
                            $err = $_GET['error'];
                            if ($err === 'invalid_email') {
                                $msg = 'Provided email is not a valid format.';
                            } else {
                                $msg = 'An error occurred while processing your request.';
                            }
                        ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div>
                        <?php endif; ?>

                        <?php if ($view === 'overview'): ?>
                            <p>Use the tabs above to manage faculty, students and courses.</p>
                        <?php elseif ($view === 'faculty'): ?>
                            <?php
                            // Add faculty form
                            $courses = $conn->query("SELECT * FROM courses");
                            // Only show divisions A, B, and C
                            $divisions = $conn->query("SELECT * FROM divisions WHERE name IN ('A', 'B', 'C') ORDER BY name");
                            ?>
                            <h4>Add Faculty</h4>
                            <form id="addFacultyForm" action="../php/add_faculty.php" method="POST" class="admin-form">
                                <input type="hidden" name="ajax" value="1">
                                <div class="form-group"><input type="text" name="name" placeholder="Faculty Name" required id="facultyName"></div>
                                <div class="form-group"><input type="email" name="email" placeholder="Email" required id="facultyEmail"></div>
                                <div class="form-group">
                                    <label>Courses</label>
                                    <div class="checkbox-group">
                                        <?php while($c = $courses->fetch_assoc()): ?>
                                            <label class="checkbox-item">
                                                <input type="checkbox" name="courses[]" value="<?php echo $c['id']; ?>">
                                                <?php echo htmlspecialchars($c['name']); ?>
                                            </label>
                                        <?php endwhile; ?>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Divisions</label>
                                    <div class="checkbox-group">
                                        <?php $divisions->data_seek(0); while($d = $divisions->fetch_assoc()): ?>
                                            <label class="checkbox-item">
                                                <input type="checkbox" name="divisions[]" value="<?php echo $d['id']; ?>">
                                                <?php echo htmlspecialchars($d['name']); ?>
                                            </label>
                                        <?php endwhile; ?>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary" id="addFacultyBtn">Add Faculty</button>
                            </form>

                            <hr>
                            <h4>Existing Faculty</h4>
                            <div id="facultyMsg"></div>
                            <table class="table" id="facultyTable">
                                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Courses</th><th>Divisions</th><th>Actions</th></tr></thead>
                                <tbody>
                                <?php
                                $facres = $conn->query("SELECT f.id, f.name, f.email, GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') AS courses, GROUP_CONCAT(DISTINCT d.name SEPARATOR ', ') AS divisions FROM faculty f LEFT JOIN faculty_division_course fdc ON f.id = fdc.faculty_id LEFT JOIN courses c ON fdc.course_id = c.id LEFT JOIN divisions d ON fdc.division_id = d.id GROUP BY f.id ORDER BY f.id DESC");
                                while($f = $facres->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><?php echo $f['id']; ?></td>
                                        <td><?php echo htmlspecialchars($f['name']); ?></td>
                                        <td><?php echo htmlspecialchars($f['email']); ?></td>
                                        <td><?php echo htmlspecialchars($f['courses'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($f['divisions'] ?? ''); ?></td>
                                        <td>
                                            <a class="btn" href="../php/edit_faculty.php?id=<?php echo $f['id']; ?>">Edit</a>
                                            <a class="btn btn-danger" href="#" onclick="return confirmDelete('faculty', <?php echo $f['id']; ?>, '<?php echo htmlspecialchars($f['name'], ENT_QUOTES); ?>');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>

                        <?php elseif ($view === 'students'): ?>
                            <?php $divisions = $conn->query("SELECT * FROM divisions"); ?>
                            <h4>Add Student</h4>
                            <form id="addStudentForm" action="../php/add_student.php" method="POST" class="admin-form">
                                <input type="hidden" name="ajax" value="1">
                                <div class="form-group"><input type="text" name="name" placeholder="Student Name" required id="studentName"></div>
                                <div class="form-group"><input type="text" name="rollno" placeholder="Roll No" required id="studentRollno"></div>
                                <div class="form-group"><input type="email" name="email" placeholder="Email" required id="studentEmail"></div>
                                <div class="form-group">
                                    <select name="division" required id="studentDivision">
                                        <option value="">Select Division</option>
                                        <?php while($d = $divisions->fetch_assoc()): ?>
                                            <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary" id="addStudentBtn">Add Student</button>
                            </form>

                            <hr>
                            <h4>Existing Students</h4>
                            <div id="studentMsg"></div>
                            <table class="table" id="studentTable">
                                <thead><tr><th>ID</th><th>Name</th><th>Roll No</th><th>Email</th><th>Division</th><th>Actions</th></tr></thead>
                                <tbody>
                                <?php
                                $sres = $conn->query("SELECT s.id, s.name, s.rollno, s.email, d.name as division_name FROM students s LEFT JOIN divisions d ON s.division_id = d.id ORDER BY s.id DESC");
                                while($s = $sres->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><?php echo $s['id']; ?></td>
                                        <td><?php echo htmlspecialchars($s['name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($s['rollno'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($s['email'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($s['division_name'] ?? ''); ?></td>
                                        <td>
                                            <a class="btn" href="../php/edit_student.php?id=<?php echo $s['id']; ?>">Edit</a>
                                            <a class="btn btn-danger" href="#" onclick="return confirmDelete('student', <?php echo $s['id']; ?>, '<?php echo htmlspecialchars($s['name'], ENT_QUOTES); ?>');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>

                        <?php elseif ($view === 'courses'): ?>
                            <h4>Add Course</h4>
                            <form action="../php/add_course.php" method="POST" class="admin-form">
                                <div class="form-group"><input type="text" name="name" placeholder="Course Name" required></div>
                                <div class="form-group"><input type="text" name="code" placeholder="Course Code" required></div>
                                <button type="submit" class="btn btn-primary">Add Course</button>
                            </form>

                            <hr>
                            <h4>Existing Courses</h4>
                            <table class="table">
                                <thead><tr><th>ID</th><th>Name</th><th>Code</th><th>Actions</th></tr></thead>
                                <tbody>
                                <?php $cres = $conn->query("SELECT * FROM courses ORDER BY id DESC"); while($c = $cres->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $c['id']; ?></td>
                                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                                        <td><?php echo htmlspecialchars($c['code']); ?></td>
                                        <td>
                                            <!-- future: edit course -->
                                            <a class="btn btn-danger" href="#" onclick="return confirmDelete('course', <?php echo $c['id']; ?>, '<?php echo htmlspecialchars($c['name'], ENT_QUOTES); ?>');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>

                        <?php elseif ($view === 'analytics'): ?>
                            <div class="analytics-section">
                                <h4>Feedback Response Rate</h4>
                                <?php
                                $totalStudents = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
                                $totalResponses = $conn->query("SELECT COUNT(DISTINCT student_id) as count FROM feedback_responses")->fetch_assoc()['count'];
                                $responseRate = $totalStudents > 0 ? round(($totalResponses / $totalStudents) * 100, 1) : 0;
                                ?>
                                <div class="stat-box">
                                    <div class="stat-label">Response Rate</div>
                                    <div class="stat-value"><?php echo $responseRate; ?>%</div>
                                    <div class="stat-detail"><?php echo $totalResponses; ?> out of <?php echo $totalStudents; ?> students</div>
                                </div>

                                <h4>Top Rated Faculty</h4>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Faculty Name</th>
                                            <th>Average Rating</th>
                                            <th>Total Responses</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "SELECT 
                                            f.name as faculty_name,
                                            ROUND(AVG(fr.rating), 2) as avg_rating,
                                            COUNT(fr.id) as total_responses
                                        FROM faculty f
                                        JOIN feedback_responses fr ON f.id = fr.faculty_id
                                        GROUP BY f.id
                                        ORDER BY avg_rating DESC
                                        LIMIT 5";
                                        $result = $conn->query($query);
                                        while($row = $result->fetch_assoc()):
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['faculty_name']); ?></td>
                                            <td><?php echo $row['avg_rating']; ?></td>
                                            <td><?php echo $row['total_responses']; ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>

                                <h4>Course-wise Feedback Summary</h4>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Course</th>
                                            <th>Average Rating</th>
                                            <th>Response Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Course-wise summary: aggregate directly from feedback_responses by course
                                        $query = "SELECT 
                                            c.name as course_name,
                                            ROUND(AVG(fr.rating), 2) as avg_rating,
                                            COUNT(fr.id) as response_count
                                        FROM feedback_responses fr
                                        JOIN courses c ON fr.course_id = c.id
                                        GROUP BY c.id
                                        ORDER BY avg_rating DESC";
                                        $result = $conn->query($query);
                                        while($row = $result->fetch_assoc()):
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                                            <td><?php echo $row['avg_rating']; ?></td>
                                            <td><?php echo $row['response_count']; ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </div>
    <script>
    // Utility to escape HTML
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
    }

    document.addEventListener('DOMContentLoaded', function(){
        const form = document.getElementById('addFacultyForm');
        const btn = document.getElementById('addFacultyBtn');
        const msg = document.getElementById('facultyMsg');
        const tableBody = document.querySelector('#facultyTable tbody');

        if (!form) return;

        form.addEventListener('submit', async function(e){
            e.preventDefault();
            btn.disabled = true;
            const originalText = btn.textContent;
            btn.textContent = 'Adding...';
            msg.innerHTML = '';

            const fd = new FormData(form);
            // ajax flag already set in hidden input

            try {
                const res = await fetch(form.action, { 
                    method: 'POST', 
                    body: fd,
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                let data;
                try {
                    data = await res.json();
                } catch (e) {
                    throw new Error('Invalid JSON response from server');
                }
                
                if (data.status === 'success') {
                    // prepend new row
                    const tr = document.createElement('tr');
                    const safeName = escapeHtml(data.name);
                    const safeEmail = escapeHtml(data.email);
                    const editUrl = `../php/edit_faculty.php?id=${data.id}`;
                    const safeCourses = escapeHtml(data.courses || '');
                    const safeDivs = escapeHtml(data.divisions || '');
                    tr.innerHTML = `
                        <td>${data.id}</td>
                        <td>${safeName}</td>
                        <td>${safeEmail}</td>
                        <td>${safeCourses}</td>
                        <td>${safeDivs}</td>
                        <td>
                            <a class="btn" href="${editUrl}">Edit</a>
                            <a class="btn btn-danger" href="#" onclick="return confirmDelete('faculty', ${data.id}, '${escapeHtml(data.name).replace(/'/g, "\\'")}');">Delete</a>
                        </td>
                    `;
                    if (tableBody && tableBody.firstChild) {
                        tableBody.insertBefore(tr, tableBody.firstChild);
                    } else if (tableBody) {
                        tableBody.appendChild(tr);
                    }

                    // clear form and show success
                    form.reset();
                    msg.innerHTML = '<div class="alert alert-success">Faculty added successfully.</div>';
                } else {
                    // show error from server
                    msg.innerHTML = `<div class="alert alert-danger">${escapeHtml(data.message || 'Failed to add faculty')}</div>`;
                    console.error('Server error:', data);
                }
            } catch (err) {
                msg.innerHTML = '<div class="alert alert-danger">Network or server error. Please try again.</div>';
                console.error('Request error:', err);
            } finally {
                btn.disabled = false;
                btn.textContent = originalText;
            }
        });
    });

    // student form AJAX
    (function(){
        const sform = document.getElementById('addStudentForm');
        if (!sform) return;
        const sbtn = document.getElementById('addStudentBtn');
        const smsg = document.getElementById('studentMsg');
        const stable = document.querySelector('#studentTable tbody');

        sform.addEventListener('submit', async function(e){
            e.preventDefault();
            sbtn.disabled = true;
            const orig = sbtn.textContent;
            sbtn.textContent = 'Adding...';
            smsg.innerHTML = '';

            const fd = new FormData(sform);
            try {
                const res = await fetch(sform.action, { method: 'POST', body: fd, credentials: 'same-origin' });
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                const data = await res.json();
                console.log('Student add response:', data); // Debug log
                if (data.status === 'success') {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${data.id}</td>
                        <td>${escapeHtml(data.name)}</td>
                        <td>${escapeHtml(data.rollno)}</td>
                        <td>${escapeHtml(data.email)}</td>
                        <td>${escapeHtml(data.division || '')}</td>
                        <td>
                            <a class="btn" href="../php/edit_student.php?id=${data.id}">Edit</a>
                            <a class="btn btn-danger" href="#" onclick="return confirmDelete('student', ${data.id}, '${escapeHtml(data.name).replace(/'/g, "\\'")}');">Delete</a>
                        </td>
                    `;
                    if (stable) {
                        if (stable.firstChild) {
                            stable.insertBefore(tr, stable.firstChild);
                        } else {
                            stable.appendChild(tr);
                        }
                    } else {
                        console.error('Table body not found!');
                        // Fallback: reload page to show new student
                        window.location.reload();
                        return;
                    }
                    sform.reset();
                    smsg.innerHTML = '<div class="alert alert-success">Student added successfully.</div>';
                    // Scroll to message
                    smsg.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                } else {
                    smsg.innerHTML = `<div class="alert alert-danger">${escapeHtml(data.message || 'Failed to add student')}</div>`;
                    console.error('Server returned error:', data);
                }
            } catch (err) {
                console.error('Error adding student:', err);
                smsg.innerHTML = `<div class="alert alert-danger">Network or server error: ${escapeHtml(err.message || 'Please try again.')}</div>`;
            } finally {
                sbtn.disabled = false;
                sbtn.textContent = orig;
            }
        });
    })();
    </script>
    </body>
</html>