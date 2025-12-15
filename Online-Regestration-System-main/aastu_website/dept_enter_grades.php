<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied. You must be a department head to enter grades.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}

// --- Get Student User ID from URL ---
$student_user_id = null; // Initialize
if (isset($_GET['user_id'])) {
    $student_user_id = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
}

// Redirect if ID is missing or invalid
if (!$student_user_id) {
    $_SESSION['error'] = "Invalid or missing student ID provided.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: dept_manage_grades.php"); // Or dept_dashboard.php
    exit;
}

// --- Fetch Student Information for Display ---
$student_info = null;
$fetch_student_error = null;
$fetch_grade_error = null; // For existing grades
$existing_grades = [];

if ($conn && $conn instanceof mysqli) {
    // Fetch student details
    $sql_student = "SELECT u.id AS user_id, u.username, sp.first_name, sp.last_name
                    FROM users u
                    LEFT JOIN student_profiles sp ON u.id = sp.user_id
                    WHERE u.id = ?";
    $stmt_student = $conn->prepare($sql_student);

    if ($stmt_student) {
        $stmt_student->bind_param("i", $student_user_id);
        if ($stmt_student->execute()) {
            $result_student = $stmt_student->get_result();
            if ($result_student->num_rows > 0) {
                $student_info = $result_student->fetch_assoc();
            } else {
                $fetch_student_error = "Student with ID " . htmlspecialchars($student_user_id) . " not found.";
                // No need to redirect here, page will show "Student Information Not Found"
            }
            $result_student->free();
        } else {
            $fetch_student_error = "Error executing student query: " . $stmt_student->error;
            error_log("Execute Error fetching student (ID: $student_user_id): " . $stmt_student->error);
        }
        $stmt_student->close();
    } else {
        $fetch_student_error = "Database error preparing student query: " . $conn->error;
        error_log("Prepare Error fetching student (ID: $student_user_id): " . $conn->error);
    }

    // Fetch Existing Grades for this Student (Only if student fetch was ok, or at least no critical DB error)
    if ($student_info) { // Only fetch grades if student was found
        $sql_grades = "SELECT id, course_code, course_title, semester, academic_year,
                              grade_letter, grade_points, credit_hours
                       FROM student_grades
                       WHERE user_id = ?
                       ORDER BY academic_year DESC, semester ASC, course_code ASC";
        $stmt_grades = $conn->prepare($sql_grades);
        if ($stmt_grades) {
            $stmt_grades->bind_param("i", $student_user_id);
            if ($stmt_grades->execute()) {
                $result_grades = $stmt_grades->get_result();
                while ($row = $result_grades->fetch_assoc()) {
                    $existing_grades[] = $row;
                }
                $result_grades->free();
            } else {
                $fetch_grade_error = "Could not fetch existing grades: " . $stmt_grades->error;
                error_log("Execute Error fetching grades (ID: $student_user_id): " . $stmt_grades->error);
            }
            $stmt_grades->close();
        } else {
            $fetch_grade_error = "Could not prepare statement for existing grades: " . $conn->error;
            error_log("Prepare Error fetching grades (ID: $student_user_id): " . $conn->error);
        }

        // Calculate CGPA
        $total_grade_points = 0;
        $total_credit_hours = 0;
        foreach ($existing_grades as $grade) {
            if (isset($grade['grade_points']) && isset($grade['credit_hours'])) {
                $total_grade_points += ($grade['grade_points'] * $grade['credit_hours']);
                $total_credit_hours += $grade['credit_hours'];
            }
        }
        $cgpa = $total_credit_hours > 0 ? $total_grade_points / $total_credit_hours : 0;
    }
    // Don't close $conn here, might be used by footer or if more operations were planned
} else {
    $fetch_student_error = "Database connection error. Please contact administrator.";
    error_log("DB connection error in dept_enter_grades.php");
}


$page_title = "Enter Grades";
if ($student_info) {
    $page_title .= " for " . htmlspecialchars($student_info['first_name'] ?? '') . ' ' . htmlspecialchars($student_info['last_name'] ?? 'Student');
}

