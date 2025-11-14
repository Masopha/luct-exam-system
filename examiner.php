<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'examiner') {
    header("Location: login.php"); exit;
}
$user = $_SESSION['user'];

// === ACTION HANDLERS ===
$msg = '';

// Create Exam
if (isset($_POST['create_exam'])) {
    $name = trim($_POST['name']);
    $subject = trim($_POST['subject']);
    $duration = (int)$_POST['duration'];
    $qtexts = $_POST['qtext'] ?? [];
    $options = $_POST['option'] ?? [];
    $corrects = $_POST['correct'] ?? [];
    $marks = $_POST['marks'] ?? [];

    $questions = [];
    foreach ($qtexts as $i => $q) {
        if (empty(trim($q))) continue;
        $opts = [$options[$i][0], $options[$i][1], $options[$i][2], $options[$i][3]];
        if (in_array('', $opts) || !isset($corrects[$i]) || $marks[$i] <= 0) {
            $msg = '<div style="background:#f8d7da;color:#721c24;padding:1rem;border-radius:5px;margin:1rem 0;">Complete all fields in Question ' . ($i+1) . '</div>';
            break;
        }
        $questions[] = [
            'question' => trim($q),
            'options' => array_map('trim', $opts),
            'correct' => (int)$corrects[$i],
            'marks' => (int)$marks[$i]
        ];
    }

    if (empty($questions)) {
        $msg = '<div style="background:#f8d7da;color:#721c24;padding:1rem;border-radius:5px;margin:1rem 0;">Add at least one question.</div>';
    } else {
        $totalMarks = array_sum(array_column($questions, 'marks'));
        $id = 'exam_' . time() . rand(100, 999);
        $stmt = $pdo->prepare("INSERT INTO exams (id, name, subject, duration, totalMarks, examinerId, examinerName, status, questions, createdDate) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, CURDATE())");
        $stmt->execute([$id, $name, $subject, $duration, $totalMarks, $user['email'], $user['fullName'], json_encode($questions)]);
        $msg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">Exam created!</div>';
    }
}

// Edit Exam
$editExam = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM exams WHERE id=? AND examinerId=?");
    $stmt->execute([$_GET['edit'], $user['email']]);
    $editExam = $stmt->fetch();
}

if (isset($_POST['update_exam'])) {
    $id = $_POST['exam_id'];
    $name = trim($_POST['name']);
    $subject = trim($_POST['subject']);
    $duration = (int)$_POST['duration'];
    $qtexts = $_POST['qtext'] ?? [];
    $options = $_POST['option'] ?? [];
    $corrects = $_POST['correct'] ?? [];
    $marks = $_POST['marks'] ?? [];

    $questions = [];
    foreach ($qtexts as $i => $q) {
        if (empty(trim($q))) continue;
        $opts = [$options[$i][0], $options[$i][1], $options[$i][2], $options[$i][3]];
        if (in_array('', $opts)) continue;
        $questions[] = [
            'question' => trim($q),
            'options' => array_map('trim', $opts),
            'correct' => (int)$corrects[$i],
            'marks' => (int)$marks[$i]
        ];
    }

    if (empty($questions)) {
        $msg = '<div style="background:#f8d7da;color:#721c24;padding:1rem;border-radius:5px;margin:1rem 0;">Add at least one question.</div>';
    } else {
        $totalMarks = array_sum(array_column($questions, 'marks'));
        $stmt = $pdo->prepare("UPDATE exams SET name=?, subject=?, duration=?, totalMarks=?, questions=? WHERE id=?");
        $stmt->execute([$name, $subject, $duration, $totalMarks, json_encode($questions), $id]);
        $msg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">Exam updated!</div>';
        $editExam = null;
    }
}

// Delete Exam
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM exams WHERE id=? AND examinerId=?");
    $stmt->execute([$id, $user['email']]);
    $stmt = $pdo->prepare("DELETE FROM results WHERE examId=?");
    $stmt->execute([$id]);
    $msg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">Exam deleted!</div>';
}

// Toggle Status
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $stmt = $pdo->prepare("SELECT status FROM exams WHERE id=? AND examinerId=?");
    $stmt->execute([$id, $user['email']]);
    $exam = $stmt->fetch();
    if ($exam) {
        $new = $exam['status'] === 'active' ? 'draft' : 'active';
        $stmt = $pdo->prepare("UPDATE exams SET status=? WHERE id=?");
        $stmt->execute([$new, $id]);
    }
    header("Location: examiner.php");
    exit;
}

// View Results
$viewResults = null;
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT * FROM results WHERE examId=? ORDER BY percentage DESC");
    $stmt->execute([$_GET['view']]);
    $viewResults = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT name FROM exams WHERE id=?");
    $stmt->execute([$_GET['view']]);
    $viewExam = $stmt->fetch();
}

