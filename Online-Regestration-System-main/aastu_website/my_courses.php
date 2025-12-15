<?php
session_start();
require_once 'db_connect.php'; // Establishes $conn
require_once 'helpers.php';    // For get_setting()

// --- Authentication Check: Ensure it's a student ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    $_SESSION['error'] = "Access denied. Please log in as a student.";
    if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) $conn->close();
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$page_title = "My Registered Courses";

// --- Fetch Student's Profile (needed for year/semester/department/stream) ---
$student_profile = null;
$fetch_error = null;
if ($conn && $conn instanceof mysqli) {
    $stmt_profile = $conn->prepare("SELECT first_name, last_name, department, grade_level, semester, stream_choice FROM student_profiles WHERE user_id = ?");
    $stmt_profile->bind_param("i", $user_id);
    $stmt_profile->execute();
    $res_profile = $stmt_profile->get_result();
    if ($res_profile->num_rows > 0) {
        $student_profile = $res_profile->fetch_assoc();
    } else {
        $fetch_error = "Your student profile is not found or incomplete.";
    }
    $stmt_profile->close();
}

// Fetch all enrolled courses for the student (all terms)
$enrolled_courses = [];
if (!$fetch_error && $conn && $conn instanceof mysqli && $conn->thread_id) {
    $sql = "SELECT sce.id as enrollment_id, c.course_code, c.course_name, c.course_credit, sce.enrollment_status,
               sce.academic_year, sce.semester_registered, c.year_level
        FROM student_course_enrollments sce
        JOIN courses c ON sce.course_id = c.id
        WHERE sce.user_id = ?
        ORDER BY sce.academic_year DESC, sce.semester_registered DESC, c.course_code ASC";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $enrolled_courses[] = $row;
            }
            if ($result) $result->free();
        } else {
            $fetch_error = "Error fetching your courses: " . $stmt->error;
            error_log($fetch_error);
        }
        $stmt->close();
    } else {
        $fetch_error = "Error preparing to fetch courses: " . $conn->error;
        error_log($fetch_error);
    }
}

// --- Include Header (AFTER all initial PHP logic and potential redirects) ---
include 'header.php';
?>

