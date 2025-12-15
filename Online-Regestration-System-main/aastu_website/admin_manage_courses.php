<?php
session_start();
require_once 'db_connect.php';

// Auth check for registrar
$allowed_roles = ['admin', 'registrar'];
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    $_SESSION['error'] = "Access denied. Please log in as Registrar/Admin.";
    // Close connection if it was opened in db_connect.php
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
    header("Location: login.php");
    exit;
}

$page_title = "Manage Courses";
$courses = [];
$fetch_error = null;
$search_term = '';

// Get selected college and department from URL
$selected_college_id = isset($_GET['college_id']) ? (int)$_GET['college_id'] : 0;
$selected_department_id = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;

// Initialize arrays for dropdowns
$colleges = [];
$departments = [];
$current_department_name = ''; // To store the name of the selected department

if (!$conn || !($conn instanceof mysqli)) {
    $fetch_error = "Database Connection Error. Please check db_connect.php or contact support.";
} else {
    // Fetch colleges for the dropdown
    $college_result = $conn->query("SELECT id, college_name FROM colleges ORDER BY college_name ASC");
    if ($college_result) {
        while ($row = $college_result->fetch_assoc()) {
            $colleges[] = $row;
        }
        $college_result->free();
    } else {
        $fetch_error = "Error fetching colleges: " . $conn->error;
        error_log("Error fetching colleges: " . $conn->error);
    }

    // Fetch departments IF a college is selected
    if ($selected_college_id > 0) {
        $stmt_dept = $conn->prepare("SELECT id, department_name FROM departments WHERE college_id = ? ORDER BY department_name ASC");
        if ($stmt_dept) {
            $stmt_dept->bind_param("i", $selected_college_id);
            if ($stmt_dept->execute()) {
                $department_result = $stmt_dept->get_result();
                while ($row = $department_result->fetch_assoc()) {
                    $departments[] = $row;
                    if ($row['id'] == $selected_department_id) {
                        $current_department_name = $row['department_name']; // Store name of selected dept
                    }
                }
                $department_result->free();
            } else {
                $fetch_error = ($fetch_error ? $fetch_error . '<br>' : '') . "Error executing departments query: " . $stmt_dept->error;
                error_log("Error executing departments query: " . $stmt_dept->error);
            }
            $stmt_dept->close();
        } else {
            $fetch_error = ($fetch_error ? $fetch_error . '<br>' : '') . "Error preparing departments query: " . $conn->error;
            error_log("Error preparing departments query: " . $conn->error);
        }
    }

    // Check if search form was submitted (only if department is selected)
    if ($selected_department_id > 0 && isset($_GET['search']) && trim($_GET['search']) !== '') {
        $search_term = trim($_GET['search']);
    }

    // Fetch courses ONLY IF a department is selected
    if ($selected_department_id > 0) {
        $sql_params = [];
        $sql_param_types = "";

        // We join with departments to get department_name directly in the query for courses
        // This also ensures we only get courses for the selected department.
        $sql = "SELECT c.id, c.course_code, c.course_name, c.course_credit, 
                       d.department_name AS department_name_display, 
                       c.stream_name, c.year_level, c.semester_in_year, c.is_active 
                FROM courses c
                JOIN departments d ON c.department_id = d.id
                WHERE c.department_id = ?";

        $sql_params[] = $selected_department_id;
        $sql_param_types .= "i";

        // Add search condition if search term exists
        if (!empty($search_term)) {
            $sql .= " AND (c.course_code LIKE ? OR c.course_name LIKE ?)";
            $search_param_like = "%{$search_term}%";
            $sql_params[] = $search_param_like;
            $sql_params[] = $search_param_like;
            $sql_param_types .= "ss";
        }

        $sql .= " ORDER BY c.year_level ASC, c.semester_in_year ASC, c.course_code ASC";

        $stmt_courses = $conn->prepare($sql);
        if ($stmt_courses) {
            if (!empty($sql_param_types)) {
                $stmt_courses->bind_param($sql_param_types, ...$sql_params);
            }

            if ($stmt_courses->execute()) {
                $result_courses = $stmt_courses->get_result();
                while ($row = $result_courses->fetch_assoc()) {
                    $courses[] = $row;
                }
                $result_courses->free();
            } else {
                $fetch_error = ($fetch_error ? $fetch_error . '<br>' : '') . "Error fetching courses: " . $stmt_courses->error;
                error_log("Error fetching courses: " . $stmt_courses->error);
            }
            $stmt_courses->close();
        } else {
            $fetch_error = ($fetch_error ? $fetch_error . '<br>' : '') . "Error preparing courses query: " . $conn->error;
            error_log("Error preparing courses query: " . $conn->error);
        }
    }
} // end of if ($conn && $conn instanceof mysqli)

