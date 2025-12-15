<?php
session_start();
require_once 'db_connect.php';
require_once 'helpers.php'; // Include necessary functions for database connection and session management

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied. Please log in as Department Head.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "Cost Sharing Management";

// Get department name
$department_name = '';
if (isset($conn) && $conn instanceof mysqli) {
    $stmt = $conn->prepare("SELECT assigned_department FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $stmt->bind_result($department_name);
            $stmt->fetch();
        }
        $stmt->close();
    }
}

// Handle form reset for a specific academic year and semester
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_forms'])) {
    $grade_level = $_POST['grade_level'];
    $semester = $_POST['semester'];

    // First, get all students in the department with the specified grade level and semester
    // Handle both formats: "Year I" and "Year 1", "Semester I" and "Semester 1"
    $stmt = $conn->prepare("SELECT user_id FROM student_profiles WHERE department = ? AND 
        (grade_level = ? OR grade_level = REPLACE(?, 'I', '1') OR grade_level = REPLACE(?, '1', 'I')) AND 
        (semester = ? OR semester = REPLACE(?, 'I', '1') OR semester = REPLACE(?, '1', 'I'))");
    if ($stmt) {
        $stmt->bind_param("sssssss", $department_name, $grade_level, $grade_level, $grade_level, $semester, $semester, $semester);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $user_ids = [];
            while ($row = $result->fetch_assoc()) {
                $user_ids[] = $row['user_id'];
            }
            $stmt->close();

            // If we found students, update their cost sharing forms
            if (!empty($user_ids)) {
                $placeholders = str_repeat('?,', count($user_ids) - 1) . '?';
                $update_stmt = $conn->prepare("UPDATE cost_sharing_forms SET is_reset = 1 WHERE user_id IN ($placeholders)");
                if ($update_stmt) {
                    $types = str_repeat('i', count($user_ids));
                    $update_stmt->bind_param($types, ...$user_ids);
                    if ($update_stmt->execute()) {
                        $_SESSION['success'] = "Cost sharing forms have been reset for the selected period.";
                    } else {
                        $_SESSION['error'] = "Error resetting forms: " . $update_stmt->error;
                    }
                    $update_stmt->close();
                }
            } else {
                $_SESSION['error'] = "No students found in the selected grade level and semester. Please check if students have registered with the correct year and semester.";
            }
        } else {
            $_SESSION['error'] = "Error finding students: " . $stmt->error;
        }
    }
}

// Get all cost sharing forms for the department with student profile information
$forms = [];
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_type = isset($_GET['search_type']) ? $_GET['search_type'] : 'id';

if (isset($conn) && $conn instanceof mysqli) {
    $query = "
        SELECT csf.*, sp.first_name, sp.last_name, csf.identity_no AS student_id, sp.department,
               sp.grade_level, sp.semester
        FROM cost_sharing_forms csf
        JOIN student_profiles sp ON csf.user_id = sp.user_id
        WHERE sp.department = ?";
    
    // Add search conditions if search query is provided
    if (!empty($search_query)) {
        if ($search_type === 'id') {
            $query .= " AND csf.identity_no LIKE ?";
        } else {
            $query .= " AND (sp.first_name LIKE ? OR sp.last_name LIKE ?)";
        }
    }
    
    $query .= " ORDER BY csf.submitted_at DESC";
    
    $stmt = $conn->prepare($query);
    if ($stmt) {
        if (!empty($search_query)) {
            if ($search_type === 'id') {
                $search_param = "%$search_query%";
                $stmt->bind_param("ss", $department_name, $search_param);
            } else {
                $search_param = "%$search_query%";
                $stmt->bind_param("sss", $department_name, $search_param, $search_param);
            }
        } else {
            $stmt->bind_param("s", $department_name);
        }
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $forms[] = $row;
            }
        }
        $stmt->close();
    }
}

include 'header.php';
?>

