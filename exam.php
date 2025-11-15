<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php"); exit;
}
$user = $_SESSION['user'];
$examId = $_GET['id'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM exams WHERE id=? AND status='active'");
$stmt->execute([$examId]);
$exam = $stmt->fetch();

if (!$exam) { header("Location: student.php"); exit; }

$stmt = $pdo->prepare("SELECT id FROM results WHERE examId=? AND studentId=?");
$stmt->execute([$examId, $user['email']]);
if ($stmt->fetch()) { header("Location: student.php"); exit; }

$questions = json_decode($exam['questions'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($exam['name']) ?></title>
    <link rel="stylesheet" href="css/style.css">
<script>
    let timeLeft = <?= $exam['duration'] * 60 ?>;
    let timeTaken = 0;
    const timer = setInterval(() => {
        timeLeft--;
        timeTaken++;
        const m = String(Math.floor(timeLeft/60)).padStart(2,'0');
        const s = String(timeLeft%60).padStart(2,'0');
        document.getElementById('timer').textContent = m + ':' + s;
        document.getElementById('timeTaken').value = Math.floor(timeTaken / 60);
        if (timeLeft <= 0) {
            clearInterval(timer);
            document.getElementById('examForm').submit();
        }
    }, 1000);
</script>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="nav-logo">LUCT Exam System</a>
                <ul class="nav-menu">
                    <li><a href="student.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container" style="max-width:800px;">
        <div style="background:white;padding:2rem;border-radius:10px;margin-top:2rem;box-shadow:0 3px 10px rgba(0,0,0,0.1);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
                <h1 style="color:#004d99;"><?= htmlspecialchars($exam['name']) ?></h1>
                <div style="background:#ff6600;color:white;padding:0.5rem 1.5rem;border-radius:5px;font-weight:bold;">Time: <span id="timer">--:--</span></div>
            </div>

            <form id="examForm" method="POST" action="submit_exam.php">
                <input type="hidden" name="timeTaken" id="timeTaken" value="0">
                <input type="hidden" name="examId" value="<?= $examId ?>">
                <?php foreach ($questions as $i => $q): ?>
                    <div class="question-form">
                        <h4>Question <?= $i+1 ?> (<?= $q['marks'] ?> marks)</h4>
                        <p><?= nl2br(htmlspecialchars($q['question'])) ?></p>
                        <?php foreach ($q['options'] as $j => $opt): ?>
                            <label style="display:block;margin:0.5rem 0;">
                                <input type="radio" name="answer[<?= $i ?>]" value="<?= $j ?>" required>
                                <?= htmlspecialchars($opt) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                <button type="submit" class="btn-primary" style="width:100%;margin-top:2rem;">Submit Exam</button>
            </form>
        </div>
    </main>
    <footer><p>&copy; 2024 Limkokwing University of Creative Technology Lesotho</p></footer>
</body>
</html>