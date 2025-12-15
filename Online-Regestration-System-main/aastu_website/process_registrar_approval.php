<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') {
    $_SESSION['error'] = "Access denied.";
    if ($conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}

// --- Check Connection ---
if ($conn === false || !($conn instanceof mysqli)) {
    $_SESSION['error'] = "Database connection failed.";
    error_log("Process Registrar Approval: DB connection failed.");
    header("Location: admin_manage_students.php");
    exit;
}

// --- Check if form submitted ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['profile_id']) && isset($_POST['action'])) {

    $profile_id = filter_input(INPUT_POST, 'profile_id', FILTER_VALIDATE_INT);
    $action = $_POST['action']; // 'approve' or 'reject'
    $new_status = '';

    if ($action === 'approve') {
        $new_status = 'approved';
    } elseif ($action === 'reject') {
        $new_status = 'rejected';
    } else {
        $_SESSION['error'] = "Invalid action specified.";
        $conn->close();
        header("Location: admin_manage_students.php");
        exit;
    }

    if ($profile_id === false || $profile_id <= 0) {
        $_SESSION['error'] = "Invalid student profile ID.";
        $conn->close();
        header("Location: admin_manage_students.php");
        exit;
    }

    // --- Update Database (student_profiles table) ---
    // Registrar can change status regardless of current 'pending' state, unlike dept head.
    $sql = "UPDATE student_profiles SET dept_approval_status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("si", $new_status, $profile_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $_SESSION['success'] = "Student registration status changed to '" . htmlspecialchars($new_status) . "'.";
                // TODO: Add to Audit Log here
                // log_audit_action($_SESSION['user_id'], 'update_approval', 'student_profile', $profile_id, "Status changed to {$new_status}");
            } else {
                // This could happen if status was already what they tried to set it to
                $_SESSION['error'] = "No changes made to status (it might have already been '" . htmlspecialchars($new_status) . "').";
            }
        } else {
            $_SESSION['error'] = "Database error executing update: " . $stmt->error;
            error_log("Registrar Approval Error (Profile ID: $profile_id): " . $stmt->error);
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Database error preparing update: " . $conn->error;
        error_log("Registrar Approval Prepare Error: " . $conn->error);
    }

    $conn->close();
    header("Location: admin_manage_students.php"); // Redirect back to the list
    exit;
} else {
    // Not a POST request or missing data
    $_SESSION['error'] = "Invalid request.";
    $conn->close();
    header("Location: admin_manage_students.php");
    exit;
}
