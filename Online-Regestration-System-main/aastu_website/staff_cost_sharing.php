<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    $_SESSION['error'] = "Access denied. Please log in as Staff Member.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "Review Cost Sharing Forms";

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
$status = isset($_GET['status']) ? $_GET['status'] : 'pending';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "
    SELECT csf.*, u.username, u.email, sp.first_name, sp.last_name,
           'pending' as status
    FROM cost_sharing_forms csf
    JOIN users u ON csf.user_id = u.id
    JOIN student_profiles sp ON u.id = sp.user_id
    WHERE sp.department = ?
";

$params = [$department];
$types = "s";

if ($status !== 'all') {
    $query .= " HAVING status = ?";
    $params[] = $status;
    $types .= "s";
}

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.email LIKE ? OR sp.first_name LIKE ? OR sp.last_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= "ssss";
}

$query .= " ORDER BY csf.submitted_at DESC";

// Execute query
$forms = [];
try {
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $forms[] = $row;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching forms: " . $e->getMessage();
}

include 'header.php';
?>

<section class="content-section">
    <div class="container">
        <div class="section-header" style="margin-top: 20px;">
            <h1 style="margin-top: 0;">Review Cost Sharing Forms</h1>
            <p style="color: #0a2351;, font-size: 1.3rem;"><strong>Review and process cost sharing forms for</strong> <?php echo htmlspecialchars($department); ?></p>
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
                        <option value="submitted" <?php echo $status === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                        <option value="not_submitted" <?php echo $status === 'not_submitted' ? 'selected' : ''; ?>>Not Submitted</option>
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
                        <th>Total Cost</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($forms)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No forms found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($forms as $form): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($form['identity_no']); ?></td>
                                <td><?php echo htmlspecialchars($form['first_name'] . ' ' . $form['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($form['email']); ?></td>
                                <td><?php echo number_format($form['estimated_cost_total'], 2); ?> ETB</td>
                                <td>
                                    <?php
                                    $status = $form['status'];
                                    $submitted = !empty($form['submitted_at']);
                                    if ($submitted) {
                                        // Show "Submitted" in green if submitted
                                        echo '<span class="status-badge status-approved">Submitted</span>';
                                    } else {
                                        // Show the original status badge
                                        echo '<span class="status-badge status-' . htmlspecialchars($status) . '">'
                                            . ucfirst(htmlspecialchars($status)) . '</span>';
                                    }
                                    ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($form['submitted_at'])); ?></td>
                                <td>
                                    <a href="staff_review_cost_sharing.php?id=<?php echo $form['id']; ?>" class="btn btn-sm btn-primary">Review</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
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
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .status-pending {
        background-color: #ffd700;
        color: #000;
        font-size: 1.4rem;
    }

    .status-approved {
        background-color: #28a745;
        color: #fff;
        font-size: 1.4rem;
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