include 'header.php';
?>

<style>
    /* General page styling */
    .form-container {
        max-width: 1100px;
        width: 100%;
        margin: 0 auto 32px auto;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        padding: 32px 28px 28px 28px;
        box-sizing: border-box;
    }

    .form-section,
    .existing-grades-section {
        padding: 0;
        margin: 0;
        background: none;
        box-shadow: none;
        border-radius: 0;
        max-width: none;
    }

    .form-container {
        max-width: 1100px;
        width: 100%;
        margin: 32px auto;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        padding: 32px 28px 28px 28px;
        box-sizing: border-box;
    }

    .existing-grades-section {
        max-width: 1100px;
        width: 100%;
        margin: 0 auto 32px auto;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        padding: 32px 28px 28px 28px;
        box-sizing: border-box;
    }

    .form-container h1,
    .existing-grades-section h3 {
        text-align: center;
        margin-bottom: 25px;
        color: #333;
    }

    .student-name-header {
        text-align: center;
        margin-bottom: 20px;
        font-size: 1.2em;
        color: #555;
    }

    .student-name {
        font-weight: bold;
        color: #0056b3;
    }

    .message {
        padding: 12px 18px;
        margin-bottom: 20px;
        border-radius: 5px;
        font-size: 1.5rem;
        border: 1px solid transparent;
    }

    .message.success {
        background-color: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }

    .message.error {
        background-color: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }

    .message.info {
        background-color: #cce5ff;
        color: #004085;
        border-color: #b8daff;
    }

    /* CSV Upload Section */
    .csv-upload-section {
        border: 1px solid #ddd;
        padding: 20px;
        margin-bottom: 30px;
        border-radius: 5px;
        background-color: #f9f9f9;
    }

    .csv-upload-section h4 {
        margin-top: 0;
        margin-bottom: 15px;
        color: #333;
    }

    .csv-upload-section label {
        font-weight: bold;
        display: block;
        margin-bottom: 8px;
    }

    .csv-upload-section input[type="file"] {
        display: block;
        margin-bottom: 15px;
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 4px;
        width: 100%;
        box-sizing: border-box;
        cursor: pointer;
    }

    .csv-instructions {
        font-size: 0.85em;
        color: #555;
        margin-bottom: 15px;
        line-height: 1.5;
    }

    .csv-instructions ul {
        padding-left: 20px;
        margin-top: 5px;
    }

    .csv-instructions code {
        background-color: #e9e9e9;
        padding: 2px 4px;
        border-radius: 3px;
        font-family: monospace;
    }


    /* Responsive Grade Entry Table */
    .grade-entry-table,
    .grades-table {
        width: auto;
        max-width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
        min-width: 800px;
        /* Ensures table is broad on desktop */
        background-color: #fff;
        box-sizing: border-box;
        overflow-x: auto;
    }

    /* Table cells */
    .grade-entry-table th,
    .grade-entry-table td,
    .grades-table th,
    .grades-table td {
        border: 1px solid #ddd;
        padding: 10px 8px;
        text-align: left;
        font-size: 1.4rem;
        vertical-align: middle;
        white-space: normal;
    }

    .grade-entry-table th,
    .grades-table th {
        background-color: #f2f2f2;
        font-weight: bold;
    }

    .grade-entry-table input[type="text"],
    .grade-entry-table input[type="number"],
    .grade-entry-table select {
        width: 100%;
        min-width: 120px;
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
        font-size: 1.3rem;
    }

    .grade-entry-table input[required] {
        border-left: 3px solid #007bff;
        /* Highlight required fields */
    }

    /* Responsive styles for small screens */
    @media (max-width: 900px) {

        .grade-entry-table,
        .grades-table {
            min-width: 600px;
            font-size: 1.2rem;
            display: block;
            overflow-x: auto;
        }

        .grade-entry-table th,
        .grade-entry-table td,
        .grades-table th,
        .grades-table td {
            padding: 6px 4px;
            font-size: 1.1rem;
            white-space: normal;
        }
    }

    @media (max-width: 600px) {

        .grade-entry-table,
        .grades-table {
            min-width: 500px;
            font-size: 1rem;
            display: block;
            overflow-x: auto;
        }

        .grade-entry-table th,
        .grade-entry-table td,
        .grades-table th,
        .grades-table td {
            padding: 4px 2px;
            font-size: 0.95rem;
            white-space: normal;
        }

        .grade-entry-table input[type="text"],
        .grade-entry-table input[type="number"],
        .grade-entry-table select {
            font-size: 0.95rem;
            padding: 6px 2px;
        }
    }

    .remove-row-btn {
        background-color: #dc3545;
        color: white;
        border: none;
        padding: 6px 10px;
        border-radius: 4px;
        cursor: pointer;
        font-weight: bold;
    }

    .remove-row-btn:hover {
        background-color: #c82333;
    }

    /* Buttons */
    .add-row-container,
    .submit-button-container {
        text-align: right;
        margin-bottom: 20px;
    }

    .add-row-btn,
    .cta {
        padding: 10px 18px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 1.6rem;
        text-decoration: none;
        border: none;
    }

    .add-row-btn {
        background-color: #17a2b8;
        color: white;
    }

    .add-row-btn:hover {
        background-color: #138496;
    }

    .cta {
        /* Submit Grades button */
        background-color: #28a745;
        color: white;
        font-weight: bold;
    }

    .cta:hover {
        background-color: #218838;
    }

    .cta.cta-outline {
        /* Back to list, Edit grade button */
        background-color: transparent;
        color: #007bff;
        border: 1px solid #007bff;
    }

    .cta.cta-outline:hover {
        background-color: #e6f2ff;
    }

    .back-link-container {
        text-align: center;
        margin-top: 30px;
    }

    .grades-table .cta.cta-outline {
        /* Smaller edit button in existing grades */
        padding: 4px 8px;
        font-size: 1rem;
    }

    .grades-table td:last-child,
    .grades-table th:last-child {
        white-space: nowrap;
        min-width: 70px;
        text-align: center;
    }

    .no-grades {
        text-align: center;
        color: #777;
        padding: 15px;
    }

    /* Add these new styles */
    .student-info-container {
        text-align: center;
        margin-bottom: 30px;
        padding: 20px;
        background-color: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #dee2e6;
    }

    .student-name-header {
        margin-bottom: 15px;
    }

    .cgpa-display {
        font-size: 2.4rem;
        font-weight: bold;
        color: #0056b3;
        margin: 10px 0;
        padding: 10px;
        background-color: #e9ecef;
        border-radius: 5px;
        display: inline-block;
    }

    .cgpa-label {
        font-size: 1.7rem;
        color: #495057;
        margin-right: 10px;
    }

    .total-credits {
        font-size: 1.7rem;
        color: #6c757d;
        margin-top: 5px;
    }
