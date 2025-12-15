<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn

// --- Authentication Check ---
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "User not authenticated. Please log in.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id']; // The logged-in student performing the action

// --- Check Database Connection ---
if ($conn === false || !($conn instanceof mysqli) || $conn->connect_error) {
    $db_error_msg = isset($conn) && $conn->connect_error ? $conn->connect_error : "Unknown DB connection error.";
    error_log("Process Student Reg Error: Database connection failed or invalid. Error: " . $db_error_msg);
    $_SESSION['error'] = "Critical database connection error. Please try again later or contact support.";
    header("Location: student_registration.php");
    exit;
}

// --- Check if the form was submitted via POST ---
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $_SESSION['error'] = "Invalid request method.";
    $conn->close();
    header("Location: student_registration.php");
    exit;
}

error_log("Processing student registration form for user ID: " . $user_id);

// --- Data Sanitization & Retrieval ---
$form_field_to_db_column_map = [
    'college' => 'college',
    'department' => 'department',
    'stream_choice' => 'stream_choice', // Added stream
    'first_name' => 'first_name',
    'last_name' => 'last_name',
    'birth_month' => 'birth_month',
    'birth_day' => 'birth_day',
    'birth_year' => 'birth_year',
    'gender' => 'gender',
    'ethnicity' => 'ethnicity',
    'email_address' => 'email_address',
    'phone_number' => 'phone_number',
    'grade_level' => 'grade_level',
    'semester' => 'semester',
    'res_street_address' => 'res_street_address',
    'res_street_address_2' => 'res_street_address_2',
    'res_city' => 'res_city',
    'res_state_province' => 'res_state_province',
    'res_postal_code' => 'res_postal_code',
    'res_home_area_code' => 'res_home_area_code',
    'res_home_phone_number' => 'res_home_phone_number',
    'parent_diff_address_check' => 'parent_diff_address',
    'parent_street_address' => 'parent_street_address',
    'parent_street_address_2' => 'parent_street_address_2',
    'parent_city' => 'parent_city',
    'parent_state_province' => 'parent_state_province',
    'parent_postal_code' => 'parent_postal_code'
    // supporting_file handled separately
]; // 27 data fields mapped here (map to db_columns_in_order_for_binding)

$data = [];
foreach ($form_field_to_db_column_map as $post_key => $db_col) {
    if ($post_key === 'parent_diff_address_check') {
        $data[$db_col] = isset($_POST[$post_key]) ? 1 : 0;
    } else {
        $raw_value = isset($_POST[$post_key]) ? trim($_POST[$post_key]) : null;
        $data[$db_col] = ($raw_value !== null && $raw_value !== '') ? htmlspecialchars($raw_value) : null;
    }
}

// --- File Upload Handling ---
$supporting_file_db_path = null;
$upload_error_message = null;
$old_supporting_file = null;
$stmt_old_file = $conn->prepare("SELECT supporting_file FROM student_profiles WHERE user_id = ?");
if ($stmt_old_file) {
    $stmt_old_file->bind_param("i", $user_id);
    $stmt_old_file->execute();
    $result_old_file = $stmt_old_file->get_result();
    if ($result_old_file->num_rows > 0) {
        $old_file_data = $result_old_file->fetch_assoc();
        $old_supporting_file = $old_file_data['supporting_file'];
    }
    $stmt_old_file->close();
    $supporting_file_db_path = $old_supporting_file;
} else {
    error_log("Error preparing fetch for old supporting file: " . $conn->error);
}

