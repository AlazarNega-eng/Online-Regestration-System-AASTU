<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db_connect.php';
require_once 'helpers.php'; // For get_setting()

// --- NEW: Check if registration is globally open ---
$is_globally_open = get_setting('registration_open', '0', $conn); // Default to '0' (closed) if not set

if ($is_globally_open !== '1') {
    $_SESSION['error'] = "Course registration is currently closed by the administration. Please check back later.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: dashboard.php"); // Or student dashboard
    exit;
}
// --- END NEW ---

// --- Authentication Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    $_SESSION['error'] = "Access denied.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$page_title = "Course Registration";

// --- Initialize variables ---
$student_profile = null;
$available_courses = [];
$registered_course_ids = [];
$completed_course_codes = [];
$fetch_error = null;
$registration_open = false; // Flag to indicate if registration is open based on settings

error_log("COURSE_REG_DEBUG: Initial registration_open = " . var_export($registration_open, true));
if (isset($fetch_error)) error_log("COURSE_REG_DEBUG: Initial fetch_error = " . var_export($fetch_error, true));
else error_log("COURSE_REG_DEBUG: Initial fetch_error is not set.");
// --- Database Connection (ensure it's valid) ---
if (!$conn || !($conn instanceof mysqli) || $conn->thread_id === null) {
    // Attempt to reconnect if global $conn is not valid or closed
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
        mysqli_set_charset($conn, "utf8mb4");
    } catch (mysqli_sql_exception $e) {
        $fetch_error = "Database connection error: " . $e->getMessage();
        error_log("course_registration.php: DB connection error - " . $e->getMessage());
        // $conn will be null here if connection fails
    }
    mysqli_report(MYSQLI_REPORT_OFF);
}

// --- Fetch Student's Profile (needed for year/semester) ---
$student_profile = null;
if ($conn && $conn instanceof mysqli) {
    $stmt_profile = $conn->prepare("SELECT first_name, last_name, department, grade_level, semester, stream_choice FROM student_profiles WHERE user_id = ?");
    $stmt_profile->bind_param("i", $user_id);
    $stmt_profile->execute();
    $res_profile = $stmt_profile->get_result();
    if ($res_profile->num_rows > 0) {
        $student_profile = $res_profile->fetch_assoc();
    } else {
        $fetch_error = "Your student profile is not found or incomplete. Please complete your main registration first.";
    }
    $stmt_profile->close();
}

// --- Fetch Active Registration Period for Student's Year/Semester ---
$academic_year_for_reg = null;
$semester_for_reg = null;
$max_credit_load = 21;
$registration_open = false;

if ($conn && $conn instanceof mysqli && $student_profile && !$fetch_error) {
    // Try both Arabic and Roman formats for year_level and semester_in_year
    $year_levels = [
        $student_profile['grade_level'],
        normalizeYearSemester($student_profile['grade_level'])
    ];
    $semesters = [
        $student_profile['semester'],
        normalizeYearSemester($student_profile['semester'])
    ];

    $sql = "SELECT * FROM registration_periods 
        WHERE is_active = 1 
        AND (year_level = ? OR year_level = ?) 
        AND (semester_in_year = ? OR semester_in_year = ?)
        ORDER BY academic_year DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $year_levels[0], $year_levels[1], $semesters[0], $semesters[1]);
    $stmt->execute();
    $result = $stmt->get_result();
    $period = $result->fetch_assoc();
    $stmt->close();

    if ($period) {
        $academic_year_for_reg = $period['academic_year'];
        $semester_for_reg = $period['semester_in_year'];
        $max_credit_load = (int)$period['max_credit_load'];
        $registration_open = true;
    } else {
        $fetch_error = "Course Registration is not open for your year and semester.";
    }
} elseif (!$fetch_error) { // If $conn was bad initially
    $fetch_error = "Database unavailable to fetch registration settings.";
    error_log("COURSE_REG_DEBUG: DB unavailable to fetch settings. fetch_error set.");
} else {
    error_log("COURSE_REG_DEBUG: DB connection was bad from the start, and fetch_error was already set.");
}
error_log("COURSE_REG_DEBUG: Final registration_open before display = " . var_export($registration_open, true));
if (isset($fetch_error)) error_log("COURSE_REG_DEBUG: Final fetch_error before display = " . var_export($fetch_error, true));
else error_log("COURSE_REG_DEBUG: Final fetch_error before display is not set.");

