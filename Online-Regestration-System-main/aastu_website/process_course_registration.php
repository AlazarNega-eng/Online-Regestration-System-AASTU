<?php
session_start();
require_once 'db_connect.php';
require_once 'helpers.php'; // For get_setting(), normalizeYearSemester()

// --- Auth Check & DB Connection ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    $_SESSION['error'] = "Access denied.";
    header("Location: login.php");
    exit;
}
if (!$conn || !($conn instanceof mysqli)) {
    $_SESSION['error'] = "Database connection error.";
    header("Location: course_registration.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Fetch student's profile
$stmt_profile = $conn->prepare("SELECT grade_level, semester FROM student_profiles WHERE user_id = ?");
$stmt_profile->bind_param("i", $user_id);
$stmt_profile->execute();
$res_profile = $stmt_profile->get_result();
$student_profile = $res_profile->fetch_assoc();
$stmt_profile->close();

if (!$student_profile) {
    $_SESSION['error'] = "Your student profile is not found or incomplete.";
    $conn->close();
    header("Location: course_registration.php");
    exit;
}

// Normalize year/semester for both Arabic and Roman numerals
$year_levels = [
    $student_profile['grade_level'],
    normalizeYearSemester($student_profile['grade_level'])
];
$semesters = [
    $student_profile['semester'],
    normalizeYearSemester($student_profile['semester'])
];

// Fetch active registration period for this student
$sql = "SELECT * FROM registration_periods WHERE is_active = 1 AND (year_level = ? OR year_level = ?) AND (semester_in_year = ? OR semester_in_year = ?) ORDER BY academic_year DESC LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssss", $year_levels[0], $year_levels[1], $semesters[0], $semesters[1]);
$stmt->execute();
$result = $stmt->get_result();
$period = $result->fetch_assoc();
$stmt->close();

if (!$period) {
    $_SESSION['error'] = "Registration is not open for your year and semester.";
    $conn->close();
    header("Location: course_registration.php");
    exit;
}

$academic_year_from_settings = $period['academic_year'];
$semester_from_settings = $period['semester_in_year'];
$max_credit_load_setting = (int)$period['max_credit_load'];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['course_ids']) && is_array($_POST['course_ids'])) {
    $selected_course_ids_from_form = $_POST['course_ids'];
    $academic_year_from_form = $_POST['academic_year'] ?? null;
    $semester_registered_from_form = $_POST['semester_registered'] ?? null;

    // 1. Validate Term Consistency
    if ($academic_year_from_form !== $academic_year_from_settings || $semester_registered_from_form !== $semester_from_settings) {
        $_SESSION['error'] = "Registration term mismatch or has changed. Please refresh and try registering again.";
        $conn->close();
        header("Location: course_registration.php");
        exit;
    }
    if (empty($selected_course_ids_from_form)) {
        $_SESSION['error'] = "No courses were selected for registration.";
        $conn->close();
        header("Location: course_registration.php");
        exit;
    }

    $errors = [];
    $total_selected_credits_server = 0;
    $valid_courses_to_register_server = [];
    $courses_details_for_prereq_check = []; // Store fetched course details

    // 2. Fetch details and credits of ALL selected courses FROM DB for security
    if (!empty($selected_course_ids_from_form)) {
        $ids_placeholder = implode(',', array_fill(0, count($selected_course_ids_from_form), '?'));
        $types_ids = str_repeat('i', count($selected_course_ids_from_form));
        $stmt_selected_courses = $conn->prepare("SELECT id, course_code, course_name, course_credit, department_name, stream_name, year_level, semester_in_year
                                                 FROM courses WHERE id IN ($ids_placeholder) AND is_active = 1");
        if ($stmt_selected_courses) {
            $stmt_selected_courses->bind_param($types_ids, ...$selected_course_ids_from_form);
            $stmt_selected_courses->execute();
            $res_selected_courses = $stmt_selected_courses->get_result();
            while ($course = $res_selected_courses->fetch_assoc()) {
                // Check if this course is actually for the current registration term and student's dept/stream
                // This is a crucial server-side check for course availability
                $student_profile_temp = null; // Fetch student profile again for up-to-date info
                $stmt_p = $conn->prepare("SELECT department, grade_level, semester, stream_choice FROM student_profiles WHERE user_id = ?");
                if ($stmt_p) {
                    $stmt_p->bind_param("i", $user_id);
                    $stmt_p->execute();
                    $res_p = $stmt_p->get_result();
                    if ($res_p->num_rows > 0) $student_profile_temp = $res_p->fetch_assoc();
                    $stmt_p->close();
                }

                if (!$student_profile_temp) {
                    $errors[] = "Could not verify your profile for course '{$course['course_code']}'.";
                    continue;
                }

                // Use normalized registration term for comparison
                $year_level_for_reg_courses = $period['year_level'];
                $semester_in_year_for_reg_courses = $period['semester_in_year'];

                $student_stream_temp = $student_profile_temp['stream_choice'] ?? '';
                if ($student_stream_temp === 'N/A') $student_stream_temp = '';

                // Validate course eligibility based on student profile and registration term
                if (
                    $course['department_name'] !== $student_profile_temp['department'] ||
                    normalizeYearSemester($course['year_level']) !== normalizeYearSemester($year_level_for_reg_courses) ||
                    normalizeYearSemester($course['semester_in_year']) !== normalizeYearSemester($semester_in_year_for_reg_courses) ||
                    !($course['stream_name'] == $student_stream_temp || empty($course['stream_name']) || $course['stream_name'] == '')
                ) {
                    $errors[] = "Course '{$course['course_code']} - {$course['course_name']}' is not eligible for your current profile or the registration term.";
                    continue; // Skip this course
                }

                $total_selected_credits_server += (float)$course['course_credit'];
                $courses_details_for_prereq_check[$course['id']] = $course; // Store for prereq check
            }
            $stmt_selected_courses->close();
        } else {
            $errors[] = "Error verifying selected course details: " . $conn->error;
        }
    }

    // 3. Check Credit Load Limit (Server-Side)
    if ($total_selected_credits_server > $max_credit_load_setting) {
        $errors[] = "Total selected credits ({$total_selected_credits_server}) exceed the maximum allowed load of {$max_credit_load_setting} credits.";
    }
    // Optional: if ($total_selected_credits_server < $min_credit_load_setting && $total_selected_credits_server > 0) { ... }

    // 4. Re-validate Prerequisites on Server-Side (if no credit errors yet)
    if (empty($errors) && !empty($courses_details_for_prereq_check)) {
        $completed_course_codes_server = [];
        $stmt_grades_server = $conn->prepare("SELECT DISTINCT course_code FROM student_grades WHERE user_id = ? AND (grade_letter IN ('A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D', 'P') OR grade_points >= 1.00)");
        if ($stmt_grades_server) {
            $stmt_grades_server->bind_param("i", $user_id);
            $stmt_grades_server->execute();
            $res_grades_server = $stmt_grades_server->get_result();
            while ($row_g_server = $res_grades_server->fetch_assoc()) $completed_course_codes_server[] = $row_g_server['course_code'];
            $stmt_grades_server->close();
        } else {
            $errors[] = "Error fetching completed courses for server-side prereq check: " . $conn->error;
        }

        if (empty($errors)) { // Only proceed if completed courses were fetched
            foreach ($courses_details_for_prereq_check as $course_id => $course_detail) {
                $stmt_prereq_server = $conn->prepare("SELECT pr.course_code as prereq_code FROM course_prerequisites cp JOIN courses pr ON cp.prerequisite_course_id = pr.id WHERE cp.course_id = ?");
                if ($stmt_prereq_server) {
                    $stmt_prereq_server->bind_param("i", $course_id);
                    $stmt_prereq_server->execute();
                    $res_prereq_server = $stmt_prereq_server->get_result();
                    $prereqs_for_this_course_met = true;
                    while ($pr_server = $res_prereq_server->fetch_assoc()) {
                        if (!in_array($pr_server['prereq_code'], $completed_course_codes_server)) {
                            $errors[] = "Server Check: Prerequisite '{$pr_server['prereq_code']}' for course '{$course_detail['course_code']}' is not met.";
                            $prereqs_for_this_course_met = false;
                        }
                    }
                    $stmt_prereq_server->close();
                    if ($prereqs_for_this_course_met) {
                        $valid_courses_to_register_server[] = $course_id; // Add to final list
                    }
                } else {
                    $errors[] = "Error checking server-side prereqs for {$course_detail['course_code']}: " . $conn->error;
                }
            }
        }
    }

    // --- If errors found during server-side validation, redirect back ---
    if (!empty($errors)) {
        $_SESSION['error'] = "Course registration failed due to validation errors:<br>" . implode("<br>", $errors);
        $_SESSION['form_data_courses'] = $_POST['course_ids'] ?? [];
        $conn->close();
        header("Location: course_registration.php");
        exit;
    }

    // --- Proceed with Enrollment if $valid_courses_to_register_server is not empty ---
    if (!empty($valid_courses_to_register_server)) {
        // (The rest of your INSERT loop, transaction, commit/rollback logic from before)
        // ... Use $valid_courses_to_register_server instead of $selected_course_ids_from_form ...
        // ... Ensure $academic_year_from_form and $semester_registered_from_form are used for INSERT ...
        // Example:

        $conn->begin_transaction();
        foreach ($valid_courses_to_register_server as $course_id) {
            // Check if a dropped row exists for this course/term
            $stmt_check = $conn->prepare("SELECT id FROM student_course_enrollments WHERE user_id = ? AND course_id = ? AND academic_year = ? AND semester_registered = ?");
            $stmt_check->bind_param("iiss", $user_id, $course_id, $academic_year_from_form, $semester_registered_from_form);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                // Exists: update to enrolled
                $stmt_update = $conn->prepare("UPDATE student_course_enrollments SET enrollment_status = 'enrolled' WHERE user_id = ? AND course_id = ? AND academic_year = ? AND semester_registered = ?");
                $stmt_update->bind_param("iiss", $user_id, $course_id, $academic_year_from_form, $semester_registered_from_form);
                $stmt_update->execute();
                $stmt_update->close();
                // Log course registration
                logAction('create', 'Course registration', 'Registered for course: ' . $course_id, $user_id);
            } else {
                // Not exists: insert new
                $stmt_insert = $conn->prepare("INSERT INTO student_course_enrollments (user_id, course_id, academic_year, semester_registered, enrollment_status) VALUES (?, ?, ?, ?, 'enrolled')");
                $stmt_insert->bind_param("iiss", $user_id, $course_id, $academic_year_from_form, $semester_registered_from_form);
                $stmt_insert->execute();
                $stmt_insert->close();
                // Log course registration
                logAction('create', 'Course registration', 'Registered for course: ' . $course_id, $user_id);
            }
            $stmt_check->close();
        }
        $conn->commit();
        $_SESSION['success'] = "Course registration successful!";
    } else {
        $_SESSION['error'] = "No valid courses selected or eligible for registration after server-side checks.";
    }

    $conn->close();
    header("Location: course_registration.php");
    exit;
} else {
    $_SESSION['error'] = "Invalid request. Please select courses and try again.";
    header("Location: course_registration.php");
    exit;
}
