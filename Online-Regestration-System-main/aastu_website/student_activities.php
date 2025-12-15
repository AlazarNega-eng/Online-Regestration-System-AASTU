<?php
session_start();
require_once 'db_connect.php';
require_once 'helpers.php'; // For get_setting()

// --- Authentication Check (Student Role) ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    $_SESSION['error'] = "Access denied.";
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'dept_head') {
        header("Location: dept_dashboard.php");
    } else {
        header("Location: login.php");
    }
    exit;
}

$user_id = $_SESSION['user_id'];
$page_title = "My Activities";

$dorm_info = null;
$db_fetch_error = null;
$current_academic_year = null;
$current_semester = null;

// --- Fetch Student Profile ---
if ($conn && $conn instanceof mysqli) {
    $stmt_profile = $conn->prepare("SELECT grade_level, semester FROM student_profiles WHERE user_id = ?");
    $stmt_profile->bind_param("i", $user_id);
    $stmt_profile->execute();
    $res_profile = $stmt_profile->get_result();
    $student_profile = $res_profile->fetch_assoc();
    $stmt_profile->close();

    if ($student_profile) {
        $student_year = $student_profile['grade_level'];
        $student_semester = $student_profile['semester'];

        // --- Fetch Registration Period for Student's Year/Semester ---
        // Normalize year and semester for both Arabic and Roman numerals
        $year_levels = [
            $student_profile['grade_level'],
            normalizeYearSemester($student_profile['grade_level'])
        ];
        $semesters = [
            $student_profile['semester'],
            normalizeYearSemester($student_profile['semester'])
        ];

        // Fetch registration period matching either Arabic or Roman numerals
        $period_stmt = $conn->prepare(
            "SELECT academic_year, semester_in_year 
     FROM registration_periods 
     WHERE is_active = 1 
       AND (year_level = ? OR year_level = ?)
       AND (semester_in_year = ? OR semester_in_year = ?)
     ORDER BY id DESC LIMIT 1"
        );
        $period_stmt->bind_param("ssss", $year_levels[0], $year_levels[1], $semesters[0], $semesters[1]);
        $period_stmt->execute();
        $result_period = $period_stmt->get_result();
        if ($row_period = $result_period->fetch_assoc()) {
            $current_academic_year = $row_period['academic_year'];
            $current_semester = $row_period['semester_in_year'];
        }
        $period_stmt->close();

        // --- Fetch Dormitory Assignment (if period found) ---
        if ($current_academic_year && $current_semester) {
            $stmt_dorm = $conn->prepare(
                "SELECT d.name AS dormitory_name, dr.room_number, dr.room_type, d.location_description
                 FROM student_dorm_assignments sda
                 JOIN dormitory_rooms dr ON sda.room_id = dr.id
                 JOIN dormitories d ON dr.dormitory_id = d.id
                 WHERE sda.student_user_id = ? AND sda.academic_year = ? AND sda.semester = ?"
            );
            if ($stmt_dorm) {
                $stmt_dorm->bind_param("iss", $user_id, $current_academic_year, $current_semester);
                $stmt_dorm->execute();
                $result_dorm = $stmt_dorm->get_result();
                if ($result_dorm->num_rows > 0) {
                    $dorm_info = $result_dorm->fetch_assoc();
                }
                $stmt_dorm->close();
            } else {
                $db_fetch_error = "Could not retrieve dormitory information at this time.";
                error_log("Dorm Fetch Prepare Error (User ID: $user_id): " . $conn->error);
            }
        }
    } else {
        $db_fetch_error = "Could not find your student profile.";
    }

    $conn->close();
} else {
    $db_fetch_error = "Database connection error. Please try again later.";
    error_log("DB Connection error on student_activities.php load.");
}

include 'header.php';
?>

