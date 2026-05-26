<?php
/**
 * EduCanvas Premium Assignment Creation Portal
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
        header("Location: dashboard.php");
        exit();
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aname = isset($_POST['aname']) ? trim($_POST['aname']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $amarks = isset($_POST['amarks']) ? (int)$_POST['amarks'] : 100;
    $duedate = isset($_POST['duedate']) ? trim($_POST['duedate']) : '';
    $closedate = isset($_POST['closedate']) ? trim($_POST['closedate']) : '';
    
    if (empty($aname) || empty($description) || empty($duedate) || empty($closedate)) {
        $error = "All fields are required.";
    } elseif (strtotime($duedate) > strtotime($closedate)) {
        $error = "Due Date cannot be after Close Date (Lock Date).";
    } elseif ($amarks <= 0) {
        $error = "Max marks must be greater than 0.";
    } else {
        try {
            // Convert datetime-local inputs to MySQL DATETIME format
            $mysqlDueDate = date('Y-m-d H:i:s', strtotime($duedate));
            $mysqlCloseDate = date('Y-m-d H:i:s', strtotime($closedate));
            
            $stmt = $pdo->prepare("
                INSERT INTO assignment (cid, aname, description, amarks, duedate, closedate) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$courseId, $aname, $description, $amarks, $mysqlDueDate, $mysqlCloseDate]);
            
            $success = "Assignment '{$aname}' created successfully! Redirecting...";
            header("refresh:1.5; url=course.php?cid={$courseId}");
        } catch (PDOException $e) {
            $error = "Failed to create assignment: " . $e->getMessage();
        }
    }
}

$pageTitle = "Create Assignment";
require_once '../includes/header.php';
?>

<div style="max-width: 750px; margin: 0 auto;">
    <!-- Title header -->
    <div style="margin-bottom: 30px;">
        <a href="course.php?cid=<?= $courseId ?>" style="color: var(--text-secondary); text-decoration: none; font-size: 0.9rem; display: flex; align-items: center; gap: 6px;">
            &larr; Back to <?= htmlspecialchars($course['cname']) ?>
        </a>
        <h1 style="font-family: 'Outfit', sans-serif; font-size: 1.8rem; margin-top: 10px;">Create Course Assignment</h1>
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
    
    <!-- Creation Card -->
    <div class="glass-panel">
        <form action="create_assignment.php?cid=<?= $courseId ?>" method="POST" style="display: flex; flex-direction: column; gap: 20px;">
            <div class="form-group">
                <label class="form-label" for="aname">Assignment Title</label>
                <input type="text" name="aname" id="aname" class="form-control" placeholder="e.g. Lab Report 1: Cybernetic Neural Nets" required value="<?= isset($_POST['aname']) ? htmlspecialchars($_POST['aname']) : '' ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="description">Instructions & Description</label>
                <textarea name="description" id="description" class="form-control" rows="8" placeholder="Provide complete assignment guidelines, links, or text prompts..." required><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
            </div>
            
            <div class="grid-cards" style="grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 0;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="amarks">Max Marks</label>
                    <input type="number" name="amarks" id="amarks" class="form-control" min="1" max="1000" placeholder="100" required value="<?= isset($_POST['amarks']) ? (int)$_POST['amarks'] : 100 ?>">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="duedate">Due Date & Time</label>
                    <input type="datetime-local" name="duedate" id="duedate" class="form-control" required value="<?= isset($_POST['duedate']) ? htmlspecialchars($_POST['duedate']) : '' ?>">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="closedate">Close Date (Lockout)</label>
                    <input type="datetime-local" name="closedate" id="closedate" class="form-control" required value="<?= isset($_POST['closedate']) ? htmlspecialchars($_POST['closedate']) : '' ?>">
                </div>
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 15px; border-top: 1px solid var(--card-border); padding-top: 25px; margin-top: 15px;">
                <a href="course.php?cid=<?= $courseId ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create Assignment</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
