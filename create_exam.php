<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'examiner') {
    header("Location: login.php"); exit;
}
$user = $_SESSION['user'];

$message = '';

if ($_POST) {
    $name = trim($_POST['name'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $duration = (int)($_POST['duration'] ?? 0);

    if (!$name || !$subject || $duration < 10) {
        $message = '<div class="alert alert-warning">Fill all fields correctly.</div>';
    } else {
        $questions = [];
        $qtexts = $_POST['qtext'] ?? [];
        $opts = $_POST['option'] ?? [];
        $corrects = $_POST['correct'] ?? [];
        $marks = $_POST['marks'] ?? [];

        foreach ($qtexts as $i => $qtext) {
            if (empty(trim($qtext))) continue;
            $qopts = [$opts[$i][0], $opts[$i][1], $opts[$i][2], $opts[$i][3]];
            if (in_array('', $qopts) || !isset($corrects[$i]) || $marks[$i] <= 0) {
                $message = '<div class="alert alert-warning">Complete Question ' . ($i+1) . '</div>';
                break;
            }
            $questions[] = [
                'question' => trim($qtext),
                'options' => array_map('trim', $qopts),
                'correct' => (int)$corrects[$i],
                'marks' => (int)$marks[$i]
            ];
        }

        if (empty($questions)) {
            $message = '<div class="alert alert-warning">Add at least one question.</div>';
        } else {
            $totalMarks = array_sum(array_column($questions, 'marks'));
            $id = 'exam_' . time() . rand(100, 999);

            $stmt = $pdo->prepare("INSERT INTO exams 
                (id, name, subject, duration, totalMarks, examinerId, examinerName, status, questions, createdDate)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, CURDATE())");
            $stmt->execute([
                $id, $name, $subject, $duration, $totalMarks,
                $user['email'], $user['fullName'], json_encode($questions)
            ]);

            header("Location: examiner.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Exam | Exam System</title>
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

    <main class="container" style="max-width:800px;">
        <div style="background:white;padding:2rem;border-radius:10px;margin-top:2rem;">
            <h1 style="color:#004d99;margin-bottom:1rem;">Create New Exam</h1>
            <p style="color:#666;margin-bottom:2rem;">Examiner: <?= htmlspecialchars($user['fullName']) ?></p>

            <?php if ($message) echo $message; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Exam Name *</label>
                    <input type="text" name="name" required placeholder="e.g., Web Development Midterm">
                </div>
                <div class="form-group">
                    <label>Subject *</label>
                    <input type="text" name="subject" required placeholder="e.g., Web Technologies">
                </div>
                <div class="form-group">
                    <label>Duration (minutes) *</label>
                    <input type="number" name="duration" min="10" max="180" value="30" required>
                </div>

                <h3 style="color:#004d99;margin:2rem 0 1rem;">Questions</h3>
                <div id="questions-container">
                    <!-- Questions added via PHP loop or JS -->
                </div>

                <div style="text-align:center;margin:1.5rem 0;">
                    <button type="button" onclick="addQuestion()" class="btn-secondary">Add Question</button>
                </div>

                <button type="submit" class="btn-primary" style="width:100%;padding:1rem;font-size:1.1rem;">
                    Create & Publish Exam
                </button>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; 2024 Limkokwing University of Creative Technology Lesotho</p>
    </footer>

    <script>
        let qcount = 0;
        function addQuestion() {
            const container = document.getElementById('questions-container');
            const div = document.createElement('div');
            div.className = 'question-form';
            div.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <h4 style="color:#004d99;">Question ${++qcount}</h4>
                    <button type="button" onclick="this.parentElement.parentElement.remove(); qcount--;" 
                            style="background:#dc3545;color:white;border:none;padding:0.3rem 0.8rem;border-radius:3px;">Remove</button>
                </div>
                <div class="form-group">
                    <label>Question Text *</label>
                    <textarea name="qtext[]" required style="min-height:80px;"></textarea>
                </div>
                ${['A','B','C','D'].map((l, i) => `
                <div class="form-group">
                    <label>Option ${l} *</label>
                    <input type="text" name="option[${qcount-1}][${i}]" required>
                </div>`).join('')}
                <div class="form-group">
                    <label>Correct Answer *</label>
                    <select name="correct[]" required>
                        <option value="">-- Select --</option>
                        ${[0,1,2,3].map(i => `<option value="${i}">Option ${['A','B','C','D'][i]}</option>`).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label>Marks *</label>
                    <input type="number" name="marks[]" min="1" max="100" value="10" required style="width:100px;">
                </div>
                <hr style="margin:1.5rem 0;border-color:#eee;">
            `;
            container.appendChild(div);
        }
    </script>
</body>
</html>