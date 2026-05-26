<?php
/**
 * EduCanvas Secure Authentication Login Portal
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
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        try {
            if ($role === 'faculty') {
                // Fetch Faculty
                $stmt = $pdo->prepare("SELECT * FROM faculty WHERE femail = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    // Start Session
                    $_SESSION['user_id'] = $user['fid'];
                    $_SESSION['user_name'] = $user['fname'];
                    $_SESSION['user_email'] = $user['femail'];
                    $_SESSION['role'] = 'faculty';
                    
                    $success = "Login successful! Welcome Back...";
                    header("refresh:1; url=../faculty/dashboard.php");
                } else {
                    $error = "Invalid email or password.";
                }
            } else {
                // Fetch Student
                $stmt = $pdo->prepare("SELECT * FROM student WHERE semail = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    // Start Session
                    $_SESSION['user_id'] = $user['sid'];
                    $_SESSION['user_name'] = $user['sname'];
                    $_SESSION['user_email'] = $user['semail'];
                    $_SESSION['role'] = 'student';
                    
                    $success = "Login successful! Loading dashboard...";
                    header("refresh:1; url=../student/dashboard.php");
                } else {
                    $error = "Invalid email or password.";
                }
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
    <title>Login - EduCanvas</title>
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
                <h1 class="auth-title">Welcome</h1>
                <p class="auth-subtitle">Sign in to your EduCanvas account</p>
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
            
            <!-- Login Form -->
            <form action="login.php" method="POST" class="auth-form" id="login-form">
                <!-- Hidden role field to submit role state -->
                <input type="hidden" name="role" id="role-field" value="student">
                
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="john@student.edu" required autocomplete="email">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 15px; padding: 14px;">Sign In</button>
            </form>
            
            <div class="auth-footer">
                Don't have an account yet? <a href="signup.php">Register here</a>
                <div style="margin-top: 25px; font-size: 0.8rem; line-height: 1.6; background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.06); padding: 12px; border-radius: 12px;">
                    <span style="color: #94a3b8; font-weight: 600; display: block; margin-bottom: 4px;">🎯 Demo Credentials (password123):</span>
                    Student: <code style="color: #818cf8;">john@student.edu</code><br>
                    Faculty: <code style="color: #34d399;">sarah@educanvas.edu</code>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Role Switch JS UI Accents -->
    <script>
        document.querySelectorAll('.role-btn').forEach(button => {
            button.addEventListener('click', function() {
                // Deactivate current active button
                document.querySelector('.role-btn.active').classList.remove('active');
                
                // Activate clicked button
                this.classList.add('active');
                
                const targetRole = this.getAttribute('data-target');
                document.getElementById('role-field').value = targetRole;
                
                const emailInput = document.getElementById('email');
                
                if (targetRole === 'faculty') {
                    emailInput.placeholder = 'sarah@educanvas.edu';
                    
                    // Adjust dynamic CSS variables for theme cues
                    document.documentElement.style.setProperty('--auth-accent', '#10b981');
                    document.documentElement.style.setProperty('--auth-glow', 'rgba(16, 185, 129, 0.15)');
                } else {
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