<style>
    .activities-section {
        padding: 2rem;
        padding-top: 5rem;
        max-width: 1200px;
        margin: 2rem auto;
        font-family: var(--font-secondary, 'Segoe UI', Arial, sans-serif);
    }

    .activities-container {
        background-color: #fff;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .activity-block {
        margin-bottom: 2.5rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #eee;
    }

    .activity-block:last-child {
        border-bottom: none;
        margin-bottom: 0;
    }

    .activity-block h2 {
        font-size: 2.2rem;
        color: var(--primary-color, #0a2351);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
    }

    .activity-block h2 i {
        margin-right: 10px;
        color: var(--accent-color, #ae8a2f);
    }

    .activity-block p,
    .activity-block ul li {
        font-size: 1.5rem;
        line-height: 1.6;
        color: #555;
    }

    .activity-block ul {
        list-style: none;
        padding-left: 0;
    }

    .activity-block ul li {
        padding: 0.5rem 0;
        border-bottom: 1px dashed #f0f0f0;
    }

    .activity-block ul li:last-child {
        border-bottom: none;
    }

    .activity-block strong {
        color: #333;
    }

    .no-info {
        font-style: italic;
        color: #777;
    }

    .back-link-container {
        margin-top: 2rem;
        text-align: center;
    }
</style>

<section class="activities-section">
    <div class="activities-container">
        <h1><i class="fas fa-info-circle"></i> My Living & Schedule</h1>
        <p>
            <strong style="color: #0a2351;">Information for the current academic period:</strong>
            <strong>
                <?php
                if ($current_academic_year && $current_semester) {
                    // Show academic year, year level, and semester
                    echo htmlspecialchars($current_academic_year)
                        . " -  "
                        . htmlspecialchars($student_profile['grade_level'])
                        . " -  "
                        . htmlspecialchars($current_semester);
                } else {
                    echo '<span style="color:#b00;">No registration period found for your year and semester.</span>';
                }
                ?>
            </strong>
        </p>
        <hr style="margin: 1.5rem 0;">

        <?php
        if ($db_fetch_error) {
            echo '<div class="message error">' . htmlspecialchars($db_fetch_error) . '</div>';
        }
        ?>

        <!-- Dormitory Information Block -->
        <div class="activity-block" id="dormitory-info">
            <h2><i class="fas fa-bed"></i> Dormitory Information</h2>
            <?php if ($current_academic_year && $current_semester): ?>
                <?php if ($dorm_info): ?>
                    <ul>
                        <li><strong>Dormitory:</strong> <?php echo htmlspecialchars($dorm_info['dormitory_name']); ?></li>
                        <li><strong>Room Number:</strong> <?php echo htmlspecialchars($dorm_info['room_number']); ?></li>
                        <li><strong>Room Type:</strong> <?php echo htmlspecialchars($dorm_info['room_type'] ?: 'Standard'); ?></li>
                        <?php if (!empty($dorm_info['location_description'])): ?>
                            <li><strong>Location Details:</strong> <?php echo htmlspecialchars($dorm_info['location_description']); ?></li>
                        <?php endif; ?>
                    </ul>
                <?php else: ?>
                    <p class="no-info">
                        Your dormitory information for the current academic period (
                        <?php
                        echo htmlspecialchars($current_academic_year)
                            . " -  "
                            . htmlspecialchars($student_profile['grade_level'])
                            . " -  "
                            . htmlspecialchars($current_semester);
                        ?>
                        ) is not yet available or assigned. Please check back later or contact the student affairs office.
                    </p>
                <?php endif; ?>
            <?php else: ?>
                <p class="no-info">Dormitory information cannot be shown because no registration period was found for your year and semester.</p>
            <?php endif; ?>
        </div>

        <!-- Class Schedule Block (Placeholder for Phase 2) -->
        <div class="activity-block" id="class-schedule">
            <h2><i class="fas fa-chalkboard-teacher"></i> Class Schedule</h2>
            <p class="no-info">Your class schedule will be displayed here once available.</p>
        </div>

        <!-- Academic Calendar Highlights (Placeholder for Phase 3) -->
        <div class="activity-block" id="academic-calendar">
            <h2><i class="fas fa-calendar-alt"></i> Academic Calendar Highlights</h2>
            <p class="no-info">Important dates from the academic calendar will be shown here.</p>
            <p><a href="./images/Updated_by_senate_decision_2024_2025_Final_Academic_Calendar_as.pdf" target="_blank" class="cta-link">View Full Academic Calendar (PDF)</a></p>
        </div>

        <div class="back-link-container">
            <a href="dashboard.php" class="cta cta-outline">← Back to Dashboard</a>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>