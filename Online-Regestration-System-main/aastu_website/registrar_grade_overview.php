<?php
require_once 'db_connect.php';
require_once 'helpers.php';

// Check if user is logged in and is a registrar
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'registrar') {
    header('Location: login.php');
    exit();
}

// Get filter parameters
$department = isset($_GET['department']) ? $_GET['department'] : '';
$grade_level = isset($_GET['grade_level']) ? $_GET['grade_level'] : '';
$semester = isset($_GET['semester']) ? $_GET['semester'] : '';
$course_id = isset($_GET['course_id']) ? $_GET['course_id'] : '';

// Get departments for filter
$departments = [];
try {
    $stmt = $conn->prepare("SELECT DISTINCT department FROM student_profiles ORDER BY department");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $departments[] = $row['department'];
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching departments: " . $e->getMessage();
}

// Get courses for filter
$courses = [];
try {
    // First check if the courses table exists
    $tableExists = $conn->query("SHOW TABLES LIKE 'courses'");
    if ($tableExists->num_rows > 0) {
        $stmt = $conn->prepare("SELECT id, course_code, course_name FROM courses WHERE is_active = 1 ORDER BY course_code");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $courses[$row['id']] = $row['course_code'] . ' - ' . $row['course_name'];
        }
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching courses: " . $e->getMessage();
}

// Initialize variables for the main query
$result = null;
$error = null;

// Only attempt to fetch grade statistics if the table exists
try {
    $tableExists = $conn->query("SHOW TABLES LIKE 'grade_statistics'");
    if ($tableExists->num_rows > 0) {
        // Build query based on filters
        $query = "SELECT 
            gs.*,
            c.course_code,
            c.course_name,
            (pass_count / total_students * 100) as pass_rate
        FROM grade_statistics gs
        JOIN courses c ON gs.course_id = c.id
        WHERE 1=1";
        $params = [];
        $types = "";

        if (!empty($department)) {
            $query .= " AND gs.department = ?";
            $params[] = $department;
            $types .= "s";
        }

        if (!empty($grade_level)) {
            $query .= " AND gs.grade_level = ?";
            $params[] = $grade_level;
            $types .= "s";
        }

        if (!empty($semester)) {
            $query .= " AND gs.semester = ?";
            $params[] = $semester;
            $types .= "s";
        }

        if (!empty($course_id)) {
            $query .= " AND gs.course_id = ?";
            $params[] = $course_id;
            $types .= "i";
        }

        $query .= " ORDER BY gs.department, gs.grade_level, gs.semester, gs.course_id";

        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $error = "Grade statistics table does not exist yet. Please run the setup script first.";
    }
} catch (Exception $e) {
    $error = "Error fetching grade statistics: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade Overview - Registrar Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <!-- Standardized circular favicon for all pages -->
    <link rel="icon" type="image/png" href="./images/logo_icon.png" sizes="64x64" style="border-radius:50%;">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .grade-overview {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-top: 0;
        }

        .grade-overview h1 {
            color: #0a2351;
            font-size: 3.5rem;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 600;
        }

        .filters {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            margin-top: 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            align-items: end;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
            font-size: 1.1rem;
        }

        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            background-color: #fff;
            font-size: 1rem;
            color: #2c3e50;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .form-group select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
            outline: none;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 1.3rem;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: #3498db;
            color: #fff;
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background-color: #95a5a6;
            color: #fff;
            border: none;
        }

        .btn-secondary:hover {
            background-color: #7f8c8d;
            transform: translateY(-1px);
        }

        .table-responsive {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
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

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.9rem;
        }

        .btn-info {
            background-color: #3498db;
            color: #fff;
            border: none;
        }

        .btn-info:hover {
            background-color: #2980b9;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-warning {
            background-color: #fef3c7;
            color: #d97706;
            border: 1px solid #fde68a;
        }

        .alert-info {
            background-color: #dbeafe;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .stat-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .pass-rate {
            font-weight: 600;
        }

        .pass-rate.high {
            color: #10b981;
        }

        .pass-rate.medium {
            color: #f59e0b;
        }

        .pass-rate.low {
            color: #ef4444;
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="grade-overview">
            <div class="section-header" style="margin-top: 80px;">
                <h1 style="margin-top: 0;">Grade Overview</h1>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-warning">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="filters">
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label for="department">Department:</label>
                        <select name="department" id="department">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>"
                                    <?php echo $department === $dept ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="grade_level">Grade Level:</label>
                        <select name="grade_level" id="grade_level">
                            <option value="">All Levels</option>
                            <option value="Year I" <?php echo $grade_level === 'Year I' ? 'selected' : ''; ?>>Year I</option>
                            <option value="Year II" <?php echo $grade_level === 'Year II' ? 'selected' : ''; ?>>Year II</option>
                            <option value="Year III" <?php echo $grade_level === 'Year III' ? 'selected' : ''; ?>>Year III</option>
                            <option value="Year IV" <?php echo $grade_level === 'Year IV' ? 'selected' : ''; ?>>Year IV</option>
                            <option value="Year V" <?php echo $grade_level === 'Year V' ? 'selected' : ''; ?>>Year V</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="semester">Semester:</label>
                        <select name="semester" id="semester">
                            <option value="">All Semesters</option>
                            <option value="Semester I" <?php echo $semester === 'Semester I' ? 'selected' : ''; ?>>Semester I</option>
                            <option value="Semester II" <?php echo $semester === 'Semester II' ? 'selected' : ''; ?>>Semester II</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="course_id">Course:</label>
                        <select name="course_id" id="course_id">
                            <option value="">All Courses</option>
                            <?php foreach ($courses as $id => $name): ?>
                                <option value="<?php echo htmlspecialchars($id); ?>"
                                    <?php echo $course_id === $id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="registrar_grade_overview.php" class="btn btn-secondary">Clear Filters</a>
                    </div>
                </form>
            </div>

            <!-- Statistics Table -->
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Grade Level</th>
                                <th>Semester</th>
                                <th>Course</th>
                                <th>Total Students</th>
                                <th>Average Grade</th>
                                <th>Highest Grade</th>
                                <th>Lowest Grade</th>
                                <th>Pass Rate</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['department']); ?></td>
                                    <td><?php echo htmlspecialchars($row['grade_level']); ?></td>
                                    <td><?php echo htmlspecialchars($row['semester']); ?></td>
                                    <td><?php echo htmlspecialchars($row['course_code'] . ' - ' . $row['course_name']); ?></td>
                                    <td><?php echo $row['total_students']; ?></td>
                                    <td><?php echo number_format($row['average_grade'], 2); ?></td>
                                    <td><?php echo number_format($row['highest_grade'], 2); ?></td>
                                    <td><?php echo number_format($row['lowest_grade'], 2); ?></td>
                                    <td>
                                        <?php
                                        $pass_rate = $row['pass_rate'];
                                        $rate_class = $pass_rate >= 70 ? 'high' : ($pass_rate >= 50 ? 'medium' : 'low');
                                        ?>
                                        <span class="pass-rate <?php echo $rate_class; ?>">
                                            <?php echo number_format($pass_rate, 1); ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <a href="view_detailed_grades.php?department=<?php echo urlencode($row['department']); ?>&grade_level=<?php echo urlencode($row['grade_level']); ?>&semester=<?php echo urlencode($row['semester']); ?>&course_id=<?php echo urlencode($row['course_id']); ?>"
                                            class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif (!$error): ?>
                <div class="alert alert-info">
                    No grade statistics found for the selected filters.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>