<?php
/**
 * EduCanvas Premium Faculty Course Control Panel
 */
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only faculty allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../auth/login.php");
    exit();
}

$facultyId = $_SESSION['user_id'];
$courseId = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;

// Verify Course ownership
try {
    $stmt = $pdo->prepare("SELECT * FROM course WHERE cid = ? AND fid = ?");
    $stmt->execute([$courseId, $facultyId]);
    $course = $stmt->fetch();
    
    if (!$course) {
        // Course doesn't exist or doesn't belong to this faculty
        header("Location: dashboard.php");
        exit();
    }
    
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$error = '';
$success = '';

// Handle Announcement Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_announcement'])) {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    
    if (empty($title) || empty($content)) {
        $error = "Announcement title and content are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO announcement (cid, title, content) VALUES (?, ?, ?)");
            $stmt->execute([$courseId, $title, $content]);
            $success = "Announcement posted successfully!";
        } catch (PDOException $e) {
            $error = "Failed to post announcement: " . $e->getMessage();
        }
    }
}

// Fetch lists
try {
    // 1. Enrolled Students
    $stmt = $pdo->prepare("SELECT s.* FROM student s JOIN enrollment e ON s.sid = e.sid WHERE e.cid = ? ORDER BY s.sname ASC");
    $stmt->execute([$courseId]);
    $students = $stmt->fetchAll();
    
    // 2. Announcements
    $stmt = $pdo->prepare("SELECT * FROM announcement WHERE cid = ? ORDER BY created_at DESC");
    $stmt->execute([$courseId]);
    $announcements = $stmt->fetchAll();
    
    // 3. Assignments (with submission counts)
    $stmt = $pdo->prepare("
        SELECT a.*, 
        (SELECT COUNT(*) FROM assignment_submission WHERE aid = a.aid) as submissions_count,
        (SELECT COUNT(*) FROM assignment_submission WHERE aid = a.aid AND marks_obtained IS NULL) as pending_grading_count
        FROM assignment a WHERE a.cid = ? ORDER BY a.created_at DESC
    ");
    $stmt->execute([$courseId]);
    $assignments = $stmt->fetchAll();
    
    // 4. Quizzes (with question counts and attempts count)
    $stmt = $pdo->prepare("
        SELECT q.*, 
        (SELECT COUNT(*) FROM quiz_question WHERE qid = q.qid) as questions_count,
        (SELECT COUNT(*) FROM quiz_submission WHERE qid = q.qid) as attempts_count
        FROM quiz q WHERE q.cid = ? ORDER BY q.created_at DESC
    ");
    $stmt->execute([$courseId]);
    $quizzes = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Failed to load course details: " . $e->getMessage();
}

$pageTitle = $course['cname'];
require_once '../includes/header.php';
?>

<!-- Course Meta Banner -->
<div class="glass-panel" style="display: flex; justify-content: space-between; align-items: center; padding: 25px; margin-bottom: 35px;">
    <div>
        <span style="font-size: 0.82rem; color: var(--accent-primary); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Active Course Hub</span>
        <h1 style="margin: 4px 0 0 0; font-size: 1.8rem; font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($course['cname']) ?></h1>
    </div>
    
    <div style="display: flex; gap: 20px;">
        <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--card-border); border-radius: 12px; padding: 12px 20px; text-align: center;">
            <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Enrollment Code</div>
            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.15rem; color: #ffffff; letter-spacing: 0.5px; margin-top: 2px;"><?= htmlspecialchars($course['enrollment_code']) ?></div>
        </div>
        <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--card-border); border-radius: 12px; padding: 12px 20px; text-align: center;">
            <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Credits</div>
            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.15rem; color: #ffffff; margin-top: 2px;"><?= htmlspecialchars($course['credit']) ?> Credits</div>
        </div>
    </div>
</div>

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

<!-- Tabs Navigation Header -->
<div class="glass-panel" style="padding: 10px; display: flex; gap: 10px; margin-bottom: 30px; border-radius: 14px;">
    <button class="btn btn-secondary tab-trigger active" data-tab="announcements" style="flex: 1; border: none;">Announcements</button>
    <button class="btn btn-secondary tab-trigger" data-tab="assignments" style="flex: 1; border: none;">Assignments</button>
    <button class="btn btn-secondary tab-trigger" data-tab="quizzes" style="flex: 1; border: none;">Quizzes</button>
    <button class="btn btn-secondary tab-trigger" data-tab="students" style="flex: 1; border: none;">Enrolled Students (<?= count($students) ?>)</button>
</div>

