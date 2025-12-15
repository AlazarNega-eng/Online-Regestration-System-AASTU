<?php
session_start();
require_once 'db_connect.php';
require_once 'helpers.php';

// --- Auth check for registrar ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'registrar') {
    $_SESSION['error'] = "Access denied.";
    header("Location: login.php");
    exit;
}

$course_id = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT);
if (!$course_id) {
    $_SESSION['error'] = "No course selected.";
    header("Location: admin_manage_courses.php");
    exit;
}

// Fetch course details
$course = null;
$all_courses = [];
$existing_prereqs = [];
if ($conn && $conn instanceof mysqli) {
    // Get course info
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $course = $result->fetch_assoc();
    $stmt->close();

    // Get all other courses (exclude self)
    $stmt = $conn->prepare("SELECT id, course_code, course_name FROM courses WHERE id != ? ORDER BY course_code ASC");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $all_courses[] = $row;
    $stmt->close();

    // Get existing prerequisites
    $stmt = $conn->prepare("SELECT prerequisite_course_id FROM course_prerequisites WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $existing_prereqs[] = $row['prerequisite_course_id'];
    $stmt->close();

    $conn->close();
}

include 'header.php';
?>
<main>
<section class="auth-section">
    <div class="auth-container" style="max-width:600px;">
        <h2>Manage Prerequisites for <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?></h2>
        <form action="process_admin_prerequisites.php" method="POST" class="auth-form">
            <input type="hidden" name="course_id" value="<?php echo htmlspecialchars($course_id); ?>">
            <div class="form-group">
                <label for="prerequisites">Select Prerequisite Courses:</label>
                <select id="prerequisites" name="prerequisites[]" multiple size="8" style="width:100%;">
                    <?php foreach ($all_courses as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo in_array($c['id'], $existing_prereqs) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['course_code'] . ' - ' . $c['course_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small>Hold Ctrl (Windows) or Cmd (Mac) to select multiple.</small>
            </div>
            <button type="submit" class="cta">Save Prerequisites</button>
        </form>
        <a href="admin_manage_courses.php" class="back-link" style="margin-top:1.5rem;">← Back to Course List</a>
    </div>
</section>
</main>
<?php include 'footer.php'; ?>