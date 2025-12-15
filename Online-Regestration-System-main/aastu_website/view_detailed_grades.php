<?php
require_once 'db_connect.php';
require_once 'helpers.php';

// Check if user is logged in and is a registrar
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'registrar') {
    header('Location: login.php');
    exit();
}

// Get parameters
$department = $_GET['department'] ?? '';
$grade_level = $_GET['grade_level'] ?? '';
$semester = $_GET['semester'] ?? '';
$course_id = $_GET['course_id'] ?? '';

if (!$department || !$grade_level || !$semester || !$course_id) {
    $_SESSION['error'] = "Missing required parameters";
    header('Location: registrar_grade_overview.php');
    exit();
}

// Get course details
$stmt = $conn->prepare("SELECT course_name FROM courses WHERE course_id = ?");
$stmt->bind_param("s", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    $_SESSION['error'] = "Course not found";
    header('Location: registrar_grade_overview.php');
    exit();
}

// Get detailed grade statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_students,
        AVG(grade) as average_grade,
        MAX(grade) as highest_grade,
        MIN(grade) as lowest_grade,
        SUM(CASE WHEN grade >= 60 THEN 1 ELSE 0 END) as pass_count,
        SUM(CASE WHEN grade < 60 THEN 1 ELSE 0 END) as fail_count
    FROM grades g
    JOIN student_profiles sp ON g.student_id = sp.user_id
    WHERE sp.department = ? 
    AND sp.grade_level = ? 
    AND sp.semester = ?
    AND g.course_id = ?
");
$stmt->bind_param("ssss", $department, $grade_level, $semester, $course_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get grade distribution
$stmt = $conn->prepare("
    SELECT 
        CASE 
            WHEN grade >= 90 THEN 'A'
            WHEN grade >= 80 THEN 'B'
            WHEN grade >= 70 THEN 'C'
            WHEN grade >= 60 THEN 'D'
            ELSE 'F'
        END as grade_letter,
        COUNT(*) as count
    FROM grades g
    JOIN student_profiles sp ON g.student_id = sp.user_id
    WHERE sp.department = ? 
    AND sp.grade_level = ? 
    AND sp.semester = ?
    AND g.course_id = ?
    GROUP BY grade_letter
    ORDER BY grade_letter
");
$stmt->bind_param("ssss", $department, $grade_level, $semester, $course_id);
$stmt->execute();
$distribution = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get individual student grades
$stmt = $conn->prepare("
    SELECT 
        sp.student_id,
        sp.first_name,
        sp.last_name,
        g.grade,
        g.submission_date
    FROM grades g
    JOIN student_profiles sp ON g.student_id = sp.user_id
    WHERE sp.department = ? 
    AND sp.grade_level = ? 
    AND sp.semester = ?
    AND g.course_id = ?
    ORDER BY sp.last_name, sp.first_name
");
$stmt->bind_param("ssss", $department, $grade_level, $semester, $course_id);
$stmt->execute();
$grades = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detailed Grade Report - <?php echo htmlspecialchars($course_id); ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1>Detailed Grade Report</h1>
            <a href="registrar_grade_overview.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Overview
            </a>
        </div>

        <div class="course-info">
            <h2><?php echo htmlspecialchars($course_id . ' - ' . $course['course_name']); ?></h2>
            <p>
                Department: <?php echo htmlspecialchars($department); ?><br>
                Grade Level: <?php echo htmlspecialchars($grade_level); ?><br>
                Semester: <?php echo htmlspecialchars($semester); ?>
            </p>
        </div>

        <!-- Summary Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Students</h3>
                <p class="stat-value"><?php echo $stats['total_students']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Average Grade</h3>
                <p class="stat-value"><?php echo number_format($stats['average_grade'], 2); ?></p>
            </div>
            <div class="stat-card">
                <h3>Highest Grade</h3>
                <p class="stat-value"><?php echo number_format($stats['highest_grade'], 2); ?></p>
            </div>
            <div class="stat-card">
                <h3>Lowest Grade</h3>
                <p class="stat-value"><?php echo number_format($stats['lowest_grade'], 2); ?></p>
            </div>
            <div class="stat-card">
                <h3>Pass Rate</h3>
                <p class="stat-value"><?php echo number_format(($stats['pass_count'] / $stats['total_students']) * 100, 1); ?>%</p>
            </div>
            <div class="stat-card">
                <h3>Fail Rate</h3>
                <p class="stat-value"><?php echo number_format(($stats['fail_count'] / $stats['total_students']) * 100, 1); ?>%</p>
            </div>
        </div>

        <!-- Grade Distribution Chart -->
        <div class="chart-container">
            <canvas id="gradeDistribution"></canvas>
        </div>

        <!-- Individual Grades Table -->
        <div class="table-responsive">
            <h3>Individual Student Grades</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Grade</th>
                        <th>Letter Grade</th>
                        <th>Submission Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grades as $grade): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($grade['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($grade['last_name'] . ', ' . $grade['first_name']); ?></td>
                            <td><?php echo number_format($grade['grade'], 2); ?></td>
                            <td>
                                <?php
                                $letter = '';
                                if ($grade['grade'] >= 90) $letter = 'A';
                                elseif ($grade['grade'] >= 80) $letter = 'B';
                                elseif ($grade['grade'] >= 70) $letter = 'C';
                                elseif ($grade['grade'] >= 60) $letter = 'D';
                                else $letter = 'F';
                                echo $letter;
                                ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($grade['submission_date'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Grade Distribution Chart
        const ctx = document.getElementById('gradeDistribution').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($distribution, 'grade_letter')); ?>,
                datasets: [{
                    label: 'Number of Students',
                    data: <?php echo json_encode(array_column($distribution, 'count')); ?>,
                    backgroundColor: [
                        'rgba(75, 192, 192, 0.6)',
                        'rgba(54, 162, 235, 0.6)',
                        'rgba(255, 206, 86, 0.6)',
                        'rgba(255, 159, 64, 0.6)',
                        'rgba(255, 99, 132, 0.6)'
                    ],
                    borderColor: [
                        'rgba(75, 192, 192, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(255, 159, 64, 1)',
                        'rgba(255, 99, 132, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Grade Distribution'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Students'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Grade'
                        }
                    }
                }
            }
        });
    </script>
</body>
</html> 