// --- Fetch Student's Profile (if registration is open and no previous critical error) ---
if ($registration_open && !$fetch_error && $conn && $conn instanceof mysqli) {
    // Always fetch first_name and last_name in every profile query!
    $stmt_profile = $conn->prepare("SELECT first_name, last_name, department, grade_level, semester, stream_choice FROM student_profiles WHERE user_id = ?");
    if ($stmt_profile) {
        $stmt_profile->bind_param("i", $user_id);
        if ($stmt_profile->execute()) {
            $res_profile = $stmt_profile->get_result();
            if ($res_profile->num_rows > 0) {
                $student_profile = $res_profile->fetch_assoc();
            } else {
                $fetch_error = "Your student profile is not found or incomplete. Please complete your main registration first.";
            }
        } else {
            $fetch_error = "Error fetching your profile: " . $stmt_profile->error;
            error_log($fetch_error);
        }
        $stmt_profile->close();
    } else {
        $fetch_error = "Error preparing to fetch your profile: " . $conn->error;
        error_log($fetch_error);
    }
}


// --- Fetch other data ONLY IF profile is found and registration is open ---
if ($registration_open && $student_profile && !$fetch_error && $conn && $conn instanceof mysqli) {
    // 2. Fetch courses student is ALREADY registered for in the CURRENT REGISTRATION TERM
    $stmt_reg = $conn->prepare("SELECT course_id FROM student_course_enrollments WHERE user_id = ? AND academic_year = ? AND semester_registered = ? AND enrollment_status = 'enrolled'");
    if ($stmt_reg) {
        $stmt_reg->bind_param("iss", $user_id, $academic_year_for_reg, $semester_for_reg);
        $stmt_reg->execute();
        $res_reg = $stmt_reg->get_result();
        while ($row_reg = $res_reg->fetch_assoc()) {
            $registered_course_ids[] = $row_reg['course_id'];
        }
        $stmt_reg->close();
    } else {
        $fetch_error .= ($fetch_error ? "<br>" : "") . " Error fetching currently registered courses.";
        error_log("Err fetch registered: " . $conn->error);
    }

    // 3. Fetch COMPLETED course codes (passed grades) for prerequisite checking
    $stmt_grades = $conn->prepare("SELECT DISTINCT course_code FROM student_grades WHERE user_id = ? AND (grade_letter IN ('A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D', 'P') OR grade_points >= 1.00)"); // Assuming D (1.0) is passing
    if ($stmt_grades) {
        $stmt_grades->bind_param("i", $user_id);
        $stmt_grades->execute();
        $res_grades = $stmt_grades->get_result();
        while ($row_grades = $res_grades->fetch_assoc()) {
            $completed_course_codes[] = $row_grades['course_code'];
        }
        $stmt_grades->close();
    } else {
        $fetch_error .= ($fetch_error ? "<br>" : "") . " Error fetching completed courses.";
        error_log("Err fetch completed: " . $conn->error);
    }


    // 4. Fetch AVAILABLE courses matching the student's department AND the REGISTRATION TERM's year & semester
    //    and student's stream (if applicable)
    $sql_avail = "SELECT c.id, c.course_code, c.course_name, c.course_credit,
                         GROUP_CONCAT(DISTINCT pr.course_code SEPARATOR ', ') as prerequisites_codes
                  FROM courses c
                  LEFT JOIN course_prerequisites cp ON c.id = cp.course_id
                  LEFT JOIN courses pr ON cp.prerequisite_course_id = pr.id
                  WHERE c.department_name = ?       -- Match student's department
                    AND c.year_level = ?            -- Match the YEAR of the semester being registered for
                    AND c.semester_in_year = ?      -- Match the SEMESTER being registered for
                    AND (c.stream_name = ? OR c.stream_name IS NULL OR c.stream_name = '') -- Match student's stream or general course
                    AND c.is_active = 1
                  GROUP BY c.id
                  ORDER BY c.course_code ASC";
    $stmt_avail = $conn->prepare($sql_avail);

    if ($stmt_avail) {
        $student_dept = $student_profile['department'];
        // Extract year and semester number from the $semester_for_reg (e.g., "Year IV, Semester II")
        // This logic needs to be robust based on your $semester_for_reg format
        $year_level_for_reg_courses = ""; // e.g., "Year IV"
        $semester_in_year_for_reg_courses = ""; // e.g., "Semester II"

        $year_level_for_reg_courses = $period['year_level'];
        $semester_in_year_for_reg_courses = $period['semester_in_year'];

        $student_stream = $student_profile['stream_choice'] ?? '';
        if ($student_stream === 'N/A') $student_stream = ''; // Treat N/A as general

        if (!$fetch_error) { // Proceed only if term parsing was okay
            $stmt_avail->bind_param("ssss", $student_dept, $year_level_for_reg_courses, $semester_in_year_for_reg_courses, $student_stream);
            if ($stmt_avail->execute()) {
                $res_avail = $stmt_avail->get_result();
                while ($row_avail = $res_avail->fetch_assoc()) {
                    $prereqs_met = true;
                    if (!empty($row_avail['prerequisites_codes'])) {
                        $needed_prereqs = explode(', ', $row_avail['prerequisites_codes']);
                        foreach ($needed_prereqs as $pr_code) {
                            if (!in_array(trim($pr_code), $completed_course_codes)) {
                                $prereqs_met = false;
                                break;
                            }
                        }
                    }
                    $row_avail['prerequisites_met'] = $prereqs_met;
                    $available_courses[] = $row_avail;
                }
            } else {
                $fetch_error .= ($fetch_error ? "<br>" : "") . " Error executing available courses fetch: " . $stmt_avail->error;
                error_log("Err exec avail courses: " . $stmt_avail->error);
            }
        }
        $stmt_avail->close();
    } else {
        $fetch_error .= ($fetch_error ? "<br>" : "") . " Error preparing available courses fetch: " . $conn->error;
        error_log("Err prep avail courses: " . $conn->error);
    }
} // End of if ($registration_open && $student_profile && !$fetch_error)


