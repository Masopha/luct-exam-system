<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php"); exit;
}
$user = $_SESSION['user'];
$msg = '';

// === USER MANAGEMENT ===
if (isset($_POST['add_user'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $fullName = trim($_POST['fullName']);
    $studentId = $role === 'student' ? trim($_POST['studentId']) : null;
    $program = $role === 'student' ? $_POST['program'] : null;

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $msg = '<div style="background:#f8d7da;color:#721c24;padding:1rem;border-radius:5px;margin:1rem 0;">Email already exists!</div>';
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (email, password, role, fullName, studentId, program, registrationDate) VALUES (?, ?, ?, ?, ?, ?, CURDATE())");
        $stmt->execute([$email, $password, $role, $fullName, $studentId, $program]);
        $msg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">User added!</div>';
    }
}

if (isset($_GET['delete_user'])) {
    $id = $_GET['delete_user'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id=? AND role != 'admin'");
    $stmt->execute([$id]);
    $msg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">User deleted!</div>';
}

// === SUBJECT MANAGEMENT ===
$subjects = $pdo->query("SELECT DISTINCT subject FROM exams")->fetchAll(PDO::FETCH_COLUMN);

if (isset($_POST['add_subject'])) {
    $subject = trim($_POST['subject']);
    if (!in_array($subject, $subjects)) {
        $msg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">Subject added!</div>';
    }
}

// === EXAM MANAGEMENT ===
if (isset($_GET['delete_exam'])) {
    $id = $_GET['delete_exam'];
    $stmt = $pdo->prepare("DELETE FROM exams WHERE id=?");
    $stmt->execute([$id]);
    $stmt = $pdo->prepare("DELETE FROM results WHERE examId=?");
    $stmt->execute([$id]);
    $msg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">Exam deleted!</div>';
}

if (isset($_GET['toggle_exam'])) {
    $id = $_GET['toggle_exam'];
    $stmt = $pdo->prepare("SELECT status FROM exams WHERE id=?");
    $stmt->execute([$id]);
    $exam = $stmt->fetch();
    $new = $exam['status'] === 'active' ? 'draft' : 'active';
    $stmt = $pdo->prepare("UPDATE exams SET status=? WHERE id=?");
    $stmt->execute([$new, $id]);
    header("Location: admin.php");
    exit;
}

// === QUESTION BANK ===
$allQuestions = [];
$stmt = $pdo->query("SELECT id, name, questions FROM exams");
foreach ($stmt->fetchAll() as $e) {
    $qs = json_decode($e['questions'], true);
    foreach ($qs as $q) {
        $q['examName'] = $e['name'];
        $q['examId'] = $e['id'];
        $allQuestions[] = $q;
    }
}

// === PERFORMANCE REPORTS ===
$topStudents = $pdo->query("
    SELECT studentName, AVG(percentage) as avg_score, COUNT(*) as exams_taken
    FROM results 
    GROUP BY studentId 
    ORDER BY avg_score DESC 
    LIMIT 10
")->fetchAll();

$subjectStats = $pdo->query("
    SELECT e.subject, AVG(r.percentage) as avg_score, COUNT(r.id) as attempts
    FROM exams e 
    LEFT JOIN results r ON e.id = r.examId 
    GROUP BY e.subject
")->fetchAll();

// === LOAD DATA ===
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalExaminers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='examiner'")->fetchColumn();
$activeExams = $pdo->query("SELECT COUNT(*) FROM exams WHERE status='active'")->fetchColumn();
$totalSubjects = count($subjects);

$students = $pdo->query("SELECT * FROM users WHERE role='student' ORDER BY registrationDate DESC")->fetchAll();
$examiners = $pdo->query("SELECT * FROM users WHERE role='examiner' ORDER BY registrationDate DESC")->fetchAll();
$exams = $pdo->query("SELECT e.*, u.fullName AS examinerName FROM exams e LEFT JOIN users u ON e.examinerId=u.email ORDER BY createdDate DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        body{font-family:Arial,sans-serif;margin:0;background:#f8f9fa;color:#333;}
        /* Light Grey Header */
        .navbar{background:grey;color:#333;padding:1rem;}
        .nav-container{max-width:1200px;margin:auto;display:flex;justify-content:space-between;align-items:center;}
        .nav-logo{font-size:1.5rem;font-weight:bold;color:white;text-decoration:none;}
        .nav-menu{list-style:none;display:flex;gap:1.5rem;}
        .nav-menu a{color:white;text-decoration:none;font-weight:500;}
        .nav-menu a:hover{color:#0066cc;}
        .container{max-width:1200px;margin:auto;padding:2rem;}
        .card{background:white;padding:2rem;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:2rem;}
        h1,h2{color:#004d99;} h1{font-size:2rem;margin-bottom:0.5rem;}
        input,select,textarea{width:100%;padding:0.8rem;border:1px solid #ddd;border-radius:5px;margin:0.5rem 0;}
        button{background:#0066cc;color:white;padding:0.8rem 1.5rem;border:none;border-radius:5px;cursor:pointer;}
        .btn-red{background:#dc3545;}
        .btn-green{background:#28a745;}
        .btn-orange{background:#fd7e14;}
        table{width:100%;border-collapse:collapse;margin-top:1rem;}
        th,td{padding:1rem;text-align:left;border-bottom:1px solid #eee;}
        th{background:#f8f9fa;}
        .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
        .grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;}
        .stat-card{background:white;padding:1.5rem;border-radius:10px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,0.1);}
        .stat-value{font-size:2.5rem;font-weight:bold;color:#004d99;}
        /* Black Hero & Footer - WHITE TEXT */
        .hero{background:#000;color:white;padding:3rem 0;text-align:center;}
        .hero h1{font-size:2.5rem;margin:0;color:white;}
        .hero p{font-size:1.2rem;margin-top:0.5rem;color:white;}
    </style>
</head>
<body>
    <!-- Light Grey Header -->
    <header class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-logo">LUCT Exam System</a>
            <ul class="nav-menu">
                <li><a href="admin.php">Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </header>

    <!-- Black Hero Section - WHITE TEXT -->
    <section class="hero">
        <div class="container">
            <h1>Administrator Dashboard</h1>
            <p>Welcome, <strong><?= htmlspecialchars($user['fullName']) ?></strong></p>
        </div>
    </section>

    <div class="container">
        <?= $msg ?>

        <!-- STATS -->
        <div class="grid-3">
            <div class="stat-card">
                <h3>Total Students</h3>
                <p class="stat-value"><?= $totalStudents ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Examiners</h3>
                <p class="stat-value"><?= $totalExaminers ?></p>
            </div>
            <div class="stat-card">
                <h3>Active Exams</h3>
                <p class="stat-value"><?= $activeExams ?></p>
            </div>
        </div>

        <!-- ADD USER -->
        <div class="card">
            <h2>Add User</h2>
            <form method="POST">
                <div class="grid-3">
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" minlength="6" required>
                    <select name="role" required onchange="toggleStudentFields(this)">
                        <option value="">Role</option>
                        <option value="student">Student</option>
                        <option value="examiner">Examiner</option>
                    </select>
                </div>
                <div class="grid-2">
                    <input type="text" name="fullName" placeholder="Full Name" required>
                    <div id="student-fields" style="display:none;">
                        <input type="text" name="studentId" placeholder="Student ID">
                        <select name="program">
                            <option value="">Program</option>
                            <option>BSCIT</option><option>BSCBIT</option><option>DIT</option><option>DBIT</option>
                        </select>
                    </div>
                </div>
                <button type="submit" name="add_user">Add User</button>
            </form>
        </div>

        <script>
            function toggleStudentFields(sel) {
                document.getElementById('student-fields').style.display = sel.value === 'student' ? 'grid' : 'none';
            }
        </script>

        <!-- MANAGE USERS -->
        <div class="card">
            <h2>Manage Users</h2>
            <h3>Students</h3>
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Program</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['studentId']) ?></td>
                        <td><?= htmlspecialchars($s['fullName']) ?></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['program']) ?></td>
                        <td><a href="?delete_user=<?= $s['id'] ?>" onclick="return confirm('Delete?')" class="btn-red">Delete</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h3>Examiners</h3>
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($examiners as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['fullName']) ?></td>
                        <td><?= htmlspecialchars($e['email']) ?></td>
                        <td><a href="?delete_user=<?= $e['id'] ?>" onclick="return confirm('Delete?')" class="btn-red">Delete</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- SUBJECTS -->
        <div class="card">
            <h2>Subjects (<?= count($subjects) ?>)</h2>
            <form method="POST" style="display:inline;">
                <input type="text" name="subject" placeholder="New Subject" required>
                <button type="submit" name="add_subject" class="btn-green">Add</button>
            </form>
            <div style="margin-top:1rem;">
                <?php foreach ($subjects as $s): ?>
                <span style="background:#e9ecef;padding:0.5rem 1rem;border-radius:20px;margin:0.3rem;display:inline-block;">
                    <?= htmlspecialchars($s) ?>
                </span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ALL EXAMS -->
        <div class="card">
            <h2>All Exams</h2>
            <table>
                <thead>
                    <tr><th>Name</th><th>Subject</th><th>Examiner</th><th>Qns</th><th>Dur</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($exams as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['name']) ?></td>
                        <td><?= htmlspecialchars($e['subject']) ?></td>
                        <td><?= htmlspecialchars($e['examinerName'] ?? '—') ?></td>
                        <td><?= count(json_decode($e['questions'], true)) ?></td>
                        <td><?= $e['duration'] ?>m</td>
                        <td><span style="color:<?= $e['status']==='active'?'green':'orange' ?>;font-weight:bold;"><?= ucfirst($e['status']) ?></span></td>
                        <td>
                            <a href="?toggle_exam=<?= $e['id'] ?>" 
                               style="background:<?= $e['status']==='active'?'#dc3545':'#28a745' ?>;color:white;padding:0.5rem 1rem;border-radius:3px;">
                               <?= $e['status']==='active'?'Unpublish':'Publish' ?>
                            </a>
                            <a href="?delete_exam=<?= $e['id'] ?>" onclick="return confirm('Delete exam and all results?')" class="btn-red">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- QUESTION BANK -->
        <div class="card">
            <h2>Question Bank (<?= count($allQuestions) ?> Questions)</h2>
            <table>
                <thead><tr><th>Exam</th><th>Question</th><th>Marks</th></tr></thead>
                <tbody>
                    <?php foreach ($allQuestions as $q): ?>
                    <tr>
                        <td><?= htmlspecialchars($q['examName']) ?></td>
                        <td><?= htmlspecialchars(substr($q['question'], 0, 80)) ?>...</td>
                        <td><?= $q['marks'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- PERFORMANCE REPORTS -->
        <div class="card">
            <h2>Top 10 Students</h2>
            <table>
                <thead><tr><th>Student</th><th>Avg Score</th><th>Exams Taken</th></tr></thead>
                <tbody>
                    <?php foreach ($topStudents as $ts): ?>
                    <tr>
                        <td><?= htmlspecialchars($ts['studentName']) ?></td>
                        <td><?= round($ts['avg_score'], 1) ?>%</td>
                        <td><?= $ts['exams_taken'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Subject-wise Performance</h2>
            <table>
                <thead><tr><th>Subject</th><th>Avg Score</th><th>Attempts</th></tr></thead>
                <tbody>
                    <?php foreach ($subjectStats as $ss): ?>
                    <tr>
                        <td><?= htmlspecialchars($ss['subject']) ?></td>
                        <td><?= $ss['avg_score'] ? round($ss['avg_score'], 1) . '%' : '—' ?></td>
                        <td><?= $ss['attempts'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Black Footer - WHITE TEXT -->
    <footer style="background:#000;color:white;text-align:center;padding:2rem;margin-top:3rem;">
        <p>&copy; 2024 Limkokwing University of Creative Technology Lesotho. All rights reserved.</p>
    </footer>
</body>
</html>