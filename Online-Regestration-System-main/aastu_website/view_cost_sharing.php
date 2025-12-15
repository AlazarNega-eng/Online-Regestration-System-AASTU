<?php

session_start();
require_once 'db_connect.php';
require_once 'helpers.php'; // Include necessary functions for database connection and session management

// Define normalize_academic_year if not already defined
if (!function_exists('normalize_academic_year')) {
    function normalize_academic_year($year)
    {
        if (preg_match('/^(\d{4})[\/\-]?(\d{4})$/', $year, $matches)) {
            return $matches[1] . '/' . $matches[2];
        }
        if (preg_match('/^(\d{4})$/', $year)) {
            return $year;
        }
        return $year;
    }
}

// Define normalize_semester if not already defined
if (!function_exists('normalize_semester')) {
    function normalize_semester($semester)
    {
        // Convert Arabic numerals to English
        $semester = str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $semester
        );

        // Convert Roman numerals to English
        $semester = str_replace(
            ['I', 'II', 'III', 'IV', 'V'],
            ['1', '2', '3', '4', '5'],
            $semester
        );

        // Convert to standard format
        if (
            preg_match('/Year\s*(\d+)/i', $semester, $year_matches) &&
            preg_match('/Semester\s*(\d+)/i', $semester, $sem_matches)
        ) {
            return 'Year ' . $year_matches[1] . ', Semester ' . $sem_matches[1];
        }

        return $semester;
    }
}

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied. Please log in as Department Head.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "View Cost Sharing Form";

// Get department name
$department_name = '';
if (isset($conn) && $conn instanceof mysqli) {
    $stmt = $conn->prepare("SELECT assigned_department FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $stmt->bind_result($department_name);
            $stmt->fetch();
        }
        $stmt->close();
    }
}

