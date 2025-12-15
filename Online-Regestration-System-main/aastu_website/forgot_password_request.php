<?php
session_start();
$page_title = "Request Password Reset";
include 'header.php'; // Assuming header.php sets up basic HTML structure and links style.css
?>

<main>
    <section class="auth-section">
        <div class="auth-container">
            <h2>Forgot Your Password?</h2>
            <p class="instructions">Enter your email address below. If an account with that email exists in our system, we will send a link to reset your password.</p>

            <?php
            // Display session messages
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>'; // Errors are usually plain text
                unset($_SESSION['error']);
            }
            if (isset($_SESSION['success'])) {
                // For the success message, we output HTML directly because it contains the <a> tag
                echo '<div class="message success">' . $_SESSION['success'] . '</div>';
                unset($_SESSION['success']);
            }
            ?>

            <?php if (!isset($_SESSION['success']) || strpos($_SESSION['success'] ?? '', 'SIMULATION') === false) : // Hide form if simulation link is shown 
            ?>
                <form action="process_forgot_password.php" method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="Enter your registered email" required
                            value="<?php echo isset($_SESSION['forgot_email_attempt']) ? htmlspecialchars($_SESSION['forgot_email_attempt']) : '';
                                    unset($_SESSION['forgot_email_attempt']); ?>">
                    </div>
                    <button type="submit">Send Reset Link</button>
                </form>
            <?php endif; ?>

            <div class="back-to-login">
                <a href="login.php">← Back to Login</a>
            </div>
        </div>
    </section>
</main>

<?php
if (isset($conn) && $conn instanceof mysqli) $conn->close(); // Close global $conn if open
include 'footer.php';
?>