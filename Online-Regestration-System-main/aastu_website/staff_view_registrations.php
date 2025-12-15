<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    $_SESSION['error'] = "Access denied. Please log in as Staff Member.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "Review Student Registrations";

// Get staff member's assigned department
$department = '';
try {
    $stmt = $conn->prepare("SELECT department FROM department_staff WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $department = $row['department'];
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching department: " . $e->getMessage();
}

// Get filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "
    SELECT sp.*, u.username, u.email, csf.identity_no
    FROM student_profiles sp
    JOIN users u ON sp.user_id = u.id
    LEFT JOIN cost_sharing_forms csf ON sp.user_id = csf.user_id
    WHERE sp.department = ?
";

$params = [$department];
$types = "s";

if ($status !== 'all') {
    $query .= " AND sp.dept_approval_status = ?";
    $params[] = $status;
    $types .= "s";
}

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.email LIKE ? OR sp.first_name LIKE ? OR sp.last_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= "ssss";
}

$query .= " ORDER BY sp.registration_submitted_at DESC";

// Execute query
$students = [];
try {
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching students: " . $e->getMessage();
}

include 'header.php';
?>

<section class="content-section">
    <div class="container">
        <div class="section-header" style="margin-top: 20px;">
            <h1 style="margin-top: 0;">Review Student Registrations</h1>
            <p style="color: var(--root-color, #0a2351); font-size: 1.7rem;">
                <strong>Review and process student registration applications for</strong> <?php echo htmlspecialchars($department); ?>
            </p>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <div class="filter-container">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select name="status" id="status" class="form-control">
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="search">Search:</label>
                    <input type="text" name="search" id="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name or ID">
                </div>

                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>College</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No students found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['identity_no'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['college']); ?></td>
                                <td><?php echo htmlspecialchars($student['department']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $student['dept_approval_status']; ?>">
                                        <?php echo ucfirst($student['dept_approval_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($student['registration_submitted_at'])); ?></td>
                                <td>
                                    <a href="staff_review_registration.php?id=<?php echo $student['user_id']; ?>" class="btn btn-sm btn-primary">Review</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<style>
.filter-container {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    margin-top: 0;
}

.filter-form {
    display: flex;
    gap: 20px;
    align-items: flex-end;
}

.form-group {
    flex: 1;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
}

.form-control {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.status-badge {
    padding: 5px 10px;
    border-radius: 15px;
    font-size: 1.2rem;
    font-weight: 500;
}

.status-pending {
    background-color: #ffd700;
    color: #000;
}

.status-approved {
    background-color: #28a745;
    color: #fff;
}

.status-rejected {
    background-color: #dc3545;
    color: #fff;
}

.btn-sm {
    padding: 5px 10px;
    font-size: 1.4rem;
}

.table-responsive {
    overflow-x: auto;
    margin-top: 20px;
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th,
.table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

.table th {
    background-color: #f8f9fa;
    font-weight: 600;
}

.text-center {
    text-align: center;
}

.section-header {
    margin-top: 0;
}

.section-header h1 {
    margin-top: 0;
    margin-bottom: 20px;
}
</style>

<?php include 'footer.php'; ?>