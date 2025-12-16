<?php
session_start();
require_once 'db_connect.php';
require_once 'helpers.php'; // Needed for logAction and helpers

// --- Auth & Role Check & Connection ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') { /* ... */ exit; }
if ($conn === false || !($conn instanceof mysqli)) { /* ... */ exit; }

$action = $_POST['action'] ?? $_GET['action'] ?? null;
$errors = [];

// =========================
// === ADD USER ACTION ===
// =========================
if ($action === 'add_user' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';
    $assigned_department = ($role === 'dept_head') ? trim($_POST['assigned_department'] ?? '') : null; // Get dept only if role is dept_head

    // ... (Basic Validation as before) ...
    if ($role === 'dept_head' && empty($assigned_department)) {
        $errors[] = "Department must be assigned for a Department Head.";
    }

    // ... (Check if username or email already exists) ...

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        if ($hashed_password === false) { $errors[] = "Error hashing password."; }
        else {
            // ** MODIFIED INSERT **
            $stmt_insert = $conn->prepare("INSERT INTO users (username, email, password, role, assigned_department) VALUES (?, ?, ?, ?, ?)");
            if ($stmt_insert) {
                // Type string: sssss (username, email, password_hash, role, assigned_department)
                $stmt_insert->bind_param("sssss", $username, $email, $hashed_password, $role, $assigned_department);
                if ($stmt_insert->execute()) {
                    $_SESSION['success'] = "User '$username' created successfully.";
                    // Log user action
                    logAction('create', 'User management', 'Created new user: ' . $username, $_SESSION['user_id']);
                } else {
                    $errors[] = "Failed to create user: " . $stmt_insert->error;
                    // Log error
                    logAction('error', 'User management', 'Error creating user: ' . $stmt_insert->error, $_SESSION['user_id']);
                }
                $stmt_insert->close();
            } else { $errors[] = "Database error preparing insert: " . $conn->error; }
        }
    }
    // ... (Redirect logic for add_user as before) ...
    if (!empty($errors)) { $_SESSION['error'] = "Could not add user:<br>" . implode("<br>", $errors); $_SESSION['form_data'] = $_POST; $conn->close(); header("Location: admin_add_user.php"); exit; }
    else { $conn->close(); header("Location: admin_manage_users.php"); exit; }

// =========================
// === EDIT USER ACTION ===
// =========================
} elseif ($action === 'edit_user' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id_to_edit = filter_input(INPUT_POST, 'user_id_to_edit', FILTER_VALIDATE_INT);
    if (!$user_id_to_edit) { $errors[] = "Invalid user ID for editing."; }

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $assigned_department = ($role === 'dept_head') ? trim($_POST['assigned_department'] ?? '') : null; // Get dept only if role is dept_head, else NULL
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    // ... (Basic Validation for username, email, role as before) ...
    if ($role === 'dept_head' && empty($assigned_department)) {
        $errors[] = "Department must be assigned for a Department Head.";
    }

    // ... (Password change validation and hashing as before into $hashed_new_password and $update_password_sql_part) ...
    $update_password_sql_part = ""; $hashed_new_password = null;
    if (!empty($new_password)) { /* ... password validation ... if ok: $hashed_new_password = ...; $update_password_sql_part = ", password = ?"; */ }


    // ... (Check if username or email already exists (excluding current user)) ...

    if (empty($errors)) {
        // ** MODIFIED UPDATE **
        $sql_parts = ["username = ?", "email = ?", "role = ?", "assigned_department = ?"];
        $types = "ssss"; // For username, email, role, assigned_department
        $params = [$username, $email, $role, $assigned_department];

        if ($hashed_new_password) {
            $sql_parts[] = "password = ?";
            $types .= "s";
            $params[] = $hashed_new_password;
        }
        $params[] = $user_id_to_edit; // For WHERE clause
        $types .= "i";                 // For user_id_to_edit

        $sql = "UPDATE users SET " . implode(", ", $sql_parts) . " WHERE id = ?";
        $stmt_update = $conn->prepare($sql);

        if ($stmt_update) {
            if ($stmt_update->bind_param($types, ...$params)) {
                if ($stmt_update->execute()) {
                    $_SESSION['success'] = "User '$username' updated successfully.";
                    // Log user action
                    logAction('update', 'User management', 'Updated user: ' . $username, $_SESSION['user_id']);
                } else {
                    $errors[] = "Failed to update user: " . $stmt_update->error;
                    // Log error
                    logAction('error', 'User management', 'Error updating user: ' . $stmt_update->error, $_SESSION['user_id']);
                }
            } else { $errors[] = "Error binding parameters for update: " . $stmt_update->error; }
            $stmt_update->close();
        } else { $errors[] = "Database error preparing update: " . $conn->error; }
    }
    // ... (Redirect logic for edit_user as before) ...
    if (!empty($errors)) { $_SESSION['error'] = "Could not update user:<br>" . implode("<br>", $errors); $_SESSION['form_data'] = $_POST; $conn->close(); header("Location: admin_edit_user.php?user_id=" . $user_id_to_edit); exit; }
    else { $conn->close(); header("Location: admin_manage_users.php"); exit; }


// ===========================
// === DELETE USER ACTION ===
// ===========================
} elseif ($action === 'delete_user' && $_SERVER["REQUEST_METHOD"] == "POST") {
    // ... (Delete logic as before, ensure connection is closed) ...
    $conn->close(); header("Location: admin_manage_users.php"); exit;

} else {
    $_SESSION['error'] = "Invalid action or request method.";
    $conn->close();
    header("Location: admin_manage_users.php"); exit;
}
?>