<!-- -------------------------------------------------------- -->
<!-- TAB: ANNOUNCEMENTS -->
<!-- -------------------------------------------------------- -->
<div class="tab-content active" id="tab-announcements">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="margin: 0; font-size: 1.3rem;">Class Announcements</h2>
        <button class="btn btn-primary" onclick="openAnnModal()">Post New Announcement</button>
    </div>
    
    <?php if (count($announcements) === 0): ?>
        <div class="glass-panel" style="text-align: center; padding: 50px 30px; border-style: dashed; border-width: 2px;">
            <p style="margin-bottom: 15px;">No announcements posted yet for this class.</p>
            <button class="btn btn-secondary" onclick="openAnnModal()">Post Announcement</button>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($announcements as $ann): ?>
                <div class="glass-panel">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--card-border); padding-bottom: 12px; margin-bottom: 12px;">
                        <h3 style="font-size: 1.15rem; margin: 0; font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($ann['title']) ?></h3>
                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><?= date('F d, Y - h:i A', strtotime($ann['created_at'])) ?></span>
                    </div>
                    <p style="margin: 0; white-space: pre-wrap; font-size: 0.95rem; color: var(--text-primary);"><?= htmlspecialchars($ann['content']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- -------------------------------------------------------- -->
<!-- TAB: ASSIGNMENTS -->
<!-- -------------------------------------------------------- -->
<div class="tab-content" id="tab-assignments">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="margin: 0; font-size: 1.3rem;">Assignments Hub</h2>
        <a href="create_assignment.php?cid=<?= $courseId ?>" class="btn btn-primary">Create New Assignment</a>
    </div>
    
    <?php if (count($assignments) === 0): ?>
        <div class="glass-panel" style="text-align: center; padding: 50px 30px; border-style: dashed; border-width: 2px;">
            <p style="margin-bottom: 15px;">No assignments created yet.</p>
            <a href="create_assignment.php?cid=<?= $courseId ?>" class="btn btn-primary">Create First Assignment</a>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($assignments as $a): ?>
                <div class="glass-panel" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                    <div>
                        <h3 style="font-size: 1.15rem; margin: 0 0 8px 0; font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($a['aname']) ?></h3>
                        <div style="display: flex; flex-wrap: wrap; gap: 15px; font-size: 0.8rem; color: var(--text-secondary);">
                            <span>Max Marks: <strong style="color: #ffffff;"><?= $a['amarks'] ?></strong></span>
                            <span>Due Date: <strong style="color: #ffffff;"><?= date('M d, Y - h:i A', strtotime($a['duedate'])) ?></strong></span>
                            <?php if (strtotime($a['closedate']) < time()): ?>
                                <span style="color: var(--accent-danger); font-weight: 600;">Closed</span>
                            <?php else: ?>
                                <span style="color: var(--accent-success);">Open</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--card-border); border-radius: 8px; padding: 6px 15px; text-align: center;">
                            <div style="font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase;">Submissions</div>
                            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1rem; color: #ffffff;"><?= $a['submissions_count'] ?></div>
                        </div>
                        
                        <?php if ($a['pending_grading_count'] > 0): ?>
                            <div style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.2); border-radius: 8px; padding: 6px 15px; text-align: center;">
                                <div style="font-size: 0.65rem; color: var(--accent-warning); text-transform: uppercase;">Needs Grading</div>
                                <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1rem; color: var(--accent-warning);"><?= $a['pending_grading_count'] ?></div>
                            </div>
                        <?php endif; ?>
                        
                        <a href="gradebook.php?aid=<?= $a['aid'] ?>" class="btn btn-secondary" style="padding: 10px 16px;">View & Grade</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- -------------------------------------------------------- -->
<!-- TAB: QUIZZES -->
<!-- -------------------------------------------------------- -->
<div class="tab-content" id="tab-quizzes">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="margin: 0; font-size: 1.3rem;">Course Quizzes</h2>
        <a href="create_quiz.php?cid=<?= $courseId ?>" class="btn btn-primary">Create New Quiz</a>
    </div>
    
    <?php if (count($quizzes) === 0): ?>
        <div class="glass-panel" style="text-align: center; padding: 50px 30px; border-style: dashed; border-width: 2px;">
            <p style="margin-bottom: 15px;">No timed quizzes created yet.</p>
            <a href="create_quiz.php?cid=<?= $courseId ?>" class="btn btn-primary">Create First Quiz</a>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($quizzes as $q): ?>
                <div class="glass-panel" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                    <div>
                        <h3 style="font-size: 1.15rem; margin: 0 0 8px 0; font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($q['qname']) ?></h3>
                        <div style="display: flex; flex-wrap: wrap; gap: 15px; font-size: 0.8rem; color: var(--text-secondary);">
                            <span>Total Marks: <strong style="color: #ffffff;"><?= $q['qmarks'] ?></strong></span>
                            <span>MCQ Questions: <strong style="color: #ffffff;"><?= $q['questions_count'] ?></strong></span>
                            <span>Deadline: <strong style="color: #ffffff;"><?= date('M d, Y - h:i A', strtotime($q['deadline'])) ?></strong></span>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--card-border); border-radius: 8px; padding: 6px 15px; text-align: center;">
                            <div style="font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase;">Attempts</div>
                            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1rem; color: #ffffff;"><?= $q['attempts_count'] ?></div>
                        </div>
                        <a href="create_quiz.php?cid=<?= $courseId ?>&edit_qid=<?= $q['qid'] ?>" class="btn btn-secondary" style="padding: 10px 16px;">Add MCQs / Edit</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- -------------------------------------------------------- -->
