<?php
session_start();
require_once 'db_connect.php';

// --- Auth check for registrar ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') {
    $_SESSION['error'] = "Access denied.";
    header("Location: login.php");
    exit;
}

$course_id = filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT);
$prereqs = isset($_POST['prerequisites']) && is_array($_POST['prerequisites']) ? $_POST['prerequisites'] : [];

if (!$course_id) {
    $_SESSION['error'] = "Invalid course.";
    header("Location: admin_manage_courses.php");
    exit;
}

if ($conn && $conn instanceof mysqli) {
    // Remove all existing prerequisites for this course
    $stmt = $conn->prepare("DELETE FROM course_prerequisites WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $stmt->close();

    // Insert new prerequisites
    if (!empty($prereqs)) {
        $stmt = $conn->prepare("INSERT INTO course_prerequisites (course_id, prerequisite_course_id) VALUES (?, ?)");
        foreach ($prereqs as $prereq_id) {
            $prereq_id = (int)$prereq_id;
            if ($prereq_id > 0) {
                $stmt->bind_param("ii", $course_id, $prereq_id);
                $stmt->execute();
            }
        }
        $stmt->close();
    }
    $conn->close();
    $_SESSION['success'] = "Prerequisites updated successfully.";
} else {
    $_SESSION['error'] = "Database connection error.";
}

header("Location: admin_manage_prerequisites.php?course_id=" . urlencode($course_id));
exit;