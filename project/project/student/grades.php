<?php
/**
 * EduCanvas Premium Student Grades Center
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
$error = '';

try {
    // 1. Fetch all enrolled courses
    $stmtCourses = $pdo->prepare("
        SELECT c.*, f.fname as faculty_name 
        FROM course c 
        JOIN enrollment e ON c.cid = e.cid 
        JOIN faculty f ON c.fid = f.fid 
        WHERE e.sid = ?
        ORDER BY c.cname ASC
    ");
    $stmtCourses->execute([$studentId]);
    $coursesList = $stmtCourses->fetchAll();
    
    // For each course, we will fetch assignments and quizzes grades inside the rendering loop.
    
} catch (PDOException $e) {
    $error = "Failed to load grade records: " . $e->getMessage();
}

$pageTitle = "My Grades & Progress";
require_once '../includes/header.php';
?>

<!-- Title Banner -->
<div style="margin-bottom: 30px;">
    <h1 style="font-family: 'Outfit', sans-serif; font-size: 1.8rem; margin: 0;">My Grades & Progress</h1>
    <p style="color: var(--text-secondary); margin-top: 5px; font-size: 0.9rem;">View complete score breakdown, evaluation reports, and faculty feedback across all enrolled classes.</p>
</div>

<!-- Alerts -->
<?php if (!empty($error)): ?>
    <div class="glass-panel" style="border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.05); margin-bottom: 25px; color: #f87171;">
        <span><?= $error ?></span>
    </div>
<?php endif; ?>

<!-- Course Grades Accordion List -->
<?php if (count($coursesList) === 0): ?>
    <div class="glass-panel" style="text-align: center; padding: 50px 30px; border-style: dashed; border-width: 2px;">
        <p style="color: var(--text-muted); margin: 0;">You aren't enrolled in any courses yet, so there are no grades to display.</p>
    </div>
<?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 25px;">
        <?php foreach ($coursesList as $c): ?>
            <?php
            // Fetch Course Specific Grades
            try {
                // Assignments Grades
                $stmtA = $pdo->prepare("
                    SELECT a.aname, a.amarks, sub.marks_obtained, sub.feedback, sub.submitted_at
                    FROM assignment a
                    LEFT JOIN assignment_submission sub ON a.aid = sub.aid AND sub.sid = ?
                    WHERE a.cid = ?
                    ORDER BY a.duedate ASC
                ");
                $stmtA->execute([$studentId, $c['cid']]);
                $courseAssignments = $stmtA->fetchAll();
                
                // Quizzes Grades
                $stmtQ = $pdo->prepare("
                    SELECT q.qname, q.qmarks, sub.score, sub.submitted_at
                    FROM quiz q
                    LEFT JOIN quiz_submission sub ON q.qid = sub.qid AND sub.sid = ?
                    WHERE q.cid = ?
                    ORDER BY q.deadline ASC
                ");
                $stmtQ->execute([$studentId, $c['cid']]);
                $courseQuizzes = $stmtQ->fetchAll();
                
                // Calculate Overall Grade
                $totalMaxPoints = 0;
                $totalScoredPoints = 0;
                
                foreach ($courseAssignments as $a) {
                    if ($a['marks_obtained'] !== null) {
                        $totalScoredPoints += $a['marks_obtained'];
                        $totalMaxPoints += $a['amarks'];
                    }
                }
                foreach ($courseQuizzes as $q) {
                    if ($q['score'] !== null) {
                        $totalScoredPoints += $q['score'];
                        $totalMaxPoints += $q['qmarks'];
                    }
                }
                
                $courseAvg = $totalMaxPoints > 0 ? round(($totalScoredPoints / $totalMaxPoints) * 100, 1) : null;
                
            } catch (PDOException $ex) {
                die("Query failed: " . $ex->getMessage());
            }
            ?>
            
            <!-- Individual Course Accordion Panel -->
            <div class="glass-panel" style="padding: 25px;">
                <!-- Accordion Header -->
                <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer; flex-wrap: wrap; gap: 20px;" onclick="toggleCourseGrade(<?= $c['cid'] ?>)">
                    <div>
                        <span style="font-size: 0.72rem; color: var(--accent-primary); text-transform: uppercase; font-weight: 700;"><?= htmlspecialchars($c['credit']) ?> Credits | Instructor: <?= htmlspecialchars($c['faculty_name']) ?></span>
                        <h3 style="font-family: 'Outfit', sans-serif; font-size: 1.3rem; margin: 4px 0 0 0; color: #ffffff;"><?= htmlspecialchars($c['cname']) ?></h3>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 25px;">
                        <div style="text-align: right;">
                            <div style="font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Overall Class Grade</div>
                            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.4rem; color: <?= $courseAvg !== null ? 'var(--accent-success)' : 'var(--text-muted)' ?>; margin-top: 2px;">
                                <?= $courseAvg !== null ? $courseAvg . '%' : 'Unmarked' ?>
                            </div>
                        </div>
                        <span style="font-size: 1.3rem; color: var(--text-secondary); transition: transform 0.3s;" id="chevron-<?= $c['cid'] ?>">&#9662;</span>
                    </div>
                </div>
                
                <!-- Accordion Content Container -->
                <div id="grade-details-<?= $c['cid'] ?>" style="display: none; border-top: 1px solid var(--card-border); padding-top: 20px; margin-top: 20px;">
                    <!-- Sub-heading Assignments -->
                    <h4 style="font-family: 'Outfit', sans-serif; font-size: 1rem; border-bottom: 1px dashed rgba(255,255,255,0.06); padding-bottom: 8px; margin-bottom: 15px; color: var(--accent-primary);">Assignments Grades</h4>
                    <?php if (count($courseAssignments) === 0): ?>
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 20px;">No assignments scheduled.</p>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 25px;">
                            <?php foreach ($courseAssignments as $a): ?>
                                <div style="background: rgba(255,255,255,0.01); border: 1px solid var(--card-border); border-radius: 8px; padding: 12px 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                                    <div>
                                        <div style="font-size: 0.9rem; font-weight: 600; color: #ffffff;"><?= htmlspecialchars($a['aname']) ?></div>
                                        <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 4px;">
                                            <?= $a['submitted_at'] ? 'Submitted: ' . date('M d, Y', strtotime($a['submitted_at'])) : '<span style="color:#f87171;">Not Submitted</span>' ?>
                                        </div>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <div style="text-align: center; min-width: 80px;">
                                            <div style="font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase;">Marks</div>
                                            <strong style="font-size: 0.92rem; color: <?= $a['marks_obtained'] !== null ? 'var(--accent-success)' : '#ffffff' ?>;">
                                                <?= $a['marks_obtained'] !== null ? $a['marks_obtained'] : '--' ?> <span style="font-weight:400; color:var(--text-secondary);">/ <?= $a['amarks'] ?></span>
                                            </strong>
                                        </div>
                                        <?php if (!empty($a['feedback'])): ?>
                                            <button class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.78rem;" 
                                                    onclick="showFeedback('<?= htmlspecialchars(addslashes($a['aname'])) ?>', '<?= htmlspecialchars(addslashes($a['marks_obtained'])) ?>', '<?= htmlspecialchars(addslashes($a['amarks'])) ?>', '<?= htmlspecialchars(addslashes($a['feedback'])) ?>')">
                                                Feedback
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Sub-heading Quizzes -->
                    <h4 style="font-family: 'Outfit', sans-serif; font-size: 1rem; border-bottom: 1px dashed rgba(255,255,255,0.06); padding-bottom: 8px; margin-bottom: 15px; color: #06b6d4;">Timed Quizzes Grades</h4>
                    <?php if (count($courseQuizzes) === 0): ?>
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0;">No timed quizzes scheduled.</p>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <?php foreach ($courseQuizzes as $q): ?>
                                <div style="background: rgba(255,255,255,0.01); border: 1px solid var(--card-border); border-radius: 8px; padding: 12px 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                                    <div>
                                        <div style="font-size: 0.9rem; font-weight: 600; color: #ffffff;"><?= htmlspecialchars($q['qname']) ?></div>
                                        <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 4px;">
                                            <?= $q['submitted_at'] ? 'Attempted: ' . date('M d, Y', strtotime($q['submitted_at'])) : '<span style="color:#f87171;">Unattempted</span>' ?>
                                        </div>
                                    </div>
                                    <div style="text-align: center; min-width: 80px;">
                                        <div style="font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase;">Marks</div>
                                        <strong style="font-size: 0.92rem; color: <?= $q['score'] !== null ? 'var(--accent-success)' : '#ffffff' ?>;">
                                            <?= $q['score'] !== null ? $q['score'] : '--' ?> <span style="font-weight:400; color:var(--text-secondary);">/ <?= $q['qmarks'] ?></span>
                                        </strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal: View Instructors Feedback Details -->
<div class="modal-overlay" id="fbModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="fb-assignment-name">Feedback</h3>
            <button class="modal-close" onclick="closeFb()">&times;</button>
        </div>
        <div style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 0.9rem; color: var(--text-secondary);">Assignment Score:</span>
            <strong id="fb-score" style="font-size: 1.1rem; color: var(--accent-success);">0 / 0</strong>
        </div>
        <div style="background: rgba(0, 0, 0, 0.2); border: 1px solid var(--card-border); padding: 20px; border-radius: 10px;">
            <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 8px;">Faculty Comment Remarks</div>
            <p id="fb-text" style="margin: 0; white-space: pre-wrap; font-size: 0.95rem; line-height: 1.6; color: var(--text-primary);"></p>
        </div>
        <div style="display: flex; justify-content: flex-end; margin-top: 25px;">
            <button class="btn btn-secondary" onclick="closeFb()">Close</button>
        </div>
    </div>
</div>

<!-- Interactive Collapse JS Scripts -->
<script>
    function toggleCourseGrade(cid) {
        const details = document.getElementById('grade-details-' + cid);
        const chevron = document.getElementById('chevron-' + cid);
        
        if (details.style.display === 'none') {
            details.style.display = 'block';
            details.style.animation = "accordionSlide 0.35s ease forwards";
            chevron.style.transform = "rotate(180deg)";
        } else {
            details.style.display = 'none';
            chevron.style.transform = "rotate(0deg)";
        }
    }
    
    // Feedback overlay hooks
    function showFeedback(name, score, maxScore, text) {
        document.getElementById('fb-assignment-name').textContent = "Feedback: " + name;
        document.getElementById('fb-score').textContent = score + " / " + maxScore;
        document.getElementById('fb-text').textContent = text;
        document.getElementById('fbModal').classList.add('active');
    }
    
    function closeFb() {
        document.getElementById('fbModal').classList.remove('active');
    }
    
    // Close modal on escape or overlay click
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('fbModal');
        if (event.target === modal) {
            closeFb();
        }
    });
</script>

<style>
    @keyframes accordionSlide {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<?php require_once '../includes/footer.php'; ?>
