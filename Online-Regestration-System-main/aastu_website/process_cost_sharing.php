<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn
require_once 'helpers.php';    // Include helpers (contains getValue)

// --- Initial Connection Check ---
if ($conn === false || !($conn instanceof mysqli)) {
    error_log("Process Cost Sharing Error: Database connection failed from db_connect.php.");
    $_SESSION['error'] = "Critical database connection error. Please try again later or contact support.";
    header("Location: dashboard.php"); // Sensible default redirect
    exit;
}

// --- Authentication Check ---
if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    $_SESSION['error'] = "Invalid session. Please log in again.";
    $conn->close();
    header("Location: login.php");
    exit;
}
$logged_in_user_id = (int)$_SESSION['user_id'];
$logged_in_user_role = $_SESSION['role'];

// --- Check if form submitted ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $is_admin_acting = isset($_POST['admin_initiated_edit']) && $_POST['admin_initiated_edit'] == '1' && $logged_in_user_role === 'registrar';

    if ($is_admin_acting) {
        $target_user_id = filter_input(INPUT_POST, 'admin_target_user_id', FILTER_VALIDATE_INT);
        if (!$target_user_id) {
            // fallback for legacy/incorrect field name
            $target_user_id = filter_input(INPUT_POST, 'user_id_hidden', FILTER_VALIDATE_INT);
        }
        if (!$target_user_id) {
            $_SESSION['error'] = "Invalid student ID for admin submission.";
            $conn->close();
            header("Location: admin_manage_students.php");
            exit;
        }
    } else {
        if ($logged_in_user_role !== 'student') {
            $_SESSION['error'] = "Access Denied: Only students can submit this form.";
            $conn->close();
            if ($logged_in_user_role === 'dept_head') header("Location: dept_dashboard.php");
            else header("Location: index.php");
            exit;
        }
        $target_user_id = $logged_in_user_id;
    }

    error_log("--- process_cost_sharing.php (Target User ID: {$target_user_id}, Admin: " . ($is_admin_acting ? 'Yes' : 'No') . ") ---");

    // --- Define $db_map (FROM STEP 1 - THIS IS CRUCIAL) ---
    $db_map = [
        'full_name' => ['s', null],
        'identity_no' => ['s', null],
        'sex' => ['s', null],
        'nationality' => ['s', null],
        'birth_date_str' => ['s', null],
        'place_of_birth' => ['s', null],
        'birth_place_region' => ['s', null],
        'birth_place_zone' => ['s', null],
        'birth_place_wereda' => ['s', null],
        'birth_place_town' => ['s', null],
        'birth_place_kebele' => ['s', null],
        'birth_place_house_no' => ['s', null],
        'birth_place_po_box' => ['s', null],
        'birth_place_phone_no' => ['s', null],
        'mother_adopter_full_name' => ['s', null],
        'mother_adopter_region' => ['s', null],
        'mother_adopter_zone' => ['s', null],
        'mother_adopter_wereda' => ['s', null],
        'mother_adopter_city_town' => ['s', null],
        'photo_filename' => ['s', null],
        'prep_school_name' => ['s', null],
        'prep_date_completed' => ['s', null],
        'university_name' => ['s', null],
        'faculty_school' => ['s', null],
        'year_of_entrance' => ['s', null],
        'department' => ['s', null],
        'study_year_circle' => ['s', null],
        'withdrawn_previously' => ['i', 'withdrawn_previously_check'],
        'date_of_withdraw' => ['s', null],
        'withdraw_semester' => ['s', null],
        'transferred_from_other' => ['i', 'transferred_from_other_check'],
        'transfer_source_institute' => ['s', null],
        'transfer_college_faculty' => ['s', null],
        'transfer_department' => ['s', null],
        'date_of_transfer' => ['s', null],
        'transfer_semester' => ['s', null],
        'prev_stay_cost_figures' => ['d', null],
        'prev_stay_cost_words' => ['s', null],
        'demand_service_kind' => ['s', null],
        'demand_service_cash' => ['s', null],
        'estimated_cost_tuition' => ['d', null],
        'estimated_cost_food' => ['d', null],
        'estimated_cost_boarding' => ['d', null],
        'estimated_cost_total' => ['d', null],
        'advance_payment_date' => ['s', null],
        'advance_payment_discount' => ['s', null],
        'advance_payment_receipt_no' => ['s', null],
        'payment_option' => ['s', null],
        'beneficiary_signature_date' => ['s', null],
        'clearance_reason' => ['s', null]
    ];

    // --- Data Sanitization & Retrieval ---
    $data = [];
    foreach ($db_map as $db_col => $info) {
        $post_key = $info[1] ?? $db_col;
        $type_char = $info[0];
        $value = null;
        if ($type_char === 'i' && ($post_key === 'withdrawn_previously_check' || $post_key === 'transferred_from_other_check')) {
            $value = isset($_POST[$post_key]) ? 1 : 0;
        } elseif ($post_key === 'demand_service_kind' || $post_key === 'demand_service_cash') {
            if (isset($_POST[$post_key]) && is_array($_POST[$post_key])) {
                $sanitized_values = array_map('htmlspecialchars', array_map('trim', $_POST[$post_key]));
                $value = implode(',', $sanitized_values);
            } else {
                $value = null;
            }
        } elseif ($type_char === 'd') {
            $raw_val = isset($_POST[$post_key]) ? trim($_POST[$post_key]) : null;
            $value = ($raw_val !== null && $raw_val !== '' && is_numeric(str_replace(',', '', $raw_val))) ? filter_var(str_replace(',', '', $raw_val), FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) : null;
        } else {
            $raw_val = isset($_POST[$post_key]) ? trim($_POST[$post_key]) : null;
            $value = ($raw_val !== null && $raw_val !== '') ? htmlspecialchars($raw_val) : null;
        }
        $data[$db_col] = $value;
    }
    if ($data['withdrawn_previously'] == 0) {
        $data['date_of_withdraw'] = null;
        $data['withdraw_semester'] = null;
    }
    if ($data['transferred_from_other'] == 0) {
        $data['transfer_source_institute'] = null;
        $data['transfer_college_faculty'] = null;
        $data['transfer_department'] = null;
        $data['date_of_transfer'] = null;
        $data['transfer_semester'] = null;
    }

    // --- File Upload Handling ---
    $upload_dir = "Uploads/cost_sharing_photos/";
    $photo_filename = null;
    $upload_error = null;
    $old_photo_filename = null;
    $stmt_fetch_old_photo = $conn->prepare("SELECT photo_filename FROM cost_sharing_forms WHERE user_id = ?");
    if ($stmt_fetch_old_photo) {
        $stmt_fetch_old_photo->bind_param("i", $target_user_id);
        $stmt_fetch_old_photo->execute();
        $result_old_photo = $stmt_fetch_old_photo->get_result();
        if ($result_old_photo->num_rows > 0) {
            $d_old = $result_old_photo->fetch_assoc();
            $old_photo_filename = $d_old['photo_filename'];
        }
        $stmt_fetch_old_photo->close();
        $photo_filename = $old_photo_filename;
    } else {
        error_log("Error preparing fetch for old photo: " . $conn->error);
    }

    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == UPLOAD_ERR_OK) {
        $tmp_name = $_FILES["profile_photo"]["tmp_name"];
        $original_name = basename($_FILES["profile_photo"]["name"]);
        $file_extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png'];
        if (in_array($file_extension, $allowed_types)) {
            $new_photo_filename = "user_" . $target_user_id . "_costshare_" . time() . "." . $file_extension;
            $destination = $upload_dir . $new_photo_filename;
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0755, true);
            }
            if (move_uploaded_file($tmp_name, $destination)) {
                $photo_filename = $new_photo_filename;
            } else {
                $upload_error = "Failed to move uploaded photo.";
                $photo_filename = $old_photo_filename;
                error_log($upload_error . " Dest: " . $destination);
            }
        } else {
            $upload_error = "Invalid photo file type.";
            $photo_filename = $old_photo_filename;
        }
    } elseif (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] != UPLOAD_ERR_NO_FILE) {
        $upload_error = "Photo upload error code: " . $_FILES['profile_photo']['error'];
        $photo_filename = $old_photo_filename;
        error_log($upload_error);
    }
    $data['photo_filename'] = $photo_filename; // Set the final determined filename in $data

    // --- Server-Side Validation ---
    $errors = [];
    if ($upload_error) $errors[] = $upload_error;
    if (empty($data['full_name'])) $errors[] = "Full Name is required.";
    if (empty($data['identity_no'])) $errors[] = "Identity Number is required.";
    if (empty($data['sex'])) $errors[] = "Sex is required.";
    if (empty($data['nationality'])) $errors[] = "Nationality is required.";
    if (empty($data['birth_date_str'])) $errors[] = "Date of Birth is required.";
    if (empty($data['payment_option'])) $errors[] = "Payment/Service Option is required.";
    if (empty($data['beneficiary_signature_date'])) $errors[] = "Signature Date is required.";

    // --- Process Data if No Validation Errors ---
    if (empty($errors)) {
        error_log("Validation passed for Cost Sharing, Target User ID: " . $target_user_id);
        $db_operation_failed = false;

        $existing_record = false;
        $stmt_check = $conn->prepare("SELECT id FROM cost_sharing_forms WHERE user_id = ?");
        if ($stmt_check) {
            $stmt_check->bind_param("i", $target_user_id);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();
            if ($result_check->num_rows > 0) $existing_record = true;
            $stmt_check->close();
            error_log("Existing record check. Found: " . ($existing_record ? 'Yes' : 'No'));
        } else {
            $errors[] = "DB Error checking existing record: " . $conn->error;
            $db_operation_failed = true;
            error_log("Cost Share Check Prepare Error: " . $conn->error);
        }

        if (empty($errors) && !$db_operation_failed) {
            $data['user_id'] = $target_user_id;
            $data['submitted_at'] = date('Y-m-d H:i:s');
            $data['is_reset'] = 0; // Set is_reset to 0 for new submissions

            if ($existing_record) {
                // Update existing record
                $update_fields = [];
                $types = '';
                $params = [];
                
                foreach ($data as $key => $value) {
                    if ($key !== 'user_id') { // Skip user_id in update
                        $update_fields[] = "$key = ?";
                        if ($key === 'withdrawn_previously' || $key === 'transferred_from_other' || $key === 'is_reset') {
                            $types .= 'i';
                        } elseif (in_array($key, ['estimated_cost_tuition', 'estimated_cost_food', 'estimated_cost_boarding', 'estimated_cost_total', 'prev_stay_cost_figures'])) {
                            $types .= 'd';
                        } else {
                            $types .= 's';
                        }
                        $params[] = $value;
                    }
                }
                
                // Add user_id for WHERE clause
                $types .= 'i';
                $params[] = $target_user_id;
                
                $sql = "UPDATE cost_sharing_forms SET " . implode(', ', $update_fields) . " WHERE user_id = ?";
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param($types, ...$params);
                    
                    if ($stmt->execute()) {
                        if ($stmt->affected_rows > 0) {
                            $_SESSION['success'] = "Cost sharing form updated successfully.";
                            // Log form update
                            logAction('update', 'Cost sharing form', 'Updated cost sharing form', $target_user_id);
                        } else {
                            $_SESSION['success'] = "No changes were made to the cost sharing form.";
                        }
                        $stmt->close();
                        $conn->close();
                        header("Location: " . ($is_admin_acting ? "admin_manage_students.php" : "dashboard.php"));
                        exit;
                    } else {
                        $_SESSION['error'] = "Error updating cost sharing form: " . $stmt->error;
                        // Log error
                        logAction('error', 'Cost sharing form', 'Error updating form: ' . $stmt->error, $target_user_id);
                        $stmt->close();
                    }
                } else {
                    $errors[] = "Database error: " . $conn->error;
                    error_log("Cost sharing form update preparation error: " . $conn->error);
                }
            } else {
                // Insert new record
                $columns = implode(', ', array_keys($data));
                $placeholders = implode(', ', array_fill(0, count($data), '?'));
                $sql = "INSERT INTO cost_sharing_forms ($columns) VALUES ($placeholders)";

                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    // Bind parameters dynamically
                    $types = '';
                    $params = [];
                    foreach ($data as $key => $value) {
                        if ($key === 'withdrawn_previously' || $key === 'transferred_from_other' || $key === 'is_reset') {
                            $types .= 'i';
                        } elseif (in_array($key, ['estimated_cost_tuition', 'estimated_cost_food', 'estimated_cost_boarding', 'estimated_cost_total', 'prev_stay_cost_figures'])) {
                            $types .= 'd';
                        } else {
                            $types .= 's';
                        }
                        $params[] = $value;
                    }
                    $stmt->bind_param($types, ...$params);

                    if ($stmt->execute()) {
                        if ($stmt->affected_rows > 0) {
                            $_SESSION['success'] = "Cost sharing form submitted successfully.";
                            // Log form submission
                            logAction('create', 'Cost sharing form', 'New cost sharing form submitted', $target_user_id);
                        } else {
                            $_SESSION['error'] = "No changes were made to the cost sharing form.";
                        }
                        $stmt->close();
                        $conn->close();
                        header("Location: " . ($is_admin_acting ? "admin_manage_students.php" : "dashboard.php"));
                        exit;
                    } else {
                        $_SESSION['error'] = "Error submitting cost sharing form: " . $stmt->error;
                        // Log error
                        logAction('error', 'Cost sharing form', 'Error submitting form: ' . $stmt->error, $target_user_id);
                        $stmt->close();
                    }
                } else {
                    $errors[] = "Database error: " . $conn->error;
                    error_log("Cost sharing form preparation error: " . $conn->error);
                }
            }
        }
    }

    // --- Redirect Logic ---
    $redirect_to_on_error = "cost_sharing.php";
    if ($is_admin_acting) {
        $redirect_to_on_error = "cost_sharing.php?admin_edit_user_id=" . $target_user_id;
    }

    if (!$db_operation_failed && empty($errors)) {
        $redirect_to_on_success = $is_admin_acting ? "admin_manage_students.php" : "dashboard.php";
        unset($_SESSION['form_data']);
        if ($conn instanceof mysqli) $conn->close();
        header("Location: " . $redirect_to_on_success);
        exit;
    } else {
        $_SESSION['error'] = "Failed to submit form. Please fix errors:<br>" . implode("<br>", $errors);
        $_SESSION['form_data'] = $_POST;
        if ($conn instanceof mysqli) $conn->close();
        header("Location: " . $redirect_to_on_error);
        exit;
    }
} else {
    $_SESSION['error'] = "Invalid request.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    $fallback_redirect = ($logged_in_user_role === 'registrar') ? 'admin_manage_students.php' : (($logged_in_user_role === 'dept_head') ? 'dept_dashboard.php' : (($logged_in_user_role === 'student') ? 'cost_sharing.php' : 'login.php'));
    header("Location: " . $fallback_redirect);
    exit;
}