<section class="dashboard-section">
    <div class="dashboard-container">
        <div class="dashboard-welcome">
            <h1>Cost Sharing Management</h1>
            <?php if (!empty($department_name)): ?>
                <h2 style="font-weight:normal; font-size:1.3em; color:#0a2351;">Department of <?php echo htmlspecialchars($department_name); ?></h2>
            <?php endif; ?>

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

        <!-- Reset Forms Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h3>Reset Cost Sharing Forms</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="reset-form">
                    <div class="form-group">
                        <label for="grade_level">Grade Level:</label>
                        <select name="grade_level" id="grade_level" required>
                            <option value="Year I">Year I</option>
                            <option value="Year II">Year II</option>
                            <option value="Year III">Year III</option>
                            <option value="Year IV">Year IV</option>
                            <option value="Year V">Year V</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="semester">Semester:</label>
                        <select name="semester" id="semester" required>
                            <option value="Semester I">Semester I</option>
                            <option value="Semester II">Semester II</option>
                        </select>
                    </div>
                    <button type="submit" name="reset_forms" class="btn btn-danger" onclick="return confirm('Are you sure you want to reset all cost sharing forms for this period?')">
                        Reset Forms
                    </button>
                </form>
            </div>
        </div>

        <!-- Forms List Section -->
        <div class="card">
            <div class="card-header">
                <h3>Cost Sharing Forms History</h3>
            </div>
            <div class="card-body">
                <!-- Search Form -->
                <form method="GET" action="" class="search-form mb-4">
                    <div class="search-container">
                        <div class="search-input-group">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Enter search term..." class="form-control">
                            <select name="search_type" class="form-control">
                                <option value="id" <?php echo $search_type === 'id' ? 'selected' : ''; ?>>Search by Student ID</option>
                                <option value="name" <?php echo $search_type === 'name' ? 'selected' : ''; ?>>Search by Name</option>
                            </select>
                            <button type="submit" class="btn btn-primary">Search</button>
                            <?php if (!empty($search_query)): ?>
                                <a href="dept_cost_sharing.php" class="btn btn-secondary">Clear</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Grade Level</th>
                                <th>Semester</th>
                                <th>Submitted Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($forms as $form): ?>
                                <tr>
                                    <td><?php echo isset($form['student_id']) ? htmlspecialchars($form['student_id']) : '<span style="color:#888;">N/A</span>'; ?></td>
                                    <td><?php echo htmlspecialchars(($form['first_name'] ?? '') . ' ' . ($form['last_name'] ?? '')); ?></td>
                                    <td><?php echo isset($form['grade_level']) ? htmlspecialchars($form['grade_level']) : '<span style="color:#888;">N/A</span>'; ?></td>
                                    <td><?php echo isset($form['semester']) ? htmlspecialchars($form['semester']) : '<span style="color:#888;">N/A</span>'; ?></td>
                                    <td><?php echo isset($form['submitted_at']) ? date('M d, Y', strtotime($form['submitted_at'])) : '<span style="color:#888;">N/A</span>'; ?></td>
                                    <td>
                                        <?php if (!empty($form['is_reset'])): ?>
                                            <span class="badge badge-warning">Reset</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="view_cost_sharing.php?id=<?php echo $form['id']; ?>" class="btn btn-sm btn-info">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($forms)): ?>
                                <tr>
                                    <td colspan="7" style="text-align:center; color:#888;">
                                        <?php echo !empty($search_query) ? 'No matching records found.' : 'No cost sharing forms found for your department.'; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <div style="text-align: center; margin-top: 3rem;">
                        <a href="dept_dashboard.php" class="cta cta-outline">← Back to Department Dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .reset-form {
        max-width: 500px;
        margin: 0 auto;
    }

    .form-group {
        margin-bottom: 1rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: bold;
    }

    .form-group select {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #ddd;
        border-radius: 4px;
        cursor: pointer;
    }

    .btn-danger {
        background-color: #dc3545;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 4px;
        cursor: pointer;
        margin-bottom: 20px;
    }

    .btn-danger:hover {
        background-color: #c82333;
    }

    .search-form {
        margin-bottom: 2rem;
    }

    .search-container {
        display: flex;
        justify-content: center;
        margin-bottom: 1rem;
    }

    .search-input-group {
        display: flex;
        gap: 10px;
        max-width: 800px;
        width: 100%;
    }

    .search-input-group input[type="text"] {
        flex: 1;
        min-width: 200px;
    }

    .search-input-group select {
        width: 200px;
    }

    .btn-primary {
        background-color: #007bff;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 4px;
        cursor: pointer;
    }

    .btn-primary:hover {
        background-color: #0056b3;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
    }

    .btn-secondary:hover {
        background-color: #545b62;
    }

    .table {
        width: 100%;
        margin-bottom: 1rem;
        background-color: transparent;
    }

    .table th,
    .table td {
        padding: 0.75rem;
        vertical-align: top;
        border-top: 1px solid #dee2e6;
    }

    .badge {
        display: inline-block;
        padding: 0.25em 0.4em;
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1;
        text-align: center;
        white-space: nowrap;
        vertical-align: baseline;
        border-radius: 0.25rem;
    }

    .badge-success {
        background-color: #28a745;
        color: white;
    }

    .badge-warning {
        background-color: #ffc107;
        color: #212529;
    }

    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 1.5rem;
        line-height: 1.5;
        border-radius: 0.2rem;
    }

    .btn-info {
        background-color: #17a2b8;
        color: white;
        border: none;
    }

    .btn-info:hover {
        background-color: #138496;
    }
</style>

<?php
include 'footer.php';
?>