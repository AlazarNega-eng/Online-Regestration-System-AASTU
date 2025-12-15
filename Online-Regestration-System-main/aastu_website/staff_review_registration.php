<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    $_SESSION['error'] = "Access denied. Please log in as Staff Member.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "Review Student Registration";

// Get student ID from URL
$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get staff member's assigned department
$department = '';
try {
    $stmt = $conn->prepare("SELECT department FROM department_staff WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $department = $row['department'];
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching department: " . $e->getMessage();
}

// Get student information
$student = null;
try {
    $stmt = $conn->prepare("
        SELECT sp.*, u.username, u.email, csf.identity_no
        FROM student_profiles sp
        JOIN users u ON sp.user_id = u.id
        LEFT JOIN cost_sharing_forms csf ON sp.user_id = csf.user_id
        WHERE sp.user_id = ? AND sp.department = ?
    ");
    $stmt->bind_param("is", $student_id, $department);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching student information: " . $e->getMessage();
}

if (!$student) {
    $_SESSION['error'] = "Student not found or not in your department.";
    header("Location: staff_view_registrations.php");
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $rejection_reason = $_POST['rejection_reason'] ?? '';

    try {
        if ($action === 'approve') {
            $stmt = $conn->prepare("
                UPDATE student_profiles 
                SET dept_approval_status = 'approved',
                    dept_rejection_reason = NULL,
                    last_approval_processed_by = ?,
                    last_approval_processed_at = CURRENT_TIMESTAMP
                WHERE user_id = ? AND department = ?
            ");
            $stmt->bind_param("isi", $user_id, $student_id, $department);
            $stmt->execute();
            $_SESSION['success'] = "Student registration approved successfully.";
            // Log the approval action
            logAction('approve', 'Student registration', "Approved registration for student: {$student['first_name']} {$student['last_name']}");
        } elseif ($action === 'reject') {
            if (empty($rejection_reason)) {
                throw new Exception("Rejection reason is required.");
            }
            $stmt = $conn->prepare("
                UPDATE student_profiles 
                SET dept_approval_status = 'rejected',
                    dept_rejection_reason = ?,
                    last_rejection_processed_by = ?,
                    last_rejection_processed_at = CURRENT_TIMESTAMP
                WHERE user_id = ? AND department = ?
            ");
            $stmt->bind_param("siis", $rejection_reason, $user_id, $student_id, $department);
            $stmt->execute();
            $_SESSION['success'] = "Student registration rejected successfully.";
            // Log the rejection action
            logAction('reject', 'Student registration', "Rejected registration for student: {$student['first_name']} {$student['last_name']}. Reason: {$rejection_reason}");
        }
        header("Location: staff_view_registrations.php");
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Error processing request: " . $e->getMessage();
    }
}

include 'header.php';
?>

<section class="content-section" style="margin-top: 80px;">
    <div class="container review-page">
        <div class="section-header">
            <h1><i class="fas fa-user-check"></i> Review Student Registration</h1>
            <p><strong>Review and process student registration for <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong></p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <div class="review-container">
            <div class="student-info">
                <h2><i class="fas fa-user"></i> Student Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Student ID:</label>
                        <span><?php echo htmlspecialchars($student['identity_no'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Full Name:</label>
                        <span><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Email:</label>
                        <span><?php echo htmlspecialchars($student['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>College:</label>
                        <span><?php echo htmlspecialchars($student['college']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Department:</label>
                        <span><?php echo htmlspecialchars($student['department']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Regestered for Year:</label>
                        <span><?php echo htmlspecialchars($student['grade_level'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Regestered for Semester:</label>
                        <span><?php echo htmlspecialchars($student['semester'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Stream:</label>
                        <span><?php echo htmlspecialchars($student['stream_choice'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Submitted:</label>
                        <span><?php echo date('M d, Y', strtotime($student['registration_submitted_at'])); ?></span>
                    </div>
                    <?php if (!empty($student['supporting_file'])): ?>
                    <div class="info-item supporting-file">
                        <label>Supporting Document:</label>
                        <div class="file-preview">
                            <a href="uploads/<?php echo htmlspecialchars($student['supporting_file']); ?>" target="_blank" class="btn btn-info">
                                <i class="fas fa-file-alt"></i> View Document
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($student['dept_approval_status'] === 'rejected' && !empty($student['dept_rejection_reason'])): ?>
                    <div class="rejection-info">
                        <h3><i class="fas fa-times-circle"></i> Previous Rejection</h3>
                        <p><strong>Reason:</strong> <?php echo htmlspecialchars($student['dept_rejection_reason']); ?></p>
                        <p><strong>Resubmission Count:</strong> <?php echo $student['resubmission_count']; ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($student['dept_approval_status'] === 'pending'): ?>
                    <div class="action-buttons">
                        <form method="POST" action="" class="approval-form">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-success" onclick="return confirm('Are you sure you want to approve this registration?')">
                                <i class="fas fa-check"></i> Approve Registration
                            </button>
                        </form>

                        <form method="POST" action="" class="rejection-form">
                            <input type="hidden" name="action" value="reject">
                            <div class="form-group">
                                <label for="rejection_reason">Rejection Reason:</label>
                                <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to reject this registration?')">
                                <i class="fas fa-times"></i> Reject Registration
                            </button>
                        </form>
                    </div>
                <?php elseif ($student['dept_approval_status'] === 'approved'): ?>
                    <div class="status-message status-approved">
                        <i class="fas fa-check-circle"></i> This registration has been <strong>approved</strong>.
                    </div>
                <?php elseif ($student['dept_approval_status'] === 'rejected'): ?>
                    <div class="status-message status-rejected">
                        <i class="fas fa-times-circle"></i> This registration has been <strong>rejected</strong>.
                    </div>
                <?php endif; ?>

                <div class="action-buttons" style="margin-top: 32px;">
                    <a href="staff_view_registrations.php" class="btn btn-secondary" style="background:#1a237e;color:#fff;">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                    <a href="staff_review_cost_sharing.php?student_id=<?php echo $student_id; ?>" class="btn btn-info">
                        <i class="fas fa-file-invoice-dollar"></i> View Cost Sharing Form
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
body {
    background: #f4f7fa;
}
.review-page {
    max-width: 900px;
    margin: 0 auto;
    padding: 32px 0 48px 0;
}
.section-header {
    text-align: center;
    margin-bottom: 32px;
}
.section-header h1 {
    color: #1a237e;
    font-size: 3.2rem;
    font-weight: 700;
    margin-bottom: 10px;
    letter-spacing: 1px;
}
.section-header p {
    color: #444;
    font-size: 2rem;
}
.alert {
    padding: 15px 20px;
    border-radius: 6px;
    margin-bottom: 24px;
    font-size: 1.05rem;
}
.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.review-container {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 24px rgba(44, 62, 80, 0.10);
    padding: 40px 32px 32px 32px;
}
.student-info h2 {
    color: #1a237e;
    margin-bottom: 20px;
    font-size: 1.9rem;
    font-weight: 600;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}
.info-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
    background: #f8f9fa;
    border-radius: 6px;
    padding: 14px 16px;
    border: 1px solid #e3e3e3;
}
.info-item label {
    font-weight: 600;
    color: #1a237e;
    font-size: 1em;
    margin-bottom: 2px;
}
.info-item span {
    color: #222;
    font-size: 1.05em;
}
.status-badge {
    display: inline-block;
    padding: 5px 14px;
    border-radius: 15px;
    font-size: 0.95rem;
    font-weight: 500;
}
.status-pending {
    background-color: #ffd700;
    color: #000;
}
.status-approved {
    background-color: #28a745;
    color: #fff;
}
.status-rejected {
    background-color: #dc3545;
    color: #fff;
}
.rejection-info {
    background: #fff3cd;
    border: 1px solid #ffeeba;
    border-radius: 6px;
    padding: 18px 18px 10px 18px;
    margin: 24px 0 10px 0;
}
.rejection-info h3 {
    color: #856404;
    margin-bottom: 10px;
    font-size: 1.5rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}
.action-buttons {
    margin-top: 32px;
    display: flex;
    gap: 24px;
    flex-wrap: wrap;
}
.approval-form,
.rejection-form {
    flex: 1;
    min-width: 220px;
}
.form-group {
    margin-bottom: 15px;
}
.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: #1a237e;
}
.form-control {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1em;
    background: #f8f9fa;
}
.btn {
    padding: 10px 22px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 500;
    transition: background-color 0.3s;
    font-size: 1em;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.btn-success {
    background-color: #28a745;
    color: #fff;
}
.btn-success:hover {
    background-color: #218838;
}
.btn-danger {
    background-color: #dc3545;
    color: #fff;
}
.btn-danger:hover {
    background-color: #c82333;
}
.status-message {
    padding: 15px 20px;
    border-radius: 6px;
    margin: 24px 0;
    font-size: 1.1em;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}
.status-approved {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.status-rejected {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.btn-secondary {
    background-color: #1a237e;
    color: #fff;
    border: none;
    padding: 10px 22px;
    border-radius: 5px;
    font-size: 1em;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    transition: background 0.2s;
}
.btn-secondary:hover {
    background: #3949ab;
    color: #fff;
}
.btn-info {
    background-color: #17a2b8;
    color: #fff;
}
.btn-info:hover {
    background-color: #138496;
}
.supporting-file {
    grid-column: 1 / -1;
}
.file-preview {
    margin-top: 8px;
}
</style>

<?php include 'footer.php'; ?>