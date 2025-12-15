<?php
require_once 'db_connect.php';
require_once 'helpers.php';

// Check if user is logged in and is a department head
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dept_head') {
    header('Location: login.php');
    exit();
}

// Get department head's assigned department
$dept_head_id = $_SESSION['user_id'];
$department = '';
try {
    $stmt = $conn->prepare("SELECT assigned_department FROM users WHERE id = ?");
    $stmt->bind_param("i", $dept_head_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $department = $row['assigned_department'];
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching department: " . $e->getMessage();
}

// Get student statistics
$student_stats = [];
try {
    $stmt = $conn->prepare("
        SELECT 
            grade_level,
            semester,
            COUNT(*) as total_students
        FROM student_profiles 
        WHERE department = ? AND dept_approval_status = 'approved'
        GROUP BY grade_level, semester
        ORDER BY grade_level, semester
    ");
    $stmt->bind_param("s", $department);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $student_stats[] = $row;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching student statistics: " . $e->getMessage();
}

// Get course statistics
$course_stats = [];
try {
    $stmt = $conn->prepare("
        SELECT 
            c.course_code,
            c.course_name,
            c.year_level,
            c.semester_in_year,
            COUNT(DISTINCT sce.user_id) as enrolled_students,
            AVG(sg.grade_points) as average_grade
        FROM courses c
        LEFT JOIN student_course_enrollments sce ON c.id = sce.course_id
        LEFT JOIN student_grades sg ON c.course_code = sg.course_code AND sce.user_id = sg.user_id
        WHERE c.department_name = ? AND c.is_active = 1
        GROUP BY c.id
        ORDER BY c.year_level, c.semester_in_year, c.course_code
    ");
    $stmt->bind_param("s", $department);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $course_stats[] = $row;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching course statistics: " . $e->getMessage();
}

// Get grade distribution
$grade_distribution = [];
try {
    $stmt = $conn->prepare("
        SELECT 
            grade_letter,
            COUNT(*) as count
        FROM student_grades sg
        JOIN student_profiles sp ON sg.user_id = sp.user_id
        WHERE sp.department = ?
        GROUP BY grade_letter
        ORDER BY FIELD(grade_letter, 'A', 'B+', 'B', 'C+', 'C', 'D+', 'D', 'F')
    ");
    $stmt->bind_param("s", $department);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $grade_distribution[] = $row;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching grade distribution: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Reports - AASTU</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="./images/logo_icon.png" sizes="64x64" style="border-radius:50%;">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .reports-container {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-top: 80px;
        }

        .reports-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .reports-header h1 {
            color: #0a2351;
            font-size: 3.5rem;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .reports-header p {
            color: #666;
            font-size: 1.8rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h3 {
            color: #2c3e50;
            font-size: 1.5rem;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #3498db;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #666;
            font-size: 1.1rem;
        }

        .chart-container {
            background: #fff;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .chart-container h2 {
            color: #2c3e50;
            font-size: 2.5rem;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .table-responsive {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background-color: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            padding: 15px;
            text-align: left;
            border-bottom: 2px solid #e0e0e0;
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            color: #2c3e50;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .grade-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .grade-a { background-color: #10b981; color: white; }
        .grade-b { background-color: #3b82f6; color: white; }
        .grade-c { background-color: #f59e0b; color: white; }
        .grade-d { background-color: #ef4444; color: white; }
        .grade-f { background-color: #dc2626; color: white; }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="reports-container">
            <div class="reports-header">
                <h1>Department Reports</h1>
                <p>Comprehensive statistics and analysis for <?php echo htmlspecialchars($department); ?></p>
            </div>

            <!-- Summary Statistics -->
            <div class="stats-grid">
                <?php
                $total_students = array_sum(array_column($student_stats, 'total_students'));
                $total_courses = count($course_stats);
                $avg_grade = array_sum(array_column($course_stats, 'average_grade')) / max(1, $total_courses);
                ?>
                <div class="stat-card">
                    <h3>Total Students</h3>
                    <div class="stat-value"><?php echo number_format($total_students); ?></div>
                    <div class="stat-label">Enrolled Students</div>
                </div>
                <div class="stat-card">
                    <h3>Active Courses</h3>
                    <div class="stat-value"><?php echo number_format($total_courses); ?></div>
                    <div class="stat-label">Available Courses</div>
                </div>
                <div class="stat-card">
                    <h3>Average Grade</h3>
                    <div class="stat-value"><?php echo number_format($avg_grade, 2); ?></div>
                    <div class="stat-label">Department Average</div>
                </div>
            </div>

            <!-- Student Distribution Chart -->
            <div class="chart-container">
                <h2>Student Distribution by Year and Semester</h2>
                <canvas id="studentDistributionChart"></canvas>
            </div>

            <!-- Grade Distribution Chart -->
            <div class="chart-container">
                <h2>Grade Distribution</h2>
                <canvas id="gradeDistributionChart"></canvas>
            </div>

            <!-- Course Statistics Table -->
            <div class="table-responsive">
                <h2>Course Statistics</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Year Level</th>
                            <th>Semester</th>
                            <th>Enrolled Students</th>
                            <th>Average Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($course_stats as $course): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td><?php echo htmlspecialchars($course['year_level']); ?></td>
                                <td><?php echo htmlspecialchars($course['semester_in_year']); ?></td>
                                <td><?php echo number_format($course['enrolled_students']); ?></td>
                                <td><?php echo number_format($course['average_grade'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Student Distribution Chart
        const studentCtx = document.getElementById('studentDistributionChart').getContext('2d');
        new Chart(studentCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(function($stat) {
                    return $stat['grade_level'] . ' - ' . $stat['semester'];
                }, $student_stats)); ?>,
                datasets: [{
                    label: 'Number of Students',
                    data: <?php echo json_encode(array_column($student_stats, 'total_students')); ?>,
                    backgroundColor: '#3498db',
                    borderColor: '#2980b9',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Grade Distribution Chart
        const gradeCtx = document.getElementById('gradeDistributionChart').getContext('2d');
        new Chart(gradeCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($grade_distribution, 'grade_letter')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($grade_distribution, 'count')); ?>,
                    backgroundColor: [
                        '#10b981', // A
                        '#3b82f6', // B+
                        '#3b82f6', // B
                        '#f59e0b', // C+
                        '#f59e0b', // C
                        '#ef4444', // D+
                        '#ef4444', // D
                        '#dc2626'  // F
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    </script>
</body>
</html> 