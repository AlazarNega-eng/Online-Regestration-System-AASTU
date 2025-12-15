<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn

// --- Check Connection ---
if ($conn === false || !($conn instanceof mysqli)) {
    $_SESSION['error'] = "Database error. Password reset failed (E6).";
    error_log("Process Reset Password: DB connection failed.");
    header("Location: reset_password_form.php"); // Redirect back to generic state
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['token'], $_POST['email'], $_POST['new_password'], $_POST['confirm_new_password'])) {
    $token = trim($_POST['token']);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    $errors = [];

    // Validate token and email again (though mostly done on form page)
    if (empty($token)) $errors[] = "Token is missing.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email provided.";

    // Validate new password
    if (empty($new_password)) {
        $errors[] = "New password cannot be empty.";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "New password must be at least 6 characters long.";
    }
    if ($new_password !== $confirm_new_password) {
        $errors[] = "New passwords do not match.";
    }

    if (!empty($errors)) {
        $_SESSION['error'] = implode("<br>", $errors);
        // Redirect back to the form WITH THE TOKEN so user can try again if it was just a password typo
        $redirect_url = "reset_password_form.php";
        if (!empty($token)) $redirect_url .= "?token=" . urlencode($token);
        $conn->close();
        header("Location: " . $redirect_url);
        exit;
    }

    // 1. Verify token, email, not expired, not used
    $stmt_verify = $conn->prepare("SELECT id, expires_at FROM password_resets WHERE email = ? AND token = ? AND used = 0");
    if (!$stmt_verify) { /* ... DB error handling ... */
        $_SESSION['error'] = "DB Error (E7)";
        $conn->close();
        header("Location: reset_password_form.php");
        exit;
    }

    $stmt_verify->bind_param("ss", $email, $token);
    $stmt_verify->execute();
    $result_verify = $stmt_verify->get_result();

    if ($result_verify->num_rows === 1) {
        $token_data = $result_verify->fetch_assoc();
        $expires_at_dt = new DateTime($token_data['expires_at'], new DateTimeZone('UTC'));
        $now_dt = new DateTime("now", new DateTimeZone('UTC'));

        if ($now_dt < $expires_at_dt) {
            // Token is valid and not expired, proceed to update password
            $hashed_new_password = password_hash($new_password, PASSWORD_BCRYPT);
            if ($hashed_new_password === false) {
                $_SESSION['error'] = "Error processing new password. Please try again.";
                error_log("Password hashing failed for reset: " . $email);
                // Don't mark token as used if hashing fails before DB update
            } else {
                $conn->begin_transaction(); // Start transaction
                $update_success = false;

                // 2. Update user's password in users table
                $stmt_update_pass = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
                if (!$stmt_update_pass) { /* ... DB error ... */
                    $_SESSION['error'] = "DB Error (E8)";
                } else {
                    $stmt_update_pass->bind_param("ss", $hashed_new_password, $email);
                    if ($stmt_update_pass->execute()) {
                        // 3. Mark token as used in password_resets table
                        $stmt_mark_used = $conn->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
                        if (!$stmt_mark_used) { /* ... DB error ... */
                            $_SESSION['error'] = "DB Error (E9)";
                        } else {
                            $stmt_mark_used->bind_param("i", $token_data['id']);
                            if ($stmt_mark_used->execute()) {
                                $update_success = true;
                            } else {
                                $_SESSION['error'] = "Could not finalize password reset (E10).";
                                error_log("Failed to mark token as used: " . $stmt_mark_used->error);
                            }
                            $stmt_mark_used->close();
                        }
                    } else {
                        $_SESSION['error'] = "Could not update password (E11).";
                        error_log("Failed to update user password: " . $stmt_update_pass->error);
                    }
                    $stmt_update_pass->close();
                }

                if ($update_success) {
                    $conn->commit();
                    $_SESSION['success'] = "Your password has been successfully reset. You can now log in with your new password.";
                } else {
                    $conn->rollback();
                    // Error message already set by failing part
                    if (!isset($_SESSION['error'])) $_SESSION['error'] = "Password reset failed. Please try again (E12).";
                }
            }
        } else {
            $_SESSION['error'] = "Password reset link has expired. Please request a new one.";
        }
    } else {
        $_SESSION['error'] = "Invalid or already used password reset link. Please request a new one.";
    }
    $stmt_verify->close();

    $conn->close();
    // Redirect back to the reset form page to show success/error message
    $redirect_url_final = "reset_password_form.php";
    // Only include token if reset failed AND token might still be valid (e.g. password mismatch, not token expiry)
    // If token expired or used, don't include it. If success, also don't include.
    // For simplicity, always redirect without token if there was an error that wasn't a simple password mismatch
    if (isset($_SESSION['error']) && strpos($_SESSION['error'], "passwords do not match") === false && strpos($_SESSION['error'], "password cannot be empty") === false && strpos($_SESSION['error'], "must be at least 6 characters") === false) {
        // Don't send token back if it's invalid/expired/used or serious error
    } elseif (isset($_SESSION['error'])) { // Password input error, token might still be good
        $redirect_url_final .= "?token=" . urlencode($token);
    }

    header("Location: " . $redirect_url_final);
    exit;
} else {
    $_SESSION['error'] = "Invalid request to reset password.";
    if ($conn instanceof mysqli) $conn->close();
    header("Location: reset_password_form.php"); // Redirect to form, it will show error if no token
    exit;
}