include 'header.php';
?>

<style>
    /* General page styling (can be in main CSS) */
    .list-section {
        padding: 20px;
    }

    .list-container {
        max-width: 1200px;
        margin: 0 auto;
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        margin-top: 70px;
        /* <-- Add this line */
    }

    .list-container h1 {
        text-align: center;
        margin-bottom: 20px;
        color: #0a2351;
        font-size: 2.9rem;
        /* Dark blue color */
    }

    .message {
        padding: 10px 15px;
        margin-bottom: 15px;
        border-radius: 4px;
        font-size: 2.3rem;
    }

    .message.success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .message.error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    /* Filter and Search Containers */
    .filter-container,
    .search-container {
        display: flex;
        gap: 1rem;
        /* Standard gap */
        margin-bottom: 1.5rem;
        align-items: flex-end;
        /* Aligns items to the bottom, good for labels above inputs */
        flex-wrap: wrap;
        /* Allow wrapping on smaller screens */
    }

    .filter-group {
        /* Group label and select */
        display: flex;
        flex-direction: column;
    }

    .filter-container label,
    .search-container label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: bold;
        font-size: 2rem;
        color: #0a2351;
        /* Dark blue color */
    }

    .filter-container select,
    .search-container input[type="text"] {
        padding: 0.7rem 0.9rem;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 1.7rem;
        min-width: 200px;
        /* Minimum width for selects */
        box-sizing: border-box;
    }

    .search-container input[type="text"] {
        flex-grow: 1;
        /* Search input takes available space */
    }

    .filter-container button[type="submit"],
    /* For a potential explicit "Apply Filter" button */
    .search-container button[type="submit"],
    .cta-small.cta-outline {
        padding: 0.7rem 1.3rem;
        border-radius: 4px;
        font-size: 2rem;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        text-align: center;
        height: fit-content;
        /* To align with inputs if labels are above */
    }

    .search-container button[type="submit"] {
        background-color: var(--accent-color, #007bff);
        /* Use your theme's accent color */
        color: white;
        border: 1px solid var(--accent-color, #007bff);
    }

    .search-container button[type="submit"]:hover {
        background-color: var(--accent-dark-color, #0056b3);
        border-color: var(--accent-dark-color, #0056b3);
    }

    .cta-small.cta-outline {
        /* For Clear Search/Filter */
        background-color: transparent;
        color: var(--accent-color, #007bff);
        border: 1px solid var(--accent-color, #007bff);
    }

    .cta-small.cta-outline:hover {
        background-color: var(--accent-color-light, #e6f2ff);
        /* Lighter shade of accent for hover */
        color: var(--accent-dark-color, #0056b3);
    }

    /* List Actions */
    .list-actions {
        margin-bottom: 1.5rem;
        text-align: right;
    }

    .cta {
        /* Main Call to Action Button (Add New Course) */
        padding: 0.8rem 1.5rem;
        background-color: var(--primary-color, #28a745);
        /* Example primary color */
        color: white;
        text-decoration: none;
        border-radius: 4px;
        font-weight: bold;
    }

    .cta:hover {
        background-color: var(--primary-dark-color, #1e7e34);
    }

    /* Data Table */
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1.5rem;
    }

    .data-table th,
    .data-table td {
        border: 1px solid #ddd;
        padding: 0.9rem;
        text-align: left;
        font-size: 1.8rem;
    }

    .data-table th {
        background-color: #f8f9fa;
        font-weight: bold;
        color: #333;
    }

    .data-table tr:nth-child(even) {
        background-color: #fdfdfd;
    }

    .data-table tr:hover {
        background-color: #f1f1f1;
    }

    .data-table .cta-small {
        /* Smaller action buttons in table */
        padding: 0.4rem 0.8rem;
        font-size: 2rem;
        margin-right: 5px;
    }

    .no-results,
    .instruction-message {
        text-align: center;
        padding: 20px;
        font-size: 2rem;
        color: #555;
    }

    .dashboard-link-container {
        text-align: center;
        margin-top: 3.2rem;
    }

    .dashboard-link-container .cta.cta-outline {
        padding: 0.8rem 1.5rem;
    }

    /* Responsive adjustments for table cells if needed */
    @media (max-width: 768px) {

        .filter-container,
        .search-container {
            flex-direction: column;
            align-items: stretch;
        }

        .filter-container select,
        .search-container input[type="text"],
        .search-container button {
            width: 100%;
            margin-bottom: 10px;
        }

        .search-container {
            gap: 0.5rem;
        }

        .list-actions {
            text-align: center;
        }

        /* More complex responsive table might be needed, or horizontal scroll */
    }

    @media (max-width: 600px) {

        .data-table thead,
        .student-records-table thead {
            display: none;
        }

        .data-table tr,
        .student-records-table tr {
            display: block;
            margin-bottom: 1.2rem;
            border: 1px solid #eee;
            border-radius: 6px;
            background: #fff;
        }

        .data-table td,
        .student-records-table td {
            display: block;
            text-align: right;
            padding-left: 50%;
            position: relative;
            border-bottom: 1px dotted #f0f0f0;
            white-space: normal;
            font-size: 1.1rem;
        }

        .data-table td:last-child,
        .student-records-table td:last-child {
            border-bottom: none;
        }

        .data-table td::before,
        .student-records-table td::before {
            content: attr(data-label);
            position: absolute;
            left: 1rem;
            width: 45%;
            padding-right: 10px;
            white-space: nowrap;
            text-align: left;
            font-weight: bold;
            color: #0a2351;
        }
    }
</style>

<main>
    <section class="list-section">
        <div class="list-container">
            <h1><?php echo htmlspecialchars($page_title); ?></h1>

            <?php
            // Session messages
            if (isset($_SESSION["success"])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION["success"]) . '</div>';
                unset($_SESSION["success"]);
            }
            if (isset($_SESSION["error"])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION["error"]) . '</div>';
                unset($_SESSION["error"]);
            }
            // Display general fetch error if it occurred before selections
            if ($fetch_error && !$selected_college_id && !$selected_department_id) {
                echo '<div class="message error">' . $fetch_error . '</div>';
            }
            ?>

            <!-- College and Department Selection Form -->
            <form method="GET" action="admin_manage_courses.php" class="filter-container">
                <div class="filter-group">
                    <label for="college_id">Select College:</label>
                    <select name="college_id" id="college_id" onchange="this.form.submit()">
                        <option value="">-- Select College --</option>
                        <?php if (!empty($colleges)): ?>
                            <?php foreach ($colleges as $college): ?>
                                <option value="<?php echo $college['id']; ?>" <?php if ($college['id'] == $selected_college_id) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($college['college_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <?php if ($selected_college_id > 0): ?>
                    <div class="filter-group">
                        <label for="department_id">Select Department:</label>
                        <select name="department_id" id="department_id" onchange="this.form.submit()">
                            <option value="">-- Select Department --</option>
                            <?php if (!empty($departments)): ?>
                                <?php foreach ($departments as $department): ?>
                                    <option value="<?php echo $department['id']; ?>" <?php if ($department['id'] == $selected_department_id) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($department['department_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php elseif ($selected_college_id > 0): // College selected but no departments found 
                            ?>
                                <option value="" disabled>No departments in this college</option>
                            <?php endif; ?>
                        </select>
                        <!-- Hidden field to retain college_id when department changes and form submits -->
                        <input type="hidden" name="college_id" value="<?php echo $selected_college_id; ?>">
                    </div>
                <?php endif; ?>
            </form>


            <?php if ($selected_department_id > 0): // Only show course stuff if a department is selected 
            ?>
                <h2 style="text-align:center; margin-bottom: 1rem; font-size: 2.7rem; color: #0a2351;">
                    Courses for: <?php echo htmlspecialchars($current_department_name); ?>
                </h2>
                <!-- Search Form -->
                <form method="get" action="admin_manage_courses.php" class="search-container">
                    <input type="hidden" name="college_id" value="<?php echo $selected_college_id; ?>">
                    <input type="hidden" name="department_id" value="<?php echo $selected_department_id; ?>">
                    <input type="text" name="search" placeholder="Search course code or name..."
                        value="<?php echo htmlspecialchars($search_term); ?>">
                    <button type="submit">Search</button>
                    <?php if (!empty($search_term)): ?>
                        <a href="admin_manage_courses.php?college_id=<?php echo $selected_college_id; ?>&department_id=<?php echo $selected_department_id; ?>" class="cta-small cta-outline">Clear Search</a>
                    <?php endif; ?>
                </form>

                <div class="list-actions">
                    <a href="admin_add_edit_course.php?college_id=<?php echo $selected_college_id; ?>&department_id=<?php echo $selected_department_id; ?>" class="cta">Add New Course</a>
                </div>

                <?php
                // Display fetch error specific to courses if it occurred
                if ($fetch_error && $selected_department_id > 0) {
                    // Check if the error message already contains college/department context to avoid redundancy
                    $is_general_error = strpos($fetch_error, "colleges") !== false || strpos($fetch_error, "departments query") !== false;
                    if (!$is_general_error) { // Only show if it's a course-specific error or a new one
                        echo '<div class="message error">' . $fetch_error . '</div>';
                    }
                }
                ?>

                <?php if (!empty($courses)): ?>
                    <table class="data-table student-records-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Credits</th>
                                <!-- Department column might be redundant here as it's selected, but can keep if needed -->
                                <!-- <th>Department</th> -->
                                <th>Stream</th>
                                <th>Year</th>
                                <th>Semester</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td data-label="Code"><?php echo htmlspecialchars($course['course_code']); ?></td>
                                    <td data-label="Name"><?php echo htmlspecialchars($course['course_name']); ?></td>
                                    <td data-label="Credits"><?php echo htmlspecialchars($course['course_credit']); ?></td>
                                    <!-- <td data-label="Department"><?php echo htmlspecialchars($course['department_name_display']); ?></td> -->
                                    <td data-label="Stream"><?php echo htmlspecialchars($course['stream_name'] ?? 'N/A'); ?></td>
                                    <td data-label="Year"><?php echo htmlspecialchars($course['year_level'] ?? 'N/A'); ?></td>
                                    <td data-label="Semester"><?php echo htmlspecialchars($course['semester_in_year'] ?? 'N/A'); ?></td>
                                    <td data-label="Status"><?php echo $course['is_active'] ? '<span style="color:green;">Active</span>' : '<span style="color:red;">Inactive</span>'; ?></td>
                                    <td data-label="Actions" style="display: flex; gap: 6px;">
                                        <a href="admin_add_edit_course.php?course_id=<?php echo $course['id']; ?>&college_id=<?php echo $selected_college_id; ?>&department_id=<?php echo $selected_department_id; ?>" class="cta-small cta-outline">Edit</a>
                                        <a href="admin_manage_prerequisites.php?course_id=<?php echo $course['id']; ?>" class="cta-small cta-outline">Prerequisites</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php elseif (!$fetch_error && $selected_department_id > 0): // No fetch error and department selected, but no courses
                ?>
                    <p class="no-results">No courses found for <?php echo htmlspecialchars($current_department_name); ?><?php echo !empty($search_term) ? ' matching your search "' . htmlspecialchars($search_term) . '"' : ''; ?>.</p>
                <?php endif; ?>

            <?php elseif ($selected_college_id > 0 && empty($departments) && !$fetch_error): ?>
                <p class="instruction-message">No departments found for the selected college. Please add departments to this college first or select a different college.</p>
            <?php elseif (!$selected_college_id): ?>
                <p class="instruction-message">Please select a college to view its departments and courses.</p>
            <?php endif; ?>


            <div class="dashboard-link-container">
                <a href="registrar_dashboard.php" class="cta cta-outline">Back to Dashboard</a>
            </div>
        </div>
    </section>
</main>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
include 'footer.php';
?>