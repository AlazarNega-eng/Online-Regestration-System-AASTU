<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn
require_once 'helpers.php'; // Provides logAction and utility functions

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}

// --- Check DB Connection First ---
if ($conn === false || !($conn instanceof mysqli)) {
    error_log("Process Grades Error: Database connection failed or invalid in db_connect.php.");
    $_SESSION['error'] = "Critical database connection error. Please try again later or contact support.";
    // Redirect back to main dashboard maybe? Or a generic error page
    header("Location: dept_dashboard.php");
    exit;
}

// --- Validate Submitted Student ID (common for both manual and CSV) ---
$student_user_id = filter_input(INPUT_POST, 'student_user_id', FILTER_VALIDATE_INT);
if (!$student_user_id) {
    $_SESSION['error'] = "Invalid student ID submitted with grades.";
    $conn->close();
    header("Location: dept_manage_grades.php"); // Go back to student list
    exit;
}

// --- Define Grade Points Mapping (Adjust based on AASTU's scale) ---
$grade_point_map = [
    'A+' => 4.00, 'A' => 4.00, 'A-' => 3.75,
    'B+' => 3.50, 'B' => 3.00, 'B-' => 2.75,
    'C+' => 2.50, 'C' => 2.00, 'C-' => 1.75,
    'D'  => 1.00, 'F' => 0.00,
    'P'  => null, // Pass grades might not have points affecting GPA
    'NG' => null, // No Grade
    ''   => null  // Handle empty selection explicitly (or treat as error)
];

$errors = [];
$row_messages = []; // To store specific row messages (errors, skips, successes)
$success_count = 0;
$skipped_count = 0;
$processed_rows_count = 0; // For CSV, number of rows attempted from file

