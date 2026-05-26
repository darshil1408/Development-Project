<?php
/**
 * EduCanvas Premium Faculty Gradebook Spreadsheet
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
$assignmentId = isset($_GET['aid']) ? (int)$_GET['aid'] : 0;

$error = '';
$success = '';

// Handle Grading Post Request (Traditional Fallback or AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_grade'])) {
    $subId = isset($_POST['asid']) ? (int)$_POST['asid'] : 0;
    $marks = isset($_POST['marks_obtained']) ? (int)$_POST['marks_obtained'] : 0;
    $feedback = isset($_POST['feedback']) ? trim($_POST['feedback']) : '';
    
    try {
        // Fetch Max Marks for validation
        $stmtMax = $pdo->prepare("
            SELECT a.amarks FROM assignment a 
            JOIN assignment_submission sub ON a.aid = sub.aid 
            WHERE sub.asid = ?
        ");
        $stmtMax->execute([$subId]);
        $maxMarks = $stmtMax->fetchColumn();
        
        if ($marks < 0 || $marks > $maxMarks) {
            $error = "Marks must be between 0 and Max Marks ({$maxMarks}).";
        } else {
            // Update grades
            $stmt = $pdo->prepare("
                UPDATE assignment_submission 
                SET marks_obtained = ?, feedback = ?, graded_at = CURRENT_TIMESTAMP 
                WHERE asid = ?
            ");
            $stmt->execute([$marks, $feedback, $subId]);
            $success = "Grade updated successfully!";
            
            // If AJAX call, output JSON instead of loading full HTML
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'message' => 'Grade updated!']);
                exit();
            }
        }
    } catch (PDOException $e) {
        $error = "Failed to submit grade: " . $e->getMessage();
    }
}

// View: Render Specific Assignment Gradebook
if ($assignmentId > 0) {
    try {
        // Fetch Assignment details and Course Ownership
        $stmt = $pdo->prepare("
            SELECT a.*, c.cname FROM assignment a 
            JOIN course c ON a.cid = c.cid 
            WHERE a.aid = ? AND c.fid = ?
        ");
        $stmt->execute([$assignmentId, $facultyId]);
        $assignment = $stmt->fetch();
        
        if (!$assignment) {
            header("Location: gradebook.php");
            exit();
        }
        
        // Fetch all enrolled students and their submissions
        $stmtStudents = $pdo->prepare("
            SELECT s.sid, s.sname, s.roll, s.semail,
            sub.asid, sub.file_path, sub.submission_text, sub.submitted_at, sub.marks_obtained, sub.feedback, sub.graded_at
            FROM student s
            JOIN enrollment e ON s.sid = e.sid
            LEFT JOIN assignment_submission sub ON sub.aid = ? AND sub.sid = s.sid
            WHERE e.cid = ?
            ORDER BY s.sname ASC
        ");
        $stmtStudents->execute([$assignmentId, $assignment['cid']]);
        $studentsList = $stmtStudents->fetchAll();
        
        // Calculate Statistics
        $submissionsCount = 0;
        $gradedCount = 0;
        $totalScores = 0;
        $highScore = 0;
        $lowScore = $assignment['amarks'];
        
        foreach ($studentsList as $st) {
            if ($st['asid'] !== null) {
                $submissionsCount++;
                if ($st['marks_obtained'] !== null) {
                    $gradedCount++;
                    $score = $st['marks_obtained'];
                    $totalScores += $score;
                    if ($score > $highScore) $highScore = $score;
                    if ($score < $lowScore) $lowScore = $score;
                }
            }
        }
        
        $avgScore = $gradedCount > 0 ? round($totalScores / $gradedCount, 1) : 0;
        $lowScore = $gradedCount > 0 ? $lowScore : 0;
        
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
    
    $pageTitle = "Gradebook: " . $assignment['aname'];
    $extraJs = ['../js/gradebook.js'];
    require_once '../includes/header.php';
    ?>
    
    <!-- Specific Assignment Gradebook Hub -->
    <div style="margin-bottom: 30px;">
        <a href="course.php?cid=<?= $assignment['cid'] ?>" style="color: var(--text-secondary); text-decoration: none; font-size: 0.9rem; display: flex; align-items: center; gap: 6px;">
            &larr; Back to <?= htmlspecialchars($assignment['cname']) ?>
        </a>
        <h1 style="font-family: 'Outfit', sans-serif; font-size: 1.8rem; margin-top: 10px;">Gradebook Spreadsheet</h1>
        <p style="color: var(--text-secondary); margin: 0; font-size: 0.9rem;">Evaluating: <strong><?= htmlspecialchars($assignment['aname']) ?></strong> | Max Points: <strong><?= $assignment['amarks'] ?></strong></p>
    </div>
    
    <!-- Stats Banner Panel -->
    <div class="grid-cards" style="grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
        <div class="glass-panel" style="padding: 15px 20px;">
            <div style="font-size: 0.68rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Submission Rate</div>
            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.5rem; margin-top: 2px;">
                <?= count($studentsList) > 0 ? round(($submissionsCount / count($studentsList)) * 100) : 0 ?>%
                <span style="font-size: 0.8rem; font-weight: 400; color: var(--text-secondary);"> (<?= $submissionsCount ?>/<?= count($studentsList) ?>)</span>
            </div>
        </div>
        <div class="glass-panel" style="padding: 15px 20px;">
            <div style="font-size: 0.68rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Average Score</div>
            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.5rem; color: var(--accent-primary); margin-top: 2px;"><?= $avgScore ?> <span style="font-size: 0.8rem; font-weight: 400; color: var(--text-secondary);">pts</span></div>
        </div>
        <div class="glass-panel" style="padding: 15px 20px;">
            <div style="font-size: 0.68rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Highest Score</div>
            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.5rem; color: var(--accent-success); margin-top: 2px;"><?= $highScore ?> <span style="font-size: 0.8rem; font-weight: 400; color: var(--text-secondary);">pts</span></div>
        </div>
        <div class="glass-panel" style="padding: 15px 20px;">
            <div style="font-size: 0.68rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Lowest Score</div>
            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.5rem; color: #ef4444; margin-top: 2px;"><?= $lowScore ?> <span style="font-size: 0.8rem; font-weight: 400; color: var(--text-secondary);">pts</span></div>
        </div>
    </div>
    
    <!-- Table Grid Spreadsheet -->
    <div class="glass-panel" style="padding: 0; overflow: hidden; margin-bottom: 40px;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.92rem; text-align: left;" id="gradebook-table">
            <thead>
                <tr style="border-bottom: 1px solid var(--card-border); background: rgba(0,0,0,0.2);">
                    <th style="padding: 16px 20px; font-family: 'Outfit', sans-serif;">Student Name</th>
                    <th style="padding: 16px 20px; font-family: 'Outfit', sans-serif;">Roll Number</th>
                    <th style="padding: 16px 20px; font-family: 'Outfit', sans-serif;">Submitted Date</th>
                    <th style="padding: 16px 20px; font-family: 'Outfit', sans-serif; text-align: center;">Attachment</th>
                    <th style="padding: 16px 20px; font-family: 'Outfit', sans-serif; text-align: center;">Grade Status</th>
                    <th style="padding: 16px 20px; font-family: 'Outfit', sans-serif; text-align: center;">Marks / <?= $assignment['amarks'] ?></th>
                    <th style="padding: 16px 20px; font-family: 'Outfit', sans-serif; text-align: center;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($studentsList) === 0): ?>
                    <tr>
                        <td colspan="7" style="padding: 30px; text-align: center; color: var(--text-secondary);">No students enrolled in this course yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($studentsList as $st): ?>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.03); transition: var(--transition-smooth);">
                            <td style="padding: 16px 20px; font-weight: 500;"><?= htmlspecialchars($st['sname']) ?></td>
                            <td style="padding: 16px 20px;"><code style="color: var(--accent-primary); font-weight: 600;"><?= htmlspecialchars($st['roll']) ?></code></td>
                            <td style="padding: 16px 20px; color: var(--text-secondary);">
                                <?= $st['asid'] !== null ? date('M d, Y - h:i A', strtotime($st['submitted_at'])) : '<span style="color: var(--text-muted);">Not Submitted</span>' ?>
                            </td>
                            <td style="padding: 16px 20px; text-align: center;">
                                <?php if ($st['file_path']): ?>
                                    <a href="<?= htmlspecialchars($st['file_path']) ?>" download style="color: #06b6d4; font-weight: 600; text-decoration: none; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 4px;">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                        Download File
                                    </a>
                                <?php else: ?>
                                    <span style="color: var(--text-muted);">None</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 16px 20px; text-align: center;">
                                <?php if ($st['asid'] === null): ?>
                                    <span style="color: var(--text-muted); font-size: 0.8rem; font-weight: 600;">Unsubmitted</span>
                                <?php elseif ($st['marks_obtained'] === null): ?>
                                    <span style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.2); color: var(--accent-warning); border-radius: 6px; padding: 4px 10px; font-size: 0.78rem; font-weight: 600;">Needs Grading</span>
                                <?php else: ?>
                                    <span style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.2); color: var(--accent-success); border-radius: 6px; padding: 4px 10px; font-size: 0.78rem; font-weight: 600;">Graded</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 16px 20px; text-align: center; font-weight: 700; font-family: 'Outfit', sans-serif;">
                                <?= $st['marks_obtained'] !== null ? $st['marks_obtained'] : '<span style="color: var(--text-muted); font-weight: 400;">--</span>' ?>
                            </td>
                            <td style="padding: 16px 20px; text-align: center;">
                                <?php if ($st['asid'] !== null): ?>
                                    <button class="btn btn-primary" style="padding: 6px 14px; font-size: 0.78rem;" 
                                            onclick="openGradingModal(<?= $st['asid'] ?>, '<?= htmlspecialchars(addslashes($st['sname'])) ?>', '<?= htmlspecialchars(addslashes($st['submission_text'])) ?>', '<?= htmlspecialchars(addslashes($st['marks_obtained'])) ?>', '<?= htmlspecialchars(addslashes($st['feedback'])) ?>', <?= $assignment['amarks'] ?>)">
                                        Grade Work
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-secondary" style="padding: 6px 14px; font-size: 0.78rem;" disabled>Grade</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Grading Drawer Modal Overlay -->
    <div class="modal-overlay" id="gradingModal">
        <div class="modal-content" style="max-width: 650px;">
            <div class="modal-header">
                <h3 class="modal-title" id="grading-modal-title">Grade Submission</h3>
                <button class="modal-close" onclick="closeGradingModal()">&times;</button>
            </div>
            
            <form id="gradingForm" onsubmit="submitGradingForm(event)">
                <input type="hidden" name="asid" id="modal-asid">
                <input type="hidden" name="submit_grade" value="1">
                
                <div style="background: rgba(0, 0, 0, 0.2); border: 1px solid var(--card-border); padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; max-height: 250px; overflow-y: auto;">
                    <div style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 8px;">Submitted Text Response</div>
                    <p id="modal-submission-text" style="margin: 0; white-space: pre-wrap; font-size: 0.9rem; line-height: 1.6; color: #ffffff;"></p>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="modal-marks">Score / Grade (Max: <span id="modal-max-label">100</span> pts)</label>
                    <input type="number" name="marks_obtained" id="modal-marks" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="modal-feedback">Faculty Comments / Feedback</label>
                    <textarea name="feedback" id="modal-feedback" class="form-control" rows="5" placeholder="Great job! Excellent analysis..."></textarea>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 15px; border-top: 1px solid var(--card-border); padding-top: 25px; margin-top: 15px;">
                    <button type="button" class="btn btn-secondary" onclick="closeGradingModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Grade</button>
                </div>
            </form>
        </div>
    </div>

    <?php
    require_once '../includes/footer.php';
    
} else {
    // View: List all Assignments that require grading
    try {
        $stmt = $pdo->prepare("
            SELECT a.*, c.cname,
            (SELECT COUNT(*) FROM assignment_submission WHERE aid = a.aid) as submissions_count,
            (SELECT COUNT(*) FROM assignment_submission WHERE aid = a.aid AND marks_obtained IS NULL) as pending_grading_count
            FROM assignment a
            JOIN course c ON a.cid = c.cid
            WHERE c.fid = ?
            ORDER BY a.duedate DESC
        ");
        $stmt->execute([$facultyId]);
        $allAssignments = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
    
    $pageTitle = "Faculty Gradebook Center";
    require_once '../includes/header.php';
    ?>
    
    <!-- Overall Assignments Center -->
    <div style="margin-bottom: 30px;">
        <h1 style="font-family: 'Outfit', sans-serif; font-size: 1.8rem;">Gradebook Management Center</h1>
        <p style="color: var(--text-secondary); margin: 0; font-size: 0.9rem;">Select an assignment below to evaluate student submissions and publish marks.</p>
    </div>
    
    <!-- Alerts -->
    <?php if (!empty($error)): ?>
        <div class="glass-panel" style="border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.05); margin-bottom: 25px; color: #f87171;">
            <span><?= $error ?></span>
        </div>
    <?php endif; ?>
    
    <!-- Grid -->
    <?php if (count($allAssignments) === 0): ?>
        <div class="glass-panel" style="text-align: center; padding: 60px 40px; border-style: dashed; border-width: 2px;">
            <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted); margin-bottom: 15px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            <h3 style="margin-bottom: 8px;">No assignments created yet</h3>
            <p style="margin-bottom: 0; color: var(--text-secondary);">Go to a course classroom dashboard to create and publish assignments first.</p>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($allAssignments as $as): ?>
                <div class="glass-panel" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                    <div>
                        <span style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;"><?= htmlspecialchars($as['cname']) ?></span>
                        <h3 style="font-size: 1.15rem; margin: 4px 0 8px 0; font-family: 'Outfit', sans-serif;"><?= htmlspecialchars($as['aname']) ?></h3>
                        <div style="display: flex; flex-wrap: wrap; gap: 15px; font-size: 0.8rem; color: var(--text-secondary);">
                            <span>Max Marks: <strong style="color: #ffffff;"><?= $as['amarks'] ?></strong></span>
                            <span>Due Date: <strong style="color: #ffffff;"><?= date('M d, Y - h:i A', strtotime($as['duedate'])) ?></strong></span>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--card-border); border-radius: 8px; padding: 8px 18px; text-align: center;">
                            <div style="font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase;">Submissions</div>
                            <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.05rem; color: #ffffff;"><?= $as['submissions_count'] ?></div>
                        </div>
                        
                        <?php if ($as['pending_grading_count'] > 0): ?>
                            <div style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.2); border-radius: 8px; padding: 8px 18px; text-align: center;">
                                <div style="font-size: 0.65rem; color: var(--accent-warning); text-transform: uppercase;">Needs Grading</div>
                                <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.05rem; color: var(--accent-warning);"><?= $as['pending_grading_count'] ?></div>
                            </div>
                        <?php endif; ?>
                        
                        <a href="gradebook.php?aid=<?= $as['aid'] ?>" class="btn btn-primary" style="padding: 10px 20px;">Open Gradebook &rarr;</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <?php
    require_once '../includes/footer.php';
}
?>
