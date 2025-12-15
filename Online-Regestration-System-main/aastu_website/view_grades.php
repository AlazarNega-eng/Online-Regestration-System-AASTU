<?php
session_start();
require_once 'db_connect.php';

// --- Authentication Check ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Fetch Student's Profile (needed for year/semester/department/stream)
$student_profile = null;
$fetch_error = null;
if ($conn && $conn instanceof mysqli) {
    $stmt_profile = $conn->prepare("SELECT first_name, last_name, department, grade_level, semester, stream_choice FROM student_profiles WHERE user_id = ?");
    $stmt_profile->bind_param("i", $user_id);
    $stmt_profile->execute();
    $res_profile = $stmt_profile->get_result();
    if ($res_profile->num_rows > 0) {
        $student_profile = $res_profile->fetch_assoc();
    }
    $stmt_profile->close();
}
$page_title = "My Grades";

// --- Fetch Grades ---
$grades = [];
$semesters = []; // To group grades by semester
$total_credits = 0;
$total_grade_points = 0;

$sql = "SELECT course_code, course_title, semester, credit_hours, grade_letter, grade_points, academic_year
        FROM student_grades
        WHERE user_id = ?
        ORDER BY academic_year DESC, semester, course_code";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $grades[] = $row;
        // Group by semester
        if (!isset($semesters[$row['semester']])) {
            $semesters[$row['semester']] = [
                'courses' => [],
                'total_credits' => 0,
                'total_points' => 0,
                'academic_year' => $row['academic_year'] ?? 'N/A'
            ];
        }
        $semesters[$row['semester']]['courses'][] = $row;
        if (is_numeric($row['grade_points']) && is_numeric($row['credit_hours'])) {
            $semesters[$row['semester']]['total_credits'] += $row['credit_hours'];
            $semesters[$row['semester']]['total_points'] += $row['grade_points'] * $row['credit_hours'];
            $total_credits += $row['credit_hours'];
            $total_grade_points += $row['grade_points'] * $row['credit_hours'];
        }
    }
    $stmt->close();
} else {
    $db_error = "Error fetching grades: " . $conn->error;
}
$conn->close();

// Calculate Overall GPA
$overall_gpa = ($total_credits > 0) ? round($total_grade_points / $total_credits, 2) : 0;

include 'header.php';
?>

<style>
    .grades-section {
        padding: 7rem 0 4rem 0;
        background: #f7fafd;
        min-height: calc(100vh - var(--header-height) - 150px);
    }

    .grades-container {
        max-width: 900px;
        margin: 0 auto;
        background: #fff;
        padding: 2.5rem 3rem;
        border-radius: 8px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.07);
    }

    .grades-container h1 {
        text-align: center;
        margin-bottom: 2.5rem;
        margin-top: 0;
        color: var(--primary-color);
        font-size: 3.5rem;
    }

    .info-box {
        background: #f2f7fb;
        border: 1px solid #dbeaf7;
        border-radius: 7px;
        padding: 1.2rem 1.5rem 1.2rem 1.5rem;
        margin-bottom: 2.2rem;
        font-size: 1.15em;
        color: #222;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    }
    .info-box p {
        margin: 0.2em 0 0.2em 0;
        font-size: 1.1em;
    }

    .semester-block {
        margin-bottom: 2.5rem;
        border: 1px solid #e8edf3;
        border-radius: 6px;
        background: #f8f9fc;
        padding: 1.5rem 1.5rem 1rem 1.5rem;
    }

    .semester-header {
        font-weight: bold;
        font-size: 2rem;
        color: #1976d2;
        margin-bottom: 1rem;
    }

    .grades-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1rem;
        font-size: 1.3rem;
    }

    .grades-table th,
    .grades-table td {
        padding: 0.8rem 1rem;
        border-bottom: 1px solid #e8edf3;
        text-align: left;
    }

    .grades-table th {
        background: #f0f4fa;
        color: #333;
        font-weight: 600;
    }

    .grades-table tr:last-child td {
        border-bottom: none;
    }

    .semester-summary,
    .overall-summary {
        font-size: 1.7rem;
        margin-top: 0.5rem;
        color: #444;
        font-weight: 500;
    }

    .message.error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
        padding: 1rem 1.5rem;
        border-radius: 5px;
        margin-bottom: 1.5rem;
    }

    .no-grades {
        text-align: center;
        color: #888;
        font-size: 1.8rem;
        margin: 2rem 0;
    }

    .cta,
    .cta-outline,
    .download-slip-btn {
        display: inline-block;
        padding: 0.7rem 1.5rem;
        border-radius: 5px;
        font-size: 1.2rem;
        text-decoration: none;
        margin: 0 0.5rem;
        border: 1px solid #1976d2;
        background: #1976d2;
        color: #fff;
        transition: background 0.2s, color 0.2s;
    }

    .cta-outline {
        background: #fff;
        color: #1976d2;
    }

    .cta-outline:hover,
    .cta:hover {
        background: #145ea8;
        color: #fff;
    }

    .download-slip-btn {
        background: #388e3c;
        border-color: #388e3c;
        color: #fff;
        margin-bottom: 2rem;
        cursor: pointer;
    }

    .download-slip-btn:hover {
        background: #256029;
        border-color: #256029;
    }

    @media print {
        body * {
            visibility: hidden !important;
        }

        .grades-container,
        .grades-container * {
            visibility: visible !important;
        }

        .grades-container {
            position: absolute !important;
            left: 0;
            top: 0;
            width: 100vw !important;
            background: #fff !important;
            box-shadow: none !important;
            padding: 1.5rem 1.5rem !important;
            margin: 0 !important;
        }

        .cta,
        .cta-outline,
        .download-slip-btn,
        nav,
        header,
        footer,
        .message,
        .no-grades {
            display: none !important;
        }

        .grades-table,
        .grades-table thead,
        .grades-table tbody,
        .grades-table tr,
        .grades-table th,
        .grades-table td {
            display: table !important;
            width: auto !important;
            border: 1px solid #e8edf3 !important;
            box-sizing: border-box;
            font-size: 12px !important;
            padding: 6px 8px !important;
        }

        .grades-table thead {
            display: table-header-group !important;
        }

        .grades-table tbody {
            display: table-row-group !important;
        }

        .grades-table tr {
            display: table-row !important;
        }

        .grades-table th,
        .grades-table td {
            display: table-cell !important;
        }

        .grades-table td::before {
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
            height: 100px !important;
            margin: 0 auto !important;
            display: block !important;
        }
        .info-box {
            background: #f2f7fb !important;
            border: 1px solid #dbeaf7 !important;
            color: #222 !important;
            box-shadow: none !important;
            margin-bottom: 1.2rem !important;
            font-size: 1.05em !important;
            padding: 0.8rem 1rem !important;
        }
    }

    @media screen {
        .print-notice,
        .print-logo {
            display: none;
        }
    }
