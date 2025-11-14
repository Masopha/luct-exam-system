<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Examination System | LUCT</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="nav-logo">LUCT Exam System</a>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="register.php">Register</a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="#about">About</a></li>
                </ul>
            </div>
        </nav>
    </header>
    <main class="hero-section">
        <div class="container">
            <h1>Welcome to Online Examination System</h1>
            <p class="subtitle">Empowering Education Through Technology</p>
            <div class="hero-buttons">
                <a href="register.php" class="btn-primary">Get Started</a>
                <a href="login.php" class="btn-secondary">Login</a>
            </div>
        </div>
    </main>

    <section class="features-section">
        <div class="container">
            <h2>System Modules</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <h3>Administrator</h3>
                    <p>Full system control, user management, and performance monitoring</p>
                </div>
                <div class="feature-card">
                    <h3>Student</h3>
                    <p>Register, take exams, and view instant results</p>
                </div>
                <div class="feature-card">
                    <h3>Examiner</h3>
                    <p>Create exams, manage questions, and evaluate performance</p>
                </div>
            </div>
        </div>
    </section>
    <footer>
        <p>&copy; 2024 Limkokwing University of Creative Technology Lesotho. All rights reserved.</p>
    </footer>
</body>
</html>