<!-- Styles for this page (can be moved to style.css) -->
<style>
    .list-section {
        padding: 5rem 0;
        background-color: var(--secondary-color);
        min-height: calc(100vh - var(--header-height) - 150px);
    }

    .list-container {
        max-width: 900px;
        margin: 0 auto;
        background: #fff;
        padding: 2.5rem 3rem;
        border-radius: 8px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.07);
    }

    .list-container h1 {
        text-align: center;
        margin-bottom: 1rem;
        color: var(--primary-color);
        font-size: 2.4rem;
    }

    .info-box {
        margin-bottom: 2rem;
        background: #f8f9fc;
        border-radius: 6px;
        padding: 1.2rem 1.5rem;
        font-size: 1.15rem;
        border-left: 4px solid #1976d2;
    }

    .list-container .term-info {
        text-align: center;
        font-size: 1.5rem;
        color: var(--text-muted);
        margin-bottom: 2.5rem;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1.5rem;
        font-size: 1.4rem;
    }

    .data-table th,
    .data-table td {
        padding: 1rem 1.2rem;
        text-align: left;
        border-bottom: 1px solid #e8edf3;
        vertical-align: middle;
    }

    .data-table th {
        background-color: #f8f9fc;
        font-weight: 600;
        color: #4a5568;
    }

    .data-table tr:hover td {
        background-color: #fdfdfe;
    }

    .status-enrolled {
        color: green;
        font-weight: bold;
    }

    .status-dropped {
        color: red;
        font-weight: bold;
    }

    .data-table td .cta-small {
        padding: 5px 10px;
        font-size: 1.3rem;
        margin: 0;
        border-radius: 5px;
    }

    .cta-danger {
        background-color: #d32f2f;
        color: white;
        border: 1px solid #d32f2f;
        transition: background 0.2s, border 0.2s;
    }

    .cta-danger:hover {
        background-color: #b71c1c;
        border-color: #b71c1c;
        cursor: pointer;
    }

    .no-results {
        text-align: center;
        padding: 2rem;
        font-size: 1.5rem;
        color: var(--text-muted);
    }

    .action-links {
        text-align: center;
        margin-top: 2.5rem;
        display: flex;
        justify-content: center;
        gap: 1rem;
    }

    .message {
        padding: 1rem 1.5rem;
        margin-bottom: 1.5rem;
        border-radius: 5px;
        font-size: 1.4rem;
        border: 1px solid transparent;
        text-align: left;
    }

    .message.error {
        background-color: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }

    .message.success {
        background-color: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }

    /* Responsive Table (Stacking) */
    @media (max-width: 768px) {
        .data-table thead {
            display: none;
        }

        .data-table tr {
            display: block;
            margin-bottom: 1.5rem;
            border: 1px solid #e0e4e9;
            border-radius: 6px;
            background-color: #fff;
        }

        .data-table td {
            display: block;
            text-align: right;
            padding-left: 45%;
            position: relative;
            border-bottom: 1px dotted #f0f0f0;
        }

        .data-table td:last-child {
            border-bottom: none;
        }

        .data-table td::before {
            content: attr(data-label);
            position: absolute;
            left: 1rem;
            width: calc(45% - 2rem);
            padding-right: 10px;
            white-space: nowrap;
            text-align: left;
            font-weight: 600;
            color: #555;
        }

        .data-table td[data-label="Action"] {
            text-align: center;
        }

        .data-table td[data-label="Action"]::before {
            display: none;
        }
    }

    /* Print styles */
    @media print {
        body * {
            visibility: hidden !important;
        }

        .list-container,
        .list-container * {
            visibility: visible !important;
        }

        .list-container {
            position: absolute !important;
            left: 0;
            top: 0;
            width: 100vw !important;
            background: #fff !important;
            box-shadow: none !important;
            padding: 1.5rem 1.5rem !important;
            margin: 0 !important;
        }

        .action-links,
        .cta,
        .cta-outline,
        button,
        nav,
        header,
        footer,
        .no-results,
        .message,
        .download-slip-btn {
            display: none !important;
            cursor: pointer;
        }

        .data-table th,
        .data-table td {
            font-size: 12px !important;
            padding: 6px 8px !important;
        }

        .info-box {
            margin-bottom: 1rem !important;
            font-size: 13px !important;
        }

        h1 {
            font-size: 18px !important;
            margin-bottom: 1rem !important;
        }

        .data-table {
            font-size: 12px !important;
        }

        @page {
            size: A4 portrait;
            margin: 1cm;
        }

        /* Force horizontal table for print */
        .data-table,
        .data-table thead,
        .data-table tbody,
        .data-table tr,
        .data-table th,
        .data-table td {
            display: table !important;
            width: auto !important;
            border: 1px solid #e8edf3 !important;
            box-sizing: border-box;
        }

        .data-table thead {
            display: table-header-group !important;
        }

        .data-table tbody {
            display: table-row-group !important;
        }

        .data-table tr {
            display: table-row !important;
        }

        .data-table th,
        .data-table td {
            display: table-cell !important;
        }

        .data-table td::before {
            display: none !important;
        }

        .print-notice {
            display: block !important;
            margin-top: 2.5rem !important;
            font-size: 13px !important;
            color: #b71c1c !important;
            border-top: 1px dashed #b71c1c !important;
            padding-top: 1rem !important;
            font-style: italic;
        }

        .print-logo {
            display: block !important;
            margin-top: 2.5rem !important;
            text-align: center !important;
        }

        .print-logo img {
            height: 130px !important;
            margin: 0 auto !important;
            display: block !important;
        }
    }

    @media screen {

        .print-notice,
        .print-logo {
            display: none;
        }
    }
</style>

