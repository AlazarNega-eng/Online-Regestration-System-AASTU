<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn (or sets to false)
// helpers.php is not strictly needed here if only displaying, but good to have for consistency
// require_once 'helpers.php';

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') {
    $_SESSION['error'] = "Access denied. Please log in as Registrar/Admin.";
    if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) $conn->close(); // Close if open
    header("Location: login.php");
    exit;
}

$page_title = "Manage Student Records";
$students = [];
$fetch_error = null; // For main student list
$department_fetch_error = null; // For department filter list

// --- Filters ---
$filter_approval_status = $_GET['approval_status'] ?? '';
$filter_department_search = trim($_GET['department_search'] ?? '');
$search_query = trim($_GET['search'] ?? '');

// --- Fetch Main Student Data ---
if ($conn && $conn instanceof mysqli && $conn->thread_id) { // Check if $conn from db_connect.php is valid and open
    $sql = "SELECT
                sp.id as profile_id, sp.first_name, sp.last_name, sp.email_address,
                sp.registration_submitted_at, sp.dept_approval_status,
                sp.college as student_college, sp.department as student_department,
                u.username, u.id as user_id,
                csf.id as cost_sharing_id, csf.submitted_at as cost_sharing_submitted_at
            FROM users u
            JOIN student_profiles sp ON u.id = sp.user_id
            LEFT JOIN cost_sharing_forms csf ON u.id = csf.user_id
            WHERE u.role = 'student'";

    $where_clauses = [];
    $params = [];
    $types = "";
    // Build $where_clauses, $params, $types based on filters (as in your provided code)
    if (!empty($filter_approval_status)) {
        $where_clauses[] = "sp.dept_approval_status = ?";
        $types .= "s";
        $params[] = $filter_approval_status;
    }
    if (!empty($filter_department_search) && $filter_department_search !== 'all') {
        $where_clauses[] = "sp.department LIKE ?";
        $types .= "s";
        $params[] = "%" . $filter_department_search . "%";
    }
    // ...existing code...
    if (!empty($search_query)) {
        $where_clauses[] = "(
        sp.first_name LIKE ?
        OR sp.last_name LIKE ?
        OR CONCAT(sp.first_name, ' ', sp.last_name) LIKE ?
        OR u.username LIKE ?
        OR sp.email_address LIKE ?
    )";
        $search_like = "%" . $search_query . "%";
        $types .= "sssss";
        $params = array_merge($params, [$search_like, $search_like, $search_like, $search_like, $search_like]);
    }

    if (!empty($where_clauses)) {
        $sql .= " AND " . implode(" AND ", $where_clauses);
    }
    $sql .= " ORDER BY sp.registration_submitted_at DESC, sp.last_name ASC, sp.first_name ASC";

    $stmt_students = $conn->prepare($sql);
    if ($stmt_students) {
        if (!empty($types) && !empty($params)) {
            if (!$stmt_students->bind_param($types, ...$params)) {
                $fetch_error = "Error binding student parameters: " . $stmt_students->error;
                error_log($fetch_error);
            }
        }
        if (!$fetch_error && $stmt_students->execute()) {
            $result_students = $stmt_students->get_result();
            while ($row = $result_students->fetch_assoc()) {
                $students[] = $row;
            }
            if ($result_students) $result_students->free();
        } elseif (!$fetch_error) {
            $fetch_error = "Error executing student fetch: " . $stmt_students->error;
            error_log($fetch_error . " SQL: " . $sql);
        }
        if ($stmt_students) $stmt_students->close();
    } else {
        $fetch_error = "Error preparing student fetch: " . $conn->error;
        error_log($fetch_error . " SQL: " . $sql);
    }

    // Close the main connection NOW, after fetching students
    if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) {
        $conn->close();
        // error_log("Main DB connection closed after fetching students."); // Optional debug
    }
} else {
    $fetch_error = "Database connection error (from db_connect.php) for Student Records.";
    error_log($fetch_error);
}


// --- Fetch Distinct Department Names for Filter Dropdown ---
// This section now uses a new, independent connection.
$departments_for_filter = [];
// Define DB constants again if not globally available or if db_connect.php only sets $conn
// Ensure these match your db_connect.php if you copy them.
// define('DB_SERVER_LOCAL', 'localhost');
// define('DB_USERNAME_LOCAL', 'root');
// define('DB_PASSWORD_LOCAL', '');
// define('DB_NAME_LOCAL', 'aastu_db');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // Enable exceptions for this connection attempt
try {
    // Attempt to establish a new connection specifically for departments
    $conn_depts_temp = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME); // Use defined constants
    mysqli_set_charset($conn_depts_temp, "utf8mb4");
    // error_log("Temp DB connection for departments successful."); // Optional debug

    $dept_res = $conn_depts_temp->query("SELECT DISTINCT department FROM student_profiles WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
    if ($dept_res) {
        while ($dept_row = $dept_res->fetch_assoc()) {
            $departments_for_filter[] = $dept_row['department'];
        }
        $dept_res->free();
    }
    // else: error already logged by mysqli_report if query failed

    $conn_depts_temp->close(); // Close this temporary connection
    // error_log("Temp DB connection for departments closed."); // Optional debug

} catch (mysqli_sql_exception $e) {
    $department_fetch_error = "Database error fetching departments: " . $e->getMessage();
    error_log($department_fetch_error);
    // $departments_for_filter will remain empty, dropdown will just have "All Departments"
}
mysqli_report(MYSQLI_REPORT_OFF); // Reset error reporting


