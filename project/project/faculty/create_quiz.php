<?php
/**
 * EduCanvas Premium Timed Quiz & MCQ Creator Portal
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
$quizId = isset($_GET['edit_qid']) ? (int)$_GET['edit_qid'] : 0;

// Verify Course ownership
try {
    $stmt = $pdo->prepare("SELECT * FROM course WHERE cid = ? AND fid = ?");
    $stmt->execute([$courseId, $facultyId]);
    $course = $stmt->fetch();
    
    if (!$course) {
        header("Location: dashboard.php");
        exit();
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$error = '';
$success = '';
$quiz = null;
$questions = [];

// Edit mode checks
if ($quizId > 0) {
    try {
        // Fetch Quiz details
        $stmt = $pdo->prepare("SELECT * FROM quiz WHERE qid = ? AND cid = ?");
        $stmt->execute([$quizId, $courseId]);
        $quiz = $stmt->fetch();
        
        if (!$quiz) {
            header("Location: course.php?cid={$courseId}");
            exit();
        }
        
        // Handle MCQ Question addition
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
            $qText = isset($_POST['question_text']) ? trim($_POST['question_text']) : '';
            $optA = isset($_POST['option_a']) ? trim($_POST['option_a']) : '';
            $optB = isset($_POST['option_b']) ? trim($_POST['option_b']) : '';
            $optC = isset($_POST['option_c']) ? trim($_POST['option_c']) : '';
            $optD = isset($_POST['option_d']) ? trim($_POST['option_d']) : '';
            $correct = isset($_POST['correct_option']) ? trim($_POST['correct_option']) : 'A';
            
            if (empty($qText) || empty($optA) || empty($optB) || empty($optC) || empty($optD)) {
                $error = "All question fields are required.";
            } else {
                $stmtAdd = $pdo->prepare("
                    INSERT INTO quiz_question (qid, question_text, option_a, option_b, option_c, option_d, correct_option) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmtAdd->execute([$quizId, $qText, $optA, $optB, $optC, $optD, $correct]);
                $success = "MCQ question added successfully!";
            }
        }
        
        // Fetch existing questions
        $stmtQ = $pdo->prepare("SELECT * FROM quiz_question WHERE qid = ? ORDER BY qqid ASC");
        $stmtQ->execute([$quizId]);
        $questions = $stmtQ->fetchAll();
        
    } catch (PDOException $e) {
        $error = "Failed to load quiz details: " . $e->getMessage();
    }
} else {
    // Handle Quiz creation POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_quiz'])) {
        $qname = isset($_POST['qname']) ? trim($_POST['qname']) : '';
        $qmarks = isset($_POST['qmarks']) ? (int)$_POST['qmarks'] : 20;
        $deadline = isset($_POST['deadline']) ? trim($_POST['deadline']) : '';
        
        if (empty($qname) || empty($deadline)) {
            $error = "Quiz name and deadline are required.";
        } elseif ($qmarks <= 0) {
            $error = "Quiz marks must be greater than 0.";
        } else {
            try {
                $mysqlDeadline = date('Y-m-d H:i:s', strtotime($deadline));
                $stmtCreate = $pdo->prepare("
                    INSERT INTO quiz (cid, qname, qmarks, deadline) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmtCreate->execute([$courseId, $qname, $qmarks, $mysqlDeadline]);
                $newQuizId = $pdo->lastInsertId();
                
                $success = "Quiz initialized successfully! Loading Question Builder...";
                header("refresh:1.5; url=create_quiz.php?cid={$courseId}&edit_qid={$newQuizId}");
            } catch (PDOException $e) {
                $error = "Failed to create quiz: " . $e->getMessage();
            }
        }
    }
}

$pageTitle = $quiz ? "Edit Quiz: " . $quiz['qname'] : "Create Timed Quiz";
require_once '../includes/header.php';
?>

<div style="max-width: 750px; margin: 0 auto; padding-bottom: 50px;">
    <!-- Navigation header -->
    <div style="margin-bottom: 30px;">
        <a href="course.php?cid=<?= $courseId ?>" style="color: var(--text-secondary); text-decoration: none; font-size: 0.9rem; display: flex; align-items: center; gap: 6px;">
            &larr; Back to Classroom Hub
        </a>
        <h1 style="font-family: 'Outfit', sans-serif; font-size: 1.8rem; margin-top: 10px;">
            <?= $quiz ? "MCQ Builder: " . htmlspecialchars($quiz['qname']) : "Create New Timed Quiz" ?>
        </h1>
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
    
    <?php if (!$quiz): ?>
        <!-- STEP 1: CREATE QUIZ FORM -->
        <div class="glass-panel">
            <form action="create_quiz.php?cid=<?= $courseId ?>" method="POST" style="display: flex; flex-direction: column; gap: 20px;">
                <input type="hidden" name="create_quiz" value="1">
                
                <div class="form-group">
                    <label class="form-label" for="qname">Quiz Title</label>
                    <input type="text" name="qname" id="qname" class="form-control" placeholder="e.g. Chapter 1: Logic Gates Quiz" required>
                </div>
                
                <div class="grid-cards" style="grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 0;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="qmarks">Total Marks</label>
                        <input type="number" name="qmarks" id="qmarks" class="form-control" min="1" placeholder="20" required value="20">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="deadline">Closing Deadline</label>
                        <input type="datetime-local" name="deadline" id="deadline" class="form-control" required>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 15px; border-top: 1px solid var(--card-border); padding-top: 25px; margin-top: 15px;">
                    <a href="course.php?cid=<?= $courseId ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Initialize Quiz</button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- STEP 2: MCQ BUILDER -->
        <div class="glass-panel" style="margin-bottom: 40px;">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--card-border); padding-bottom: 12px; margin-bottom: 20px; font-size: 0.85rem; color: var(--text-secondary);">
                <span>Total Points: <strong style="color: #ffffff;"><?= $quiz['qmarks'] ?> pts</strong></span>
                <span>Deadline: <strong style="color: #ffffff;"><?= date('M d, Y - h:i A', strtotime($quiz['deadline'])) ?></strong></span>
            </div>
            
            <h3 style="font-size: 1.15rem; font-family: 'Outfit', sans-serif; margin-bottom: 20px;">Add Multiple Choice Question</h3>
            <form action="create_quiz.php?cid=<?= $courseId ?>&edit_qid=<?= $quizId ?>" method="POST" style="display: flex; flex-direction: column; gap: 20px;">
                <input type="hidden" name="add_question" value="1">
                
                <div class="form-group">
                    <label class="form-label" for="question_text">Question Prompt</label>
                    <textarea name="question_text" id="question_text" class="form-control" rows="3" placeholder="Enter question description..." required></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label" for="option_a">Option A</label>
                        <input type="text" name="option_a" id="option_a" class="form-control" placeholder="First choice" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="option_b">Option B</label>
                        <input type="text" name="option_b" id="option_b" class="form-control" placeholder="Second choice" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="option_c">Option C</label>
                        <input type="text" name="option_c" id="option_c" class="form-control" placeholder="Third choice" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="option_d">Option D</label>
                        <input type="text" name="option_d" id="option_d" class="form-control" placeholder="Fourth choice" required>
                    </div>
                </div>
                
                <div class="form-group" style="max-width: 250px;">
                    <label class="form-label" for="correct_option">Correct Answer</label>
                    <select name="correct_option" id="correct_option" class="form-control">
                        <option value="A">Option A</option>
                        <option value="B">Option B</option>
                        <option value="C">Option C</option>
                        <option value="D">Option D</option>
                    </select>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 15px; border-top: 1px solid var(--card-border); padding-top: 25px; margin-top: 15px;">
                    <a href="course.php?cid=<?= $courseId ?>" class="btn btn-secondary">Finished</a>
                    <button type="submit" class="btn btn-primary">Add Question</button>
                </div>
            </form>
        </div>
        
        <!-- Live Preview of Composed Questions -->
        <h2 style="font-family: 'Outfit', sans-serif; font-size: 1.3rem; margin-bottom: 20px;">Composed Questions (<?= count($questions) ?>)</h2>
        <?php if (count($questions) === 0): ?>
            <div class="glass-panel" style="text-align: center; padding: 30px; border-style: dashed; border-width: 2px;">
                <p style="color: var(--text-muted); margin: 0;">No questions added yet. Build your first question above.</p>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <?php $i = 1; foreach ($questions as $q): ?>
                    <div class="glass-panel" style="padding: 20px;">
                        <h4 style="font-size: 1rem; font-family: 'Outfit', sans-serif; border-bottom: 1px solid var(--card-border); padding-bottom: 8px; margin-bottom: 15px; color: #ffffff;">
                            Question <?= $i++ ?>: <?= htmlspecialchars($q['question_text']) ?>
                        </h4>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 0.85rem; margin-bottom: 10px;">
                            <div style="padding: 8px 12px; border-radius: 6px; border: 1px solid <?= $q['correct_option'] === 'A' ? 'var(--accent-primary); background: rgba(16,185,129,0.05); color:#ffffff;' : 'var(--card-border);' ?>">
                                <strong>A:</strong> <?= htmlspecialchars($q['option_a']) ?>
                            </div>
                            <div style="padding: 8px 12px; border-radius: 6px; border: 1px solid <?= $q['correct_option'] === 'B' ? 'var(--accent-primary); background: rgba(16,185,129,0.05); color:#ffffff;' : 'var(--card-border);' ?>">
                                <strong>B:</strong> <?= htmlspecialchars($q['option_b']) ?>
                            </div>
                            <div style="padding: 8px 12px; border-radius: 6px; border: 1px solid <?= $q['correct_option'] === 'C' ? 'var(--accent-primary); background: rgba(16,185,129,0.05); color:#ffffff;' : 'var(--card-border);' ?>">
                                <strong>C:</strong> <?= htmlspecialchars($q['option_c']) ?>
                            </div>
                            <div style="padding: 8px 12px; border-radius: 6px; border: 1px solid <?= $q['correct_option'] === 'D' ? 'var(--accent-primary); background: rgba(16,185,129,0.05); color:#ffffff;' : 'var(--card-border);' ?>">
                                <strong>D:</strong> <?= htmlspecialchars($q['option_d']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
