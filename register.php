<?php
session_start();
require 'db.php';

$error = $success = '';

if ($_POST) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $fullName = trim($_POST['fullName']);
    $studentId = trim($_POST['studentId']);
    $program = $_POST['program'];

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $error = "Email already registered!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (email, password, role, fullName, studentId, program, registrationDate) VALUES (?, ?, 'student', ?, ?, ?, CURDATE())");
        $stmt->execute([$email, $password, $fullName, $studentId, $program]);
        $success = "Registration successful! Please login.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="nav-logo">LUCT Exam System</a>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="login.php">Login</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div class="form-container">
            <h2>Student Registration</h2>
            <?php if ($error): ?><div class="alert alert-warning"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-info"><?= $success ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="fullName" required>
                </div>
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Student ID *</label>
                    <input type="text" name="studentId" required>
                </div>
                <div class="form-group">
                    <label>Program *</label>
                    <select name="program" required>
                        <option value="">Select Program</option>
                        <option>BSCBIT</option>
                        <option>BSCIT</option>
                        <option>BSCSM</option>
                        <option>DIT</option>
                        <option>DBIT</option>
                        <option>DMSE</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required minlength="6">
                </div>
                <button type="submit" class="btn-primary" style="width:100%;border:none;">Register</button>
            </form>
            <p style="text-align:center;margin-top:1rem;">
                Already have an account? <a href="login.php">Login here</a>
            </p>
        </div>
    </main>
    <footer><p>&copy; 2024 Limkokwing University of Creative Technology Lesotho</p></footer>
</body>
</html>