// --- Include Header ---
// This line now comes AFTER all PHP logic for this page
include 'header.php';
?>

<main>
    <section class="list-section">
        <div class="list-container">
            <h1>Manage Student Records</h1>
            <?php
            if (isset($_SESSION['success'])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            if ($fetch_error && empty($students)) {
                echo '<div class="message error">' . htmlspecialchars($fetch_error) . '</div>';
            }
            if ($department_fetch_error) {
                echo '<div class="message error">Could not load department filter options: ' . htmlspecialchars($department_fetch_error) . '</div>';
            }
            ?>

            <form method="GET" action="admin_manage_students.php" class="filter-bar">
                <!-- Search -->
                <div class="form-group">
                    <label for="search">Search Student</label>
                    <input type="text" name="search" id="search" placeholder="Name, Username, Email" value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <!-- Approval Status Filter -->
                <div class="form-group">
                    <label for="approval_status">Approval Status</label>
                    <select name="approval_status" id="approval_status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo ($filter_approval_status == 'pending' ? 'selected' : ''); ?>>Pending</option>
                        <option value="approved" <?php echo ($filter_approval_status == 'approved' ? 'selected' : ''); ?>>Approved</option>
                        <option value="rejected" <?php echo ($filter_approval_status == 'rejected' ? 'selected' : ''); ?>>Rejected</option>
                    </select>
                </div>
                <!-- Department Filter -->
                <div class="form-group">
                    <label for="department_search">Department</label>
                    <select name="department_search" id="department_search">
                        <option value="">All Departments</option>
                        <?php if (!empty($departments_for_filter)): ?>
                            <?php foreach ($departments_for_filter as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo ($filter_department_search == $dept ? 'selected' : ''); ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <!-- Buttons -->
                <div class="form-group">
                    <button type="submit" class="cta">Filter</button>
                    <a href="admin_manage_students.php" class="cta cta-outline">Clear Filters</a>
                </div>
            </form>

            <?php if (!empty($students)): ?>
                <table class="student-records-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>College</th>
                            <th>Department</th>
                            <th>Profile Submitted</th>
                            <th>Approval Status</th>
                            <th>Cost Sharing</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td data-label="Name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td data-label="Username"><?php echo htmlspecialchars($student['username']); ?></td>
                                <td data-label="Email"><?php echo htmlspecialchars($student['email_address']); ?></td>
                                <td data-label="College"><?php echo htmlspecialchars($student['student_college'] ?? 'N/A'); ?></td>
                                <td data-label="Department"><?php echo htmlspecialchars($student['student_department'] ?? 'N/A'); ?></td>
                                <td data-label="Profile Submitted"><?php echo htmlspecialchars(isset($student['registration_submitted_at']) ? date('M d, Y', strtotime($student['registration_submitted_at'])) : 'N/A'); ?></td>
                                <td data-label="Status"><span class="status-<?php echo htmlspecialchars(strtolower($student['dept_approval_status'] ?? 'unknown')); ?>"><?php echo htmlspecialchars(ucfirst($student['dept_approval_status'] ?? 'Unknown')); ?></span></td>
                                <td data-label="Cost Sharing">
                                    <?php if (isset($student['cost_sharing_id']) && $student['cost_sharing_id'] !== null && filter_var($student['cost_sharing_id'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])): ?>
                                        <a href="cost_sharing.php?admin_edit_user_id=<?php echo $student['user_id']; ?>" class="cta-small" style="background-color:#ffc107; color:#212529; border-color:#ffc107;">Edit</a>
                                    <?php else: ?> <span style="color: #777;">Not Submitted</span> <?php endif; ?>
                                </td>
                                <td data-label="Actions">
                                    <a href="student_registration_view.php?profile_id=<?php echo $student['profile_id']; ?>" class="cta-small cta-outline">View Profile</a>
                                    <!-- Registrar Approval/Reject Forms as before -->
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php elseif (!$fetch_error): ?>
                <p class="no-results">No student records found matching your criteria.</p>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 3rem;">
                <a href="registrar_dashboard.php" class="cta cta-outline">← Back to Registrar Dashboard</a>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>