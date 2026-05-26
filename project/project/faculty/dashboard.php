<?php
/**
 * EduCanvas Premium Faculty Dashboard
 */
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Secure Route Check: Only faculty allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../auth/login.php");
    exit();
}

$facultyId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Course Creation Post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_course'])) {
    $cname = isset($_POST['cname']) ? trim($_POST['cname']) : '';
    $credit = isset($_POST['credit']) ? (int)$_POST['credit'] : 3;
    
    if (empty($cname)) {
        $error = "Course name is required.";
    } else {
        try {
            // Generate a secure, unique 6-character course enrollment code
            $isUnique = false;
            $code = '';
            while (!$isUnique) {
                $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
                $chk = $pdo->prepare("SELECT cid FROM course WHERE enrollment_code = ?");
                $chk->execute([$code]);
                if ($chk->rowCount() === 0) {
                    $isUnique = true;
                }
            }
            
            // Insert course
            $stmt = $pdo->prepare("INSERT INTO course (cname, credit, fid, enrollment_code) VALUES (?, ?, ?, ?)");
            $stmt->execute([$cname, $credit, $facultyId, $code]);
            $success = "Course '{$cname}' created successfully with code: <strong>{$code}</strong>";
        } catch (PDOException $e) {
            $error = "Failed to create course: " . $e->getMessage();
        }
    }
}

// Fetch Faculty Stats
try {
    // 1. Total Courses Taught
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM course WHERE fid = ?");
    $stmt->execute([$facultyId]);
    $totalCourses = $stmt->fetchColumn();
    
    // 2. Total Enrolled Students (Distinct)
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT e.sid) FROM enrollment e JOIN course c ON e.cid = c.cid WHERE c.fid = ?");
    $stmt->execute([$facultyId]);
    $totalStudents = $stmt->fetchColumn();
    
    // 3. Pending Grading Count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM assignment_submission asub JOIN assignment a ON asub.aid = a.aid JOIN course c ON a.cid = c.cid WHERE c.fid = ? AND asub.marks_obtained IS NULL");
    $stmt->execute([$facultyId]);
    $pendingGrading = $stmt->fetchColumn();
    
    // Fetch all courses
    $stmt = $pdo->prepare("SELECT * FROM course WHERE fid = ? ORDER BY created_at DESC");
    $stmt->execute([$facultyId]);
    $courses = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Failed to load dashboard data: " . $e->getMessage();
}

$pageTitle = "Faculty Dashboard";
require_once '../includes/header.php';
?>

<!-- Alerts -->
<?php if (!empty($error)): ?>
    <div class="glass-panel" style="border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.05); margin-bottom: 30px; color: #f87171; display: flex; align-items: center; gap: 10px;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <span><?= $error ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="glass-panel" style="border-color: rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.05); margin-bottom: 30px; color: #34d399; display: flex; align-items: center; gap: 10px;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
        <span><?= $success ?></span>
    </div>
<?php endif; ?>

<!-- Analytics Banner / Grid Cards -->
<div class="grid-cards" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 35px;">
    <!-- Stats Panel 1 -->
    <div class="glass-panel" style="display: flex; align-items: center; gap: 20px; padding: 25px;">
        <div style="background: rgba(16, 185, 129, 0.1); color: var(--accent-primary); border-radius: 12px; width: 55px; height: 55px; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 15px rgba(16, 185, 129, 0.1);">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
        </div>
        <div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Active Courses</div>
            <div style="font-size: 1.8rem; font-weight: 700; font-family: 'Outfit', sans-serif; margin-top: 4px;"><?= $totalCourses ?></div>
        </div>
    </div>
    <!-- Stats Panel 2 -->
    <div class="glass-panel" style="display: flex; align-items: center; gap: 20px; padding: 25px;">
        <div style="background: rgba(6, 182, 212, 0.1); color: #06b6d4; border-radius: 12px; width: 55px; height: 55px; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 15px rgba(6, 182, 212, 0.1);">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Enrolled Students</div>
            <div style="font-size: 1.8rem; font-weight: 700; font-family: 'Outfit', sans-serif; margin-top: 4px;"><?= $totalStudents ?></div>
        </div>
    </div>
    <!-- Stats Panel 3 -->
    <div class="glass-panel" style="display: flex; align-items: center; gap: 20px; padding: 25px;">
        <div style="background: rgba(245, 158, 11, 0.1); color: var(--accent-warning); border-radius: 12px; width: 55px; height: 55px; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 15px rgba(245, 158, 11, 0.1);">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
        </div>
        <div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Pending Grading</div>
            <div style="font-size: 1.8rem; font-weight: 700; font-family: 'Outfit', sans-serif; margin-top: 4px; color: <?= $pendingGrading > 0 ? 'var(--accent-warning)' : 'inherit' ?>;"><?= $pendingGrading ?></div>
        </div>
    </div>