// Close the main connection if it was opened by db_connect.php and is still open
if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) {
    $conn->close();
}

include 'header.php';
?>
<style>
    /* Paste your full course_registration.php CSS here or ensure it's in style.css */
    .registration-section {
        padding: 4rem 0;
    }

    .registration-container {
        max-width: 1000px;
        margin: 0 auto;
        background: #fff;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .info-box {
        background-color: #eef1f5;
        padding: 1.5rem;
        border-radius: 5px;
        margin-bottom: 2rem;
        font-size: 1.4rem;
    }

    .info-box strong {
        color: var(--primary-color);
    }

    .info-box p {
        margin-bottom: 0.5rem;
    }

    .course-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1.5rem;
        font-size: 1.4rem;
    }

    .course-table th,
    .course-table td {
        padding: 10px 12px;
        border: 1px solid #eee;
        text-align: left;
    }

    .course-table th {
        background-color: var(--secondary-color);
        font-weight: 600;
    }

    .course-table .prereq-not-met {
        color: red;
        font-style: italic;
        font-weight: bold;
    }

    .course-table .prereq-met {
        color: green;
    }

    .course-table input[type="checkbox"] {
        transform: scale(1.2);
        margin-right: 8px;
        vertical-align: middle;
    }

    .course-table label {
        cursor: pointer;
    }

    /* Make label clickable for checkbox */
    .total-credits {
        font-weight: bold;
        margin-top: 1.5rem;
        text-align: right;
        font-size: 1.6rem;
        padding: 1rem;
        background-color: #f8f9fa;
        border-top: 1px solid #eee;
    }

    .submit-registration-btn {
        display: block;
        margin: 2.5rem auto;
        padding: 1.2rem 3rem;
        font-size: 1.6rem;
        cursor: pointer;
    }

    .no-courses-msg {
        text-align: center;
        font-size: 1.5rem;
        color: var(--text-muted);
        padding: 2rem;
    }

    @media (max-width: 768px) {
        .registration-section {
            padding-bottom: 20px;
            /* Reduce or remove padding on small screens */
        }
    }