</style>

<section class="form-section">
    <div class="form-container">
        <h1><?php echo htmlspecialchars($page_title); ?></h1>

        <?php if ($fetch_student_error): ?>
            <div class="message error"><?php echo htmlspecialchars($fetch_student_error); ?></div>
        <?php elseif (!$student_info): ?>
            <div class="message error">Student information could not be loaded. Please ensure the student ID is correct or contact support.</div>
        <?php endif; ?>

        <?php if ($student_info): ?>
            <div class="student-info-container">
                <h2 class="student-name-header">Student:
                    <span class="student-name">
                        <?php echo htmlspecialchars($student_info['first_name'] . ' ' . $student_info['last_name']); ?>
                        (<?php echo htmlspecialchars($student_info['username']); ?>)
                    </span>
                </h2>
                
                <div class="cgpa-display">
                    <span class="cgpa-label">Overall CGPA:</span>
                    <?php echo number_format($cgpa, 2); ?>
                </div>
                <div class="total-credits">
                    Total Credit Hours: <?php echo number_format($total_credit_hours, 1); ?>
                </div>
            </div>

            <?php
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . $_SESSION['error'] . '</div>'; // $_SESSION['error'] can contain HTML <br>
                unset($_SESSION['error']);
            }
            if (isset($_SESSION['success'])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            ?>

            <!-- CSV Upload Form Section -->
            <div class="csv-upload-section">
                <h4>Option 1: Upload Grades via CSV File</h4>
                <div class="csv-instructions">
                    <p>Prepare a CSV file with the following columns in order:</p>
                    <ul>
                        <li><code>Course_Code</code> (Required, e.g., ECEg2102)</li>
                        <li><code>Course_Title</code> (Optional, for your reference)</li>
                        <li><code>Semester</code> (Required, e.g., Year II, Semester I)</li>
                        <li><code>Academic_Year</code> (Required, e.g., 2023/2024)</li>
                        <li><code>Credit_Hours</code> (Required, e.g., 4.0 - can also be auto-fetched if course exists)</li>
                        <li><code>Grade_Letter</code> (Required, e.g., A, B+, P)</li>
                    </ul>
                    <p><strong>Note:</strong> The system will attempt to fetch Credit Hours from the database based on the Course Code. If a Credit Hours value is provided in the CSV, it should match the database or it might be overridden for consistency. Rows with missing required fields or invalid course codes (not found in the system) will be skipped.</p>
                </div>
                <form action="process_dept_grades.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="student_user_id" value="<?php echo htmlspecialchars($student_user_id); ?>">
                    <input type="hidden" name="upload_type" value="csv"> <!-- Identifier for backend -->

                    <label for="csv_file">Select CSV File:</label>
                    <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
                    <div class="submit-button-container" style="text-align:left;">
                        <button type="submit" class="cta">Upload CSV and Process Grades</button>
                    </div>
                </form>
            </div>

            <hr style="margin: 30px 0;">

            <!-- Manual Grade Entry Form -->
            <h4>Option 2: Manually Enter Grades</h4>
            <form action="process_dept_grades.php" method="POST">
                <input type="hidden" name="student_user_id" value="<?php echo htmlspecialchars($student_user_id); ?>">
                <input type="hidden" name="upload_type" value="manual"> <!-- Identifier for backend -->

                <table class="grade-entry-table" id="grade-entry-table">
                    <thead>
                        <tr>
                            <th>Course Code <span style="color:red;">*</span></th>
                            <th>Course Title <span style="color:red;">*</span></th>
                            <th>Semester <span style="color:red;">*</span></th>
                            <th>Acad. Year <span style="color:red;">*</span></th>
                            <th>Credits <span style="color:red;">*</span></th>
                            <th>Grade Letter <span style="color:red;">*</span></th>
                            <th>Remove</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="grade-row">
                            <td><input type="text" name="course_code[]" placeholder="e.g., ECEg2102" required></td>
                            <td><input type="text" name="course_title[]" placeholder="e.g., Fund. of EE" required></td>
                            <td><input type="text" name="semester[]" placeholder="e.g., Year II, Sem I" required></td>
                            <td><input type="text" name="academic_year[]" placeholder="e.g., 2023/2024" required></td>
                            <td><input type="number" step="0.1" min="0" name="credit_hours[]" placeholder="e.g., 3.0" required></td>
                            <td>
                                <select name="grade_letter[]" required>
                                    <option value="">N/A</option>
                                    <option value="A+">A+</option>
                                    <option value="A">A</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B">B</option>
                                    <option value="B-">B-</option>
                                    <option value="C+">C+</option>
                                    <option value="C">C</option>
                                    <option value="C-">C-</option>
                                    <option value="D">D</option>
                                    <option value="F">F</option>
                                    <option value="P">P (Pass)</option>
                                    <option value="NG">NG (No Grade)</option>
                                </select>
                            </td>
                            <td><button type="button" class="remove-row-btn">X</button></td>
                        </tr>
                    </tbody>
                </table>

                <div class="add-row-container">
                    <button type="button" class="add-row-btn" id="add-grade-row-btn">+ Add Another Course</button>
                </div>

                <div class="submit-button-container">
                    <button type="submit" class="cta">Submit Manually Entered Grades</button>
                </div>
            </form>
        <?php endif; // end if($student_info) 
        ?>
    </div><!-- end .form-container -->
</section>


<?php if ($student_info): // Only show existing grades if student info is loaded 
?>
    <section class="existing-grades-section">
        <h3>Existing Grades for <?php echo htmlspecialchars($student_info['first_name'] . ' ' . $student_info['last_name']); ?></h3>
        <?php if ($fetch_grade_error): ?>
            <div class="message error"><?php echo htmlspecialchars($fetch_grade_error); ?></div>
        <?php endif; ?>

        <?php if (!empty($existing_grades)): ?>
            <table class="grades-table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th style="text-align: center;">Credits</th>
                        <th>Semester</th>
                        <th style="text-align: center;">Grade</th>
                        <th style="text-align: center;">Points</th>
                        <th>Acad. Year</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($existing_grades as $grade): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($grade['course_code']); ?></td>
                            <td><?php echo htmlspecialchars($grade['course_title']); ?></td>
                            <td style="text-align: center;"><?php echo htmlspecialchars(number_format((float)$grade['credit_hours'], 1)); ?></td>
                            <td><?php echo htmlspecialchars($grade['semester']); ?></td>
                            <td style="text-align: center;"><?php echo htmlspecialchars($grade['grade_letter'] ?? 'N/A'); ?></td>
                            <td style="text-align: center;"><?php echo htmlspecialchars(isset($grade['grade_points']) ? number_format((float)$grade['grade_points'], 2) : 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($grade['academic_year'] ?? 'N/A'); ?></td>
                            <td>
                                <form action="dept_edit_grade.php" method="get" style="display:inline;">
                                    <input type="hidden" name="grade_id" value="<?php echo $grade['id']; ?>"> <!-- Send grade_id for editing -->
                                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($student_user_id); ?>">
                                    <?php /* Keep these if dept_edit_grade.php might need them, but grade_id is usually enough to fetch the grade
                            <input type="hidden" name="course_code" value="<?php echo htmlspecialchars($grade['course_code']); ?>">
                            <input type="hidden" name="academic_year" value="<?php echo htmlspecialchars($grade['academic_year']); ?>">
                            <input type="hidden" name="semester" value="<?php echo htmlspecialchars($grade['semester']); ?>">
                            */ ?>
                                    <button type="submit" class="cta cta-outline">Edit</button>
                                </form>
                                <form action="process_delete_grade.php" method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this grade?');">
                                    <input type="hidden" name="grade_id" value="<?php echo $grade['id']; ?>">
                                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($student_user_id); ?>">
                                    <button type="submit" class="cta cta-outline" style="color:#dc3545;border-color:#dc3545;">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif (!$fetch_grade_error): ?>
            <p class="no-grades">No grades previously recorded for this student.</p>
        <?php endif; ?>
    </section>
<?php endif; // end if($student_info) for existing grades section 
?>

<div class="back-link-container">
    <td>
        <a href="dept_manage_grades.php" class="cta cta-outline">← Back to student list</a>
    </td>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tableBody = document.querySelector('#grade-entry-table tbody');
        const addRowBtn = document.getElementById('add-grade-row-btn');

        if (addRowBtn) {
            addRowBtn.addEventListener('click', function() {
                const newRow = tableBody.rows[0].cloneNode(true);
                // Clear input values in the new row
                newRow.querySelectorAll('input, select').forEach(input => {
                    if (input.type === 'select-one') {
                        input.selectedIndex = 0; // Reset select to N/A
                    } else {
                        input.value = '';
                    }
                });
                tableBody.appendChild(newRow);
            });
        }

        // Event delegation for remove buttons
        if (tableBody) {
            tableBody.addEventListener('click', function(e) {
                if (e.target && e.target.classList.contains('remove-row-btn')) {
                    const row = e.target.closest('tr');
                    // Prevent removing the last row if you want at least one row always present
                    if (tableBody.rows.length > 1) {
                        row.remove();
                    } else {
                        alert("At least one grade entry row is required.");
                    }
                }
            });
        }
    });
</script>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
include 'footer.php';
?>