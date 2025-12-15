<?php
session_start();
require_once 'db_connect.php';

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied."; /* ... redirect ... */
    exit;
}
if (!isset($_SESSION['assigned_department']) || empty($_SESSION['assigned_department'])) {
    $_SESSION['error'] = "Your account is not assigned to a specific department. Please contact an administrator.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: dept_dashboard.php");
    exit;
}

$page_title = "View Pending Registrations";
$dept_head_department = $_SESSION['assigned_department'];
$students = [];
$fetch_error = null;

// --- Search and Filter Logic ---
$search_name = trim($_GET['search_name'] ?? '');
$filter_stream = trim($_GET['filter_stream'] ?? '');
$filter_cost_sharing = $_GET['filter_cost_sharing'] ?? '';

// Fetch distinct streams for filter dropdown
$streams = [];
if ($conn && $conn instanceof mysqli && $conn->thread_id) {
    $stream_sql = "SELECT DISTINCT stream_choice FROM student_profiles WHERE department = ?";
    $stream_stmt = $conn->prepare($stream_sql);
    if ($stream_stmt) {
        $stream_stmt->bind_param("s", $dept_head_department);
        if ($stream_stmt->execute()) {
            $stream_result = $stream_stmt->get_result();
            while ($row = $stream_result->fetch_assoc()) {
                if (!empty($row['stream_choice'])) {
                    $streams[] = $row['stream_choice'];
                }
            }
            $stream_result->free();
        }
        $stream_stmt->close();
    }
}

// --- Main Student Query ---
if ($conn && $conn instanceof mysqli && $conn->thread_id) {
    $sql = "SELECT sp.id as profile_id, sp.first_name, sp.last_name, sp.email_address,
                   sp.registration_submitted_at, sp.stream_choice,
                   u.id as user_id,
                   csf.id as cost_sharing_id,
                   sp.department as student_department
            FROM student_profiles sp
            JOIN users u ON sp.user_id = u.id
            LEFT JOIN cost_sharing_forms csf ON u.id = csf.user_id
            WHERE sp.dept_approval_status = 'pending'
              AND sp.department = ?
              AND u.role = 'student'";
    $params = [$dept_head_department];
    $types = "s";

    if (!empty($search_name)) {
        $sql .= " AND (sp.first_name LIKE ? OR sp.last_name LIKE ?)";
        $search_term = '%' . $search_name . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "ss";
    }
    if (!empty($filter_stream)) {
        $sql .= " AND sp.stream_choice = ?";
        $params[] = $filter_stream;
        $types .= "s";
    }
    if ($filter_cost_sharing === 'submitted') {
        $sql .= " AND csf.id IS NOT NULL";
    } elseif ($filter_cost_sharing === 'not_submitted') {
        $sql .= " AND csf.id IS NULL";
    }

    $sql .= " ORDER BY sp.registration_submitted_at ASC";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $students[] = $row;
            }
            if ($result) $result->free();
        } else {
            $fetch_error = "Error executing student fetch: " . $stmt->error;
            error_log($fetch_error);
        }
        $stmt->close();
    } else {
        $fetch_error = "Error preparing student fetch: " . $conn->error;
        error_log($fetch_error);
    }
    $conn->close();
} else {
    $fetch_error = "Database connection error.";
    error_log($fetch_error);
}

include 'header.php';
?>
<style>
    /* ... your styles ... */
    @media (max-width: 900px) {
        .student-table thead {
            display: none;
        }

        .student-table tr {
            display: block;
            margin-bottom: 1.2rem;
            border: 1px solid #eee;
            border-radius: 6px;
            background: #fff;
        }

        .student-table td {
            display: block;
            text-align: right;
            padding-left: 50%;
            position: relative;
            border-bottom: 1px dotted #f0f0f0;
            white-space: normal;
            font-size: 1.1rem;
            min-height: 36px;
        }

        .student-table td:last-child {
            border-bottom: none;
        }

        .student-table td::before {
            content: attr(data-label);
            position: absolute;
            left: 1rem;
            width: 45%;
            padding-right: 10px;
            white-space: nowrap;
            text-align: left;
            font-weight: bold;
            color: #0a2351;
            font-size: 1em;
            top: 50%;
            transform: translateY(-50%);
        }
    }
