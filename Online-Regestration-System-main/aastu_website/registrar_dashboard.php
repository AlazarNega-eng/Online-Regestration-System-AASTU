<?php
session_start();
require_once 'db_connect.php'; // May not always be needed directly, but good for consistency

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') {
    $_SESSION['error'] = "Access denied. Please log in as Registrar/Admin.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "Registrar Administration";

// You might fetch some summary stats here later (e.g., total students, pending approvals)

include 'header.php';
?>

<section class="dashboard-section">
    <div class="dashboard-container">
        <div class="dashboard-welcome">
            <h1>Registrar Administration Portal</h1>
            <p>Welcome, <?php echo htmlspecialchars($username); ?>! Manage users, students, courses, and site settings.</p>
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
                <i class="fas fa-users-cog"></i>
                <h3>User Management</h3>
                <p>Create, edit, and manage all user accounts (students, department heads).</p>
                <a href="admin_manage_users.php" class="cta cta-outline">Manage Users</a>
            </div>

            <div class="dashboard-card">
                <i class="fas fa-user-graduate"></i>
                <h3>Student Records</h3>
                <p>View and manage all student registration profiles and approvals.</p>
                <a href="admin_manage_students.php" class="cta cta-outline">Manage Students</a>
            </div>

            <div class="dashboard-card">
                <i class="fas fa-book"></i>
                <h3>Course Management</h3>
                <p>Add, edit, or remove courses offered by the university.</p>
                <a href="admin_manage_courses.php" class="cta cta-outline">Manage Courses</a>
            </div>

            <div class="dashboard-card">
                <i class="fas fa-clipboard-list"></i>
                <h3>Grade Overview</h3>
                <p>View overall grade statistics and manage grade records if necessary.</p>
                <a href="registrar_grade_overview.php" class="cta cta-outline">View Grades</a>
            </div>

            <div class="dashboard-card">
                <i class="fas fa-cogs"></i>
                <h3>Site Settings</h3>
                <p>Configure academic year, grading scales, and other site settings.</p>
                <a href="admin_registration_settings.php" class="cta cta-outline">Settings</a>
            </div>

            <div class="dashboard-card">
                <i class="fas fa-history"></i>
                <h3>Audit Logs</h3>
                <p>Track important actions and changes made within the system.</p>
                <a href="admin_audit_logs.php" class="cta cta-outline">View Logs</a>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>