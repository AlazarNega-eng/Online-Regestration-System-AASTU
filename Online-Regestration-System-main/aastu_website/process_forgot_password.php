<?php
session_start();
require_once 'db_connect.php';

// --- Configuration ---
$token_validity_duration = "+1 hour"; // How long the reset token is valid

// --- Check Connection ---
if ($conn === false || !($conn instanceof mysqli)) {
    $_SESSION['error'] = "Database connection error. Please try again later.";
    error_log("Process Forgot Password: DB connection failed.");
    header("Location: forgot_password_request.php"); exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    $email_input = trim($_POST['email']);
    $_SESSION['forgot_email_attempt'] = $email_input; // Store for pre-filling on error

    $email = filter_var($email_input, FILTER_SANITIZE_EMAIL);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // Validate after sanitizing
        $_SESSION['error'] = "Invalid email format provided.";
        $conn->close();
        header("Location: forgot_password_request.php"); exit;
    }

    // 1. Check if email exists in the users table
    $stmt_check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
    if (!$stmt_check_email) { /* ... DB error handling ... */ $_SESSION['error'] = "DB Error (E1)"; $conn->close(); header("Location: forgot_password_request.php"); exit;}
    $stmt_check_email->bind_param("s", $email);
    $stmt_check_email->execute();
    $result_email = $stmt_check_email->get_result();

    $email_exists = ($result_email->num_rows === 1);
    $stmt_check_email->close(); // Close this statement

    // Always show a generic success message to prevent email enumeration,
    // but only proceed with token generation and "email sending" if the email actually exists.
    $generic_success_message = "If an account with that email address exists in our system, a password reset link has been sent. Please check your inbox (and spam folder). The link will be valid for 1 hour.";

    if ($email_exists) {
        $token = bin2hex(random_bytes(32));
        $expires_at_dt = new DateTime("now", new DateTimeZone('UTC'));
        $expires_at_dt->modify($token_validity_duration);
        $expires_at_sql = $expires_at_dt->format('Y-m-d H:i:s');

        // Optional: Delete previous, unused tokens for this email
        $stmt_delete_old = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        if($stmt_delete_old){ $stmt_delete_old->bind_param("s", $email); $stmt_delete_old->execute(); $stmt_delete_old->close(); }

        $stmt_insert_token = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        if (!$stmt_insert_token) { /* ... DB error handling ... */  $_SESSION['error'] = "DB Error (E2)"; $conn->close(); header("Location: forgot_password_request.php"); exit;}
        $stmt_insert_token->bind_param("sss", $email, $token, $expires_at_sql);

        if ($stmt_insert_token->execute()) {
            // Construct reset link
            // Ensure dirname($_SERVER['PHP_SELF']) correctly resolves to your base project path
            // If your project is in a subdirectory like 'aastu_website', it should be okay.
            // If PHP_SELF is just 'process_forgot_password.php', dirname will be '.'
            $base_url = "http://" . $_SERVER['HTTP_HOST'];
            $script_dir = dirname($_SERVER['PHP_SELF']);
            // Normalize directory separator for consistency if script_dir is just '.'
            $script_dir = ($script_dir === '.' || $script_dir === '/') ? '' : rtrim($script_dir, '/');
            $reset_link = $base_url . $script_dir . "/reset_password_form.php?token=" . $token;


            // --- !!! ACTUAL EMAIL SENDING LOGIC WOULD GO HERE !!! ---
            // (Using PHPMailer is recommended for production)

            // --- SIMULATION FOR LOCAL DEVELOPMENT ---
            // Construct the message with the link properly escaped for HTML attribute
            $link_html = '<a href="' . htmlspecialchars($reset_link) . '" style="word-break: break-all;">' . htmlspecialchars($reset_link) . '</a>';
            $_SESSION['success'] = "SIMULATION: " . $generic_success_message . "<br><br>For testing, use this link:<br>" . $link_html;
            error_log("Password reset link for " . $email . ": " . $reset_link);
            unset($_SESSION['forgot_email_attempt']); // Clear attempt on success
            // --- END SIMULATION ---

        } else {
            $_SESSION['error'] = "Could not process password reset request. Please try again. (E4)";
            error_log("Execute failed (insert token): " . $stmt_insert_token->error);
        }
        if ($stmt_insert_token) $stmt_insert_token->close();
    } else {
        // Email does not exist, but show the generic message for security
        $_SESSION['success'] = $generic_success_message;
        error_log("Forgot password attempt for non-existent email: " . $email);
        unset($_SESSION['forgot_email_attempt']); // Clear attempt on "success" (generic message)
    }

    $conn->close();
    header("Location: forgot_password_request.php");
    exit;

} else {
    $_SESSION['error'] = "Invalid request.";
    if ($conn instanceof mysqli) $conn->close();
    header("Location: forgot_password_request.php");
    exit;
}
?>