</style>
<main>
    <section class="list-section">
        <div class="list-container">
            <h1>Pending Student Registrations <br>Department: <?php echo htmlspecialchars($dept_head_department); ?></h1>
            <!-- Search and Filter Form -->
            <form method="get" action="dept_view_students.php" style="margin-bottom: 1.5rem; display: flex; flex-wrap: wrap; gap: 0.5em; align-items: flex-end;">
                <div style="flex:1; min-width:160px;">
                    <label for="search_name" style="font-weight:500; color:#333; font-size:1em;">Name</label>
                    <input type="text" id="search_name" name="search_name" value="<?php echo htmlspecialchars($search_name); ?>" placeholder="Search by name" style="width:100%; padding:0.5em; border:1px solid #bbb; border-radius:4px;">
                </div>
                <div style="flex:1; min-width:160px;">
                    <label for="filter_stream" style="font-weight:500; color:#333; font-size:1em;">Stream</label>
                    <select id="filter_stream" name="filter_stream" style="width:100%; padding:0.5em; border:1px solid #bbb; border-radius:4px;">
                        <option value="">All Streams</option>
                        <?php foreach ($streams as $stream): ?>
                            <option value="<?php echo htmlspecialchars($stream); ?>" <?php if ($filter_stream === $stream) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($stream); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="flex:1; min-width:160px;">
                    <label for="filter_cost_sharing" style="font-weight:500; color:#333; font-size:1em;">Cost Sharing</label>
                    <select id="filter_cost_sharing" name="filter_cost_sharing" style="width:100%; padding:0.5em; border:1px solid #bbb; border-radius:4px;">
                        <option value="">All</option>
                        <option value="submitted" <?php if ($filter_cost_sharing === 'submitted') echo 'selected'; ?>>Submitted</option>
                        <option value="not_submitted" <?php if ($filter_cost_sharing === 'not_submitted') echo 'selected'; ?>>Not Submitted</option>
                    </select>
                </div>
                <div style="display:flex; gap:0.5em;">
                    <button type="submit" class="cta-small" style="padding:0.5em 1.2em; background:#0a2351; color:#fff; border:none; border-radius:4px; cursor:pointer;">Search/Filter</button>
                    <?php if ($search_name !== '' || $filter_stream !== '' || $filter_cost_sharing !== ''): ?>
                        <a href="dept_view_students.php" style="padding:0.5em 1.2em; background:#eee; color:#333; border:none; border-radius:4px; text-decoration:none; display:inline-block;">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
            <!-- ... Session Messages ... -->
            <?php if (!empty($students)): ?>
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Stream</th>
                            <th>Profile Submitted</th>
                            <th>Cost Sharing</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td data-label="Name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td data-label="Email"><?php echo htmlspecialchars($student['email_address']); ?></td>
                                <td data-label="Stream"><?php echo htmlspecialchars($student['stream_choice']); ?></td>
                                <td data-label="Profile Submitted"><?php echo htmlspecialchars(isset($student['registration_submitted_at']) ? date('Y-m-d H:i', strtotime($student['registration_submitted_at'])) : 'N/A'); ?></td>
                                <td data-label="Cost Sharing">
                                    <?php if (!empty($student['cost_sharing_id'])): ?>
                                        <span style="color: green; font-weight: bold;">Submitted</span>
                                    <?php else: ?>
                                        <span style="color: Gray; font-weight: bold;">Not Submitted</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Actions">
                                    <a href="student_registration_view.php?profile_id=<?php echo $student['profile_id']; ?>" class="cta-small cta-outline" title="View Details">View Profile</a>
                                    <form action="process_dept_approval.php" method="POST" style="display:inline;" onsubmit="return handleApprovalAction(this, 'approve');">
                                        <input type="hidden" name="profile_id" value="<?php echo $student['profile_id']; ?>">
                                        <input type="hidden" name="user_id_student" value="<?php echo $student['user_id']; ?>">
                                        <button type="submit" name="action" value="approve" class="cta-small button-approve">Approve</button>
                                    </form>
                                    <button type="button" class="cta-small button-reject open-rejection-modal-btn"
                                        data-profileid="<?php echo $student['profile_id']; ?>"
                                        data-studentid="<?php echo $student['user_id']; ?>"
                                        data-studentname="<?php echo htmlspecialchars(addslashes($student['first_name'] . ' ' . $student['last_name'])); ?>"
                                        title="Reject Registration">Reject</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php elseif (!$fetch_error): ?>
                <p class="no-students">No pending student registrations found for your department.</p>
            <?php else: ?>
                <div class="message error"><?php echo htmlspecialchars($fetch_error); ?></div>
            <?php endif; ?>
            <div style="text-align: center; margin-top: 3rem;">
                <a href="dept_dashboard.php" class="cta cta-outline">← Back to Department Dashboard</a>
            </div>
        </div>
    </section>
</main>
<div id="rejectionModal" class="modal" style="display:none;">
    <div class="modal-content">
        <span class="close-modal-btn">×</span>
        <h2>Provide Rejection Reason</h2>
        <p>For student: <strong id="rejectStudentName"></strong></p>
        <form id="rejectionReasonForm" method="POST" action="process_dept_approval.php">
            <input type="hidden" name="profile_id" id="rejectProfileId" value="">
            <input type="hidden" name="user_id_student" id="rejectStudentUserId" value="">
            <input type="hidden" name="action" value="reject">
            <div class="form-group">
                <label for="rejection_reason_text">Reason:</label>
                <textarea id="rejection_reason_text" name="rejection_reason" rows="4" required></textarea>
            </div>
            <div class="modal-actions">
                <button type="submit" class="cta button-reject">Submit Rejection</button>
                <button type="button" class="cta cta-outline close-modal-btn">Cancel</button>
            </div>
        </form>
    </div>
</div>
<script>
    // JavaScript for handleApprovalAction (as before, for rejection prompt)
    function handleApprovalAction(form, action) {
        /* ... your existing JS ... */
        return true;
    }
</script>
<?php include 'footer.php'; ?>