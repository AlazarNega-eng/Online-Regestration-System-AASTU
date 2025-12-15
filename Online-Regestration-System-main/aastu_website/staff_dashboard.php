<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    $_SESSION['error'] = "Access denied. Please log in as Staff Member.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "Staff Dashboard";

// Get staff member's assigned department and tasks
$department = '';
$assigned_tasks = [];
try {
    $stmt = $conn->prepare("
        SELECT ds.department, ds.assigned_tasks 
        FROM department_staff ds 
        WHERE ds.user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $department = $row['department'];
        $assigned_tasks = explode(',', $row['assigned_tasks']);
    } else {
        // Staff member not found in department_staff table
        $_SESSION['error'] = "Your staff account is not properly configured. Please contact your department head.";
        header("Location: login.php");
        exit;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching staff information: " . $e->getMessage();
    header("Location: login.php");
    exit;
}

include 'header.php';
?>

<section class="dashboard-section">
    <div class="dashboard-container">
        <div class="dashboard-welcome">
            <h1>Staff Portal</h1>
            <?php if (!empty($department)): ?>
                <h2 style="font-weight:normal; font-size:1.3em; color:#0a2351;">Department of <?php echo htmlspecialchars($department); ?></h2>
            <?php endif; ?>
            <p>Welcome, <?php echo htmlspecialchars($username); ?>! Manage your assigned tasks for the department.</p>
            <?php
            if (isset($_SESSION['success'])) {
                echo '<div class="message success" style="margin-top: 1rem;">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            if (isset($_SESSION['error'])) {
                echo '<div class="message error" style="margin-top: 1rem;">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            ?>
        </div>

        <div class="dashboard-grid">
            <?php if (in_array('registration', $assigned_tasks)): ?>
            <div class="dashboard-card">
                <i class="fas fa-user-graduate"></i>
                <h3>Student Registration</h3>
                <p>Review and process student registration applications.</p>
                <a href="staff_view_registrations.php" class="cta cta-outline">View Applications</a>
            </div>
            <?php endif; ?>

            <?php if (in_array('cost_sharing', $assigned_tasks)): ?>
            <div class="dashboard-card">
                <i class="fas fa-file-invoice-dollar"></i>
                <h3>Cost Sharing</h3>
                <p>Review and process cost sharing forms.</p>
                <a href="staff_cost_sharing.php" class="cta cta-outline">View Forms</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?> 