// Get form ID from URL
$form_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch form details with student profile information
$form = null;
if ($form_id > 0 && isset($conn) && $conn instanceof mysqli) {
    $stmt = $conn->prepare("
        SELECT csf.*, sp.first_name, sp.last_name, csf.identity_no AS student_id, sp.department,
               sp.grade_level, sp.semester
        FROM cost_sharing_forms csf
        JOIN student_profiles sp ON csf.user_id = sp.user_id
        WHERE csf.id = ? AND sp.department = ?
    ");
    if ($stmt) {
        $stmt->bind_param("is", $form_id, $department_name);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $form = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

// If form not found or doesn't belong to department
if (!$form) {
    $_SESSION['error'] = "Cost sharing form not found or access denied.";
    header("Location: dept_cost_sharing.php");
    exit;
}

// Normalize academic year and semester
$academic_year = isset($form['grade_level']) ? normalize_academic_year($form['grade_level']) : '';
$semester = isset($form['semester']) ? normalize_semester($form['semester']) : '';

include 'header.php';
?>

<section class="dashboard-section">
    <div class="dashboard-container">
        <div class="dashboard-welcome">
            <h1>Cost Sharing Form Details</h1>
            <?php
            if (isset($_SESSION['success'])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            ?>
        </div>

        <div id="print-area">
            <div class="print-header-area">
                <img src="./images/logo_icon.png" alt="AASTU Logo" class="print-logo" style="width: 50px; height: auto;">
                <div>
                    <h2 class="print-title">Addis Ababa Science and Technology University</h2>
                    <h3 class="print-subtitle">Cost Sharing Form</h3>
                </div>
            </div>
            <div class="card print-card">
                <div class="card-header">
                    <h3>Student Information</h3>
                </div>
                <div class="card-body">
                    <div class="student-info">
                        <div class="info-group">
                            <label>Student ID:</label>
                            <span><?php echo isset($form['student_id']) ? htmlspecialchars($form['student_id']) : '<span style="color:#888;">N/A</span>'; ?></span>
                        </div>
                        <div class="info-group">
                            <label>Full Name:</label>
                            <span><?php echo htmlspecialchars(($form['first_name'] ?? '') . ' ' . ($form['last_name'] ?? '')); ?></span>
                        </div>
                        <div class="info-group">
                            <label>Department:</label>
                            <span><?php echo htmlspecialchars($form['department'] ?? ''); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card print-card">
                <div class="card-header">
                    <h3>Cost Sharing Details</h3>
                </div>
                <div class="card-body">
                    <div class="cost-details">
                        <div class="info-group">
                            <label>Academic Year:</label>
                            <span><?php echo !empty($academic_year) ? htmlspecialchars($academic_year) : '<span style="color:#888;">N/A</span>'; ?></span>
                        </div>
                        <div class="info-group">
                            <label>Semester:</label>
                            <span><?php echo !empty($semester) ? htmlspecialchars($semester) : '<span style="color:#888;">N/A</span>'; ?></span>
                        </div>
                        <div class="info-group">
                            <label>Tuition Fee:</label>
                            <span>ETB <?php echo isset($form['estimated_cost_tuition']) ? number_format($form['estimated_cost_tuition'], 2) : '0.00'; ?></span>
                        </div>
                        <div class="info-group">
                            <label>Food Cost:</label>
                            <span>ETB <?php echo isset($form['estimated_cost_food']) ? number_format($form['estimated_cost_food'], 2) : '0.00'; ?></span>
                        </div>
                        <div class="info-group">
                            <label>Boarding Cost:</label>
                            <span>ETB <?php echo isset($form['estimated_cost_boarding']) ? number_format($form['estimated_cost_boarding'], 2) : '0.00'; ?></span>
                        </div>
                        <div class="info-group total">
                            <label>Total Estimated Cost:</label>
                            <span>ETB <?php echo isset($form['estimated_cost_total']) ? number_format($form['estimated_cost_total'], 2) : '0.00'; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card print-card">
                <div class="card-header">
                    <h3>Payment Information</h3>
                </div>
                <div class="card-body">
                    <div class="payment-info">
                        <div class="info-group">
                            <label>Payment Option:</label>
                            <span><?php echo htmlspecialchars($form['payment_option'] ?? ''); ?></span>
                        </div>
                        <?php if (!empty($form['advance_payment_date'])): ?>
                            <div class="info-group">
                                <label>Advance Payment Date:</label>
                                <span><?php echo htmlspecialchars($form['advance_payment_date']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($form['advance_payment_receipt_no'])): ?>
                            <div class="info-group">
                                <label>Receipt Number:</label>
                                <span><?php echo htmlspecialchars($form['advance_payment_receipt_no']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card print-card">
                <div class="card-header">
                    <h3>Form Status</h3>
                </div>
                <div class="card-body">
                    <div class="status-info">
                        <div class="info-group">
                            <label>Submission Date:</label>
                            <span><?php echo isset($form['submitted_at']) ? date('F d, Y', strtotime($form['submitted_at'])) : '<span style="color:#888;">N/A</span>'; ?></span>
                        </div>
                        <div class="info-group">
                            <label>Status:</label>
                            <span class="badge <?php echo !empty($form['is_reset']) ? 'badge-warning' : 'badge-success'; ?>">
                                <?php echo !empty($form['is_reset']) ? 'Reset' : 'Active'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="print-controls">
                <button onclick="printSection('print-area')" class="btn btn-secondary" style="margin-bottom:20px;">
                    <i class="fas fa-print"></i> Print Form
                </button>
                <div class="back-link">
                    <a href="dept_cost_sharing.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Cost Sharing Management
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    function printSection(sectionId) {
        var printContents = document.getElementById(sectionId).innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        window.location.reload();
    }
</script>

<style>
.dashboard-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 30px 10px 30px 10px;
    background: #f7fafd;
    border-radius: 12px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.07);
}

.dashboard-welcome h1 {
    color: #0a2351;
    font-size: 2.1em;
    margin-bottom: 1.2em;
    text-align: center;
    letter-spacing: 1px;
}

.print-header-area {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 24px;
    background: #eaf1fb;
    border-radius: 10px 10px 0 0;
    padding: 18px 32px;
    border-bottom: 1px solid #e3e3e3;
}

.print-logo {
    width: 40px;
    height: 40px;
    object-fit: contain;
    border-radius: 50%;
    background: #fff;
    border: 2px solid #0a2351;
    padding: 2px;
}

.print-title {
    margin: 0;
    color: #0a2351;
    font-size: 1.5em;
    font-weight: bold;
    letter-spacing: 1px;
}

.print-subtitle {
    margin: 0;
    color: #2d3e50;
    font-size: 1.1em;
    font-weight: 500;
    letter-spacing: 0.5px;
}

.print-card {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 12px rgba(10,35,81,0.07);
    margin-bottom: 30px;
    padding-bottom: 20px;
}

.card-header {
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
    background: #f5faff;
    border-radius: 10px 10px 0 0;
}

.card-header h3 {
    margin: 0;
    color: #0a2351;
    font-size: 1.15em;
    font-weight: 600;
}

.card-body {
    padding: 20px 28px 10px 28px;
}

.info-group {
    display: flex;
    margin-bottom: 13px;
    padding-bottom: 13px;
    border-bottom: 1px solid #f0f0f0;
    align-items: center;
}

.info-group:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.info-group label {
    width: 180px;
    font-weight: 600;
    color: #0a2351;
    font-size: 1.05em;
    letter-spacing: 0.2px;
}

.info-group span {
    flex: 1;
    color: #222;
    font-size: 1.05em;
}

.info-group.total {
    background: #eaf1fb;
    padding: 14px;
    border-radius: 6px;
    margin-top: 10px;
    font-size: 1.1em;
}

.info-group.total label {
    color: #0a2351;
    font-size: 1.1em;
}

.info-group.total span {
    font-weight: bold;
    color: #1e7e34;
}

.badge {
    padding: 0.18em 0.7em;
    font-size: 1em;
    font-weight: 700;
    border-radius: 0.25rem;
    display: inline-block;
}

.badge-success {
    background-color: #28a745;
    color: white;
}

.badge-warning {
    background-color: #ffc107;
    color: #212529;
}

.btn-secondary {
    background-color: #0a2351;
    color: white;
    border: none;
    padding: 0.5rem 1.2rem;
    border-radius: 4px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 1em;
    margin-top: 18px;
    cursor: pointer;
}

.btn-secondary:hover {
    background-color: #1d3c6a;
    color: white;
    text-decoration: none;
}

.message {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 4px;
}

.message.success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message.error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

@media print {
    body, html {
        background: #fff !important;
    }
    .dashboard-container, .print-card {
        box-shadow: none !important;
        background: #fff !important;
    }
    .no-print, .btn, .btn-secondary, .message {
        display: none !important;
    }
    .print-header-area {
        flex-direction: column !important;
        align-items: center !important;
        text-align: center !important;
        padding: 10px !important;
    }
    .print-logo {
        width: 20px !important;
        height: 20px !important;
        padding: 1px !important;
        margin-top: 10px !important;
        order: 2 !important;
    }
    .print-title {
        font-size: 1.2em !important;
        margin-bottom: 5px !important;
        order: 1 !important;
    }
    .print-subtitle {
        font-size: 1em !important;
        margin-bottom: 5px !important;
        order: 2 !important;
    }
    .print-card, .card-header, .card-body {
        background: #fff !important;
        box-shadow: none !important;
        padding: 0 !important;
    }
    .info-group, .info-group label, .info-group span {
        color: #000 !important;
        font-size: 0.9em !important;
    }
    .badge, .badge-success, .badge-warning {
        color: #000 !important;
        background: #eee !important;
        border: none !important;
    }
}
</style>

<?php
include 'footer.php';
?>