if (isset($_FILES['supporting_file']) && $_FILES['supporting_file']['error'] !== UPLOAD_ERR_NO_FILE) {
    // ... (Full file upload logic as provided previously, setting $supporting_file_db_path and $upload_error_message) ...
    if ($_FILES['supporting_file']['error'] === UPLOAD_ERR_OK) {
        $allowed_mimes = ['application/pdf', 'image/jpeg', 'image/png'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $file_mime_type = finfo_file($finfo, $_FILES['supporting_file']['tmp_name']);
        finfo_close($finfo);
        if (in_array($file_mime_type, $allowed_mimes)) {
            if ($_FILES['supporting_file']['size'] <= 5 * 1024 * 1024) {
                $upload_dir_relative = 'uploads/supporting_files/';
                $upload_dir_absolute = __DIR__ . '/' . $upload_dir_relative;
                if (!is_dir($upload_dir_absolute)) {
                    if (!mkdir($upload_dir_absolute, 0775, true)) {
                        $upload_error_message = "Failed to create upload directory.";
                    }
                }
                if (!$upload_error_message && is_writable($upload_dir_absolute)) {
                    $file_ext = strtolower(pathinfo($_FILES['supporting_file']['name'], PATHINFO_EXTENSION));
                    $file_name_unique = 'support_' . $user_id . '_' . time() . '.' . $file_ext;
                    $target_path_absolute = $upload_dir_absolute . $file_name_unique;
                    if (move_uploaded_file($_FILES['supporting_file']['tmp_name'], $target_path_absolute)) {
                        $supporting_file_db_path = $upload_dir_relative . $file_name_unique;
                    } else {
                        $upload_error_message = "Error uploading file.";
                        error_log("Move upload failed for user $user_id to $target_path_absolute");
                    }
                } elseif (!$upload_error_message) {
                    $upload_error_message = "Upload directory not writable.";
                }
            } else {
                $upload_error_message = "File too large (Max 5MB).";
            }
        } else {
            $upload_error_message = "Invalid file type. Detected: " . htmlspecialchars($file_mime_type);
        }
    } else {
        $upload_error_message = "File upload error: " . $_FILES['supporting_file']['error'];
    }
}
$data['supporting_file'] = $supporting_file_db_path; // Final path for DB

// --- Server-Side Validation ---
$errors = [];
if ($upload_error_message) {
    $errors[] = $upload_error_message;
}
// ... (All your validation checks for $data['field_name'] as before) ...
if (empty($data['first_name'])) $errors[] = "First Name is required."; // Example
// ... etc ...

if (!empty($errors)) {
    $_SESSION['error'] = "Please fix errors:<br>" . implode("<br>", $errors);
    $_SESSION['form_data'] = $_POST;
    $conn->close();
    header("Location: student_registration.php");
    exit;
}

$errors = [];
/* ... (All your existing validation checks for other fields) ... */
if (empty($data['college'])) $errors[] = "College is required.";
if (empty($data['department'])) $errors[] = "Department is required.";
if ($data['department'] === 'N/A (Freshman)' && $data['college'] !== 'Freshman Program') { // Make N/A consistent
    $data['department'] = 'N/A';
}
if ($data['college'] === 'Freshman Program' && $data['department'] !== 'N/A') {
    $data['department'] = 'N/A'; // Enforce N/A for freshman
}

// ** NEW: Conditional Validation for Stream Choice **
// Normalize for reliable comparison
$year_norm_val = isset($data['grade_level']) ? strtolower(str_replace(' ', '', $data['grade_level'])) : '';
$sem_norm_val = isset($data['semester']) ? strtolower(str_replace(' ', '', $data['semester'])) : '';

// Normalize for reliable comparison
$year_norm_val = isset($data['grade_level']) ? strtolower(str_replace(' ', '', $data['grade_level'])) : '';
$sem_norm_val = isset($data['semester']) ? strtolower(str_replace(' ', '', $data['semester'])) : '';
$year_num = (int)filter_var($year_norm_val, FILTER_SANITIZE_NUMBER_INT);

if (
    $data['department'] === 'Electrical and Computer Engineering' &&
    (
        ($year_num === 4 && $sem_norm_val === 'semester2') ||
        ($year_num > 4)
    )
) {
    if (empty($data['stream_choice'])) {
        $errors[] = "Stream Choice is required for Year $year_num " . ($sem_norm_val ? ucfirst($sem_norm_val) : "") . " Electrical and Computer Engineering students.";
    }
} else {
    // If conditions not met, ensure stream_choice is nullified if it was somehow submitted
    $data['stream_choice'] = null;
}

if (!empty($errors)) { /* ... Handle validation errors and redirect ... */
}

// --- Process Data (Check if profile exists, then INSERT or UPDATE) ---
error_log("Validation passed for user ID: " . $user_id . " (Student Reg)");
$profile_exists = false;
$stmt_check = $conn->prepare("SELECT id FROM student_profiles WHERE user_id = ?");
if ($stmt_check) {
    $stmt_check->bind_param("i", $user_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    if ($result_check->num_rows > 0) {
        $profile_exists = true;
    }
    $stmt_check->close();
} else {
    $_SESSION['error'] = "DB error checking profile.";
    $conn->close();
    header("Location: student_registration.php");
    exit;
}

$stmt = null;
$sql_error = false;
$execution_success = false;
$action_type = $profile_exists ? "UPDATE" : "INSERT";

// ** MODIFIED: Add stream_choice to this list and the types string **
$db_columns_in_order_for_binding = [
    'college',
    'department',
    'first_name',
    'last_name',
    'birth_month',
    'birth_day',
    'birth_year',
    'gender',
    'ethnicity',
    'email_address',
    'phone_number',
    'grade_level',
    'semester',
    'stream_choice', // ** ADDED **
    'res_street_address',
    'res_street_address_2',
    'res_city',
    'res_state_province',
    'res_postal_code',
    'res_home_area_code',
    'res_home_phone_number',
    'parent_diff_address',
    'parent_street_address',
    'parent_street_address_2',
    'parent_city',
    'parent_state_province',
    'parent_postal_code',
    'supporting_file'
]; // Total 28 data columns now

// Types: s,s, s,s,i,i,i,  s,s,s,s,s,s,  s,  s,s,s,s,s,  s,s,i,  s,s,s,s,s,  s
$data_column_types_string = "ssssiiisssssssssssssisssssss"; // ** 28 characters now ** (added one 's')

$params_for_binding = [];
foreach ($db_columns_in_order_for_binding as $col_name) {
    if ($col_name === 'birth_month' || $col_name === 'birth_day' || $col_name === 'birth_year' || $col_name === 'parent_diff_address') {
        $params_for_binding[] = isset($data[$col_name]) ? (int)$data[$col_name] : ($col_name === 'parent_diff_address' ? 0 : null);
    } else {
        $params_for_binding[] = $data[$col_name] ?? null;
    }
}

// Log for final check
error_log("DB_COLS_ORDERED count: " . count($db_columns_in_order_for_binding));
error_log("DATA_COL_TYPES length: " . strlen($data_column_types_string));
error_log("PARAMS_FOR_BINDING count: " . count($params_for_binding));


if ($profile_exists) { // UPDATE
    $set_clauses_sql = [];
    foreach ($db_columns_in_order_for_binding as $col_name) {
        $set_clauses_sql[] = "`" . $col_name . "` = ?";
    }
    $sql = "UPDATE student_profiles SET " . implode(', ', $set_clauses_sql) . ", registration_submitted_at = NOW(), dept_approval_status = 'pending', resubmission_count = resubmission_count + 1, dept_rejection_reason = NULL, last_rejection_processed_by = NULL WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $update_types = $data_column_types_string . "i"; // 28 data types + 1 for user_id
        $update_params = array_merge($params_for_binding, [$user_id]); // 28 data values + user_id
        if (strlen($update_types) !== count($update_params)) { /* Mismatch error */
        } elseif (!$stmt->bind_param($update_types, ...$update_params)) { /* Bind error */
        }
    } // ...
} else { // INSERT
    $column_list_sql = implode(', ', array_map(function ($col) {
        return "`$col`";
    }, $db_columns_in_order_for_binding));
    $placeholder_list_sql = implode(', ', array_fill(0, count($db_columns_in_order_for_binding), '?'));
    $sql = "INSERT INTO student_profiles (user_id, " . $column_list_sql . ", registration_submitted_at, dept_approval_status, resubmission_count)
                VALUES (?, " . $placeholder_list_sql . ", NOW(), 'pending', 0)";
    // '?' = 1 (user_id) + 28 (data) = 29 placeholders
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $insert_types = "i" . $data_column_types_string; // 'i' + 28 data types
        $insert_params = array_merge([$user_id], $params_for_binding); // user_id + 28 data values
        if (strlen($insert_types) !== count($insert_params)) { /* Mismatch error */
        } elseif (!$stmt->bind_param($insert_types, ...$insert_params)) { /* Bind error */
        }
    } // ...
}

