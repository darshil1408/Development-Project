<?php
/**
 * EduCanvas Premium Student Dashboard
 */
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Secure Route Check: Only students allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$studentId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Course Self-Enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_course'])) {
    $code = isset($_POST['enrollment_code']) ? strtoupper(trim($_POST['enrollment_code'])) : '';
    
    if (empty($code)) {
        $error = "Enrollment code cannot be empty.";
    } else {
        try {
            // Find Course
            $stmt = $pdo->prepare("SELECT cid, cname FROM course WHERE enrollment_code = ?");
            $stmt->execute([$code]);
            $course = $stmt->fetch();
            
            if (!$course) {
                $error = "Invalid enrollment code. Course not found.";
            } else {
                $courseId = $course['cid'];
                
                // Check if already enrolled
                $stmtCheck = $pdo->prepare("SELECT eid FROM enrollment WHERE cid = ? AND sid = ?");
                $stmtCheck->execute([$courseId, $studentId]);
                
                if ($stmtCheck->rowCount() > 0) {
                    $error = "You are already enrolled in '{$course['cname']}'.";
                } else {
                    // Enroll Student
                    $stmtEnroll = $pdo->prepare("INSERT INTO enrollment (cid, sid) VALUES (?, ?)");
                    $stmtEnroll->execute([$courseId, $studentId]);
                    $success = "Successfully enrolled in <strong>{$course['cname']}</strong>!";
                }
            }
        } catch (PDOException $e) {
            $error = "Failed to enroll: " . $e->getMessage();
        }
    }
}