<main>
    <section class="list-section">
        <div class="list-container">
            <h1>My Registered Courses</h1>
            <?php if ($student_profile): ?>
                <div class="info-box" style="margin-bottom:2rem;">
                    <p>
                        <span style="color: #0A2351; font-weight: bold; font-size: 1.18em;">Student:</span>
                        <span style="color: #555; font-size: 1em; margin-left: 10px;">
                            <?php echo htmlspecialchars(trim(($student_profile['first_name'] ?? '') . ' ' . ($student_profile['last_name'] ?? ''))); ?>
                        </span>
                    </p>
                    <p>
                        <span style="color: #0A2351; font-weight: bold; font-size: 1.18em;">Current Year:</span>
                        <span style="color: #555; font-size: 1em; margin-left: 10px;">
                            <?php echo htmlspecialchars($student_profile['grade_level'] ?? ''); ?>
                        </span>
                        <span style="color: #0A2351; font-weight: bold; font-size: 1.18em; margin-left: 20px;">Current Semester:</span>
                        <span style="color: #555; font-size: 1em; margin-left: 10px;">
                            <?php echo htmlspecialchars($student_profile['semester'] ?? ''); ?>
                        </span>
                    </p>
                    <p>
                        <span style="color: #0A2351; font-weight: bold; font-size: 1.18em;">Department:</span>
                        <span style="color: #555; font-size: 1em; margin-left: 10px;">
                            <?php echo htmlspecialchars($student_profile['department'] ?? ''); ?>
                        </span>
                    </p>
                    <?php if (!empty($student_profile['stream_choice']) && $student_profile['stream_choice'] !== 'N/A'): ?>
                        <p>
                            <span style="color: #0A2351; font-weight: bold; font-size: 1.18em;">Stream:</span>
                            <span style="color: #555; font-size: 1em; margin-left: 10px;">
                                <?php echo htmlspecialchars($student_profile['stream_choice']); ?>
                            </span>
                        </p>
                    <?php endif; ?>
                    <p>
                        <span style="color: #0A2351; font-weight: bold; font-size: 1.18em;">Status:</span>
                        <span style="color: green; font-size: 1em; margin-left: 10px;"><strong>Active</strong></span>
                    </p>
                </div>
            <?php endif; ?>

            <div style="text-align:right; margin-bottom:1.5rem;">
                <button onclick="window.print()" class="cta cta-outline download-slip-btn">Download Registration Slip</button>
            </div>
            <?php
            // Display session messages and fetch errors
            if (isset($_SESSION['success'])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            if ($fetch_error && empty($enrolled_courses)) {
                echo '<div class="message error">' . htmlspecialchars($fetch_error) . '</div>';
            }
            ?>

            <?php if (!$fetch_error && !empty($enrolled_courses)): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Academic Year</th>
                            <th>Year</th>
                            <th>Semester</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Credits</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $total_enrolled_credits = 0;
                        foreach ($enrolled_courses as $course):
                            if ($course['enrollment_status'] === 'enrolled') {
                                $total_enrolled_credits += (float)$course['course_credit'];
                            }
                        ?>
                            <tr>
                                <td data-label="Academic Year"><?php echo htmlspecialchars($course['academic_year']); ?></td>
                                <td data-label="Year"><?php echo htmlspecialchars($course['year_level']); ?></td>
                                <td data-label="Semester"><?php echo htmlspecialchars($course['semester_registered']); ?></td>
                                <td data-label="Code"><?php echo htmlspecialchars($course['course_code']); ?></td>
                                <td data-label="Name"><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td data-label="Credits"><?php echo htmlspecialchars(number_format((float)$course['course_credit'], 1)); ?></td>
                                <td data-label="Status">
                                    <span class="status-<?php echo htmlspecialchars(strtolower($course['enrollment_status'])); ?>">
                                        <?php echo htmlspecialchars(ucfirst($course['enrollment_status'])); ?>
                                    </span>
                                </td>
                                <td data-label="Action">
                                    <?php if ($course['enrollment_status'] == 'enrolled'): ?>
                                        <form action="process_drop_course.php" method="POST" onsubmit="return confirm('Are you sure you want to drop the course: <?php echo htmlspecialchars(addslashes($course['course_name'])); ?>?');">
                                            <input type="hidden" name="enrollment_id" value="<?php echo $course['enrollment_id']; ?>">
                                            <button type="submit" class="cta-small cta-danger">Drop</button>
                                        </form>
                                    <?php else: echo '-';
                                    endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" style="text-align:right; font-weight:bold;">Total Enrolled Credits:</td>
                            <td style="font-weight:bold;"><?php echo number_format($total_enrolled_credits, 1); ?></td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                </table>
            <?php elseif (!$fetch_error): ?>
                <p class="no-results">You are not currently registered for any courses.</p>
            <?php endif; ?>

            <div class="action-links">
                <a href="course_registration.php" class="cta">Available Course</a>
                <a href="dashboard.php" class="cta cta-outline">← Back to Dashboard</a>
            </div>

            <!-- Print-only NB and Logo -->
            <div class="print-notice">
                <strong>NB:</strong> Once you have successfully color printed this registration form two separate times, you must then transport both copies directly to your college and also to your specific department. It is crucial at this point to obtain the official university stamp on both forms for validation. Subsequently, you are required to submit one fully stamped copy directly to the department head, while carefully retaining the second, identical stamped copy for your own personal records.
            </div>
            <div class="print-logo">
                <img src="images/logo_icon.png" alt="AASTU Logo">
            </div>
        </div>
    </section>
</main>

<?php
// Close the main $conn if it was opened by db_connect.php and is still open
if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) {
    $conn->close();
}
include 'footer.php';
?>