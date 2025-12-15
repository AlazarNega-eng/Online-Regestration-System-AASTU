<?php
session_start();
require_once 'db_connect.php';
require_once 'helpers.php';

// Check if user is logged in and is a registrar
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') {
    $_SESSION['error'] = "Access denied. Please log in as Registrar.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "Audit Logs";

// Pagination settings
$records_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$action_type = isset($_GET['action_type']) ? trim($_GET['action_type']) : '';

// Build the query
$query = "SELECT al.*, u.username, u.role 
          FROM audit_logs al 
          LEFT JOIN users u ON al.user_id = u.id 
          WHERE 1=1";
$count_query = "SELECT COUNT(*) as total FROM audit_logs al WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (al.action LIKE ? OR al.details LIKE ? OR u.username LIKE ?)";
    $count_query .= " AND (al.action LIKE ? OR al.details LIKE ? OR u.username LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= "sss";
}

if (!empty($date_from)) {
    $query .= " AND DATE(al.timestamp) >= ?";
    $count_query .= " AND DATE(al.timestamp) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $query .= " AND DATE(al.timestamp) <= ?";
    $count_query .= " AND DATE(al.timestamp) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

if (!empty($action_type)) {
    $query .= " AND al.action_type = ?";
    $count_query .= " AND al.action_type = ?";
    $params[] = $action_type;
    $types .= "s";
}

// Get total records for pagination
$stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Add pagination to main query
$query .= " ORDER BY al.timestamp DESC LIMIT ? OFFSET ?";
$params[] = $records_per_page;
$params[] = $offset;
$types .= "ii";

// Execute main query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle cleanup request
if (isset($_POST['cleanup_logs']) && isset($_POST['days_to_keep'])) {
    $days_to_keep = (int)$_POST['days_to_keep'];
    if ($days_to_keep >= 30) { // Minimum 30 days
        if (cleanupAuditLogs($days_to_keep)) {
            $_SESSION['success'] = "Successfully cleaned up logs older than $days_to_keep days.";
        } else {
            $_SESSION['error'] = "Error cleaning up logs.";
        }
    } else {
        $_SESSION['error'] = "Please keep logs for at least 30 days.";
    }
    header("Location: admin_audit_logs.php");
    exit;
}

// Get audit log statistics
$stats = getAuditLogStats();

include 'header.php';
?>

<section class="dashboard-section">
    <div class="dashboard-container">
        <div class="dashboard-welcome">
            <h1>System Audit Logs</h1>
            <?php
            if (isset($_SESSION['success'])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            ?>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-history"></i>
                </div>
                <div class="stat-content">
                    <h3>Total Logs</h3>
                    <p class="stat-number"><?php echo number_format($stats['total_logs']); ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3>Today's Logs</h3>
                    <p class="stat-number"><?php echo number_format($stats['logs_today']); ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div class="stat-content">
                    <h3>Top Action</h3>
                    <p class="stat-text">
                        <?php 
                        if (!empty($stats['logs_by_type'])) {
                            arsort($stats['logs_by_type']);
                            $top_action = key($stats['logs_by_type']);
                            echo ucfirst($top_action) . ' (' . number_format($stats['logs_by_type'][$top_action]) . ')';
                        } else {
                            echo 'No actions logged';
                        }
                        ?>
                    </p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3>Most Active User</h3>
                    <p class="stat-text">
                        <?php 
                        if (!empty($stats['logs_by_user'])) {
                            $top_user = key($stats['logs_by_user']);
                            echo htmlspecialchars($top_user) . ' (' . number_format($stats['logs_by_user'][$top_user]) . ')';
                        } else {
                            echo 'No user activity';
                        }
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Cleanup Form -->
        <div class="card">
            <div class="card-header">
                <h3>Log Maintenance</h3>
            </div>
            <div class="card-body">
                <form method="POST" class="cleanup-form" onsubmit="return confirm('Are you sure you want to delete logs older than the specified days? This action cannot be undone.');">
                    <div class="form-group">
                        <label for="days_to_keep">Keep logs for (days):</label>
                        <input type="number" id="days_to_keep" name="days_to_keep" min="30" value="90" required>
                        <small class="form-text">Minimum 30 days. Logs older than this will be permanently deleted.</small>
                    </div>
                    <button type="submit" name="cleanup_logs" class="btn btn-warning">
                        <i class="fas fa-broom"></i> Cleanup Old Logs
                    </button>
                </form>
            </div>
        </div>

        <!-- Search and Filter Form -->
        <div class="card">
            <div class="card-header">
                <h3>Search and Filter</h3>
            </div>
            <div class="card-body">
                <form method="GET" class="search-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="search">Search:</label>
                            <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Search by action, details, or username">
                        </div>
                        <div class="form-group">
                            <label for="date_from">Date From:</label>
                            <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="form-group">
                            <label for="date_to">Date To:</label>
                            <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="form-group">
                            <label for="action_type">Action Type:</label>
                            <select id="action_type" name="action_type">
                                <option value="">All Actions</option>
                                <option value="login" <?php echo $action_type === 'login' ? 'selected' : ''; ?>>Login</option>
                                <option value="create" <?php echo $action_type === 'create' ? 'selected' : ''; ?>>Create</option>
                                <option value="update" <?php echo $action_type === 'update' ? 'selected' : ''; ?>>Update</option>
                                <option value="delete" <?php echo $action_type === 'delete' ? 'selected' : ''; ?>>Delete</option>
                                <option value="approve" <?php echo $action_type === 'approve' ? 'selected' : ''; ?>>Approve</option>
                                <option value="reject" <?php echo $action_type === 'reject' ? 'selected' : ''; ?>>Reject</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="admin_audit_logs.php" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Audit Logs Table -->
        <div class="card">
            <div class="card-header">
                <h3>Audit Logs</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Role</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">No audit logs found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php echo date('Y-m-d H:i:s', strtotime($log['timestamp'])); ?></td>
                                        <td><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></td>
                                        <td><?php echo htmlspecialchars($log['role'] ?? 'System'); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo getActionBadgeClass($log['action_type']); ?>">
                                                <?php echo htmlspecialchars($log['action_type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($log['details']); ?></td>
                                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&action_type=<?php echo urlencode($action_type); ?>" class="btn btn-secondary">Previous</a>
                        <?php endif; ?>
                        
                        <span class="page-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&action_type=<?php echo urlencode($action_type); ?>" class="btn btn-secondary">Next</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.search-form {
    margin-bottom: 20px;
    cursor: pointer;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    margin-bottom: 5px;
    font-weight: 600;
    color: #0a2351;
}

.form-group input,
.form-group select {
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.form-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.table th,
.table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

.table th {
    background-color: #f5faff;
    color: #0a2351;
    font-weight: 600;
}

.badge {
    padding: 5px 10px;
    border-radius: 15px;
    font-size: 0.85em;
    font-weight: 600;
}

.badge-login { background-color: #17a2b8; color: white; }
.badge-create { background-color: #28a745; color: white; }
.badge-update { background-color: #ffc107; color: #212529; }
.badge-delete { background-color: #dc3545; color: white; }
.badge-approve { background-color: #28a745; color: white; }
.badge-reject { background-color: #dc3545; color: white; }

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    margin-top: 20px;
}

.page-info {
    color: #666;
}

@media print {
    .search-form,
    .pagination,
    .btn {
        display: none !important;
    }
}

.stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: #fff;
    border-radius: 10px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 12px rgba(10,35,81,0.07);
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: #eaf1fb;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5em;
    color: #0a2351;
}

.stat-content h3 {
    margin: 0;
    font-size: 0.9em;
    color: #666;
}

.stat-number {
    margin: 5px 0 0;
    font-size: 1.5em;
    font-weight: 600;
    color: #0a2351;
}

.stat-text {
    margin: 5px 0 0;
    font-size: 1.1em;
    font-weight: 500;
    color: #0a2351;
}

.cleanup-form {
    max-width: 400px;
}

.cleanup-form .form-group {
    margin-bottom: 15px;
}

.cleanup-form .form-text {
    color: #666;
    font-size: 0.85em;
    margin-top: 5px;
}

.btn-warning {
    background-color: #ffc107;
    color: #212529;
    border: none;
    padding: 8px 16px;
    border-radius: 4px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-warning:hover {
    background-color: #e0a800;
}
</style>

<?php
// Helper function to get badge class based on action type
function getActionBadgeClass($action_type) {
    switch ($action_type) {
        case 'login':
            return 'login';
        case 'create':
            return 'create';
        case 'update':
            return 'update';
        case 'delete':
            return 'delete';
        case 'approve':
            return 'approve';
        case 'reject':
            return 'reject';
        default:
            return 'secondary';
    }
}

include 'footer.php';
?> 