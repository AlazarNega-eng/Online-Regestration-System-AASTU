<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn

$page_title = "Reset Your Password";
$token_valid = false;
$token_from_url = null;
$user_email_for_reset = null;

// --- Check Connection ---
if ($conn === false || !($conn instanceof mysqli)) {
    $_SESSION['error_reset_page'] = "Database connection error. Cannot proceed with password reset."; // Use different session key
    // No header redirect here, let the page load and show error
} else {
    if (isset($_GET['token'])) {
        $token_from_url = trim($_GET['token']);

        // Validate token: exists, not expired, not used
        $stmt_validate = $conn->prepare("SELECT email, expires_at FROM password_resets WHERE token = ? AND used = 0");
        if (!$stmt_validate) {
            $_SESSION['error_reset_page'] = "Database error validating token (E5).";
            error_log("Prepare failed (validate token): " . $conn->error);
        } else {
            $stmt_validate->bind_param("s", $token_from_url);
            $stmt_validate->execute();
            $result_validate = $stmt_validate->get_result();

            if ($result_validate->num_rows === 1) {
                $token_data = $result_validate->fetch_assoc();
                $user_email_for_reset = $token_data['email'];
                $expires_at_dt = new DateTime($token_data['expires_at'], new DateTimeZone('UTC'));
                $now_dt = new DateTime("now", new DateTimeZone('UTC'));

                if ($now_dt < $expires_at_dt) {
                    $token_valid = true; // Token is good!
                } else {
                    $_SESSION['error_reset_page'] = "This password reset link has expired. Please request a new one.";
                    error_log("Expired token attempt: " . $token_from_url);
                    // Optional: Mark expired tokens as used or delete them
                    // $stmt_mark_expired = $conn->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
                    // $stmt_mark_expired->bind_param("s", $token_from_url); $stmt_mark_expired->execute(); $stmt_mark_expired->close();
                }
            } else {
                $_SESSION['error_reset_page'] = "Invalid or already used password reset link. Please request a new one.";
                error_log("Invalid/used token attempt: " . $token_from_url);
            }
            $stmt_validate->close();
        }
    } /*else {
        $_SESSION['error_reset_page'] = "No reset token provided. Please use the link from your email.";
    }*/
    $conn->close(); // Close connection
}

include 'header.php';
?>

<section class="auth-section">
    <div class="auth-container">
        <h2>Reset Your Password</h2>

        <?php
        // Use 'error_reset_page' for errors specific to this page loading
        if (isset($_SESSION['error_reset_page'])) {
            echo '<div class="message error">' . htmlspecialchars($_SESSION['error_reset_page']) . '</div>';
            unset($_SESSION['error_reset_page']);
        }
        // Use 'error' for errors from the processing script if redirected back here
        if (isset($_SESSION['error'])) {
            echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) { // For success message after reset
            echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
            unset($_SESSION['success']);
            //echo '<div class="back-to-login" style="text-align:center;"><a href="login.php" class="cta cta-outline">Proceed to Login</a></div>';
        }
        ?>

        <?php if ($token_valid && !isset($_SESSION['success'])): // Show form only if token is valid and not yet reset 
        ?>
            <p class="instructions">Enter your new password below for email: <?php echo htmlspecialchars($user_email_for_reset); ?></p>
            <form action="process_reset_password.php" method="POST" class="auth-form">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token_from_url); ?>">
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($user_email_for_reset); ?>">
                <div class="form-group">
                    <label for="new_password" style="display:block; text-align:left; margin-bottom:5px;">New Password</label>
                    <input type="password" id="new_password" name="new_password" required>
                    <span class="sub-label" style="font-size: 1.2rem; color: #555; display: block; text-align: left;">Minimum 6 characters.</span>
                </div>
                <div class="form-group">
                    <label for="confirm_new_password" style="display:block; text-align:left; margin-bottom:5px;">Confirm New Password</label>
                    <input type="password" id="confirm_new_password" name="confirm_new_password" required>
                </div>
                <button type="submit">Reset Password</button>
            </form>
        <?php elseif (!isset($_SESSION['success'])): // Token not valid or expired, and no success message yet 
        ?>
            <p class="instructions">If you need to reset your password again, please <a href="forgot_password_request.php">request a new reset link</a>.</p>
            <div class="back-to-login">
                <a href="login.php">← Back to Login</a>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php include 'footer.php'; ?>