// --- Determine Upload Type and Process ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload_type'])) {
    $upload_type = $_POST['upload_type'];
    $conn->begin_transaction(); // Start transaction for atomicity

    // Prepare statement for checking duplicates (user_id, course_code, semester, academic_year)
    $sql_check_duplicate = "SELECT id FROM student_grades WHERE user_id = ? AND course_code = ? AND semester = ? AND academic_year = ?";
    $stmt_check_duplicate = $conn->prepare($sql_check_duplicate);

    // Prepare statement for inserting grades
    $sql_insert_grade = "INSERT INTO student_grades (user_id, course_code, course_title, semester, academic_year, credit_hours, grade_letter, grade_points)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert_grade = $conn->prepare($sql_insert_grade);

    // Prepare statement to fetch course details (credits)
    $sql_fetch_course = "SELECT course_name, course_credit FROM courses WHERE course_code = ?";
    $stmt_fetch_course = $conn->prepare($sql_fetch_course);


    if (!$stmt_check_duplicate || !$stmt_insert_grade || !$stmt_fetch_course) {
        $errors[] = "Database error preparing statements: " . $conn->error;
        error_log("Grade processing prepare error: " . $conn->error);
        $conn->rollback(); // Rollback on prepare failure
        $_SESSION['error'] = implode("<br>", $errors);
        if (isset($conn) && $conn instanceof mysqli) $conn->close();
        header("Location: dept_enter_grades.php?user_id=" . $student_user_id);
        exit;
    }


    // =============================================
    //  Process CSV Upload
    // =============================================
    if ($upload_type === 'csv' && isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == UPLOAD_ERR_OK) {
        $csv_file_tmp_name = $_FILES['csv_file']['tmp_name'];
        $csv_file_name = $_FILES['csv_file']['name'];
        $csv_file_size = $_FILES['csv_file']['size'];
        $csv_file_type = $_FILES['csv_file']['type'];
        $file_ext = strtolower(pathinfo($csv_file_name, PATHINFO_EXTENSION));

        if ($file_ext !== 'csv') {
            $errors[] = "Invalid file type. Only CSV files are allowed.";
        } elseif ($csv_file_size > 2097152) { // 2MB limit, adjust as needed
            $errors[] = "File size exceeds the limit of 2MB.";
        } else {
            if (($handle = fopen($csv_file_tmp_name, "r")) !== FALSE) {
                $header = fgetcsv($handle); // Read and ignore header row (or validate it)
                if (count($header) < 5) { // Expecting at least 5-6 columns
                    $errors[] = "CSV file does not have the expected number of columns in header. Expected: Course_Code, Course_Title, Semester, Academic_Year, Credit_Hours, Grade_Letter.";
                } else {
                    $row_num_csv = 1; // Start after header
                    while (($data = fgetcsv($handle)) !== FALSE) {
                        $row_num_csv++;
                        $processed_rows_count++;

                        // Expected CSV columns:
                        // 0: Course_Code, 1: Course_Title, 2: Semester, 3: Academic_Year, 4: Credit_Hours, 5: Grade_Letter
                        if (count($data) < 6) {
                             $row_messages[] = "Row $row_num_csv (CSV): Skipped. Incorrect number of columns.";
                             $skipped_count++;
                             continue;
                        }

                        $course_code    = trim(htmlspecialchars($data[0] ?? ''));
                        $course_title   = trim(htmlspecialchars($data[1] ?? '')); // Primarily for record, can be fetched
                        $semester       = trim(htmlspecialchars($data[2] ?? ''));
                        $academic_year  = trim(htmlspecialchars($data[3] ?? ''));
                        $credit_hours_csv = trim(htmlspecialchars($data[4] ?? ''));
                        $grade_letter   = trim(strtoupper(htmlspecialchars($data[5] ?? '')));

                        $current_row_validation_errors = [];
                        if (empty($course_code)) $current_row_validation_errors[] = "Course Code missing.";
                        if (empty($semester)) $current_row_validation_errors[] = "Semester missing.";
                        if (empty($academic_year)) $current_row_validation_errors[] = "Academic Year missing.";
                        // Grade letter validation
                        if (!array_key_exists($grade_letter, $grade_point_map)) $current_row_validation_errors[] = "Invalid Grade Letter ('$grade_letter').";

                        // Fetch course details from DB to get actual credit_hours and title
                        $db_course_title = $course_title; // Use CSV title if DB lookup fails or if preferred
                        $credit_hours = filter_var($credit_hours_csv, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0]]);

                        $stmt_fetch_course->bind_param("s", $course_code);
                        if ($stmt_fetch_course->execute()) {
                            $result_course = $stmt_fetch_course->get_result();
                            if ($course_info_db = $result_course->fetch_assoc()) {
                                $db_course_title = $course_info_db['course_name']; // Prefer DB title for consistency
                                $credit_hours = (float)$course_info_db['course_credit']; // Always use DB credit hours
                            } else {
                                $current_row_validation_errors[] = "Course Code '$course_code' not found in system.";
                            }
                        } else {
                             $current_row_validation_errors[] = "Error checking course '$course_code'.";
                        }
                        $stmt_fetch_course->reset(); // Reset for next iteration

                        if ($credit_hours === false || $credit_hours < 0) $current_row_validation_errors[] = "Invalid Credit Hours ('$credit_hours_csv').";


                        if (!empty($current_row_validation_errors)) {
                            $row_messages[] = "Row $row_num_csv (CSV): Skipped. " . implode(", ", $current_row_validation_errors);
                            $skipped_count++;
                            continue;
                        }

                        $grade_points = $grade_point_map[$grade_letter];

                        // Check for duplicates
                        $stmt_check_duplicate->bind_param("isss", $student_user_id, $course_code, $semester, $academic_year);
                        if ($stmt_check_duplicate->execute()) {
                            $result_check = $stmt_check_duplicate->get_result();
                            if ($result_check->num_rows > 0) {
                                $row_messages[] = "Row $row_num_csv (CSV): Grade for '$course_code' in '$semester' ($academic_year) already exists. Skipped.";
                                $skipped_count++;
                                $stmt_check_duplicate->reset();
                                continue;
                            }
                        } else {
                            $errors[] = "Database error checking duplicates for CSV row $row_num_csv: " . $stmt_check_duplicate->error;
                            $conn->rollback(); // Critical error
                            goto end_processing; // Exit loops and transaction handling
                        }
                        $stmt_check_duplicate->reset(); // Reset for next iteration

                        // Insert grade
                        // user_id, course_code, course_title, semester, academic_year, credit_hours, grade_letter, grade_points
                        if (!$stmt_insert_grade->bind_param("issssdsd", $student_user_id, $course_code, $db_course_title, $semester, $academic_year, $credit_hours, $grade_letter, $grade_points)) {
                            $errors[] = "Row $row_num_csv (CSV): Failed to bind parameters for '$course_code'. Error: " . $stmt_insert_grade->error;
                            $conn->rollback(); goto end_processing;
                        }
                        if (!$stmt_insert_grade->execute()) {
                            if ($stmt_insert_grade->errno == 1062) { // Duplicate detected on insert (fallback)
                                $row_messages[] = "Row $row_num_csv (CSV): Grade for '$course_code' already exists (detected on insert). Skipped.";
                                $skipped_count++;
                            } else {
                                $errors[] = "Row $row_num_csv (CSV): Failed to insert grade for '$course_code'. Error (" . $stmt_insert_grade->errno . "): " . $stmt_insert_grade->error;
                                $conn->rollback(); goto end_processing;
                            }
                        } else {
                            $success_count++;
                            // $row_messages[] = "Row $row_num_csv (CSV): Grade for '$course_code' successfully recorded."; // Can be too verbose
                            // Log grade submission
                            logAction('create', 'Grade submission', 'Grades submitted for course: ' . $course_code, $student_user_id);
                        }
                        $stmt_insert_grade->reset(); // Reset for next iteration
                    }
                    fclose($handle);
                }
            } else {
                $errors[] = "Could not open the uploaded CSV file.";
            }
        }
    }
    // =============================================
    //  Process Manual Entry
    // =============================================
    elseif ($upload_type === 'manual' &&
            isset($_POST['course_code']) && is_array($_POST['course_code']) &&
            isset($_POST['course_title']) && is_array($_POST['course_title']) &&
            isset($_POST['semester']) && is_array($_POST['semester']) &&
            isset($_POST['academic_year']) && is_array($_POST['academic_year']) &&
            isset($_POST['credit_hours']) && is_array($_POST['credit_hours']) &&
            isset($_POST['grade_letter']) && is_array($_POST['grade_letter'])
    ) {
        $course_codes       = $_POST['course_code'];
        $course_titles      = $_POST['course_title'];
        $semesters          = $_POST['semester'];
        $academic_years     = $_POST['academic_year'];
        $credit_hours_list  = $_POST['credit_hours'];
        $grade_letters      = $_POST['grade_letter'];

        $count = count($course_codes);
        if ($count === 0 || count($course_titles) != $count || count($semesters) != $count ||
            count($academic_years) != $count || count($credit_hours_list) != $count ||
            count($grade_letters) != $count) {
            $errors[] = "Manual form data mismatch or no grade rows submitted. Please try again.";
            $conn->rollback();
            goto end_processing;
        }

        for ($i = 0; $i < $count; $i++) {
            $processed_rows_count++;
            $row_num_manual = $i + 1;

            $course_code    = trim(htmlspecialchars($course_codes[$i] ?? ''));
            $course_title   = trim(htmlspecialchars($course_titles[$i] ?? ''));
            $semester       = trim(htmlspecialchars($semesters[$i] ?? ''));
            $academic_year  = trim(htmlspecialchars($academic_years[$i] ?? ''));
            $credit_hours_input = $credit_hours_list[$i] ?? null;
            $grade_letter   = trim(strtoupper(htmlspecialchars($grade_letters[$i] ?? '')));

            $current_row_validation_errors = [];
            if (empty($course_code)) $current_row_validation_errors[] = "Course Code required.";
            if (empty($course_title)) $current_row_validation_errors[] = "Course Title required."; // Manual entry requires title
            if (empty($semester)) $current_row_validation_errors[] = "Semester required.";
            if (empty($academic_year)) $current_row_validation_errors[] = "Academic Year required.";

            $credit_hours = filter_var($credit_hours_input, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0]]);
            if ($credit_hours === false) $current_row_validation_errors[] = "Invalid Credit Hours value.";

            if (!array_key_exists($grade_letter, $grade_point_map)) $current_row_validation_errors[] = "Invalid Grade Letter selected.";

            // For manual entry, we can still verify course code against DB if desired, or trust user input
            // For simplicity, this example trusts manual input more, but a lookup like CSV is better

            if (!empty($current_row_validation_errors)) {
                $row_messages[] = "Manual Row $row_num_manual: Skipped. " . implode(", ", $current_row_validation_errors);
                $skipped_count++;
                continue;
            }

            $grade_points = $grade_point_map[$grade_letter];

            // Check for duplicates
            $stmt_check_duplicate->bind_param("isss", $student_user_id, $course_code, $semester, $academic_year);
            if ($stmt_check_duplicate->execute()) {
                $result_check = $stmt_check_duplicate->get_result();
                if ($result_check->num_rows > 0) {
                    $row_messages[] = "Manual Row $row_num_manual: Grade for '$course_code' in '$semester' ($academic_year) already exists. Skipped.";
                    $skipped_count++;
                    $stmt_check_duplicate->reset();
                    continue;
                }
            } else {
                $errors[] = "Database error checking duplicates for manual row $row_num_manual: " . $stmt_check_duplicate->error;
                $conn->rollback(); goto end_processing;
            }
            $stmt_check_duplicate->reset();

            // Insert grade
            if (!$stmt_insert_grade->bind_param("issssdsd", $student_user_id, $course_code, $course_title, $semester, $academic_year, $credit_hours, $grade_letter, $grade_points)) {
                 $errors[] = "Manual Row $row_num_manual: Failed to bind parameters for '$course_code'. Error: " . $stmt_insert_grade->error;
                 $conn->rollback(); goto end_processing;
            }
            if (!$stmt_insert_grade->execute()) {
                 if ($stmt_insert_grade->errno == 1062) {
                    $row_messages[] = "Manual Row $row_num_manual: Grade for '$course_code' already exists (detected on insert). Skipped.";
                    $skipped_count++;
                } else {
                    $errors[] = "Manual Row $row_num_manual: Failed to insert grade for '$course_code'. Error (" . $stmt_insert_grade->errno . "): " . $stmt_insert_grade->error;
                    $conn->rollback(); goto end_processing;
                }
            } else {
                $success_count++;
                // Log grade submission
                logAction('create', 'Grade submission', 'Grades submitted for course: ' . $course_code, $student_user_id);
            }
            $stmt_insert_grade->reset();
        }
    }
    // =============================================
    //  End of Specific Processing Type
    // =============================================
    else if ($upload_type === 'csv' && (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] != UPLOAD_ERR_OK) ){
         $errors[] = "CSV file upload failed or no file selected. Error code: " . ($_FILES['csv_file']['error'] ?? 'N/A');
    } else {
        $errors[] = "Invalid form submission or missing required grade data arrays.";
    }

    end_processing: // Label for goto

    // --- Commit or Rollback Transaction ---
    if (!empty($errors)) {
        $conn->rollback();
        $error_message_summary = "Grade submission failed due to critical errors:<br>" . implode("<br>", $errors);
        if (!empty($row_messages)) { // Append non-critical row messages if any critical error occurred
            $error_message_summary .= "<br><br>Additionally, some rows had non-critical issues or were skipped prior to the error:<br>" . implode("<br>", $row_messages);
        }
        $_SESSION['error'] = $error_message_summary;
        // Log error
        logAction('error', 'Grade submission', $error_message_summary, $student_user_id);
    } else {
        $conn->commit();
        $success_message_summary = "$success_count grade(s) successfully recorded.";
        if ($skipped_count > 0) {
            $success_message_summary .= " $skipped_count row(s) were skipped due to validation errors or duplicates.";
        }
        if ($processed_rows_count == 0 && $upload_type == 'csv' && empty($errors)) {
             $_SESSION['info'] = "CSV file was empty or contained no processable data."; // Use a different session for info
        } else {
            $_SESSION['success'] = $success_message_summary;
        }


        // If there were skips but no critical errors, show them as 'error' or 'info'
        if (!empty($row_messages) && $success_count > 0) { // Only if some succeeded
             $_SESSION['info'] = (isset($_SESSION['info']) ? $_SESSION['info'] . "<br><br>" : "") . "Details on skipped/processed rows:<br>" . implode("<br>", $row_messages);
        } elseif (!empty($row_messages)) { // All rows skipped, no success
            $_SESSION['error'] = "No grades were recorded. Details on processed rows:<br>" . implode("<br>", $row_messages);
        }
    }

    // --- Close Prepared Statements ---
    if ($stmt_check_duplicate instanceof mysqli_stmt) $stmt_check_duplicate->close();
    if ($stmt_insert_grade instanceof mysqli_stmt) $stmt_insert_grade->close();
    if ($stmt_fetch_course instanceof mysqli_stmt) $stmt_fetch_course->close();

} else {
    // Not a POST request or missing upload_type
    $_SESSION['error'] = "Invalid request method or submission type.";
}

// --- Close DB Connection and Redirect ---
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
header("Location: dept_enter_grades.php?user_id=" . $student_user_id);
exit;
?>