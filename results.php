<?php
session_start();
require 'db.php';
$examId = $_GET['examId'] ?? '';
$user = $_SESSION['user'];

$stmt = $pdo->prepare("SELECT * FROM results WHERE examId=? AND studentId=?");
$stmt->execute([$examId, $user['email']]);
$result = $stmt->fetch();
if (!$result) { header("Location: student.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Results</title>
    <link rel="stylesheet" href="css/style.css">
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

    <main class="container" style="max-width:700px;">
        <div style="background:white;padding:2rem;border-radius:10px;margin-top:2rem;box-shadow:0 3px 10px rgba(0,0,0,0.1);">
            <h1 style="color:#004d99;text-align:center;">Exam Results</h1>
            <div style="background:#f8f9fa;padding:2rem;border-radius:10px;text-align:center;">
                <h2><?= htmlspecialchars($result['examName']) ?></h2>
                <p>Date: <?= $result['dateTaken'] ?></p>
                <div style="font-size:4rem;color:#ff6600;"><?= $result['percentage'] ?>%</div>
                <div style="font-size:2.5rem;color:#004d99;background:white;padding:0.5rem 2rem;border-radius:10px;display:inline-block;"><?= $result['grade'] ?></div>
            </div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;text-align:center;margin:2rem 0;">
                <div style="background:#e8f5e9;padding:1rem;border-radius:8px;">
                    <div style="font-size:2rem;color:#28a745;"><?= $result['correctAnswers'] ?></div>
                    <p>Correct</p>
                </div>
                <div style="background:#ffebee;padding:1rem;border-radius:8px;">
                    <div style="font-size:2rem;color:#dc3545;"><?= $result['incorrectAnswers'] ?></div>
                    <p>Incorrect</p>
                </div>
                <div style="background:#e3f2fd;padding:1rem;border-radius:8px;">
                    <div style="font-size:2rem;color:#1976d2;"><?= $result['timeTaken'] ?></div>
                    <p>Minutes</p>
                </div>
            </div>
            <div style="text-align:center;">
                <a href="student.php" class="btn-primary">Back to Dashboard</a>
            </div>
        </div>
    </main>
    <footer><p>&copy; 2024 Limkokwing University of Creative Technology Lesotho</p></footer>
</body>
</html>