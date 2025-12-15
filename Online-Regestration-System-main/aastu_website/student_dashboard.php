<?php
session_start();
require_once 'db_connect.php';

// Assume user_id is stored in session
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    $_SESSION['error'] = "User not authenticated.";
    header("Location: login.php");
    exit;
}

// Fetch student profile and status
$stmt = $conn->prepare("SELECT first_name, last_name, dept_approval_status FROM student_profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result && $result->num_rows > 0 ? $result->fetch_assoc() : null;
$stmt->close();

$page_title = "Student Dashboard";
include 'header.php';
?>

<section class="dashboard-section">
    <div class="dashboard-container">
        <h1>Welcome to AASTU</h1>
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

        <?php if ($profile): ?>
            <div class="profile-summary">
                <h2>Registration Status</h2>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']); ?></p>
                <p><strong>Status:</strong>
                    <?php
                    $status = $profile['dept_approval_status'];
                    if ($status === 'pending') {
                        echo '<span style="color: orange;">Pending</span>';
                    } elseif ($status === 'approved') {
                        echo '<span style="color: green;">Approved</span>';
                    } elseif ($status === 'rejected') {
                        echo '<span style="color: red;">Rejected</span>';
                    } else {
                        echo htmlspecialchars(ucfirst($status));
                    }
                    ?>
                </p>
                <p><a href="student_registration.php">Edit Registration</a></p>
            </div>
        <?php else: ?>
            <p>You have not submitted your registration yet. <a href="student_registration.php">Register now</a>.</p>
        <?php endif; ?>
    </div>
</section>

<?php include 'footer.php'; ?>