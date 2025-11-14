<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php"); exit;
}
$user = $_SESSION['user'];

// Handle Profile Update
$profileMsg = '';
if (isset($_POST['update_profile'])) {
    $fullName = trim($_POST['fullName']);
    $program = trim($_POST['program']);

    if ($fullName && $program) {
        $stmt = $pdo->prepare("UPDATE users SET fullName=?, program=? WHERE email=?");
        $stmt->execute([$fullName, $program, $user['email']]);
        $_SESSION['user']['fullName'] = $fullName;
        $_SESSION['user']['program'] = $program;
        $profileMsg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">Profile updated successfully!</div>';
    } else {
        $profileMsg = '<div style="background:#f8d7da;color:#721c24;padding:1rem;border-radius:5px;margin:1rem 0;">All fields required.</div>';
    }
}

// Handle Password Reset
$passMsg = '';
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if ($current === $user['password'] && $new === $confirm && strlen($new) >= 6) {
        $stmt = $pdo->prepare("UPDATE users SET password=? WHERE email=?");
        $stmt->execute([$new, $user['email']]);
        $_SESSION['user']['password'] = $new;
        $passMsg = '<div style="background:#d4edda;color:#155724;padding:1rem;border-radius:5px;margin:1rem 0;">Password changed successfully!</div>';
    } else {
        $passMsg = '<div style="background:#f8d7da;color:#721c24;padding:1rem;border-radius:5px;margin:1rem 0;">Invalid current password, mismatch, or password too short.</div>';
    }
}