// Fetch all exams
$stmt = $pdo->prepare("SELECT * FROM exams WHERE examinerId=? ORDER BY createdDate DESC");
$stmt->execute([$user['email']]);
$exams = $stmt->fetchAll();

foreach ($exams as &$e) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM results WHERE examId=?");
    $stmt->execute([$e['id']]);
    $e['taken'] = $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT AVG(percentage) FROM results WHERE examId=?");
    $stmt->execute([$e['id']]);
    $e['avg'] = round($stmt->fetchColumn() ?: 0, 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Examiner Dashboard</title>
    <style>
        body{font-family:Arial,sans-serif;margin:0;background:#f8f9fa;color:#333;}
        .navbar{background:grey;color:white;padding:1rem;}
        .nav-container{max-width:1200px;margin:auto;display:flex;justify-content:space-between;align-items:center;}
        .nav-logo{font-size:1.5rem;font-weight:bold;color:white;text-decoration:none;}
        .nav-menu{list-style:none;display:flex;gap:1.5rem;}
        .nav-menu a{color:white;text-decoration:none;}
        .container{max-width:1200px;margin:auto;padding:2rem;}
        .card{background:white;padding:2rem;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:2rem;}
        h1{color:black;} h2{color:black;margin:2rem 0 1rem;}
        input,select,textarea{width:100%;padding:0.8rem;border:1px solid #ddd;border-radius:5px;margin:0.5rem 0;}
        button{background:#0066cc;color:white;padding:0.8rem 1.5rem;border:none;border-radius:5px;cursor:pointer;}
        .btn-red{background:#dc3545;}
        .btn-green{background:#28a745;}
        .btn-yellow{background:#ffc107;color:black;}
        table{width:100%;border-collapse:collapse;margin-top:1rem;}
        th,td{padding:1rem;text-align:left;border-bottom:1px solid #eee;}
        th{background:#f8f9fa;}
        .inline-form{display:inline-block;}
    </style>
</head>
<body>
    <header class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-logo">LUCT Exam System</a>
            <ul class="nav-menu">
                <li><a href="examiner.php">Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <h1>Examiner Dashboard</h1>
        <p>Welcome, <strong><?= htmlspecialchars($user['fullName']) ?></strong></p>
        <?= $msg ?>

        <!-- CREATE EXAM FORM -->
        <div class="card">
            <h2>Create New Exam</h2>
            <form method="POST">
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;">
                    <input type="text" name="name" placeholder="Exam Name" required>
                    <input type="text" name="subject" placeholder="Subject" required>
                    <input type="number" name="duration" placeholder="Duration (min)" min="10" value="30" required>
                </div>
                <div id="questions"></div>
                <button type="button" onclick="addQ()" class="btn-yellow" style="margin:1rem 0;">Add Question</button>
                <button type="submit" name="create_exam">Create Exam</button>
            </form>
        </div>

        <script>
            let qidx = 0;
            function addQ() {
                const div = document.createElement('div');
                div.style = "border:1px solid #ddd;padding:1rem;border-radius:5px;margin:1rem 0;";
                div.innerHTML = `
                    <h4>Question ${++qidx}</h4>
                    <textarea name="qtext[]" placeholder="Question text" required></textarea>
                    ${['A','B','C','D'].map((l,i)=>`
                    <input type="text" name="option[${qidx-1}][${i}]" placeholder="Option ${l}" required>
                    `).join('')}
                    <select name="correct[]" required>
                        ${[0,1,2,3].map(i=>`<option value="${i}">Option ${['A','B','C','D'][i]}</option>`).join('')}
                    </select>
                    <input type="number" name="marks[]" placeholder="Marks" min="1" value="10" required style="width:100px;">
                    <button type="button" onclick="this.parentElement.remove();qidx--" class="btn-red" style="margin-left:1rem;">Remove</button>
                `;
                document.getElementById('questions').appendChild(div);
            }
        </script>
        <!-- END CREATE -->

        <!-- EDIT EXAM FORM -->
        <?php if ($editExam): $eq = json_decode($editExam['questions'], true); ?>
        <div class="card">
            <h2>Edit Exam: <?= htmlspecialchars($editExam['name']) ?></h2>
            <form method="POST">
                <input type="hidden" name="exam_id" value="<?= $editExam['id'] ?>">
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;">
                    <input type="text" name="name" value="<?= htmlspecialchars($editExam['name']) ?>" required>
                    <input type="text" name="subject" value="<?= htmlspecialchars($editExam['subject']) ?>" required>
                    <input type="number" name="duration" value="<?= $editExam['duration'] ?>" min="10" required>
                </div>
                <div id="edit-questions">
                    <?php foreach ($eq as $i => $q): ?>
                    <div style="border:1px solid #ddd;padding:1rem;border-radius:5px;margin:1rem 0;">
                        <textarea name="qtext[]" required><?= htmlspecialchars($q['question']) ?></textarea>
                        <?php foreach ($q['options'] as $j => $opt): ?>
                        <input type="text" name="option[<?= $i ?>][<?= $j ?>]" value="<?= htmlspecialchars($opt) ?>" required>
                        <?php endforeach; ?>
                        <select name="correct[<?= $i ?>]" required>
                            <?php foreach (['A','B','C','D'] as $k => $l): ?>
                            <option value="<?= $k ?>" <?= $q['correct']==$k?'selected':'' ?>>Option <?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="marks[<?= $i ?>]" value="<?= $q['marks'] ?>" min="1" required style="width:100px;">
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" onclick="addEditQ()" class="btn-yellow">Add Question</button>
                <button type="submit" name="update_exam">Save Changes</button>
                <a href="examiner.php" style="margin-left:1rem;color:#666;">Cancel</a>
            </form>
        </div>
        <script>
            function addEditQ() {
                const container = document.getElementById('edit-questions');
                const idx = container.children.length;
                const div = document.createElement('div');
                div.style = "border:1px solid #ddd;padding:1rem;border-radius:5px;margin:1rem 0;";
                div.innerHTML = `
                    <textarea name="qtext[]" placeholder="Question" required></textarea>
                    ${['A','B','C','D'].map((l,j)=>`<input type="text" name="option[${idx}][${j}]" placeholder="Option ${l}" required>`).join('')}
                    <select name="correct[${idx}]" required>
                        ${[0,1,2,3].map(i=>`<option value="${i}">Option ${['A','B','C','D'][i]}</option>`).join('')}
                    </select>
                    <input type="number" name="marks[${idx}]" value="10" min="1" required style="width:100px;">
                    <button type="button" onclick="this.parentElement.remove()" class="btn-red">Remove</button>
                `;
                container.appendChild(div);
            }
        </script>
        <?php endif; ?>
        <!-- END EDIT -->

        <!-- VIEW RESULTS -->
        <?php if ($viewResults): ?>
        <div class="card">
            <h2>Results: <?= htmlspecialchars($viewExam['name']) ?></h2>
            <p><strong>Total Students:</strong> <?= count($viewResults) ?></p>
            <table>
                <thead><tr><th>Student</th><th>Score</th><th>Grade</th><th>Date</th></tr></thead>
                <tbody>
                    <?php foreach ($viewResults as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['studentName']) ?></td>
                        <td><?= $r['percentage'] ?>%</td>
                        <td><?= $r['grade'] ?></td>
                        <td><?= $r['dateTaken'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <a href="examiner.php" style="display:inline-block;margin-top:1rem;color:#0066cc;">Back</a>
        </div>
        <?php endif; ?>
        <!-- END VIEW -->

        <!-- EXAM LIST -->
        <div class="card">
            <h2>My Exams</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th><th>Subject</th><th>Qns</th><th>Dur</th><th>Taken</th><th>Avg</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($exams)): ?>
                    <tr><td colspan="8" style="text-align:center;color:#666;">No exams</td></tr>
                    <?php else: foreach ($exams as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['name']) ?></td>
                        <td><?= htmlspecialchars($e['subject']) ?></td>
                        <td><?= count(json_decode($e['questions'], true)) ?></td>
                        <td><?= $e['duration'] ?>m</td>
                        <td><?= $e['taken'] ?></td>
                        <td><?= $e['avg'] ?>%</td>
                        <td>
                            <span style="color:<?= $e['status']==='active'?'green':'orange' ?>;font-weight:bold;">
                                <?= ucfirst($e['status']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="?view=<?= $e['id'] ?>" class="btn-yellow">View</a>
                            <a href="?edit=<?= $e['id'] ?>" style="background:#007bff;color:white;padding:0.5rem 1rem;border-radius:3px;margin:0 0.3rem;">Edit</a>
                            <a href="?toggle=<?= $e['id'] ?>" 
                               style="background:<?= $e['status']==='active'?'#dc3545':'#28a745' ?>;color:white;padding:0.5rem 1rem;border-radius:3px;">
                               <?= $e['status']==='active'?'Unpublish':'Publish' ?>
                            </a>
                            <a href="?delete=<?= $e['id'] ?>" onclick="return confirm('Delete?')" 
                               style="background:#dc3545;color:white;padding:0.5rem 1rem;border-radius:3px;margin-left:0.3rem;">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer style="text-align:center;padding:2rem;background:black;color:white;margin-top:3rem;">
        <p>&copy; 2024 Limkokwing University of Creative Technology Lesotho</p>
    </footer>
</body>
</html>