</style>
<main>
    <section class="registration-section" style="padding-top: 60px;">
        <div class="registration-container">
            <h1>Course Registration</h1>
            <?php if ($fetch_error): echo '<div class="message error">' . $fetch_error . '</div>';
            endif; ?>
            <?php if (isset($_SESSION['error'])): echo '<div class="message error">' . $_SESSION['error'] . '</div>';
                unset($_SESSION['error']);
            endif; ?>
            <?php if (isset($_SESSION['success'])): echo '<div class="message success">' . $_SESSION['success'] . '</div>';
                unset($_SESSION['success']);
            endif; ?>

            <?php if (!$registration_open && !$fetch_error): // If registration term not set but no other critical error 
            ?>
                <div class="message error">Course registration is enabled by the administration, but the specific academic term for registration
                    (e.g., Year I, Semester I) has not been defined. Please contact administration.</div>
            <?php endif; ?>


            <?php if ($registration_open && $student_profile && !$fetch_error): ?>
                <div class="info-box">
                    <p><strong>Student:</strong>
                        <?php
                        // Check if $student_profile is set and is an array
                        if (is_array($student_profile) && isset($student_profile['first_name'], $student_profile['last_name'])) {
                            echo htmlspecialchars(trim($student_profile['first_name'] . ' ' . $student_profile['last_name']));
                        } else {
                            echo "Name not available"; // Or some default message
                        }
                        ?>
                        </span></p>
                    <p><strong>Department:</strong> <?php echo htmlspecialchars($student_profile['department']); ?></p>
                    <p><strong>Current Year:</strong> <?php echo htmlspecialchars($student_profile['grade_level']); ?> | <strong>Current Semester:</strong> <?php echo htmlspecialchars($student_profile['semester']); ?></p>
                    <?php if (!empty($student_profile['stream_choice']) && $student_profile['stream_choice'] !== 'N/A'): ?>
                        <p><strong>Stream:</strong> <?php echo htmlspecialchars($student_profile['stream_choice']); ?></p>
                    <?php endif; ?>
                    <hr style="margin: 10px 0;">
                    <p><strong>Registering for Academic Year:</strong> <?php echo htmlspecialchars($academic_year_for_reg); ?></p>
                    <p><strong>Registering for Year:</strong> <?php echo htmlspecialchars($period['year_level']); ?></p>
                    <p><strong>Registering for Semester:</strong> <?php echo htmlspecialchars($period['semester_in_year']); ?></p>
                </div>

                <?php if (!empty($available_courses)): ?>
                    <form action="process_course_registration.php" method="POST">
                        <input type="hidden" name="academic_year" value="<?php echo htmlspecialchars($academic_year_for_reg); ?>">
                        <input type="hidden" name="semester_registered" value="<?php echo htmlspecialchars($semester_for_reg); ?>">

                        <table class="course-table">
                            <thead>
                                <tr>
                                    <th>Register</th>
                                    <th>Code</th>
                                    <th>Course Name</th>
                                    <th>Cr.Hr.</th>
                                    <th>Prerequisites</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($available_courses as $course): ?>
                                    <?php
                                    $is_already_registered = in_array($course['id'], $registered_course_ids);
                                    $can_register_now = $course['prerequisites_met'] && !$is_already_registered;
                                    ?>
                                    <tr class="<?php if ($is_already_registered) echo 'already-registered-row';
                                                elseif (!$course['prerequisites_met']) echo 'prereq-not-met-row'; ?>">
                                        <td>
                                            <?php if ($is_already_registered): ?>
                                                <span style="color:green; font-weight:bold;">✓ Enrolled</span>
                                            <?php elseif ($course['prerequisites_met']): ?>
                                                <input type="checkbox" name="course_ids[]" value="<?php echo $course['id']; ?>"
                                                    id="course_<?php echo $course['id']; ?>"
                                                    data-credits="<?php echo $course['course_credit']; ?>" class="course-checkbox">
                                                <label for="course_<?php echo $course['id']; ?>"></label>
                                            <?php else: ?>
                                                <input type="checkbox" disabled title="Prerequisites not met">
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                        <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                        <td><?php echo htmlspecialchars(number_format((float)$course['course_credit'], 1)); ?></td>
                                        <td>
                                            <?php if (empty($course['prerequisites_codes'])): echo 'None'; ?>
                                            <?php else: echo htmlspecialchars($course['prerequisites_codes']); ?>
                                                <?php if (!$course['prerequisites_met']): ?>
                                                    <span class="prereq-not-met">(Not Met)</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="total-credits">
                            Total Selected Credits for Registration: <span id="selectedCreditsTotal">0.0</span> / <?php echo $max_credit_load; ?>
                        </div>
                        <div style="text-align: center; margin-top: 20px;">
                            <button type="submit" class="cta submit-registration-btn" style="display: inline-block; margin: 5px 10px; padding: 0.7rem 1.5rem; font-size: 1.4rem;">Register Selected Courses</button>
                            <a href="my_courses.php" class="cta" style="display: inline-block; margin: 5px 10px; padding: 0.7rem 1.5rem; font-size: 1.4rem;">Registered Courses</a>
                        </div>
                    </form>
                <?php else: ?>
                    <p class="no-courses-msg">No courses are currently available for registration that match your profile (Department: <?php echo htmlspecialchars($student_profile['department']); ?>, Year: <?php echo htmlspecialchars($student_profile['grade_level']); ?>, Stream: <?php echo htmlspecialchars($student_profile['stream_choice'] ?? 'Any'); ?>) for the term: <?php echo htmlspecialchars($semester_for_reg); ?>, <?php echo htmlspecialchars($academic_year_for_reg); ?>. <br>Or, all eligible courses might already be registered.</p>
                <?php endif; ?>
            <?php elseif (!$fetch_error && $registration_open): // Profile not found, but registration term is set 
            ?>
                <p class="no-courses-msg">Could not load your student profile to determine eligible courses. Please ensure your main student profile registration is complete and approved.</p>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 3rem;">
                <a href="dashboard.php" class="cta cta-outline">← Back to Dashboard</a>
            </div>
        </div>
    </section>
</main>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const checkboxes = document.querySelectorAll('.course-checkbox');
        const selectedCreditsSpan = document.getElementById('selectedCreditsTotal');
        const maxCredits = parseFloat(<?php echo $max_credit_load; ?>);
        let totalCredits = 0;

        function updateTotalCredits() {
            totalCredits = 0;
            checkboxes.forEach(function(cb) {
                if (cb.checked) {
                    totalCredits += parseFloat(cb.dataset.credits);
                }
            });
            if (selectedCreditsSpan) {
                selectedCreditsSpan.textContent = totalCredits.toFixed(1);
                if (totalCredits > maxCredits) {
                    selectedCreditsSpan.style.color = 'red';
                    selectedCreditsSpan.title = 'Credit load exceeds maximum allowed!';
                } else {
                    selectedCreditsSpan.style.color = 'inherit'; // Or your default text color
                    selectedCreditsSpan.title = '';
                }
            }
        }

        checkboxes.forEach(function(checkbox) {
            checkbox.addEventListener('change', updateTotalCredits);
        });

        updateTotalCredits(); // Initialize on page load
    });
</script>
<?php include 'footer.php'; ?>