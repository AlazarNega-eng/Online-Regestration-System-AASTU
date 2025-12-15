<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied. Please log in as Department Head.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "Department Dashboard";

$department_name = '';
if (isset($conn) && $conn instanceof mysqli) {
    // Fetch assigned_department for this department head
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

if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

include 'header.php';
?>

<section class="dashboard-section">
    <div class="dashboard-container">
        <div class="dashboard-welcome">
            <h1>Department Head Portal</h1>
            <?php if (!empty($department_name)): ?>
                <h2 style="font-weight:normal; font-size:1.3em; color:#0a2351;">Department of <?php echo htmlspecialchars($department_name); ?></h2>
            <?php endif; ?>
            <p>Welcome, <?php echo htmlspecialchars($username); ?>! Manage student registrations and grades for your department.</p>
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
            <div class="dashboard-card">
                <i class="fas fa-users"></i>
                <h3>View Students</h3>
                <p>Review registered student profiles pending approval.</p>
                <a href="dept_view_students.php" class="cta cta-outline">View List</a>
            </div>

            <div class="dashboard-card">
                <i class="fas fa-edit"></i>
                <h3>Manage Grades</h3>
                <p>Enter or upload grades for students in your department.</p>
                <a href="dept_manage_grades.php" class="cta cta-outline">Manage Grades</a>
            </div>

            <div class="dashboard-card">
                <i class="fas fa-chart-bar"></i>
                <h3>Reports</h3>
                <p>View departmental statistics and reports.</p>
                <a href="dept_reports.php" class="cta cta-outline">View Reports</a>
            </div>
            
            <div class="dashboard-card">
            <i class="fas fa-file-invoice-dollar"></i>
                <h3>Cost Sharing</h3>
                <p>Manage and track cost sharing forms for your department.</p>
                <a href="dept_cost_sharing.php" class="cta cta-outline">Manage Forms</a>
            </div>
            
            <div class="dashboard-card">
                <i class="fas fa-users-cog"></i>
                <h3>Manage Staff</h3>
                <p>Add and manage department staff members.</p>
                <a href="dept_manage_staff.php" class="cta cta-outline">Manage Staff</a>
            </div>
        </div>
    </div>
</section>

<?php
include 'footer.php';
?>