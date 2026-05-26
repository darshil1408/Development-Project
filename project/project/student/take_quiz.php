<?php
/**
 * EduCanvas Timed Interactive Quiz Taking Portal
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
$quizId = isset($_GET['qid']) ? (int)$_GET['qid'] : 0;

// Verify Quiz Enrollment
try {
    $stmt = $pdo->prepare("
        SELECT q.*, c.cname, c.cid 
        FROM quiz q 
        JOIN course c ON q.cid = c.cid 
        JOIN enrollment e ON c.cid = e.cid 
        WHERE q.qid = ? AND e.sid = ?
    ");
    $stmt->execute([$quizId, $studentId]);
    $quiz = $stmt->fetch();
    
    if (!$quiz) {
        header("Location: dashboard.php");
        exit();
    }
    
    // Check if already submitted
    $stmtCheck = $pdo->prepare("SELECT qsid FROM quiz_submission WHERE qid = ? AND sid = ?");
    $stmtCheck->execute([$quizId, $studentId]);
    if ($stmtCheck->rowCount() > 0) {
        // Already taken
        header("Location: course.php?cid={$quiz['cid']}");
        exit();
    }
    
    // Check deadline lockout
    if (strtotime($quiz['deadline']) < time()) {
        die("<h3>This quiz has reached its deadline. Submissions are closed.</h3><a href='course.php?cid={$quiz['cid']}'>Return to course</a>");
    }
    
    // Fetch Questions
    $stmtQ = $pdo->prepare("SELECT * FROM quiz_question WHERE qid = ? ORDER BY qqid ASC");
    $stmtQ->execute([$quizId]);
    $questions = $stmtQ->fetchAll();
    
    if (count($questions) === 0) {
        die("<h3>This quiz does not contain any questions. Please notify your instructor.</h3><a href='course.php?cid={$quiz['cid']}'>Return to course</a>");
    }
    
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$error = '';
$success = '';

// Handle Quiz Submission Post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_answers'])) {
    $answers = isset($_POST['answers']) ? $_POST['answers'] : []; // Array of qqid => selected option
    
    try {
        $correctCount = 0;
        $totalQuestions = count($questions);
        
        foreach ($questions as $q) {
            $qqid = $q['qqid'];
            $studentSelection = isset($answers[$qqid]) ? trim($answers[$qqid]) : '';
            
            if ($studentSelection === $q['correct_option']) {
                $correctCount++;
            }
        }
        
        // Calculate Score proportional to Quiz total marks
        $finalScore = round(($correctCount / $totalQuestions) * $quiz['qmarks']);
        
        // Insert Submission Log
        $stmtSub = $pdo->prepare("
            INSERT INTO quiz_submission (qid, sid, score) 
            VALUES (?, ?, ?)
        ");
        $stmtSub->execute([$quizId, $studentId, $finalScore]);
        
        $success = "Quiz completed successfully! Points Scored: <strong>{$finalScore} / {$quiz['qmarks']}</strong>. Redirecting...";
        header("refresh:2; url=course.php?cid={$quiz['cid']}");
        
    } catch (PDOException $e) {
        $error = "Failed to submit quiz attempts: " . $e->getMessage();
    }
}

$pageTitle = "Take Quiz: " . $quiz['qname'];
$extraJs = ['../js/quiz.js'];
require_once '../includes/header.php';
?>

<!-- Timer Widget Header (Float sticky on top) -->
<div style="position: sticky; top: 0; z-index: 10; display: flex; justify-content: space-between; align-items: center; background: rgba(14,20,40,0.85); backdrop-filter: blur(10px); padding: 15px 30px; border: 1px solid var(--card-border); border-radius: 12px; margin-bottom: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
    <div>
        <h2 style="margin: 0; font-family: 'Outfit', sans-serif; font-size: 1.25rem;"><?= htmlspecialchars($quiz['qname']) ?></h2>
        <span style="font-size: 0.78rem; color: var(--text-secondary);">Course: <?= htmlspecialchars($quiz['cname']) ?></span>
    </div>
    
    <!-- Countdown Circle Gauge -->
    <div style="display: flex; align-items: center; gap: 12px;">
        <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">Time Remaining:</span>
        <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.25rem; padding: 6px 16px; border-radius: 8px; min-width: 100px; text-align: center; box-shadow: 0 0 10px rgba(239, 68, 68, 0.1);" id="timer-box">
            05:00
        </div>
    </div>
</div>

<!-- Alerts -->
<?php if (!empty($error)): ?>
    <div class="glass-panel" style="border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.05); margin-bottom: 25px; color: #f87171;">
        <span><?= $error ?></span>
    </div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="glass-panel" style="border-color: rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.05); margin-bottom: 25px; color: #34d399;">
        <span><?= $success ?></span>
    </div>
<?php endif; ?>

<div style="max-width: 700px; margin: 0 auto;">
    
    <!-- Quiz taking Slides Form -->
    <form action="take_quiz.php?qid=<?= $quizId ?>" method="POST" id="quiz-form">
        <input type="hidden" name="submit_answers" value="1">
        
        <?php $idx = 0; $totalQ = count($questions); foreach ($questions as $q): ?>
            <!-- Slide Container -->
            <div class="quiz-slide <?= $idx === 0 ? 'active' : '' ?>" id="slide-<?= $idx ?>" style="display: <?= $idx === 0 ? 'block' : 'none' ?>;">
                <div class="glass-panel" style="margin-bottom: 25px; padding: 35px;">
                    <!-- Slide Indicators -->
                    <div style="font-size: 0.78rem; color: var(--accent-primary); font-weight: 700; text-transform: uppercase; margin-bottom: 15px; letter-spacing: 0.5px;">
                        Question <?= $idx + 1 ?> of <?= $totalQ ?>
                    </div>
                    
                    <h3 style="font-family: 'Outfit', sans-serif; font-size: 1.3rem; line-height: 1.5; margin-bottom: 30px; color: #ffffff;">
                        <?= htmlspecialchars($q['question_text']) ?>
                    </h3>
                    
                    <!-- Options List -->
                    <div style="display: flex; flex-direction: column; gap: 15px;" class="options-container">
                        <!-- Option A -->
                        <label class="option-label" onclick="selectOption(<?= $idx ?>, 'A')">
                            <input type="radio" name="answers[<?= $q['qqid'] ?>]" value="A" style="display: none;" id="ans-<?= $q['qqid'] ?>-A">
                            <span class="option-indicator">A</span>
                            <span class="option-text"><?= htmlspecialchars($q['option_a']) ?></span>
                        </label>
                        
                        <!-- Option B -->
                        <label class="option-label" onclick="selectOption(<?= $idx ?>, 'B')">
                            <input type="radio" name="answers[<?= $q['qqid'] ?>]" value="B" style="display: none;" id="ans-<?= $q['qqid'] ?>-B">
                            <span class="option-indicator">B</span>
                            <span class="option-text"><?= htmlspecialchars($q['option_b']) ?></span>
                        </label>
                        
                        <!-- Option C -->
                        <label class="option-label" onclick="selectOption(<?= $idx ?>, 'C')">
                            <input type="radio" name="answers[<?= $q['qqid'] ?>]" value="C" style="display: none;" id="ans-<?= $q['qqid'] ?>-C">
                            <span class="option-indicator">C</span>
                            <span class="option-text"><?= htmlspecialchars($q['option_c']) ?></span>
                        </label>
                        
                        <!-- Option D -->
                        <label class="option-label" onclick="selectOption(<?= $idx ?>, 'D')">
                            <input type="radio" name="answers[<?= $q['qqid'] ?>]" value="D" style="display: none;" id="ans-<?= $q['qqid'] ?>-D">
                            <span class="option-indicator">D</span>
                            <span class="option-text"><?= htmlspecialchars($q['option_d']) ?></span>
                        </label>
                    </div>
                </div>
            </div>
        <?php $idx++; endforeach; ?>
        
        <!-- Controls Buttons Bar -->
        <div class="glass-panel" style="display: flex; justify-content: space-between; align-items: center; padding: 15px 25px;">
            <button type="button" class="btn btn-secondary" id="prev-btn" onclick="navSlide(-1)" style="visibility: hidden; font-size: 0.85rem;">
                &larr; Previous
            </button>
            
            <div style="font-size: 0.85rem; color: var(--text-secondary); font-weight: 500;">
                <span id="answered-indicator">0</span> of <?= $totalQ ?> Answered
            </div>
            
            <?php if ($totalQ === 1): ?>
                <button type="button" class="btn btn-primary" id="next-btn" onclick="submitQuiz()" style="font-size: 0.85rem;">
                    Submit Exam &rarr;
                </button>
            <?php else: ?>
                <button type="button" class="btn btn-primary" id="next-btn" onclick="navSlide(1)" style="font-size: 0.85rem;">
                    Next &rarr;
                </button>
            <?php endif; ?>
        </div>
    </form>
    
</div>

<style>
    /* Option cards styling */
    .option-label {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 16px 20px;
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid var(--card-border);
        border-radius: 12px;
        cursor: pointer;
        transition: var(--transition-smooth);
    }
    
    .option-label:hover {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.15);
    }
    
    .option-indicator {
        width: 32px;
        height: 32px;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid var(--card-border);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Outfit', sans-serif;
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--text-secondary);
        transition: var(--transition-smooth);
    }
    
    .option-text {
        font-size: 0.95rem;
        color: var(--text-primary);
        font-weight: 500;
    }
    
    /* Checked State */
    .option-label.selected {
        background: rgba(99, 102, 241, 0.04);
        border-color: var(--accent-primary);
        box-shadow: 0 0 15px rgba(99, 102, 241, 0.1);
    }
    
    .option-label.selected .option-indicator {
        background: var(--accent-primary);
        border-color: var(--accent-primary);
        color: #ffffff;
    }
</style>

<!-- Injected script parameters for the timer -->
<script>
    const totalQuestions = <?= $totalQ ?>;
    // Set 5 minutes total for this quiz (300 seconds)
    const quizDurationSeconds = 300; 
</script>

<?php require_once '../includes/footer.php'; ?>
