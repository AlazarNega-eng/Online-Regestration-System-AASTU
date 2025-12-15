<?php
session_start();
require_once 'db_connect.php';
// ... Auth check for registrar ...
if (!$conn || !($conn instanceof mysqli)) { /* ... DB error ... */ exit; }

$action = $_POST['action'] ?? null;
$errors = [];

if ($action === 'add_course' || $action === 'edit_course') {
    $course_code = trim($_POST['course_code'] ?? '');
    $course_name = trim($_POST['course_name'] ?? '');
    $course_credit = filter_input(INPUT_POST, 'course_credit', FILTER_VALIDATE_FLOAT);
    $department_name = trim($_POST['department_name'] ?? '') ?: null; // Null if empty
    $stream_name = trim($_POST['stream_name'] ?? '') ?: null;
    $year_level = trim($_POST['year_level'] ?? '') ?: null;
    $semester_in_year = trim($_POST['semester_in_year'] ?? '') ?: null;
    $description = trim($_POST['description'] ?? '') ?: null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Lookup department_id from departments table
    $department_id = null;
    if ($department_name) {
        $stmt_dept = $conn->prepare("SELECT id FROM departments WHERE department_name = ?");
        if ($stmt_dept) {
            $stmt_dept->bind_param("s", $department_name);
            $stmt_dept->execute();
            $stmt_dept->bind_result($department_id);
            $stmt_dept->fetch();
            $stmt_dept->close();
        }
        if (!$department_id) {
            $errors[] = "Selected department not found in system.";
        }
    }

    // Validation
    if (empty($course_code)) $errors[] = "Course Code is required.";
    if (empty($course_name)) $errors[] = "Course Name is required.";
    if ($course_credit === false || $course_credit < 0) $errors[] = "Invalid Credit Hours.";
    // Check for course code uniqueness (on ADD, and on EDIT if code changed)
    $course_id_to_edit = ($action === 'edit_course') ? filter_input(INPUT_POST, 'course_id', FILTER_VALIDATE_INT) : null;
    $sql_check_code = "SELECT id FROM courses WHERE course_code = ?";
    $sql_check_code .= ($course_id_to_edit) ? " AND id != ?" : "";
    $stmt_check = $conn->prepare($sql_check_code);
    if($stmt_check){
        if($course_id_to_edit) $stmt_check->bind_param("si", $course_code, $course_id_to_edit);
        else $stmt_check->bind_param("s", $course_code);
        $stmt_check->execute(); $res_check = $stmt_check->get_result();
        if($res_check->num_rows > 0) $errors[] = "Course Code '{$course_code}' already exists.";
        $stmt_check->close();
    } else {$errors[] = "DB Error checking code: ".$conn->error;}

    if (empty($errors)) {
        if ($action === 'add_course') {
            $sql = "INSERT INTO courses (course_code, course_name, course_credit, department_name, department_id, stream_name, year_level, semester_in_year, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if($stmt) $stmt->bind_param("ssdssssssi", $course_code, $course_name, $course_credit, $department_name, $department_id, $stream_name, $year_level, $semester_in_year, $description, $is_active);
        } else { // edit_course
            if(!$course_id_to_edit) {$errors[] = "Course ID missing for update.";}
            else {
                $sql = "UPDATE courses SET course_code=?, course_name=?, course_credit=?, department_name=?, department_id=?, stream_name=?, year_level=?, semester_in_year=?, description=?, is_active=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                if($stmt) $stmt->bind_param("ssdssssssii", $course_code, $course_name, $course_credit, $department_name, $department_id, $stream_name, $year_level, $semester_in_year, $description, $is_active, $course_id_to_edit);
            }
        }

        if (empty($errors) && $stmt && $stmt->execute()) {
            $_SESSION['success'] = "Course " . ($action === 'add_course' ? "added" : "updated") . " successfully.";
        } elseif(empty($errors)) {
            $errors[] = "Failed to " . ($action === 'add_course' ? "add" : "update") . " course: " . ($stmt ? $stmt->error : $conn->error);
        }
        if(isset($stmt) && $stmt) $stmt->close();
    }
} else { $errors[] = "Invalid action."; }

if (!empty($errors)) { $_SESSION['error'] = implode("<br>", $errors); $_SESSION['form_data'] = $_POST; }
$conn->close();
$redirect_url = ($action === 'edit_course' && $course_id_to_edit) ? "admin_add_edit_course.php?course_id=" . $course_id_to_edit : "admin_manage_courses.php";
if ($action === 'add_course' && !empty($errors)) $redirect_url = "admin_add_edit_course.php"; // Stay on add form if error
header("Location: " . $redirect_url);
exit;
?>