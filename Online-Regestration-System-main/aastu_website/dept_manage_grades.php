<?php
session_start();
require_once 'db_connect.php';

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied.";
    header("Location: login.php");
    exit;
}
if (!isset($_SESSION['assigned_department']) || empty($_SESSION['assigned_department'])) {
    $_SESSION['error'] = "Your account is not assigned to a specific department.";
    header("Location: login.php");
    exit;
}

$page_title = "Manage Student Grades";
$dept_head_department = $_SESSION['assigned_department'];
$students = [];
$fetch_error = null;

// --- Search and Filter ---
$search_name = trim($_GET['search_name'] ?? '');
$filter_stream = trim($_GET['filter_stream'] ?? '');

if ($conn && $conn instanceof mysqli && $conn->thread_id) {
    // --- Fetch distinct streams for filter dropdown ---
    $stream_options = [];
    $stream_sql = "SELECT DISTINCT stream_choice FROM student_profiles WHERE department = ? AND stream_choice IS NOT NULL AND stream_choice != ''";
    $stream_stmt = $conn->prepare($stream_sql);
    $stream_stmt->bind_param("s", $dept_head_department);
    $stream_stmt->execute();
    $stream_result = $stream_stmt->get_result();
    while ($row = $stream_result->fetch_assoc()) {
        $stream_options[] = $row['stream_choice'];
    }
    $stream_stmt->close();

    // --- Main SQL Query ---
    $sql = "SELECT sp.id as profile_id, sp.first_name, sp.last_name, u.username, u.id as user_id, sp.department as student_department, sp.stream_choice
        FROM student_profiles sp
        JOIN users u ON sp.user_id = u.id
        WHERE sp.dept_approval_status = 'approved'
          AND sp.department = ?
          AND u.role = 'student'";

    $params = [$dept_head_department];
    $types = "s";

    // --- Stream filter ---
    if (!empty($filter_stream)) {
        $sql .= " AND sp.stream_choice = ?";
        $params[] = $filter_stream;
        $types .= "s";
    }

    // --- Search by Name ---
    if (!empty($search_name)) {
        $sql .= " AND (sp.first_name LIKE ? OR sp.last_name LIKE ?)";
        $search_term = '%' . $search_name . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= "ss";
    }

    $sql .= " ORDER BY sp.first_name ASC, sp.last_name ASC";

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
            $fetch_error = "Error executing student fetch for grades: " . $stmt->error;
            error_log($fetch_error);
        }
        $stmt->close();
    } else {
        $fetch_error = "Error preparing student fetch for grades: " . $conn->error;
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
            <h1>Manage Student Grades <br>Department: <?php echo htmlspecialchars($dept_head_department); ?></h1>
            <!-- Stream Filter Form -->
            <form method="get" action="dept_manage_grades.php" style="margin-bottom: 1rem; display: flex; gap: 0.5em; align-items: center;">
                <label for="filter_stream" style="font-weight:bold;">Stream:</label>
                <select name="filter_stream" id="filter_stream" style="padding:0.4em; border-radius:4px; cursor:pointer; ">
                    <option value="">All Streams</option>
                    <?php foreach ($stream_options as $stream): ?>
                        <option value="<?php echo htmlspecialchars($stream); ?>" <?php if ($filter_stream === $stream) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($stream); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="cta-small" style="padding:0.4em 1.2em; cursor:pointer; ">Filter</button>
            </form>
            <!-- Search Form -->
            <form method="get" action="dept_manage_grades.php" style="margin-bottom: 1.5rem; text-align:right; display: flex; justify-content: flex-end; gap: 0.5em;">
                <input type="hidden" name="filter_stream" value="<?php echo htmlspecialchars($filter_stream); ?>">
                <input type="text" name="search_name" placeholder="Search by name..." value="<?php echo htmlspecialchars($search_name); ?>" style="padding:0.4em; width:220px; border:1px solid #bbb; border-radius:4px;">
                <button type="submit" class="cta-small" style="padding:0.4em 1.2em; background:#0a2351; color:#fff; border:none; border-radius:4px; cursor:pointer;">Search</button>
                <?php if (!empty($search_name)): ?>
                    <a href="dept_manage_grades.php?filter_stream=<?php echo urlencode($filter_stream); ?>" style="padding:0.4em 1.2em; background:#eee; color:#333; border:none; border-radius:4px; text-decoration:none; display:inline-block;">Clear</a>
                <?php endif; ?>
            </form>
            <!-- ... Session Messages ... -->
            <?php if (!empty($students)): ?>
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Department</th>
                            <th>Stream</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td data-label="Name">
                                    <?php
                                    echo htmlspecialchars(
                                        $student['first_name'] . ' ' . $student['last_name']
                                    );
                                    ?>
                                </td>
                                <td data-label="Username"><?php echo htmlspecialchars($student['username']); ?></td>
                                <td data-label="Department"><?php echo htmlspecialchars($student['student_department']); ?></td>
                                <td data-label="Stream"><?php echo htmlspecialchars($student['stream_choice'] ?? ''); ?></td>
                                <td data-label="Actions">
                                    <a href="dept_enter_grades.php?user_id=<?php echo $student['user_id']; ?>" class="cta-small cta-outline" title="Enter/View Grades">Manage Grades</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php elseif (!$fetch_error): ?>
                <p class="no-students">No approved students found in your department to manage grades for.</p>
            <?php else: ?>
                <div class="message error"><?php echo htmlspecialchars($fetch_error); ?></div>
            <?php endif; ?>
            <div style="text-align: center; margin-top: 3rem;">
                <a href="dept_dashboard.php" class="cta cta-outline">← Back to Department Dashboard</a>
            </div>
        </div>
    </section>
</main>
<?php include 'footer.php'; ?>