// Fetch exams and results
$stmt = $pdo->prepare("SELECT * FROM exams WHERE status='active'");
$stmt->execute();
$exams = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM results WHERE studentId=? ORDER BY dateTaken DESC");
$stmt->execute([$user['email']]);
$results = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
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

    <main class="dashboard">
        <div class="dashboard-header">
            <div class="container">
                <h1 style="color:#004d99;">Student Dashboard</h1>
                <p style="font-size:1.1rem;">
                    Welcome, <strong><?= htmlspecialchars($user['fullName']) ?></strong> | 
                    Program: <strong><?= htmlspecialchars($user['program']) ?></strong> | 
                    ID: <strong><?= htmlspecialchars($user['studentId']) ?></strong>
                </p>
            </div>
        </div>

        <div class="container">

            <!-- PROFILE UPDATE -->
            <div style="background:white;padding:2rem;border-radius:10px;margin-bottom:2rem;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                <h2 style="color:#004d99;margin-bottom:1rem;">Update Profile</h2>
                <?= $profileMsg ?>
                <form method="POST">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                        <div>
                            <label style="display:block;margin-bottom:0.5rem;font-weight:bold;">Full Name</label>
                            <input type="text" name="fullName" value="<?= htmlspecialchars($user['fullName']) ?>" required 
                                   style="width:100%;padding:0.8rem;border:1px solid #ddd;border-radius:5px;">
                        </div>
                        <div>
                            <label style="display:block;margin-bottom:0.5rem;font-weight:bold;">Program</label>
                            <select name="program" required 
                                    style="width:100%;padding:0.8rem;border:1px solid #ddd;border-radius:5px;">
                                <option value="">Select Program</option>
                                <option <?= $user['program']==='BSCIT'?'selected':'' ?>>BSCIT</option>
                                <option <?= $user['program']==='BSCBIT'?'selected':'' ?>>BSCBIT</option>
                                <option <?= $user['program']==='DBIT'?'selected':'' ?>>DBIT</option>
                                <option <?= $user['program']==='DIT'?'selected':'' ?>>DIT</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="update_profile" 
                            style="margin-top:1rem;background:#0066cc;color:white;padding:0.8rem 1.5rem;border:none;border-radius:5px;cursor:pointer;">
                        Update Profile
                    </button>
                </form>
            </div>

            <!-- CHANGE PASSWORD -->
            <div style="background:white;padding:2rem;border-radius:10px;margin-bottom:2rem;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                <h2 style="color:#004d99;margin-bottom:1rem;">Change Password</h2>
                <?= $passMsg ?>
                <form method="POST">
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;">
                        <div>
                            <label style="display:block;margin-bottom:0.5rem;font-weight:bold;">Current Password</label>
                            <input type="password" name="current_password" required 
                                   style="width:100%;padding:0.8rem;border:1px solid #ddd;border-radius:5px;">
                        </div>
                        <div>
                            <label style="display:block;margin-bottom:0.5rem;font-weight:bold;">New Password</label>
                            <input type="password" name="new_password" required minlength="6"
                                   style="width:100%;padding:0.8rem;border:1px solid #ddd;border-radius:5px;">
                        </div>
                        <div>
                            <label style="display:block;margin-bottom:0.5rem;font-weight:bold;">Confirm New</label>
                            <input type="password" name="confirm_password" required minlength="6"
                                   style="width:100%;padding:0.8rem;border:1px solid #ddd;border-radius:5px;">
                        </div>
                    </div>
                    <button type="submit" name="change_password" 
                            style="margin-top:1rem;background:#ff6600;color:white;padding:0.8rem 1.5rem;border:none;border-radius:5px;cursor:pointer;">
                        Change Password
                    </button>
                </form>
            </div>

            <!-- AVAILABLE EXAMS -->
            <h2 style="margin:2rem 0 1rem;color:#004d99;">Available Exams</h2>
            <div style="background:white;padding:1.5rem;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f8f9fa;">
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Exam Name</th>
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Subject</th>
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Duration</th>
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Total Marks</th>
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($exams)): ?>
                            <tr><td colspan="5" style="text-align:center;padding:2rem;color:#666;">No exams available</td></tr>
                        <?php else: foreach ($exams as $e): ?>
                            <?php
                            // Check if already taken
                            $taken = false;
                            foreach ($results as $r) {
                                if ($r['examId'] === $e['id']) { $taken = true; break; }
                            }
                            ?>
                            <tr style="border-bottom:1px solid #eee;">
                                <td style="padding:1rem;"><?= htmlspecialchars($e['name']) ?></td>
                                <td style="padding:1rem;"><?= htmlspecialchars($e['subject']) ?></td>
                                <td style="padding:1rem;"><?= $e['duration'] ?> min</td>
                                <td style="padding:1rem;"><?= $e['totalMarks'] ?></td>
                                <td style="padding:1rem;">
                                    <?php if ($taken): ?>
                                        <span style="background:#dc3545;color:white;padding:0.5rem 1rem;border-radius:5px;font-size:0.9rem;">Taken</span>
                                    <?php else: ?>
                                        <a href="exam.php?id=<?= $e['id'] ?>" 
                                           style="background:#28a745;color:white;padding:0.5rem 1rem;border-radius:5px;text-decoration:none;font-weight:bold;">
                                            Start Exam
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- EXAM RESULTS -->
            <h2 style="margin:2rem 0 1rem;color:#004d99;">My Exam Results</h2>
            <div style="background:white;padding:1.5rem;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f8f9fa;">
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Exam</th>
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Date</th>
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Score</th>
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Grade</th>
                            <th style="padding:1rem;text-align:left;border-bottom:2px solid #ddd;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($results)): ?>
                            <tr><td colspan="5" style="text-align:center;padding:2rem;color:#666;">No completed exams</td></tr>
                        <?php else: foreach ($results as $r): ?>
                            <tr style="border-bottom:1px solid #eee;">
                                <td style="padding:1rem;"><?= htmlspecialchars($r['examName']) ?></td>
                                <td style="padding:1rem;"><?= $r['dateTaken'] ?></td>
                                <td style="padding:1rem;">
                                    <span style="color:<?= $r['percentage'] >= 50 ? '#28a745' : '#dc3545' ?>;font-weight:bold;">
                                        <?= $r['percentage'] ?>%
                                    </span>
                                </td>
                                <td style="padding:1rem;">
                                    <span style="background:<?= $r['grade']==='A'?'#28a745':($r['grade']==='B'?'#007bff':($r['grade']==='C'?'#ffc107':($r['grade']==='D'?'#fd7e14':'#dc3545'))) ?>;color:white;padding:0.3rem 0.8rem;border-radius:20px;font-weight:bold;">
                                        <?= $r['grade'] ?>
                                    </span>
                                </td>
                                <td style="padding:1rem;">
                                    <a href="results.php?examId=<?= $r['examId'] ?>" 
                                       style="background:#0066cc;color:white;padding:0.5rem 1rem;border-radius:5px;text-decoration:none;">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </main>

    <footer style="text-align:center;padding:2rem;background:#f8f9fa;margin-top:3rem;">
        <p>&copy; 2024 Limkokwing University of Creative Technology Lesotho. All rights reserved.</p>
    </footer>
</body>
</html>