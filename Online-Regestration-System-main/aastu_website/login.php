<?php
session_start(); // Start the session at the very beginning

// If user is already logged in, redirect them away from login page
if (isset($_SESSION['user_id'])) {
    // Redirect to appropriate dashboard based on role
    if (isset($_SESSION['role'])) {
        switch ($_SESSION['role']) {
            case 'registrar':
                header("Location: registrar_dashboard.php");
                break;
            case 'dept_head':
                header("Location: dept_dashboard.php");
                break;
            case 'student':
            default:
                header("Location: dashboard.php");
                break;
        }
    } else {
        header("Location: index.php"); // Fallback if role not set but user_id is
    }
    exit;
}

$page_title = "Login - AASTU University"; // For header include
include 'header.php'; // Include the header
?>

<main>
    <section class="auth-section">
        <div class="auth-container">
            <h2>Login to your Account</h2>

            <?php
            // Display session messages
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']); // Clear message after displaying
            }
            if (isset($_SESSION['success'])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']); // Clear message after displaying
            }
            ?>

            <form action="login_process.php" method="POST" class="auth-form">
                <div class="form-group">
                    <!-- Optional: Add labels if desired for accessibility -->
                    <!-- <label for="username_or_email">Username or Email</label> -->
                    <input type="text" id="username_or_email" name="username_or_email" placeholder="Username or Email" required
                        value="<?php echo isset($_SESSION['login_attempt_email']) ? htmlspecialchars($_SESSION['login_attempt_email']) : '';
                                unset($_SESSION['login_attempt_email']); ?>">
                </div>
                <div class="form-group" style="position:relative;">
                    <!-- <label for="password">Password</label> -->
                    <input type="password" id="password" name="password" placeholder="Password" required style="padding-right:40px;">
                    <span id="togglePassword" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); cursor:pointer;">
                        <i class="fa fa-eye" aria-hidden="true"></i>
                    </span>
                </div>

                <button type="submit">Login</button>
            </form>

            <div class="auth-link">
                Don't have an account? <a href="register.php">Sign Up</a>
            </div>

            <!-- Add Forgot Password Link -->
            <div class="forgot-password-link">
                <a href="forgot_password_request.php" style="color: #DC143C;"><strong>Forgot Password ?</strong></a>
            </div>
        </div>
    </section>
</main>

<?php
// Close DB connection if it was opened by header.php or this page (unlikely for login page)
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
include 'footer.php'; // Include the footer
?>

<!-- Password visibility toggle script -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const togglePassword = document.getElementById("togglePassword");
    const pwd = document.getElementById("password");
    if (togglePassword && pwd) {
        togglePassword.style.display = "block"; // Ensure the icon is visible
        togglePassword.addEventListener("click", function () {
            const icon = this.querySelector("i");
            if (pwd.type === "password") {
                pwd.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                pwd.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        });
    }
});
</script>