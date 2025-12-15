<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'dept_head') {
    $_SESSION['error'] = "Access denied. You must be a department head to edit grades.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}

// --- Get Grade ID and Student User ID ---
// Grade ID is the primary identifier for the record to edit
$grade_id = isset($_GET['grade_id']) ? filter_input(INPUT_GET, 'grade_id', FILTER_VALIDATE_INT) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_id'])) {
    $grade_id = filter_input(INPUT_POST, 'grade_id', FILTER_VALIDATE_INT);
}

// Student User ID is needed for context and redirection
$student_user_id_context = isset($_REQUEST['user_id']) ? filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT) : null;


if (!$grade_id) {
    $_SESSION['error'] = "Missing grade identifier (grade_id).";
    if ($student_user_id_context) {
        header("Location: dept_enter_grades.php?user_id=" . $student_user_id_context);
    } else {
        header("Location: dept_manage_grades.php");
    }
    exit;
}


// --- Define Grade Points Mapping (Should be consistent with process_dept_grades.php) ---
$grade_point_map = [
    'A+' => 4.00, 'A' => 4.00, 'A-' => 3.75,
    'B+' => 3.50, 'B' => 3.00, 'B-' => 2.75,
    'C+' => 2.50, 'C' => 2.00, 'C-' => 1.75,
    'D'  => 1.00, 'F' => 0.00,
    'P'  => null,
    'NG' => null,
    ''   => null
];

$original_grade_data = null; // To store fetched grade data for comparison or display

// --- Handle POST: Update the grade row ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token if you implement one

    $posted_student_user_id = filter_input(INPUT_POST, 'student_user_id', FILTER_VALIDATE_INT); // from hidden field
    $course_code    = trim(strtoupper(htmlspecialchars($_POST['course_code'] ?? '')));
    $course_title   = trim(htmlspecialchars($_POST['course_title'] ?? ''));
    $credit_hours_input = $_POST['credit_hours'] ?? '';
    $semester       = trim(htmlspecialchars($_POST['semester'] ?? ''));
    $academic_year  = trim(htmlspecialchars($_POST['academic_year'] ?? ''));
    $grade_letter   = trim(strtoupper(htmlspecialchars($_POST['grade_letter'] ?? '')));

    $form_errors = [];

    // Basic Validation
    if (empty($course_code)) $form_errors[] = "Course Code is required.";
    if (empty($course_title)) $form_errors[] = "Course Title is required.";
    if (empty($semester)) $form_errors[] = "Semester is required.";
    if (empty($academic_year)) $form_errors[] = "Academic Year is required.";

    $credit_hours = filter_var($credit_hours_input, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0]]);
    if ($credit_hours === false) {
        $form_errors[] = "Invalid Credit Hours value.";
    }

    if (!array_key_exists($grade_letter, $grade_point_map)) {
        $form_errors[] = "Invalid Grade Letter selected.";
    }

    if (!empty($form_errors)) {
        $_SESSION['error'] = "Validation errors:<br>" . implode("<br>", $form_errors);
        // Redirect back to the edit form with the original grade_id and student_user_id
        header("Location: dept_edit_grade.php?grade_id=$grade_id&user_id=" . $posted_student_user_id);
        exit;
    }

    $grade_points = $grade_point_map[$grade_letter];

    // Check for potential duplicates if key fields (course, semester, year) are changed
    // This requires fetching the original grade's user_id if not already available from a hidden field correctly.
    // For simplicity, we assume $posted_student_user_id is correct and the grade_id uniquely identifies the row.
    // A more complex check would ensure the NEW combination isn't a duplicate for THIS student, EXCLUDING the current grade_id.

    $stmt_check_duplicate = $conn->prepare(
        "SELECT id FROM student_grades
         WHERE user_id = ? AND course_code = ? AND semester = ? AND academic_year = ? AND id != ?"
    );
    $stmt_check_duplicate->bind_param("isssi", $posted_student_user_id, $course_code, $semester, $academic_year, $grade_id);
    $stmt_check_duplicate->execute();
    $result_check_duplicate = $stmt_check_duplicate->get_result();

    if ($result_check_duplicate->num_rows > 0) {
        $_SESSION['error'] = "Cannot update: Another grade record already exists with the new Course Code, Semester, and Academic Year for this student.";
        $stmt_check_duplicate->close();
        header("Location: dept_edit_grade.php?grade_id=$grade_id&user_id=" . $posted_student_user_id);
        exit;
    }
    $stmt_check_duplicate->close();


    // Update the grade in the database
    $stmt_update = $conn->prepare(
        "UPDATE student_grades
         SET course_code=?, course_title=?, credit_hours=?, semester=?, academic_year=?, grade_letter=?, grade_points=?
         WHERE id=?" // Update by primary key `id`
    );
    // Type string: s sd s s s d i
    // course_code, course_title, credit_hours, semester, academic_year, grade_letter, grade_points, id
    $stmt_update->bind_param(
        "ssdsssdi",
        $course_code,
        $course_title,
        $credit_hours,
        $semester,
        $academic_year,
        $grade_letter,
        $grade_points,
        $grade_id
    );

    if ($stmt_update->execute()) {
        $_SESSION['success'] = "Grade record updated successfully.";
    } else {
        $_SESSION['error'] = "Failed to update grade record. Error: " . $stmt_update->error;
        error_log("Error updating grade (ID: $grade_id): " . $stmt_update->error);
    }
    $stmt_update->close();
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: dept_enter_grades.php?user_id=" . $posted_student_user_id); // Redirect to the student's grade entry page
    exit;
}