</div>

<!-- Header Controls -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <h2 style="margin: 0; font-family: 'Outfit', sans-serif; font-size: 1.5rem;">My Active Courses</h2>
    <button class="btn btn-primary" onclick="openModal()">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Create New Course
    </button>
</div>

<!-- Courses Grid -->
<?php if (count($courses) === 0): ?>
    <div class="glass-panel" style="text-align: center; padding: 60px 40px; border-style: dashed; border-width: 2px;">
        <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted); margin-bottom: 15px;"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
        <h3 style="margin-bottom: 8px;">No courses created yet</h3>
        <p style="margin-bottom: 20px; max-width: 450px; margin-left: auto; margin-right: auto;">To get started, create your first course. This will generate a unique enrollment code that your students can use to join.</p>
        <button class="btn btn-primary" onclick="openModal()">Initialize First Course</button>
    </div>
<?php else: ?>
    <div class="grid-cards">
        <?php foreach ($courses as $c): ?>
            <div class="glass-panel clickable" onclick="window.location.href='course.php?cid=<?= $c['cid'] ?>'">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                    <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 8px; font-size: 0.75rem; font-weight: 700; color: var(--accent-primary); padding: 5px 12px;">
                        <?= htmlspecialchars($c['credit']) ?> Credits
                    </div>
                </div>
                
                <h3 style="font-size: 1.25rem; font-family: 'Outfit', sans-serif; margin-bottom: 15px; min-height: 48px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="<?= htmlspecialchars($c['cname']) ?>">
                    <?= htmlspecialchars($c['cname']) ?>
                </h3>
                
                <!-- Enrollment Code box -->
                <div onclick="event.stopPropagation();" style="background: rgba(0, 0, 0, 0.2); border: 1px solid var(--card-border); border-radius: 10px; padding: 12px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
                    <div>
                        <div style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Enrollment Code</div>
                        <div style="font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.1rem; color: #ffffff; letter-spacing: 1px; margin-top: 2px;" id="code-<?= $c['cid'] ?>"><?= htmlspecialchars($c['enrollment_code']) ?></div>
                    </div>
                    <button class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.78rem;" onclick="copyCode('<?= htmlspecialchars($c['enrollment_code']) ?>', this)">
                        Copy
                    </button>
                </div>
                
                <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--card-border); padding-top: 15px;">
                    <span style="font-size: 0.85rem; color: var(--text-secondary); display: flex; align-items: center; gap: 6px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        <?= date('M d, Y', strtotime($c['created_at'])) ?>
                    </span>
                    <a href="course.php?cid=<?= $c['cid'] ?>" class="btn btn-primary" style="padding: 6px 16px; font-size: 0.82rem;">Manage Hub</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Course Creation Modal Overlay -->
<div class="modal-overlay" id="createCourseModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Create New Course</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form action="dashboard.php" method="POST">
            <div class="form-group">
                <label class="form-label" for="cname">Course Title / Name</label>
                <input type="text" name="cname" id="cname" class="form-control" placeholder="e.g. Advanced Data Structures" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="credit">Credit Hours</label>
                <select name="credit" id="credit" class="form-control">
                    <option value="1">1 Credit</option>
                    <option value="2">2 Credits</option>
                    <option value="3" selected>3 Credits</option>
                    <option value="4">4 Credits</option>
                </select>
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 15px; margin-top: 30px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" name="create_course" class="btn btn-primary">Create Course</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Control and Copy Handler Scripts -->
<script>
    function openModal() {
        document.getElementById('createCourseModal').classList.add('active');
    }
    
    function closeModal() {
        document.getElementById('createCourseModal').classList.remove('active');
    }
    
    function copyCode(code, button) {
        navigator.clipboard.writeText(code).then(() => {
            const originalText = button.textContent;
            button.textContent = "Copied!";
            button.style.background = "var(--accent-primary)";
            button.style.color = "#ffffff";
            
            setTimeout(() => {
                button.textContent = originalText;
                button.style.background = "rgba(255, 255, 255, 0.05)";
                button.style.color = "var(--text-primary)";
            }, 1500);
        });
    }
    
    // Close modal on escape or overlay click
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('createCourseModal');
        if (event.target === modal) {
            closeModal();
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>
