<?php
session_start();
require_once 'db_connect.php';
require_once 'helpers.php';
// ... Auth check for registrar ...

$page_title = "Add New Course";
$course_data = []; // For pre-filling edit form
$edit_mode = false;
$course_id_to_edit = null;

// Fetch distinct departments and streams for dropdowns
$departments = []; $streams = []; // (Fetch these from student_profiles or a dedicated table)
if($conn && $conn instanceof mysqli){
    $res_depts = $conn->query("SELECT DISTINCT department FROM student_profiles WHERE department IS NOT NULL AND department != '' ORDER BY department");
    if($res_depts){ while($r = $res_depts->fetch_assoc()) $departments[] = $r['department']; $res_depts->free(); }
    $res_streams = $conn->query("SELECT DISTINCT stream_choice FROM student_profiles WHERE stream_choice IS NOT NULL AND stream_choice != '' AND stream_choice != 'N/A' ORDER BY stream_choice");
    if($res_streams){ while($r = $res_streams->fetch_assoc()) $streams[] = $r['stream_choice']; $res_streams->free(); }
}


if (isset($_GET['course_id'])) {
    $course_id_to_edit = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT);
    if ($course_id_to_edit && $conn && $conn instanceof mysqli) {
        $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
        if($stmt){
            $stmt->bind_param("i", $course_id_to_edit); $stmt->execute(); $result = $stmt->get_result();
            if ($result->num_rows === 1) { $course_data = $result->fetch_assoc(); $edit_mode = true; $page_title = "Edit Course: " . htmlspecialchars($course_data['course_code']);}
            else { $_SESSION['error'] = "Course not found."; }
            $stmt->close();
        } else { $_SESSION['error'] = "DB error: ".$conn->error; }
    } elseif(!$course_id_to_edit) { $_SESSION['error'] = "Invalid course ID."; }
}

$form_data = $_SESSION['form_data'] ?? $course_data;
unset($_SESSION['form_data']);

if ($conn && $conn instanceof mysqli && $conn->thread_id) $conn->close(); // Close if not needed by header/footer
include 'header.php';
?>
<style> /* Reuse .auth-section, .auth-container, .auth-form styles */ </style>
<main>
<section class="auth-section">
    <div class="auth-container" style="max-width: 700px;"> <!-- Wider for more fields -->
        <h2><?php echo $edit_mode ? "Edit Course" : "Add New Course"; ?></h2>
        <?php /* Session messages */ if(isset($_SESSION['error'])) { /* ... */ } ?>

        <form action="process_admin_course.php" method="POST" class="auth-form">
            <input type="hidden" name="action" value="<?php echo $edit_mode ? 'edit_course' : 'add_course'; ?>">
            <?php if ($edit_mode && $course_id_to_edit): ?>
                <input type="hidden" name="course_id" value="<?php echo htmlspecialchars($course_id_to_edit); ?>">
            <?php endif; ?>

            <div class="form-row two-col">
                <div class="form-group"><label for="course_code">Course Code</label><input type="text" id="course_code" name="course_code" value="<?php echo getValue('course_code', $form_data); ?>" required></div>
                <div class="form-group"><label for="course_name">Course Name</label><input type="text" id="course_name" name="course_name" value="<?php echo getValue('course_name', $form_data); ?>" required></div>
            </div>
            <div class="form-group"><label for="course_credit">Credit Hours</label><input type="number" step="0.1" min="0" id="course_credit" name="course_credit" value="<?php echo getValue('course_credit', $form_data); ?>" required></div>
            <div class="form-group"><label for="description">Description (Optional)</label><textarea id="description" name="description" rows="3"><?php echo getValue('description', $form_data); ?></textarea></div>
            <div class="form-row two-col">
                <div class="form-group"><label for="department_name">Department Offering</label>
                    <select name="department_name" id="department_name">
                        <option value="">General / Not Specific</option>
                        <?php foreach($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo (getValue('department_name', $form_data) == $dept ? 'selected' : ''); ?>><?php echo htmlspecialchars($dept); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label for="stream_name">Stream Specific (Optional)</label>
                    <select name="stream_name" id="stream_name">
                        <option value="">None / Applies to all streams</option>
                        <?php foreach($streams as $stream): ?>
                        <option value="<?php echo htmlspecialchars($stream); ?>" <?php echo (getValue('stream_name', $form_data) == $stream ? 'selected' : ''); ?>><?php echo htmlspecialchars($stream); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
             <div class="form-row two-col">
                <div class="form-group"><label for="year_level">Year Level</label><input type="text" name="year_level" id="year_level" placeholder="e.g., Year IV" value="<?php echo getValue('year_level', $form_data); ?>"></div>
                <div class="form-group"><label for="semester_in_year">Semester</label><input type="text" name="semester_in_year" id="semester_in_year" placeholder="e.g., Semester I" value="<?php echo getValue('semester_in_year', $form_data); ?>"></div>
            </div>
             <div class="form-group checkbox-group" style="background:none; padding:0; border:none;">
                 <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo ($edit_mode ? (getValue('is_active', $form_data) == 1 ? 'checked' : '') : 'checked'); /* Default active for new */ ?>>
                 <label for="is_active" style="font-weight:normal;">Course is Active</label>
            </div>
            <button type="submit" class="cta"><?php echo $edit_mode ? "Update Course" : "Add Course"; ?></button>
        </form>
        <a href="admin_manage_courses.php" class="back-link" style="margin-top:1.5rem;">← Back to Course List</a>
    </div>
</section>
</main>
<?php include 'footer.php'; ?>