</style>

<section class="grades-section">
    <div class="grades-container">
        <h1>My Academic Grades</h1>

        <?php if ($student_profile): ?>
            <div class="info-box">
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

        <?php if (isset($db_error)): ?>
            <div class="message error"><?php echo htmlspecialchars($db_error); ?></div>
        <?php elseif (empty($semesters)): ?>
            <p class="no-grades">No grades have been recorded yet.</p>
        <?php else: ?>
            <?php foreach ($semesters as $semester_name => $semester_data): ?>
                <div class="semester-block">
                    <div class="semester-header">
                        <?php echo htmlspecialchars($semester_name); ?> (<?php echo htmlspecialchars($semester_data['academic_year']); ?>)
                    </div>
                    <table class="grades-table">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th style="text-align: center;">Credits</th>
                                <th style="text-align: center;">Grade</th>
                                <th style="text-align: center;">Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($semester_data['courses'] as $course): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                    <td><?php echo htmlspecialchars($course['course_title']); ?></td>
                                    <td><?php echo htmlspecialchars(number_format($course['credit_hours'], 1)); ?></td>
                                    <td><?php echo htmlspecialchars($course['grade_letter'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars(isset($course['grade_points']) ? number_format($course['grade_points'], 2) : 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php
                    $semester_gpa = ($semester_data['total_credits'] > 0)
                        ? round($semester_data['total_points'] / $semester_data['total_credits'], 2)
                        : 0;
                    ?>
                    <div class="semester-summary">
                        Semester Credits: <?php echo number_format($semester_data['total_credits'], 1); ?> |
                        Semester GPA: <?php echo number_format($semester_gpa, 2); ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="overall-summary">
                Overall Cumulative GPA: <?php echo number_format($overall_gpa, 2); ?>
                (Based on <?php echo number_format($total_credits, 1); ?> credits)
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 2.5rem;">
            <button onclick="window.print()" class="download-slip-btn">Download Grades Slip</button>
        </div>
        <div style="text-align: center; margin-top: 2rem;">
            <a href="dashboard.php" class="cta cta-outline">← Back to Dashboard</a>
        </div>

        <!-- Print-only NB and Logo -->
        <div class="print-notice">
            <strong>NB:</strong> Once you have successfully color printed this grades form, you must then transport the copies directly to your college and also to your specific department. It is crucial at this point to obtain the official university stamp on form for validation. Use stamped copy for your own personal records.
        </div>
        <div class="print-logo">
            <img src="images/logo_icon.png" alt="AASTU Logo">
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>