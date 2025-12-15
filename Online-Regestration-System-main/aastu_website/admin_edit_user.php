<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn
require_once 'helpers.php';

// --- Auth & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') { /* ... */ exit; }

// --- Get User ID to Edit ---
$user_id_to_edit = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
if (!$user_id_to_edit) { /* ... redirect ... */ exit; }

// --- Fetch User Data & Available Departments ---
$user_data = null; $fetch_error = null; $available_departments = [];
if ($conn && $conn instanceof mysqli && $conn->thread_id) {
    // Fetch user
    $stmt_user = $conn->prepare("SELECT username, email, role, assigned_department FROM users WHERE id = ?");
    if ($stmt_user) {
        $stmt_user->bind_param("i", $user_id_to_edit); $stmt_user->execute(); $result_user = $stmt_user->get_result();
        if ($result_user->num_rows === 1) { $user_data = $result_user->fetch_assoc(); }
        else { $fetch_error = "User not found."; }
        $stmt_user->close();
    } else { $fetch_error = "DB error fetching user: " . $conn->error; error_log($fetch_error); }

    // Fetch departments (only if user fetch was successful)
    if ($user_data && !$fetch_error) {
        $dept_result = $conn->query("SELECT DISTINCT department FROM student_profiles WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
        if ($dept_result) { while ($row = $dept_result->fetch_assoc()) { $available_departments[] = $row['department']; } $dept_result->free(); }
        else { error_log("Failed to fetch departments for admin_edit_user: " . $conn->error); }
    }
    $conn->close();
} else { $fetch_error = "Database connection error."; error_log($fetch_error); }

if (!$user_data && !isset($_SESSION['form_data'])) { $_SESSION['error'] = $fetch_error ?: "Could not load user data."; header("Location: admin_manage_users.php"); exit; }

$page_title = "Edit User: " . htmlspecialchars($user_data['username'] ?? 'Unknown');
$form_data = $_SESSION['form_data'] ?? $user_data;
unset($_SESSION['form_data']);

$available_roles = ['student' => 'Student', 'dept_head' => 'Department Head', 'registrar' => 'Registrar'];

include 'header.php';
?>

<style> /* ... (Same styles as admin_add_user.php) ... */
.department-group { display: <?php echo (getValue('role', $form_data) === 'dept_head' ? 'block' : 'none'); ?>; }
</style>

<section class="auth-section">
    <div class="auth-container">
        <h2>Edit User: <?php echo htmlspecialchars($user_data['username'] ?? 'N/A'); ?></h2>
        <?php
            if (isset($_SESSION['error'])) { /* ... display error ... */ }
            if (isset($_SESSION['success'])) { /* ... display success ... */ }
            if ($fetch_error && !$user_data) { /* ... display fetch error ... */ }
        ?>

        <?php if ($user_data || isset($_SESSION['form_data'])): ?>
        <form action="process_admin_user.php" method="POST" class="auth-form">
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id_to_edit" value="<?php echo htmlspecialchars($user_id_to_edit); ?>">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?php echo getValue('username', $form_data); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo getValue('email', $form_data); ?>" required>
            </div>
            <div class="form-group">
                <label for="role">Assign Role</label>
                <select id="role" name="role" required>
                    <option value="" disabled>Select Role</option>
                    <?php foreach ($available_roles as $role_key => $role_name): ?>
                        <option value="<?php echo $role_key; ?>" <?php echo (getValue('role', $form_data) == $role_key) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($role_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Department Assignment - Initial display set by PHP -->
            <div class="form-group department-group" id="departmentGroupEdit">
                <label for="assigned_department_edit">Assign to Department (for Dept. Head)</label>
                <select id="assigned_department_edit" name="assigned_department">
                    <option value="">-- Select Department --</option>
                     <?php if (!empty($available_departments)): ?>
                        <?php foreach ($available_departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo (getValue('assigned_department', $form_data) == $dept) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php else: ?>
                         <option value="" disabled>No departments found</option>
                    <?php endif; ?>
                </select>
            </div>

            <hr style="margin: 2rem 0;">
            <p class="password-note">Leave password fields blank to keep current password.</p>
            <div class="form-group"><label for="new_password">New Password</label><input type="password" id="new_password" name="new_password"></div>
            <div class="form-group"><label for="confirm_new_password">Confirm New Password</label><input type="password" id="confirm_new_password" name="confirm_new_password"></div>
            <button type="submit">Update User</button>
        </form>
        <?php endif; ?>
        <a href="admin_manage_users.php" class="back-link">← Back to User List</a>
    </div>
</section>

<?php include 'footer.php'; ?>