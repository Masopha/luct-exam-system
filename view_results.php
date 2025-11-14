<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'examiner') {
    header("Location: login.php"); exit;
}

$examId = $_GET['examId'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM results WHERE examId = ? ORDER BY percentage DESC");
$stmt->execute([$examId]);
$results = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT name FROM exams WHERE id = ?");
$stmt->execute([$examId]);
$exam = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Results - <?= htmlspecialchars($exam['name'] ?? 'Unknown') ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="nav-logo">LUCT Exam System</a>
                <ul class="nav-menu">
                    <li><a href="examiner.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div style="background:white;padding:2rem;border-radius:10px;margin-top:2rem;">
            <h1 style="color:#004d99;">Results: <?= htmlspecialchars($exam['name'] ?? 'Unknown') ?></h1>
            <p>Total Students: <?= count($results) ?></p>

            <?php if (empty($results)): ?>
                <p style="color:#666;text-align:center;">No students have taken this exam yet.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr><th>Student</th><th>Score</th><th>Grade</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['studentName']) ?></td>
                                <td><?= $r['percentage'] ?>%</td>
                                <td><?= $r['grade'] ?></td>
                                <td><?= $r['dateTaken'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <div style="margin-top:2rem;text-align:center;">
                <a href="examiner.php" class="btn-primary">Back to Dashboard</a>
            </div>
        </div>
    </main>
    <footer><p>&copy; 2024 Limkokwing University of Creative Technology Lesotho</p></footer>
</body>
</html>