<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') {
    $_SESSION['error'] = "Access denied. Please log in as Registrar/Admin.";
    header("Location: login.php");
    exit;
}

$page_title = "Manage Users";
$users = [];
$fetch_error = null;

// --- Search and Filter Logic ---
$search_query = trim($_GET['search_query'] ?? '');
$search_email = trim($_GET['search_email'] ?? '');
$filter_role = $_GET['filter_role'] ?? '';

// Build SQL with filters
$where_clauses = [];
$params = [];
$types = '';

if ($search_query !== '') {
    $where_clauses[] = "username LIKE ?";
    $params[] = '%' . $search_query . '%';
    $types .= 's';
}
if ($search_email !== '') {
    $where_clauses[] = "email LIKE ?";
    $params[] = '%' . $search_email . '%';
    $types .= 's';
}
if ($filter_role !== '' && in_array($filter_role, ['student', 'dept_head', 'registrar', 'admin'])) {
    $where_clauses[] = "role = ?";
    $params[] = $filter_role;
    $types .= 's';
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
}

if ($conn && $conn instanceof mysqli) {
    $sql = "SELECT id, username, email, role, created_at FROM users $where_sql ORDER BY username ASC";
    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $users[] = $row;
                }
                $result->free();
            } else {
                $fetch_error = "Error executing user fetch: " . $stmt->error;
                error_log($fetch_error . " SQL: " . $sql);
            }
            $stmt->close();
        } else {
            $fetch_error = "Error preparing user fetch: " . $conn->error;
            error_log($fetch_error . " SQL: " . $sql);
        }
    } else {
        // No filters, use query()
        $result = $conn->query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            $result->free();
        } else {
            $fetch_error = "Error fetching users: " . $conn->error;
            error_log($fetch_error . " SQL: " . $sql);
        }
    }
    $conn->close();
} else {
    $fetch_error = "Database connection error for User Management.";
    error_log($fetch_error);
}

include 'header.php'; // Include header
?>

<section class="list-section">
    <div class="list-container">
        <h1>User Management</h1>
        <?php
        // Display session messages
        if (isset($_SESSION['success'])) {
            echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
            unset($_SESSION['success']);
        }
        if (isset($_SESSION['error'])) {
            echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
            unset($_SESSION['error']);
        }
        if ($fetch_error) {
            echo '<div class="message error">' . htmlspecialchars($fetch_error) . '</div>';
        }
        ?>
        <!-- Search and Filter Form -->
        <form method="get" action="admin_manage_users.php" style="margin-bottom: 2rem; display: flex; flex-wrap: wrap; gap: 0.5em; align-items: flex-end;">
            <div style="flex:1; min-width:180px;">
                <label for="search_query" style="font-weight:500; color:#333; font-size:1em;">Username</label>
                <input type="text" id="search_query" name="search_query" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Search by username" style="width:100%; padding:0.5em; border:1px solid #bbb; border-radius:4px;">
            </div>
            <div style="flex:1; min-width:180px;">
                <label for="search_email" style="font-weight:500; color:#333; font-size:1em;">Email</label>
                <input type="text" id="search_email" name="search_email" value="<?php echo htmlspecialchars($search_email); ?>" placeholder="Search by email" style="width:100%; padding:0.5em; border:1px solid #bbb; border-radius:4px;">
            </div>
            <div style="flex:1; min-width:160px;">
                <label for="filter_role" style="font-weight:500; color:#333; font-size:1em;">Role</label>
                <select id="filter_role" name="filter_role" style="width:100%; padding:0.5em; border:1px solid #bbb; border-radius:4px;">
                    <option value="">All Roles</option>
                    <option value="student" <?php if ($filter_role === 'student') echo 'selected'; ?>>Student</option>
                    <option value="dept_head" <?php if ($filter_role === 'dept_head') echo 'selected'; ?>>Department Head</option>
                    <option value="registrar" <?php if ($filter_role === 'registrar') echo 'selected'; ?>>Registrar</option>
                    <option value="admin" <?php if ($filter_role === 'admin') echo 'selected'; ?>>Admin</option>
                </select>
            </div>
            <div style="display:flex; gap:0.5em;">
                <button type="submit" class="cta-small" style="padding:0.5em 1.2em; background:#0a2351; color:#fff; border:none; border-radius:4px; cursor:pointer;">Search/Filter</button>
                <?php if ($search_query !== '' || $search_email !== '' || $filter_role !== ''): ?>
                    <a href="admin_manage_users.php" style="padding:0.5em 1.2em; background:#eee; color:#333; border:none; border-radius:4px; text-decoration:none; display:inline-block;">Clear</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="list-actions">
            <a href="admin_add_user.php" class="cta">+ Add New User</a>
        </div>

        <?php if (!empty($users)): ?>
            <table class="user-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registered On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $user['role']))); ?></td>
                            <td><?php echo htmlspecialchars(date('M d, Y H:i', strtotime($user['created_at']))); ?></td>
                            <td>
                                <a href="admin_edit_user.php?user_id=<?php echo $user['id']; ?>" class="cta-small cta-outline">Edit</a>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <form action="process_admin_user.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                        <input type="hidden" name="user_id_to_delete" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="action" value="delete_user">
                                        <button type="submit" class="cta-small cta-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif (!$fetch_error): ?>
            <p class="no-results">No users found in the system.</p>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 3rem;">
            <a href="registrar_dashboard.php" class="cta cta-outline">← Back to Registrar Dashboard</a>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>