// --- Execute and Final Redirect ---
if (!$sql_error && $stmt) {
    if ($stmt->execute()) {
        $execution_success = true;
        $_SESSION['success'] = "Registration information " . ($profile_exists ? "updated and resubmitted for approval" : "submitted successfully") . "!";
        error_log("Registration {$action_type} successful for user_id={$user_id}");
        // Delete old supporting file if UPDATE was successful AND a new photo was uploaded AND old one existed
        if ($action_type === 'UPDATE' && $old_supporting_file && $supporting_file_db_path && $old_supporting_file !== $supporting_file_db_path && file_exists(__DIR__ . '/' . $old_supporting_file)) {
            if (!@unlink(__DIR__ . '/' . $old_supporting_file)) {
                error_log("Could not delete old supporting file: " . __DIR__ . '/' . $old_supporting_file);
            } else {
                error_log("Deleted old supporting file: " . __DIR__ . '/' . $old_supporting_file);
            }
        }
    } else {
        error_log("Execution failed (Student Reg {$action_type}): (" . $stmt->errno . ") " . $stmt->error . " SQL: {$sql}");
        $_SESSION['error'] = "Failed to save registration. Error: " . $stmt->errno . ". Contact support.";
        $sql_error = true;
    }
    $stmt->close();
}

$conn->close();
if ($execution_success) {
    unset($_SESSION['error']);
    unset($_SESSION['form_data']);
    header("Location: dashboard.php");
    exit;
} else {
    if (empty($_SESSION['error']) && $sql_error) {
        $_SESSION['error'] = "A database error occurred while saving registration.";
    }
    $_SESSION['form_data'] = $_POST; // Save original POST to repopulate form
    header("Location: student_registration.php");
    exit;
}