// Fetch Student Stats & Data
try {
    // 1. Fetch Enrolled Courses
    $stmt = $pdo->prepare("
        SELECT c.*, f.fname as faculty_name 
        FROM course c 
        JOIN enrollment e ON c.cid = e.cid 
        JOIN faculty f ON c.fid = f.fid 
        WHERE e.sid = ? 
        ORDER BY e.enrolled_at DESC
    ");
    $stmt->execute([$studentId]);
    $courses = $stmt->fetchAll();
    
    // 2. Fetch Performance Percentage (Average marks obtained / max marks)
    $stmt = $pdo->prepare("
        SELECT AVG((sub.marks_obtained / a.amarks) * 100) 
        FROM assignment_submission sub 
        JOIN assignment a ON sub.aid = a.aid 
        WHERE sub.sid = ? AND sub.marks_obtained IS NOT NULL
    ");
    $stmt->execute([$studentId]);
    $avgGrade = $stmt->fetchColumn();
    $avgGrade = $avgGrade !== null ? round($avgGrade, 1) : null;
    
    // 3. Fetch To-Do List (Pending Assignments due in the future)
    $stmt = $pdo->prepare("
        SELECT a.aid, a.aname, a.duedate, c.cname 
        FROM assignment a 
        JOIN course c ON a.cid = c.cid 
        JOIN enrollment e ON c.cid = e.cid 
        WHERE e.sid = ? AND a.duedate > NOW() 
        AND a.aid NOT IN (SELECT aid FROM assignment_submission WHERE sid = ?)
        ORDER BY a.duedate ASC LIMIT 4
    ");
    $stmt->execute([$studentId, $studentId]);
    $todoAssignments = $stmt->fetchAll();
    
    // 4. Fetch To-Do List (Pending Quizzes due in the future)
    $stmt = $pdo->prepare("
        SELECT q.qid, q.qname, q.deadline, c.cname 
        FROM quiz q 
        JOIN course c ON q.cid = c.cid 
        JOIN enrollment e ON c.cid = e.cid 
        WHERE e.sid = ? AND q.deadline > NOW() 
        AND q.qid NOT IN (SELECT qid FROM quiz_submission WHERE sid = ?)
        ORDER BY q.deadline ASC LIMIT 4
    ");
    $stmt->execute([$studentId, $studentId]);
    $todoQuizzes = $stmt->fetchAll();
    
    // 5. Fetch recent Announcements
    $stmt = $pdo->prepare("
        SELECT ann.*, c.cname 
        FROM announcement ann 
        JOIN course c ON ann.cid = c.cid 
        JOIN enrollment e ON c.cid = e.cid 
        WHERE e.sid = ? 
        ORDER BY ann.created_at DESC LIMIT 3
    ");
    $stmt->execute([$studentId]);
    $announcements = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Failed to load dashboard data: " . $e->getMessage();
}

$pageTitle = "Student Dashboard";
require_once '../includes/header.php';
?>

<!-- Alerts -->
<?php if (!empty($error)): ?>
    <div class="glass-panel" style="border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.05); margin-bottom: 30px; color: #f87171;">
        <span><?= $error ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="glass-panel" style="border-color: rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.05); margin-bottom: 30px; color: #34d399;">
        <span><?= $success ?></span>
    </div>
<?php endif; ?>

<!-- Two Columns layout (Main Dashboard vs Right Deadline Sidebar) -->
<div class="grid-two-thirds">
    
    <!-- Left Main Column -->
    <div>
        <!-- Stats Card & Welcome Banner -->
        <div class="glass-panel" style="display: flex; justify-content: space-between; align-items: center; gap: 30px; padding: 30px; margin-bottom: 35px; min-height: 180px; flex-wrap: wrap;">
            <div>
                <h2 style="font-family: 'Outfit', sans-serif; font-size: 1.8rem; margin-bottom: 8px;">Welcome Back, <?= htmlspecialchars($userName) ?>!</h2>
                <p style="color: var(--text-secondary); max-width: 400px; margin-bottom: 0; font-size: 0.95rem;">Manage your enrolled courses, complete assignments, take timed quizzes, and check your visual academic scores.</p>
            </div>
            
            <!-- Beautiful Circular Progress SVG Grade Gauge -->
            <div style="text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                <div style="position: relative; width: 100px; height: 100px;">
                    <!-- SVG Progress Circle -->
                    <svg width="100" height="100" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="40" fill="none" stroke="rgba(255,255,255,0.03)" stroke-width="8"></circle>
                        <?php
                            $percentage = $avgGrade !== null ? $avgGrade : 0;
                            $strokeDash = 2 * pi() * 40; // ~251.3
                            $dashOffset = $strokeDash - ($percentage / 100) * $strokeDash;
                        ?>
                        <circle cx="50" cy="50" r="40" fill="none" stroke="var(--accent-primary)" stroke-width="8" 
                                stroke-dasharray="<?= $strokeDash ?>" stroke-dashoffset="<?= $dashOffset ?>"
                                stroke-linecap="round" transform="rotate(-90 50 50)" style="transition: stroke-dashoffset 1s ease-in-out;"></circle>
                    </svg>
                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.15rem; color: #ffffff;">
                        <?= $avgGrade !== null ? $avgGrade . '%' : 'N/A' ?>
                    </div>
                </div>
                <div style="font-size: 0.72rem; color: var(--text-secondary); font-weight: 600; text-transform: uppercase; margin-top: 10px; letter-spacing: 0.5px;">Average Grade</div>
            </div>
        </div>
        
        <!-- Join Course Form banner -->
        <div class="glass-panel" style="margin-bottom: 35px; padding: 20px 25px;">
            <h3 style="font-size: 1.1rem; font-family: 'Outfit', sans-serif; margin-bottom: 12px;">Enroll in a Course</h3>
            <form action="dashboard.php" method="POST" style="display: flex; gap: 15px;">
                <input type="text" name="enrollment_code" class="form-control" placeholder="Enter 6-character Course Code (e.g. CYBER4)" required style="flex: 1;" autocomplete="off">
                <button type="submit" name="join_course" class="btn btn-primary" style="padding: 0 25px;">Join Course</button>
            </form>
        </div>
        
        <!-- Enrolled Courses Grid -->
        <div style="margin-bottom: 35px;">
            <h2 style="font-family: 'Outfit', sans-serif; font-size: 1.4rem; margin-bottom: 20px;">My Enrolled Courses</h2>
            <?php if (count($courses) === 0): ?>
                <div class="glass-panel" style="text-align: center; padding: 45px; border-style: dashed; border-width: 2px;">
                    <p style="margin-bottom: 15px;">You aren't enrolled in any courses yet.</p>
                    <p style="font-size: 0.85rem; color: var(--text-muted);">Get a Course Code from your Instructor/Faculty and enter it in the box above to enroll!</p>
                </div>
            <?php else: ?>
                <div class="grid-cards" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
                    <?php foreach ($courses as $c): ?>
                        <div class="glass-panel clickable" onclick="window.location.href='course.php?cid=<?= $c['cid'] ?>'">
                            <div style="font-size: 0.72rem; color: var(--accent-primary); text-transform: uppercase; font-weight: 700; margin-bottom: 8px;">
                                <?= htmlspecialchars($c['credit']) ?> Credits
                            </div>
                            <h3 style="font-size: 1.15rem; font-family: 'Outfit', sans-serif; margin-bottom: 12px; min-height: 48px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($c['cname']) ?>
                            </h3>
                            <div style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                                <div style="width: 24px; height: 24px; background: rgba(255,255,255,0.05); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.65rem; color: #ffffff; font-weight: 700;">
                                    <?= strtoupper(substr($c['faculty_name'], 0, 1)) ?>
                                </div>
                                Instructor: <?= htmlspecialchars($c['faculty_name']) ?>
                            </div>
                            <div style="border-top: 1px solid var(--card-border); padding-top: 12px; display: flex; justify-content: flex-end;">
                                <a href="course.php?cid=<?= $c['cid'] ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.78rem;">Classroom &rarr;</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Announcements Feed -->
        <div>
            <h2 style="font-family: 'Outfit', sans-serif; font-size: 1.4rem; margin-bottom: 20px;">Recent Announcements</h2>
            <?php if (count($announcements) === 0): ?>
                <div class="glass-panel" style="text-align: center; padding: 30px;">
                    <p style="color: var(--text-muted); margin: 0;">No active announcements from your instructors.</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <?php foreach ($announcements as $ann): ?>
                        <div class="glass-panel">
                            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--card-border); padding-bottom: 8px; margin-bottom: 8px; align-items: center;">
                                <h4 style="font-size: 0.95rem; margin: 0; font-family: 'Outfit', sans-serif;">
                                    <?= htmlspecialchars($ann['title']) ?> 
                                    <span style="color: var(--text-muted); font-weight: 400; font-size: 0.8rem; margin-left: 10px;">in <?= htmlspecialchars($ann['cname']) ?></span>
                                </h4>
                                <span style="font-size: 0.75rem; color: var(--text-secondary);"><?= date('M d, Y', strtotime($ann['created_at'])) ?></span>
                            </div>
                            <p style="margin: 0; font-size: 0.88rem; color: var(--text-primary); line-height: 1.5; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($ann['content']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Right Sidebar Column (To-Do & Deadlines) -->
    <div>
        <div class="glass-panel" style="padding: 24px; position: sticky; top: 40px;">
            <h3 style="font-family: 'Outfit', sans-serif; font-size: 1.2rem; border-bottom: 1px solid var(--card-border); padding-bottom: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                My To-Do List
            </h3>
            
            <!-- Assignments To-Do -->
            <div style="margin-bottom: 30px;">
                <h4 style="font-size: 0.82rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 15px; letter-spacing: 0.5px;">Pending Assignments</h4>
                <?php if (count($todoAssignments) === 0): ?>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0;">🎉 All assignments completed!</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($todoAssignments as $t): ?>
                            <div style="background: rgba(255,255,255,0.01); border-left: 3px solid var(--accent-primary); border-radius: 4px; padding: 10px 12px; transition: var(--transition-smooth);" class="glass-panel">
                                <a href="course.php?cid=1" style="text-decoration: none; color: inherit;">
                                    <div style="font-size: 0.85rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($t['aname']) ?></div>
                                    <div style="font-size: 0.72rem; color: var(--text-secondary); margin-top: 4px;"><?= htmlspecialchars($t['cname']) ?></div>
                                    <div style="font-size: 0.72rem; color: var(--accent-danger); font-weight: 600; margin-top: 6px; display: flex; align-items: center; gap: 4px;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                                        Due <?= date('M d, h:i A', strtotime($t['duedate'])) ?>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Quizzes To-Do -->
            <div>
                <h4 style="font-size: 0.82rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 15px; letter-spacing: 0.5px;">Upcoming Quizzes</h4>
                <?php if (count($todoQuizzes) === 0): ?>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0;">🎉 No pending quizzes left!</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($todoQuizzes as $q): ?>
                            <div style="background: rgba(255,255,255,0.01); border-left: 3px solid #06b6d4; border-radius: 4px; padding: 10px 12px; transition: var(--transition-smooth);" class="glass-panel">
                                <a href="course.php?cid=1" style="text-decoration: none; color: inherit;">
                                    <div style="font-size: 0.85rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($q['qname']) ?></div>
                                    <div style="font-size: 0.72rem; color: var(--text-secondary); margin-top: 4px;"><?= htmlspecialchars($q['cname']) ?></div>
                                    <div style="font-size: 0.72rem; color: #06b6d4; font-weight: 600; margin-top: 6px; display: flex; align-items: center; gap: 4px;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                                        Closes <?= date('M d, h:i A', strtotime($q['deadline'])) ?>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
        </div>
    </div>
    
</div>

<?php require_once '../includes/footer.php'; ?>
