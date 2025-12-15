<?php
session_start();
require_once 'db_connect.php';

// --- Auth Student & Connection Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    $_SESSION['error'] = "Access denied."; if(isset($conn)) $conn->close(); header("Location: login.php"); exit;
}
if (!$conn || !($conn instanceof mysqli)) { $_SESSION['error'] = "DB connection error."; header("Location: my_courses.php"); exit; }

$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enrollment_id'])) {
    $enrollment_id = filter_input(INPUT_POST, 'enrollment_id', FILTER_VALIDATE_INT);

    // TODO: Add a check here against a setting for "add_drop_period_active".
    // If not active, set error and redirect.
    // $add_drop_active = get_setting('add_drop_period_active', '0', $conn); // Example
    // if ($add_drop_active !== '1') {
    //     $_SESSION['error'] = "The course add/drop period is currently not active.";
    //     $conn->close(); header("Location: my_courses.php"); exit;
    // }


    if ($enrollment_id) {
        // Ensure the student owns this enrollment record and it's currently 'enrolled' before dropping
        $sql = "UPDATE student_course_enrollments
                SET enrollment_status = 'dropped'
                WHERE id = ? AND user_id = ? AND enrollment_status = 'enrolled'";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ii", $enrollment_id, $user_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['success'] = "Course dropped successfully.";
                    // Optional: Log this action in an audit table
                } else {
                    $_SESSION['error'] = "Could not drop course. It might have already been dropped, does not belong to you, or is not currently enrolled.";
                }
            } else {
                $_SESSION['error'] = "Error processing course drop: " . $stmt->error;
                error_log("Drop Course Execute Error (Enrollment ID: $enrollment_id, User: $user_id): " . $stmt->error);
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "Database error preparing to drop course: " . $conn->error;
            error_log("Drop Course Prepare Error: " . $conn->error);
        }
    } else {
        $_SESSION['error'] = "Invalid enrollment ID provided for dropping.";
    }
} else {
    $_SESSION['error'] = "Invalid request to drop course.";
}

$conn->close();
header("Location: my_courses.php"); // Redirect back to their course list
exit;
?>