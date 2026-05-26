<?php
/**
 * EduCanvas Secure Dynamic Registration Portal
 */
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $redirect = ($_SESSION['role'] === 'faculty') ? '../faculty/dashboard.php' : '../student/dashboard.php';
    header("Location: $redirect");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = isset($_POST['role']) ? trim($_POST['role']) : 'student';
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $roll = isset($_POST['roll']) ? trim($_POST['roll']) : '';
    
    // Validations
    if (empty($name) || empty($email) || empty($password)) {
        $error = "All core fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($role === 'student' && empty($roll)) {
        $error = "Roll number is required for students.";
    } else {
        // Secure Password Hash
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        try {
            if ($role === 'faculty') {
                // Check if email exists in faculty
                $stmt = $pdo->prepare("SELECT fid FROM faculty WHERE femail = ?");
                $stmt->execute([$email]);
                
                // Also check student to prevent cross-role email collision
                $stmt2 = $pdo->prepare("SELECT sid FROM student WHERE semail = ?");
                $stmt2->execute([$email]);
                
                if ($stmt->rowCount() > 0 || $stmt2->rowCount() > 0) {
                    $error = "This email address is already registered.";
                } else {
                    // Create Faculty
                    $insert = $pdo->prepare("INSERT INTO faculty (fname, femail, password) VALUES (?, ?, ?)");
                    $insert->execute([$name, $email, $hashedPassword]);
                    $success = "Faculty registration successful! Redirecting to login...";
                }
            } else {
                // Student Registration
                // Check if email or roll exists
                $stmt = $pdo->prepare("SELECT sid FROM student WHERE semail = ? OR roll = ?");
                $stmt->execute([$email, $roll]);
                
                $stmt2 = $pdo->prepare("SELECT fid FROM faculty WHERE femail = ?");
                $stmt2->execute([$email]);
                
                if ($stmt->rowCount() > 0 || $stmt2->rowCount() > 0) {
                    $error = "Email or Roll Number is already registered.";
                } else {
                    // Create Student
                    $insert = $pdo->prepare("INSERT INTO student (sname, semail, roll, password) VALUES (?, ?, ?, ?)");
                    $insert->execute([$name, $email, $roll, $hashedPassword]);
                    $success = "Student registration successful! Redirecting to login...";
                }
            }
            
            // Redirect after brief delay if successful
            if (empty($error)) {
                header("refresh:2; url=login.php");
            }
            
        } catch (PDOException $e) {
            $error = "System error occurred: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - EduCanvas</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/auth.css">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 2L1 21h22L12 2zm0 3.99L19.53 19H4.47L12 5.99zM11 10h2v4h-2zm0 6h2v2h-2z"/>
                    </svg>
                </div>
                <h1 class="auth-title">Create Account</h1>
                <p class="auth-subtitle">Join the EduCanvas LMS Portal</p>
            </div>
            
            <!-- Segmented Role Selector Toggle -->
            <div class="role-toggle-container">
                <button type="button" class="role-btn active" data-target="student">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    Student
                </button>
                <button type="button" class="role-btn" data-target="faculty">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    Faculty
                </button>
            </div>
            
            <!-- Alerts -->
            <?php if (!empty($error)): ?>
                <div class="auth-alert">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="auth-alert auth-alert-success">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Signup Form -->
            <form action="signup.php" method="POST" class="auth-form" id="signup-form">
                <!-- Hidden role field to submit role state -->
                <input type="hidden" name="role" id="role-field" value="student">
                
                <div class="form-group">
                    <label class="form-label" for="name">Full Name</label>
                    <input type="text" name="name" id="name" class="form-control" placeholder="John Connor" required autocomplete="name">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="john@student.edu" required autocomplete="email">
                </div>
                
                <!-- Dynamic Roll Number Input for Student only -->
                <div class="form-group" id="roll-container">
                    <label class="form-label" for="roll">Student Roll Number</label>
                    <input type="text" name="roll" id="roll" class="form-control" placeholder="CS-2026-007" required autocomplete="off">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required autocomplete="new-password">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 15px; padding: 14px;">Create Account</button>
            </form>
            
            <div class="auth-footer">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>
    
    <!-- Dynamic Interface Interaction JS -->
    <script>
        document.querySelectorAll('.role-btn').forEach(button => {
            button.addEventListener('click', function() {
                // Deactivate current active button
                document.querySelector('.role-btn.active').classList.remove('active');
                
                // Activate clicked button
                this.classList.add('active');
                
                const targetRole = this.getAttribute('data-target');
                document.getElementById('role-field').value = targetRole;
                
                const rollContainer = document.getElementById('roll-container');
                const rollInput = document.getElementById('roll');
                const emailInput = document.getElementById('email');
                
                if (targetRole === 'faculty') {
                    // Faculty transition: Hide roll input
                    rollContainer.classList.add('hidden');
                    rollInput.removeAttribute('required');
                    emailInput.placeholder = 'sarah@educanvas.edu';
                    
                    // Adjust dynamic CSS variables for theme cues
                    document.documentElement.style.setProperty('--auth-accent', '#10b981');
                    document.documentElement.style.setProperty('--auth-glow', 'rgba(16, 185, 129, 0.15)');
                } else {
                    // Student transition: Show roll input
                    rollContainer.classList.remove('hidden');
                    rollInput.setAttribute('required', 'required');
                    emailInput.placeholder = 'john@student.edu';
                    
                    // Adjust dynamic CSS variables for theme cues
                    document.documentElement.style.setProperty('--auth-accent', '#6366f1');
                    document.documentElement.style.setProperty('--auth-glow', 'rgba(99, 102, 241, 0.15)');
                }
            });
        });
    </script>
</body>
</html>
