<?php
session_start();
require_once 'db_connect.php';

// Auth check (only dept_head can delete)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}

$grade_id = filter_input(INPUT_POST, 'grade_id', FILTER_VALIDATE_INT);
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

if (!$grade_id || !$user_id) {
    $_SESSION['error'] = "Invalid request.";
    header("Location: dept_enter_grades.php?user_id=" . urlencode($user_id));
    exit;
}

if ($conn && $conn instanceof mysqli) {
    $stmt = $conn->prepare("DELETE FROM student_grades WHERE id = ? AND user_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $grade_id, $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $_SESSION['success'] = "Grade deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete grade or grade not found.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Database error: " . $conn->error;
    }
    $conn->close();
} else {
    $_SESSION['error'] = "Database connection error.";
}

header("Location: dept_enter_grades.php?user_id=" . urlencode($user_id));
exit;
?>