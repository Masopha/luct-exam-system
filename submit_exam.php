<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') { exit; }

$examId = $_POST['examId'];
$answers = $_POST['answer'] ?? [];

$stmt = $pdo->prepare("SELECT * FROM exams WHERE id=?");
$stmt->execute([$examId]);
$exam = $stmt->fetch();
$questions = json_decode($exam['questions'], true);

$obtained = 0; $total = 0; $correct = 0;
foreach ($questions as $i => $q) {
    $total += $q['marks'];
    if (isset($answers[$i]) && $answers[$i] == $q['correct']) {
        $correct++;
        $obtained += $q['marks'];
    }
}
$percentage = $total > 0 ? round(($obtained / $total) * 100) : 0;
$grade = $percentage >= 80 ? 'A' : ($percentage >= 70 ? 'B' : ($percentage >= 60 ? 'C' : ($percentage >= 50 ? 'D' : 'F')));

$stmt = $pdo->prepare("INSERT INTO results 
    (examId, examName, studentId, studentName, correctAnswers, incorrectAnswers, obtainedMarks, totalMarks, percentage, grade, dateTaken, timeTaken)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?)");
$stmt->execute([
    $examId, $exam['name'], $_SESSION['user']['email'], $_SESSION['user']['fullName'],
    $correct, count($questions) - $correct, $obtained, $total, $percentage, $grade,
    round($_POST['timeTaken'] ?? 0)
]);

header("Location: results.php?examId=$examId");
exit;
?>