<!-- TAB: ENROLLED STUDENTS -->
<!-- -------------------------------------------------------- -->
<div class="tab-content" id="tab-students">
    <h2 style="margin-bottom: 25px; font-size: 1.3rem;">Enrolled Students</h2>
    
    <?php if (count($students) === 0): ?>
        <div class="glass-panel" style="text-align: center; padding: 50px 30px; border-style: dashed; border-width: 2px;">
            <p>No students enrolled in this course yet.</p>
            <p style="font-size: 0.85rem; color: var(--text-muted);">Share the enrollment code: <strong><?= htmlspecialchars($course['enrollment_code']) ?></strong> with your students to let them join!</p>
        </div>
    <?php else: ?>
        <div class="glass-panel" style="padding: 0; overflow: hidden;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.95rem; text-align: left;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--card-border); background: rgba(0,0,0,0.2);">
                        <th style="padding: 16px 24px; font-family: 'Outfit', sans-serif;">Full Name</th>
                        <th style="padding: 16px 24px; font-family: 'Outfit', sans-serif;">Roll Number</th>
                        <th style="padding: 16px 24px; font-family: 'Outfit', sans-serif;">Email Address</th>
                        <th style="padding: 16px 24px; font-family: 'Outfit', sans-serif;">Enrolled Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.03); transition: var(--transition-smooth);">
                            <td style="padding: 16px 24px; font-weight: 500;"><?= htmlspecialchars($s['sname']) ?></td>
                            <td style="padding: 16px 24px;"><code style="color: var(--accent-primary); font-weight: 600;"><?= htmlspecialchars($s['roll']) ?></code></td>
                            <td style="padding: 16px 24px; color: var(--text-secondary);"><?= htmlspecialchars($s['semail']) ?></td>
                            <td style="padding: 16px 24px; color: var(--text-muted); font-size: 0.85rem;"><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Post Announcement -->
<div class="modal-overlay" id="postAnnModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Post Announcement</h3>
            <button class="modal-close" onclick="closeAnnModal()">&times;</button>
        </div>
        <form action="course.php?cid=<?= $courseId ?>" method="POST">
            <div class="form-group">
                <label class="form-label" for="title">Announcement Title</label>
                <input type="text" name="title" id="title" class="form-control" placeholder="e.g. Midterm Updates & Scope" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="content">Announcement Message</label>
                <textarea name="content" id="content" class="form-control" rows="6" placeholder="Type your message to the class here..." required></textarea>
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 15px; margin-top: 30px;">
                <button type="button" class="btn btn-secondary" onclick="closeAnnModal()">Cancel</button>
                <button type="submit" name="post_announcement" class="btn btn-primary">Post to Class</button>
            </div>
        </form>
    </div>
</div>

<style>
    /* Styling tab-contents */
    .tab-content {
        display: none;
        animation: fadeIn 0.4s ease forwards;
    }
    .tab-content.active {
        display: block;
    }
    
    .tab-trigger.active {
        background: var(--accent-gradient) !important;
        color: #ffffff !important;
        box-shadow: var(--glow-shadow);
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<!-- UI Scripts -->
<script>
    // Tab switching
    document.querySelectorAll('.tab-trigger').forEach(trigger => {
        trigger.addEventListener('click', function() {
            // Remove active class from buttons
            document.querySelectorAll('.tab-trigger.active').forEach(b => b.classList.remove('active'));
            // Add to clicked
            this.classList.add('active');
            
            // Hide all tab content
            document.querySelectorAll('.tab-content.active').forEach(c => c.classList.remove('active'));
            // Show target tab content
            const targetTab = this.getAttribute('data-tab');
            document.getElementById('tab-' + targetTab).classList.add('active');
        });
    });
    
    // Announcement Modal
    function openAnnModal() {
        document.getElementById('postAnnModal').classList.add('active');
    }
    function closeAnnModal() {
        document.getElementById('postAnnModal').classList.remove('active');
    }
    
    // Close modal on escape or overlay click
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('postAnnModal');
        if (event.target === modal) {
            closeAnnModal();
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>
