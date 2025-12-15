<?php
session_start();
require_once 'db_connect.php'; // For fetching departments
require_once 'helpers.php';

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') {
    $_SESSION['error'] = "Access denied."; header("Location: login.php"); exit;
}
$page_title = "Add New User";

// Fetch distinct department names for the dropdown
$available_departments = [];
if ($conn && $conn instanceof mysqli && $conn->thread_id) { // Check if $conn is valid and open
    $dept_result = $conn->query("SELECT DISTINCT department FROM student_profiles WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
    if ($dept_result) {
        while ($row = $dept_result->fetch_assoc()) {
            $available_departments[] = $row['department'];
        }
        $dept_result->free();
    } else {
        error_log("Failed to fetch departments for admin_add_user: " . $conn->error);
    }
    // It's good practice to close the connection if it was opened by db_connect.php and not needed by footer
    // However, if header.php or footer.php also use $conn, manage it globally or pass it.
    // For this page, we assume we are done with $conn after this fetch.
    // $conn->close(); // Let's move this to the very end before footer.
}


$available_roles = [
    'student' => 'Student',
    'dept_head' => 'Department Head',
    'registrar' => 'Registrar'
];

$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);

include 'header.php';
?>

<style>
/* ... (Your existing .auth-section, .auth-container, .auth-form styles) ... */
.form-group { margin-bottom: 1.5rem; }
.form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
.form-group input, .form-group select { width: 100%; padding: 1rem; border: 1px solid #ccc; border-radius: 4px; }
.department-group {
    display: none; /* Hidden by default - JS will control this */
    margin-top: 1.5rem; /* Add some space when it appears */
    padding: 1rem;
    background-color: #f8f9fa;
    border: 1px solid #e0e4e9;
    border-radius: 4px;
}
/* Ensure message styles are present */
.message { padding: 1rem 1.5rem; margin-bottom: 1.5rem; border-radius: 5px; font-size: 1.4rem; border:1px solid transparent; text-align: left;}
.message.error { background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; }
.message.success { background-color: #d4edda; color: #155724; border-color: #c3e6cb; }
</style>

<section class="auth-section">
    <div class="auth-container">
        <h2>Add New User Account</h2>
        <?php
            if (isset($_SESSION['error'])) { echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>'; unset($_SESSION['error']); }
            // Success message not typically needed on add form initial load
        ?>
        <form action="process_admin_user.php" method="POST" class="auth-form">
            <input type="hidden" name="action" value="add_user">
            <!-- ... (username, email, password, confirm_password fields as before) ... -->
             <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?php echo getValue('username', $form_data); ?>" required>
                <span class="sub-label">3-20 characters, letters, numbers, underscores only.</span>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo getValue('email', $form_data); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                 <span class="sub-label">Minimum 6 characters.</span>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <div class="form-group">
                <label for="role">Assign Role</label>
                <!-- ** Ensure this ID is 'role' ** -->
                <select id="role" name="role" required>
                    <option value="" disabled <?php echo empty(getValue('role', $form_data)) ? 'selected' : ''; ?>>Select Role</option>
                    <?php foreach ($available_roles as $role_key => $role_name): ?>
                        <option value="<?php echo $role_key; ?>" <?php echo (getValue('role', $form_data) == $role_key) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($role_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Department Assignment - Hidden by default -->
            <!-- ** Ensure this ID is 'departmentGroupAdd' (or match JS) and contains the select with ID 'assigned_department_add' ** -->
            <div class="form-group department-group" id="departmentGroupAdd">
                <label for="assigned_department_add">Assign to Department (for Dept. Head)</label>
                <select id="assigned_department_add" name="assigned_department"> <!-- Name must be 'assigned_department' for POST -->
                    <option value="">-- Select Department --</option>
                    <?php if (!empty($available_departments)): ?>
                        <?php foreach ($available_departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo (getValue('assigned_department', $form_data) == $dept) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="" disabled>No departments configured</option>
                    <?php endif; ?>
                </select>
            </div>

            <button type="submit">Create User</button>
        </form>
        <a href="admin_manage_users.php" class="back-link">← Back to User List</a>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Logic for admin_add_user.php ---
    const roleSelectAdd = document.getElementById('role'); // Matches the select ID above
    const departmentGroupAdd = document.getElementById('departmentGroupAdd'); // Matches the div ID above
    const departmentSelectAdd = document.getElementById('assigned_department_add'); // Matches the select ID above

    function toggleDepartmentFieldAdd() {
        // Check if all elements were found
        if (!roleSelectAdd || !departmentGroupAdd || !departmentSelectAdd) {
            // console.error("Add User Form: One or more role/department elements not found.");
            return;
        }

        if (roleSelectAdd.value === 'dept_head') {
            departmentGroupAdd.style.display = 'block';
            departmentSelectAdd.required = true;
        } else {
            departmentGroupAdd.style.display = 'none';
            departmentSelectAdd.required = false;
            departmentSelectAdd.value = ''; // Clear selection if role changes away from dept_head
        }
    }

    if (roleSelectAdd) {
        roleSelectAdd.addEventListener('change', toggleDepartmentFieldAdd);
        // Initial check on page load (important if form is repopulated after error)
        toggleDepartmentFieldAdd();
    } else {
        // console.error("Add User Form: Role select field not found.");
    }
});
</script>

<?php
// Close main DB connection if it was opened by db_connect.php and still open
if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) {
    $conn->close();
}
include 'footer.php';
?>