<?php
session_start();
require_once 'db_connect.php';

// --- Auth & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php"); exit;
}
// --- Check Connection ---
if ($conn === false || !($conn instanceof mysqli)) {
    $_SESSION['error'] = "Database connection error.";
    error_log("Process Dept Approval: DB connection failed.");
    header("Location: dept_view_students.php"); exit;
}

$dept_head_user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['profile_id'], $_POST['action'])) {
    $profile_id = filter_input(INPUT_POST, 'profile_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'];
    // Sanitize rejection_reason if provided
    $rejection_reason = isset($_POST['rejection_reason']) ? trim(htmlspecialchars($_POST['rejection_reason'], ENT_QUOTES, 'UTF-8')) : null;
    // user_id_student is also passed from the form, can be used for logging if needed
    // $student_user_id_from_form = filter_input(INPUT_POST, 'user_id_student', FILTER_VALIDATE_INT);

    $new_status = '';

    if (!$profile_id) {
         $_SESSION['error'] = "Invalid student profile ID.";
         $conn->close();
         header("Location: dept_view_students.php"); exit;
    }

    if ($action === 'approve') {
        $new_status = 'approved';
        $rejection_reason_to_save = null; // Clear any previous rejection reason
        $processed_by_to_save = null;     // Clear who processed rejection
    } elseif ($action === 'reject') {
        // Server-side validation for rejection reason
        if (empty($rejection_reason)) {
            $_SESSION['error'] = "Rejection reason cannot be empty. Please try again.";
            $conn->close();
            header("Location: dept_view_students.php"); // Redirect back
            exit;
        }
        $new_status = 'rejected';
        $rejection_reason_to_save = $rejection_reason;
        $processed_by_to_save = $dept_head_user_id;
    } else {
        $_SESSION['error'] = "Invalid action specified.";
        $conn->close();
        header("Location: dept_view_students.php"); exit;
    }

    // --- Update Database ---
    // When rejecting, also update reason and processed_by. When approving, clear them.
    // We don't change resubmission_count here; student's re-submission process handles that.
    $sql = "UPDATE student_profiles
            SET dept_approval_status = ?,
                dept_rejection_reason = ?,
                last_rejection_processed_by = ?
            WHERE id = ?"; // profile_id is the PK of student_profiles

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        // Bind parameters: s (new_status), s (rejection_reason), i (processed_by), i (profile_id)
        $stmt->bind_param("ssii", $new_status, $rejection_reason_to_save, $processed_by_to_save, $profile_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                 $_SESSION['success'] = "Student registration status successfully updated to '" . htmlspecialchars($new_status) . "'.";
                 // Optional: Add an audit log entry here
            } else {
                 // This can happen if the status was already what they tried to set it to, or if profile_id was wrong
                 $_SESSION['error'] = "Could not update status or the status was already '" . htmlspecialchars($new_status) . "'.";
            }
        } else {
             $_SESSION['error'] = "Database error executing update: " . $stmt->error;
             error_log("Dept Approval Execute Error (Profile ID: $profile_id): " . $stmt->error);
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Database error preparing update: " . $conn->error;
        error_log("Dept Approval Prepare Error (Profile ID: $profile_id): " . $conn->error);
    }

    $conn->close();
    header("Location: dept_view_students.php");
    exit;

} else {
    $_SESSION['error'] = "Invalid request method or missing data.";
    if(isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: dept_view_students.php"); exit;
}
?>