<?php


session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    $_SESSION['error'] = "Access denied. Please log in as Staff Member.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "Review Cost Sharing Form";

// Get form ID from URL
$form_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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

// Get form information
$form = null;
try {
    $stmt = $conn->prepare("
        SELECT csf.*, u.username, u.email, sp.first_name, sp.last_name, sp.department, 
               sp.grade_level, sp.semester, sp.stream_choice
        FROM cost_sharing_forms csf
        JOIN users u ON csf.user_id = u.id
        JOIN student_profiles sp ON u.id = sp.user_id
        WHERE csf.id = ? AND sp.department = ?
    ");
    $stmt->bind_param("is", $form_id, $department);
    $stmt->execute();
    $result = $stmt->get_result();
    $form = $result->fetch_assoc();
    // Set default status if not present
    $status = isset($form['status']) ? $form['status'] : 'pending';
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching form information: " . $e->getMessage();
}

if (!$form) {
    $_SESSION['error'] = "Form not found or not in your department.";
    header("Location: staff_cost_sharing.php");
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $rejection_reason = $_POST['rejection_reason'] ?? '';

    try {
        if ($action === 'approve') {
            $stmt = $conn->prepare("
                UPDATE cost_sharing_forms 
                SET status = 'approved',
                    rejection_reason = NULL,
                    processed_by = ?,
                    processed_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->bind_param("ii", $user_id, $form_id);
            $stmt->execute();
            $_SESSION['success'] = "Cost sharing form approved successfully.";
            // Log the approval action
            logAction('approve', 'Cost sharing form', "Approved cost sharing form ID: {$form_id} for student: {$form['first_name']} {$form['last_name']}");
        } elseif ($action === 'reject') {
            if (empty($rejection_reason)) {
                throw new Exception("Rejection reason is required.");
            }
            $stmt = $conn->prepare("
                UPDATE cost_sharing_forms 
                SET status = 'rejected',
                    rejection_reason = ?,
                    processed_by = ?,
                    processed_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->bind_param("sii", $rejection_reason, $user_id, $form_id);
            $stmt->execute();
            $_SESSION['success'] = "Cost sharing form rejected successfully.";
            // Log the rejection action
            logAction('reject', 'Cost sharing form', "Rejected cost sharing form ID: {$form_id} for student: {$form['first_name']} {$form['last_name']}. Reason: {$rejection_reason}");
        }
        header("Location: staff_cost_sharing.php");
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Error processing request: " . $e->getMessage();
    }
}

include 'header.php';
?>

<section class="content-section">
    <div class="container review-page">
        <div class="section-header" style="margin-top: 100px;">
            <h1><i class="fas fa-file-alt"></i> Review Cost Sharing Form</h1>
            <p>Review and process cost sharing form for <strong><?php echo htmlspecialchars($form['first_name'] . ' ' . $form['last_name']); ?></strong></p>
        </div>
        <div class="print-title">
            Cost Sharing Form For Student <?php echo htmlspecialchars($form['first_name'] . ' ' . $form['last_name']); ?>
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

        <div class="review-container" id="print-area">
            <div class="form-info">
                <h2><i class="fas fa-user-graduate"></i> Student Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Student ID:</label>
                        <span><?php echo htmlspecialchars($form['identity_no']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Full Name:</label>
                        <span><?php echo htmlspecialchars($form['first_name'] . ' ' . $form['last_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Email:</label>
                        <span><?php echo htmlspecialchars($form['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Department:</label>
                        <span><?php echo htmlspecialchars($form['department']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Registered for Year:</label>
                        <span><?php echo htmlspecialchars($form['grade_level'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Registered for Semester:</label>
                        <span><?php echo htmlspecialchars($form['semester'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Stream:</label>
                        <span><?php echo htmlspecialchars($form['stream_choice'] ?? 'N/A'); ?></span>
                    </div>
                </div>

                <h2><i class="fas fa-coins"></i> Cost Details</h2>
                <div class="cost-grid">
                    <div class="cost-item">
                        <label>Tuition Fee:</label>
                        <span><?php echo number_format($form['estimated_cost_tuition'], 2); ?> ETB</span>
                    </div>
                    <div class="cost-item">
                        <label>Food Cost:</label>
                        <span><?php echo number_format($form['estimated_cost_food'], 2); ?> ETB</span>
                    </div>
                    <div class="cost-item">
                        <label>Boarding Cost:</label>
                        <span><?php echo number_format($form['estimated_cost_boarding'], 2); ?> ETB</span>
                    </div>
                    <div class="cost-item total">
                        <label>Total Cost:</label>
                        <span><?php echo number_format($form['estimated_cost_total'], 2); ?> ETB</span>
                    </div>
                </div>

                <h2><i class="fas fa-credit-card"></i> Payment Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Payment Option:</label>
                        <span><?php echo htmlspecialchars($form['payment_option']); ?></span>
                    </div>
                    <?php if (!empty($form['advance_payment_receipt_no'])): ?>
                    <div class="info-item">
                        <label>Advance Payment Receipt:</label>
                        <span><?php echo htmlspecialchars($form['advance_payment_receipt_no']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="action-buttons no-print">
                    <button onclick="printForm()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Print Form
                    </button>
                    <a href="staff_cost_sharing.php" class="btn btn-secondary" style="background:#1a237e;color:#fff;">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function printForm() {
    // Hide action buttons before printing
    var printArea = document.getElementById('print-area');
    var actionButtons = printArea.querySelectorAll('.no-print');
    actionButtons.forEach(function(btn) {
        btn.style.display = 'none';
    });

    window.print();

    // Restore action buttons after printing
    actionButtons.forEach(function(btn) {
        btn.style.display = '';
    });
}
</script>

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
    margin-top: 100px;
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
.print-title {
    display: none;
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
.form-info h2 {
    color: #1a237e;
    margin: 30px 0 20px;
    font-size: 2rem;
    font-weight: 600;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.form-info h2:first-child {
    margin-top: 0;
}
.info-grid,
.cost-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}
.info-item,
.cost-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
    background: #f8f9fa;
    border-radius: 6px;
    padding: 14px 16px;
    border: 1px solid #e3e3e3;
}
.info-item label,
.cost-item label {
    font-weight: 600;
    color: #1a237e;
    font-size: 1em;
    margin-bottom: 2px;
}
.info-item span,
.cost-item span {
    color: #222;
    font-size: 1.05em;
}
.cost-item.total {
    background: #e3fcec;
    border: 1px solid #b7eedc;
    font-size: 1.1em;
}
.cost-item.total label {
    color: #218838;
    font-size: 1.1em;
}
.cost-item.total span {
    font-size: 1.2em;
    font-weight: bold;
    color: #218838;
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
    font-size: 1.1rem;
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
.status-approved, .status-rejected {
    margin-top: 24px;
    font-size: 1.1em;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}
.status-approved {
    color: #218838;
}
.status-rejected {
    color: #dc3545;
}
.btn-primary {
    background-color: #007bff;
    color: #fff;
}
.btn-primary:hover {
    background-color: #0056b3;
}
@media print {
    .no-print, .action-buttons, .btn, .btn-primary, .btn-secondary {
        display: none !important;
    }
    .section-header h1, .section-header p {
        display: none !important;
    }
    .print-title {
        display: block !important;
        text-align: center;
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 20px;
        color: #000;
    }
    body {
        background: #fff !important;
    }
    .review-page {
        box-shadow: none !important;
        background: #fff !important;
        padding: 0 !important;
    }
    .review-container {
        box-shadow: none !important;
        background: #fff !important;
        padding: 0 !important;
    }
}
</style>

<?php include 'footer.php'; ?>