// --- Fetch the grade row for display (GET request) ---
if ($conn && $conn instanceof mysqli) {
    // Also fetch student's first_name, last_name for context if $student_user_id_context is not set from request
    $stmt_fetch = $conn->prepare(
        "SELECT sg.*, u.username, sp.first_name, sp.last_name
         FROM student_grades sg
         JOIN users u ON sg.user_id = u.id
         LEFT JOIN student_profiles sp ON u.id = sp.user_id
         WHERE sg.id = ?");

    if ($stmt_fetch) {
        $stmt_fetch->bind_param("i", $grade_id);
        if ($stmt_fetch->execute()) {
            $result_fetch = $stmt_fetch->get_result();
            $original_grade_data = $result_fetch->fetch_assoc();
            $result_fetch->free();

            if ($original_grade_data && !$student_user_id_context) { // If student_user_id wasn't in URL, get it from fetched data
                $student_user_id_context = $original_grade_data['user_id'];
            }
        } else {
             error_log("Error executing fetch grade (ID: $grade_id): " . $stmt_fetch->error);
            $_SESSION['error'] = "Error fetching grade details.";
        }
        $stmt_fetch->close();
    } else {
        error_log("Error preparing fetch grade (ID: $grade_id): " . $conn->error);
        $_SESSION['error'] = "Database error preparing to fetch grade.";
    }
    // Don't close connection yet, might be needed by footer
} else {
    $_SESSION['error'] = "Database connection error.";
    if ($student_user_id_context) {
        header("Location: dept_enter_grades.php?user_id=" . $student_user_id_context);
    } else {
        header("Location: dept_manage_grades.php");
    }
    exit;
}


if (!$original_grade_data) {
    $_SESSION['error'] = "Grade record not found or you do not have permission to edit it.";
     if ($student_user_id_context) { // If we have student context, go back to their grade page
        header("Location: dept_enter_grades.php?user_id=" . $student_user_id_context);
    } else { // Otherwise, go to the general management page
        header("Location: dept_manage_grades.php");
    }
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    exit;
}

// Ensure the department head is authorized for this student (optional, based on your user-department mapping)
// This would involve checking if $original_grade_data['user_id'] belongs to a student in the current dept_head's department.
// For now, assuming role check is sufficient.

$student_display_name = htmlspecialchars(($original_grade_data['first_name'] ?? '') . ' ' . ($original_grade_data['last_name'] ?? $original_grade_data['username']));
$page_title = "Edit Grade for " . htmlspecialchars($original_grade_data['course_code']) . " (" . $student_display_name . ")";
include 'header.php';
?>

<section class="form-section">
    <div class="form-container">
        <h1><?php echo $page_title; ?></h1>

        <?php
        if (isset($_SESSION['error'])) {
            echo '<div class="message error">' . $_SESSION['error'] . '</div>';
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) {
            echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
            unset($_SESSION['success']);
        }
        ?>

        <form method="post" action="dept_edit_grade.php">
            <!-- Important: grade_id to identify the record, student_user_id for context/redirect -->
            <input type="hidden" name="grade_id" value="<?php echo htmlspecialchars($original_grade_data['id']); ?>">
            <input type="hidden" name="student_user_id" value="<?php echo htmlspecialchars($original_grade_data['user_id']); ?>">

            <div class="form-group">
                <label for="course_code">Course Code:</label>
                <input type="text" id="course_code" name="course_code" value="<?php echo htmlspecialchars($original_grade_data['course_code']); ?>" required>
            </div>
            <div class="form-group">
                <label for="course_title">Course Title:</label>
                <input type="text" id="course_title" name="course_title" value="<?php echo htmlspecialchars($original_grade_data['course_title']); ?>" required>
            </div>
            <div class="form-group">
                <label for="credit_hours">Credits:</label>
                <input type="number" id="credit_hours" step="0.1" min="0" name="credit_hours" value="<?php echo htmlspecialchars($original_grade_data['credit_hours']); ?>" required>
            </div>
            <div class="form-group">
                <label for="semester">Semester:</label>
                <input type="text" id="semester" name="semester" value="<?php echo htmlspecialchars($original_grade_data['semester']); ?>" required>
            </div>
            <div class="form-group">
                <label for="academic_year">Academic Year (e.g., 2023/2024):</label>
                <input type="text" id="academic_year" name="academic_year" value="<?php echo htmlspecialchars($original_grade_data['academic_year']); ?>" required pattern="\d{4}/\d{4}" title="Format: YYYY/YYYY">
            </div>
            <div class="form-group">
                <label for="grade_letter">Grade Letter:</label>
                <select id="grade_letter" name="grade_letter" required>
                    <option value="">Select Grade</option>
                    <?php
                    // $grade_point_map is defined at the top
                    foreach ($grade_point_map as $letter => $points) {
                        if ($letter === '') continue; // Skip the empty key used for map default
                        $selected = ($original_grade_data['grade_letter'] === $letter) ? 'selected' : '';
                        echo "<option value=\"$letter\" $selected>$letter</option>";
                    }
                    ?>
                </select>
            </div>
            <!-- Grade points will be auto-calculated on submit, no need for user to edit directly usually -->
            <!-- If you want to show it (read-only or allow override):
            <div class="form-group">
                <label for="grade_points">Grade Points (auto-calculated):</label>
                <input type="number" id="grade_points" step="0.01" name="grade_points_display" value="<?php echo htmlspecialchars($original_grade_data['grade_points']); ?>" readonly>
            </div>
            -->
            <div class="submit-button-container">
                <button type="submit" class="cta">Update Grade Record</button>
                <a href="dept_enter_grades.php?user_id=<?php echo htmlspecialchars($original_grade_data['user_id']); ?>" class="cta cta-outline" style="margin-left:1rem;">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
include 'footer.php';
?>