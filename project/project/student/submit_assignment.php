<?php
/**
 * EduCanvas Premium Assignment Submission System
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
$assignmentId = isset($_GET['aid']) ? (int)$_GET['aid'] : 0;

// Verify Assignment Enrollment
try {
    $stmt = $pdo->prepare("
        SELECT a.*, c.cname, c.cid 
        FROM assignment a 
        JOIN course c ON a.cid = c.cid 
        JOIN enrollment e ON c.cid = e.cid 
        WHERE a.aid = ? AND e.sid = ?
    ");
    $stmt->execute([$assignmentId, $studentId]);
    $assignment = $stmt->fetch();
    
    if (!$assignment) {
        header("Location: dashboard.php");
        exit();
    }
    
    // Check if submission already exists
    $stmtSub = $pdo->prepare("SELECT * FROM assignment_submission WHERE aid = ? AND sid = ?");
    $stmtSub->execute([$assignmentId, $studentId]);
    $submission = $stmtSub->fetch();
    
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$error = '';
$success = '';

// Handle Submission Post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Enforce lockout deadline
    if (strtotime($assignment['closedate']) < time()) {
        $error = "This assignment is locked and closed. Submissions are no longer accepted.";
    } else {
        $submissionText = isset($_POST['submission_text']) ? trim($_POST['submission_text']) : '';
        $filePath = $submission ? $submission['file_path'] : null;
        
        // Handle File Upload if provided
        if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['submission_file'];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = "File upload failed with error code: " . $file['error'];
            } else {
                $allowedExtensions = ['pdf', 'doc', 'docx', 'zip', 'png', 'jpg', 'txt'];
                $fileName = $file['name'];
                $fileTmp = $file['tmp_name'];
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                
                if (!in_array($fileExt, $allowedExtensions)) {
                    $error = "Invalid file type. Allowed extensions: " . implode(', ', $allowedExtensions);
                } elseif ($file['size'] > 50 * 1024 * 1024) { // 50MB Cap
                    $error = "File is too large. Maximum size is 50MB.";
                } else {
                    // Create upload directory if it does not exist
                    $uploadDir = '../uploads/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    // Generate unique safe filename
                    $safeFileName = time() . '_' . $studentId . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '', $fileName);
                    $destPath = $uploadDir . $safeFileName;
                    
                    if (move_uploaded_file($fileTmp, $destPath)) {
                        // Delete old file if exists
                        if ($filePath && file_exists($filePath)) {
                            unlink($filePath);
                        }
                        $filePath = $destPath;
                    } else {
                        $error = "Failed to save uploaded file on server.";
                    }
                }
            }
        }
        
        // Submit if no file upload error
        if (empty($error)) {
            if (empty($submissionText) && empty($filePath)) {
                $error = "Please provide a text response or upload a file.";
            } else {
                try {
                    if ($submission) {
                        // Update existing submission
                        $stmt = $pdo->prepare("
                            UPDATE assignment_submission 
                            SET file_path = ?, submission_text = ?, submitted_at = CURRENT_TIMESTAMP 
                            WHERE aid = ? AND sid = ?
                        ");
                        $stmt->execute([$filePath, $submissionText, $assignmentId, $studentId]);
                        $success = "Submission updated successfully! Redirecting...";
                    } else {
                        // Create new submission
                        $stmt = $pdo->prepare("
                            INSERT INTO assignment_submission (aid, sid, file_path, submission_text) 
                            VALUES (?, ?, ?, ?)
                        ");
                        $stmt->execute([$assignmentId, $studentId, $filePath, $submissionText]);
                        $success = "Assignment submitted successfully! Redirecting...";
                    }
                    
                    header("refresh:1.5; url=course.php?cid={$assignment['cid']}");
                } catch (PDOException $e) {
                    $error = "Failed to submit assignment: " . $e->getMessage();
                }
            }
        }
    }
}

$pageTitle = "Submit Assignment";
require_once '../includes/header.php';
?>

<div style="max-width: 750px; margin: 0 auto;">
    <!-- Navigation header -->
    <div style="margin-bottom: 30px;">
        <a href="course.php?cid=<?= $assignment['cid'] ?>" style="color: var(--text-secondary); text-decoration: none; font-size: 0.9rem; display: flex; align-items: center; gap: 6px;">
            &larr; Back to classroom
        </a>
        <h1 style="font-family: 'Outfit', sans-serif; font-size: 1.8rem; margin-top: 10px;"><?= htmlspecialchars($assignment['aname']) ?></h1>
        <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 5px;">
            Max Marks: <strong><?= $assignment['amarks'] ?></strong> | Due: <strong style="color: var(--accent-primary);"><?= date('M d, Y - h:i A', strtotime($assignment['duedate'])) ?></strong>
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
    
    <!-- Instruction box -->
    <div class="glass-panel" style="margin-bottom: 30px;">
        <h3 style="font-size: 1.1rem; font-family: 'Outfit', sans-serif; margin-bottom: 12px; border-bottom: 1px solid var(--card-border); padding-bottom: 8px;">Instructions</h3>
        <p style="margin: 0; white-space: pre-wrap; font-size: 0.95rem; color: var(--text-primary); line-height: 1.6;"><?= htmlspecialchars($assignment['description']) ?></p>
    </div>
    
    <!-- Upload panel -->
    <div class="glass-panel">
        <h3 style="font-size: 1.1rem; font-family: 'Outfit', sans-serif; margin-bottom: 20px;">Submit your Work</h3>
        <form action="submit_assignment.php?aid=<?= $assignmentId ?>" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 20px;">
            
            <div class="form-group">
                <label class="form-label" for="submission_text">Text Response (Optional)</label>
                <textarea name="submission_text" id="submission_text" class="form-control" rows="6" placeholder="Write your submission text response here..."><?= $submission ? htmlspecialchars($submission['submission_text']) : '' ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="submission_file">File Upload (Optional)</label>
                
                <?php if ($submission && !empty($submission['file_path'])): ?>
                    <div style="background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: 8px; padding: 10px 15px; margin-bottom: 10px; font-size: 0.85rem; display: flex; align-items: center; justify-content: space-between;">
                        <span>Current File: <strong style="color: #ffffff;"><?= basename($submission['file_path']) ?></strong></span>
                        <a href="<?= htmlspecialchars($submission['file_path']) ?>" download style="color: var(--accent-primary); font-weight: 600; text-decoration: none;">Download current</a>
                    </div>
                <?php endif; ?>
                
                <input type="file" name="submission_file" id="submission_file" class="form-control" style="padding: 10px;">
                <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px;">Allowed extensions: PDF, DOC, DOCX, ZIP, PNG, JPG, TXT (Max 50MB). Uploading a new file will replace your previously uploaded file.</span>
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 15px; border-top: 1px solid var(--card-border); padding-top: 25px; margin-top: 10px;">
                <a href="course.php?cid=<?= $assignment['cid'] ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <?= $submission ? 'Update Submission' : 'Submit Assignment' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
