<?php
/**
 * EduCanvas Premium Student Course Hub
 */
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only students allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../auth/login.php");
    exit();
}

$studentId = $_SESSION['user_id'];
$courseId = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;

// Verify Course Enrollment
try {
    $stmt = $pdo->prepare("
        SELECT c.*, f.fname as faculty_name 
        FROM course c 
        JOIN enrollment e ON c.cid = e.cid 
        JOIN faculty f ON c.fid = f.fid 
        WHERE c.cid = ? AND e.sid = ?
    ");
    $stmt->execute([$courseId, $studentId]);
    $course = $stmt->fetch();
    
    if (!$course) {
        // Not enrolled or course doesn't exist
        header("Location: dashboard.php");
        exit();
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$error = '';
$success = '';

// Fetch Course contents
try {
    // 1. Announcements
    $stmt = $pdo->prepare("SELECT * FROM announcement WHERE cid = ? ORDER BY created_at DESC");
    $stmt->execute([$courseId]);
    $announcements = $stmt->fetchAll();
    
    // 2. Assignments & submission details
    $stmt = $pdo->prepare("
        SELECT a.*, asub.asid, asub.submitted_at, asub.marks_obtained, asub.feedback
        FROM assignment a
        LEFT JOIN assignment_submission asub ON a.aid = asub.aid AND asub.sid = ?
        WHERE a.cid = ?
        ORDER BY a.duedate ASC
    ");
    $stmt->execute([$studentId, $courseId]);
    $assignments = $stmt->fetchAll();
    
    // 3. Quizzes & submission details
    $stmt = $pdo->prepare("
        SELECT q.*, qsub.qsid, qsub.submitted_at, qsub.score,
        (SELECT COUNT(*) FROM quiz_question WHERE qid = q.qid) as questions_count
        FROM quiz q
        LEFT JOIN quiz_submission qsub ON q.qid = qsub.qid AND qsub.sid = ?
        WHERE q.cid = ?
        ORDER BY q.deadline ASC
    ");
    $stmt->execute([$studentId, $courseId]);
    $quizzes = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Failed to load class information: " . $e->getMessage();
}

$pageTitle = $course['cname'];
require_once '../includes/header.php';
?>

<!-- Classroom Title Banner -->
<div class="glass-panel" style="display: flex; justify-content: space-between; align-items: center; padding: 25px; margin-bottom: 35px;">
    <div>
        <span style="font-size: 0.82rem; color: var(--accent-primary); text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Student Classroom</span>
        <h1 style="margin: 4px 0 0 0; font-size: 1.8rem; font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($course['cname']) ?></h1>
        <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 5px; display: flex; align-items: center; gap: 6px;">
            Instructor: <strong><?= htmlspecialchars($course['faculty_name']) ?></strong>
        </div>
    </div>
    
    <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--card-border); border-radius: 12px; padding: 12px 20px; text-align: center;">
        <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Credits</div>
        <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.15rem; color: #ffffff; margin-top: 2px;"><?= htmlspecialchars($course['credit']) ?> Credits</div>
    </div>
</div>

<!-- Tabs Navigation Header -->
<div class="glass-panel" style="padding: 10px; display: flex; gap: 10px; margin-bottom: 30px; border-radius: 14px;">
    <button class="btn btn-secondary tab-trigger active" data-tab="announcements" style="flex: 1; border: none;">Class Announcements</button>
    <button class="btn btn-secondary tab-trigger" data-tab="assignments" style="flex: 1; border: none;">Assignments</button>
    <button class="btn btn-secondary tab-trigger" data-tab="quizzes" style="flex: 1; border: none;">Timed Quizzes</button>
</div>

<!-- -------------------------------------------------------- -->
<!-- TAB: ANNOUNCEMENTS -->
<!-- -------------------------------------------------------- -->
<div class="tab-content active" id="tab-announcements">
    <h2 style="margin-bottom: 25px; font-size: 1.3rem;">Class Announcements</h2>
    
    <?php if (count($announcements) === 0): ?>
        <div class="glass-panel" style="text-align: center; padding: 40px;">
            <p style="color: var(--text-muted); margin: 0;">No active announcements from your instructor.</p>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($announcements as $ann): ?>
                <div class="glass-panel">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--card-border); padding-bottom: 12px; margin-bottom: 12px;">
                        <h3 style="font-size: 1.15rem; margin: 0; font-family: 'Outfit', sans-serif; color: #ffffff;"><?= htmlspecialchars($ann['title']) ?></h3>
                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><?= date('M d, Y - h:i A', strtotime($ann['created_at'])) ?></span>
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
    <h2 style="margin-bottom: 25px; font-size: 1.3rem;">Assignments Dashboard</h2>
    
    <?php if (count($assignments) === 0): ?>
        <div class="glass-panel" style="text-align: center; padding: 40px;">
            <p style="color: var(--text-muted); margin: 0;">No assignments posted for this course yet.</p>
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
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <!-- Submission Status Indicator -->
                        <?php if ($a['asid'] === null): ?>
                            <!-- NOT SUBMITTED -->
                            <?php if (strtotime($a['closedate']) < time()): ?>
                                <span style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; border-radius: 8px; padding: 6px 15px; font-size: 0.8rem; font-weight: 600;">Missed / Closed</span>
                            <?php else: ?>
                                <a href="submit_assignment.php?aid=<?= $a['aid'] ?>" class="btn btn-primary" style="padding: 10px 20px; font-size: 0.85rem;">Submit Assignment</a>
                            <?php endif; ?>
                            
                        <?php elseif ($a['marks_obtained'] === null): ?>
                            <!-- SUBMITTED - PENDING GRADE -->
                            <div style="text-align: right; display: flex; flex-direction: column; gap: 4px;">
                                <span style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); color: var(--accent-warning); border-radius: 8px; padding: 6px 15px; font-size: 0.8rem; font-weight: 600; display: inline-block;">Submitted (Pending Grade)</span>
                                <a href="submit_assignment.php?aid=<?= $a['aid'] ?>" style="font-size: 0.72rem; color: var(--text-secondary); text-decoration: underline; margin-right: 6px;">Resubmit Upload</a>
                            </div>
                            
                        <?php else: ?>
                            <!-- GRADED -->
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: var(--accent-success); border-radius: 8px; padding: 6px 15px; text-align: center;">
                                    <div style="font-size: 0.65rem; text-transform: uppercase; font-weight: 700;">Score</div>
                                    <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 0.95rem;"><?= $a['marks_obtained'] ?> / <?= $a['amarks'] ?></div>
                                </div>
                                
                                <?php if (!empty($a['feedback'])): ?>
                                    <button class="btn btn-secondary" style="padding: 8px 14px; font-size: 0.8rem;" 
                                            onclick="showFeedbackModal('<?= htmlspecialchars(addslashes($a['aname'])) ?>', '<?= htmlspecialchars(addslashes($a['marks_obtained'])) ?>', '<?= htmlspecialchars(addslashes($a['amarks'])) ?>', '<?= htmlspecialchars(addslashes($a['feedback'])) ?>')">
                                        Feedback
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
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
    <h2 style="margin-bottom: 25px; font-size: 1.3rem;">Timed Timetable Quizzes</h2>
    
    <?php if (count($quizzes) === 0): ?>
        <div class="glass-panel" style="text-align: center; padding: 40px;">
            <p style="color: var(--text-muted); margin: 0;">No active quizzes for this course.</p>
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
                        <?php if ($q['qsid'] !== null): ?>
                            <!-- COMPLETED -->
                            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: var(--accent-success); border-radius: 8px; padding: 8px 18px; text-align: center;">
                                <div style="font-size: 0.65rem; text-transform: uppercase; font-weight: 700;">My Score</div>
                                <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1rem;"><?= $q['score'] ?> / <?= $q['qmarks'] ?></div>
                            </div>
                        <?php else: ?>
                            <!-- NOT ATTEMPTED -->
                            <?php if (strtotime($q['deadline']) < time()): ?>
                                <span style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; border-radius: 8px; padding: 8px 18px; font-size: 0.85rem; font-weight: 600;">Missed / Closed</span>
                            <?php elseif ($q['questions_count'] === 0): ?>
                                <span style="color: var(--text-muted); font-size: 0.85rem;">Questions Pending</span>
                            <?php else: ?>
                                <a href="take_quiz.php?qid=<?= $q['qid'] ?>" class="btn btn-primary" style="padding: 10px 20px; font-size: 0.85rem;">Take Timed Quiz</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: View Instructor Feedback -->
<div class="modal-overlay" id="feedbackModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="feedback-assignment-name">Assignment Feedback</h3>
            <button class="modal-close" onclick="closeFeedbackModal()">&times;</button>
        </div>
        <div style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 0.9rem; color: var(--text-secondary);">Marks Obtained:</span>
            <strong id="feedback-score" style="font-size: 1.1rem; color: var(--accent-success);">0 / 0</strong>
        </div>
        <div style="background: rgba(0, 0, 0, 0.2); border: 1px solid var(--card-border); padding: 20px; border-radius: 10px;">
            <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 8px;">Faculty Comments</div>
            <p id="feedback-text" style="margin: 0; white-space: pre-wrap; font-size: 0.95rem; line-height: 1.6; color: var(--text-primary);"></p>
        </div>
        <div style="display: flex; justify-content: flex-end; margin-top: 25px;">
            <button class="btn btn-secondary" onclick="closeFeedbackModal()">Close</button>
        </div>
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
    
    // Feedback Modal Handlers
    function showFeedbackModal(name, score, maxScore, text) {
        document.getElementById('feedback-assignment-name').textContent = "Feedback for: " + name;
        document.getElementById('feedback-score').textContent = score + " / " + maxScore;
        document.getElementById('feedback-text').textContent = text;
        document.getElementById('feedbackModal').classList.add('active');
    }
    
    function closeFeedbackModal() {
        document.getElementById('feedbackModal').classList.remove('active');
    }
    
    // Close modal on escape or overlay click
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('feedbackModal');
        if (event.target === modal) {
            closeFeedbackModal();
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>
