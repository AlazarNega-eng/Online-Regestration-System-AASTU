<?php
session_start();
require_once 'db_connect.php';
require_once 'helpers.php'; // Contains getValue

// --- Registration Open Check ---
$registration_open = get_setting('registration_open', '0', $conn);
if ($registration_open !== '1') {
    $_SESSION['error'] = "Student registration is currently closed. Please contact the registrar for more information.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: dashboard.php");
    exit;
}

// --- Authentication Check ---
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please log in to access the registration form.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id']; // <-- Move this up here

// --- Fetch Student's Profile ---
$student_profile = null;
if ($conn && $conn instanceof mysqli) {
    $stmt_profile = $conn->prepare("SELECT grade_level, semester FROM student_profiles WHERE user_id = ?");
    $stmt_profile->bind_param("i", $user_id);
    $stmt_profile->execute();
    $res_profile = $stmt_profile->get_result();
    if ($res_profile->num_rows > 0) {
        $student_profile = $res_profile->fetch_assoc();
    }
    $stmt_profile->close();
}

// --- Check for Active Registration Period for Student's Year/Semester ---
if ($student_profile) {
    $year_levels = [
        $student_profile['grade_level'],
        normalizeYearSemester($student_profile['grade_level'])
    ];
    $semesters = [
        $student_profile['semester'],
        normalizeYearSemester($student_profile['semester'])
    ];
    $sql = "SELECT * FROM registration_periods WHERE is_active = 1 AND (year_level = ? OR year_level = ?) AND (semester_in_year = ? OR semester_in_year = ?) LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $year_levels[0], $year_levels[1], $semesters[0], $semesters[1]);
    $stmt->execute();
    $result = $stmt->get_result();
    $period = $result->fetch_assoc();
    $stmt->close();

    if (!$period) {
        $_SESSION['error'] = "Registration is not open for your year and semester.";
        if (isset($conn) && $conn instanceof mysqli) $conn->close();
        header("Location: dashboard.php");
        exit;
    }
}

$user_id = $_SESSION['user_id'];
$page_title = "Student Registration";

// --- Fetch existing profile data for pre-filling ---
$profile_data = [];
$db_fetch_error = null;
$conn_fetch = null; // Use a local variable for this specific fetch

if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) {
    $conn_fetch = $conn;
} else {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn_fetch = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
        mysqli_set_charset($conn_fetch, "utf8mb4");
    } catch (mysqli_sql_exception $e) {
        $db_fetch_error = "DB connection error (fetch): " . $e->getMessage();
        error_log($db_fetch_error);
        $conn_fetch = null;
    }
    mysqli_report(MYSQLI_REPORT_OFF);
}

if ($conn_fetch && $conn_fetch instanceof mysqli) {
    $stmt_fetch = $conn_fetch->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
    if ($stmt_fetch) {
        $stmt_fetch->bind_param("i", $user_id);
        if ($stmt_fetch->execute()) {
            $result = $stmt_fetch->get_result();
            if ($result->num_rows > 0) {
                $profile_data = $result->fetch_assoc();
            }
        } else {
            $db_fetch_error = "Error fetching profile: " . $stmt_fetch->error;
            error_log($db_fetch_error);
        }
        $stmt_fetch->close();
    } else {
        $db_fetch_error = "Error preparing profile fetch: " . $conn_fetch->error;
        error_log($db_fetch_error);
    }

    if (!isset($conn) || $conn_fetch !== $conn || !(isset($conn) && $conn->thread_id)) {
        if ($conn_fetch instanceof mysqli) $conn_fetch->close();
    }
} elseif (!$db_fetch_error) {
    $db_fetch_error = "DB not available to fetch profile.";
    error_log($db_fetch_error);
}

$form_data = isset($_SESSION['form_data']) ? $_SESSION['form_data'] : $profile_data;
unset($_SESSION['form_data']);
include 'header.php';
?>

<main>
    <section class="form-section">
        <div class="form-container">
            <h1>Student Registration Form</h1>
            <p class="form-description">Please complete all required fields accurately. This information will be used for official university records.</p>

            <?php
            if ($db_fetch_error) {
                echo '<div class="message error">' . htmlspecialchars($db_fetch_error) . '</div>';
            }
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            if (isset($_SESSION['success'])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            ?>

            <!-- ** CORRECTED: Only ONE main form tag ** -->
            <form action="process_student_reg.php" method="POST" enctype="multipart/form-data">
                <!-- Hidden user_id for backend, taken from session. process_student_reg.php should use $_SESSION['user_id'] directly -->
                <!-- <input type="hidden" name="user_id_for_form_hidden" value="<?php echo htmlspecialchars($user_id); ?>"> -->


                <!-- == Student Information == -->
                <h2 class="form-section-header"><i class="fas fa-user-graduate"></i>Personal Information</h2>
                <div class="form-group">
                    <label>Name</label>
                    <div class="form-row two-col">
                        <div><input type="text" id="first_name" name="first_name" value="<?php echo getValue('first_name', $form_data); ?>" required><span class="sub-label">Your Name</span></div>
                        <div><input type="text" id="last_name" name="last_name" value="<?php echo getValue('last_name', $form_data); ?>" required><span class="sub-label">Father Name + GrandFather Name</span></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Birth Date</label>
                    <div class="form-row three-col"> <!-- Changed from four-col -->
                        <div><input type="number" id="birth_month" name="birth_month" placeholder="MM" min="1" max="12" value="<?php echo getValue('birth_month', $form_data); ?>" required><span class="sub-label">Month</span></div>
                        <div><input type="number" id="birth_day" name="birth_day" placeholder="DD" min="1" max="31" value="<?php echo getValue('birth_day', $form_data); ?>" required><span class="sub-label">Day</span></div>
                        <div><input type="number" id="birth_year" name="birth_year" placeholder="YYYY" min="1950" max="<?php echo date('Y') - 15; ?>" value="<?php echo getValue('birth_year', $form_data); ?>" required><span class="sub-label">Year</span></div>
                    </div>
                </div>
                <div class="form-row two-col">
                    <div class="form-group"><label for="gender">Gender</label><select id="gender" name="gender" required>
                            <option value="" disabled <?php echo empty(getValue('gender', $form_data)) ? 'selected' : ''; ?>>Please Select</option>
                            <option value="Male" <?php echo (getValue('gender', $form_data) == 'Male' ? 'selected' : ''); ?>>Male</option>
                            <option value="Female" <?php echo (getValue('gender', $form_data) == 'Female' ? 'selected' : ''); ?>>Female</option>
                        </select></div>
                    <div class="form-group"><label for="ethnicity">Ethnicity</label><select id="ethnicity" name="ethnicity">
                            <option value="" disabled <?php echo empty(getValue('ethnicity', $form_data)) ? 'selected' : ''; ?>>Please Select</option>
                            <option value="Oromo" <?php echo (getValue('ethnicity', $form_data) == 'Oromo' ? 'selected' : ''); ?>>Oromo</option><!-- Add more options -->
                            <option value="Amhara" <?php echo (getValue('ethnicity', $form_data) == 'Amhara' ? 'selected' : ''); ?>>Amhara</option>
                            <option value="Somali" <?php echo (getValue('ethnicity', $form_data) == 'Somali' ? 'selected' : ''); ?>>Somali</option>
                            <option value="Tigrayan" <?php echo (getValue('ethnicity', $form_data) == 'Tigrayan' ? 'selected' : ''); ?>>Tigrayan</option>
                            <option value="Sidama" <?php echo (getValue('ethnicity', $form_data) == 'Sidama' ? 'selected' : ''); ?>>Sidama</option>
                            <option value="Gurage" <?php echo (getValue('ethnicity', $form_data) == 'Gurage' ? 'selected' : ''); ?>>Gurage</option>
                            <option value="Welayta" <?php echo (getValue('ethnicity', $form_data) == 'Welayta' ? 'selected' : ''); ?>>Welayta</option>
                            <option value="Hadiya" <?php echo (getValue('ethnicity', $form_data) == 'Hadiya' ? 'selected' : ''); ?>>Hadiya</option>
                            <option value="Afar" <?php echo (getValue('ethnicity', $form_data) == 'Afar' ? 'selected' : ''); ?>>Afar</option>
                            <option value="Other" <?php echo (getValue('ethnicity', $form_data) == 'Other' ? 'selected' : ''); ?>>Other</option>
                        </select>
                    </div>
                </div>
                <div class="form-row two-col">
                    <div class="form-group"><label for="email_address">Email Address</label><input type="email" id="email_address" name="email_address" placeholder="ex: myname@example.com" value="<?php echo getValue('email_address', $form_data); ?>" required></div>
                    <div class="form-group"><label for="phone_number">Phone Number</label><input type="tel" id="phone_number" name="phone_number" placeholder="+251 9-XX-XX-XXXX" value="<?php echo getValue('phone_number', $form_data); ?>" required><span class="sub-label">Please enter a valid phone number.</span></div>
                </div>

                <!-- == Academic Information == -->
                <h2 class="form-section-header"><i class="fas fa-university"></i>Academic Information</h2>
                <div class="form-row two-col">
                    <div class="form-group">
                        <label for="grade_level">Year</label>
                        <select id="grade_level" name="grade_level" required>
                            <option value="" disabled <?php echo empty(getValue('grade_level', $form_data)) ? 'selected' : ''; ?>>Select Year</option>
                            <option value="Year 1" <?php echo (getValue('grade_level', $form_data) == 'Year 1' ? 'selected' : ''); ?>>Year 1</option>
                            <option value="Year 2" <?php echo (getValue('grade_level', $form_data) == 'Year 2' ? 'selected' : ''); ?>>Year 2</option>
                            <option value="Year 3" <?php echo (getValue('grade_level', $form_data) == 'Year 3' ? 'selected' : ''); ?>>Year 3</option>
                            <option value="Year 4" <?php echo (getValue('grade_level', $form_data) == 'Year 4' ? 'selected' : ''); ?>>Year 4</option>
                            <option value="Year 5" <?php echo (getValue('grade_level', $form_data) == 'Year 5' ? 'selected' : ''); ?>>Year 5</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="semester">Current Semester</label>
                        <select id="semester" name="semester" required>
                            <option value="" disabled <?php echo empty(getValue('semester', $form_data)) ? 'selected' : ''; ?>>Select Semester</option>
                            <option value="Semester 1" <?php echo (getValue('semester', $form_data) == 'Semester 1' ? 'selected' : ''); ?>>Semester 1</option>
                            <option value="Semester 2" <?php echo (getValue('semester', $form_data) == 'Semester 2' ? 'selected' : ''); ?>>Semester 2</option>
                        </select>
                    </div>
                </div>
                <div class="form-row two-col">
                    <div class="form-group">
                        <label for="college">College</label>
                        <select id="college" name="college" required>
                            <option value="" disabled <?php echo empty(getValue('college', $form_data)) ? 'selected' : ''; ?>>-- Select College --</option>
                            <option value="Engineering" <?php echo (getValue('college', $form_data) == 'Engineering' ? 'selected' : ''); ?>>College of Engineering</option>
                            <option value="Applied Science" <?php echo (getValue('college', $form_data) == 'Applied Science' ? 'selected' : ''); ?>>College of Applied Science</option>
                            <option value="Freshman Program" <?php echo (getValue('college', $form_data) == 'Freshman Program' ? 'selected' : ''); ?>>Freshman Program</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="department">Department</label>
                        <select id="department" name="department" required>
                            <?php
                            $php_selected_college = getValue('college', $form_data);
                            $php_selected_department = getValue('department', $form_data);
                            $php_departments_data = [
                                "Engineering" => ["Electrical and Computer Engineering", "Civil Engineering", "Chemical Engineering", "Mechanical Engineering", "Environmental Engineering", "Mining Engineering", "Software Engineering", "Electromechanical Engineering", "Architecture"],
                                "Applied Science" => ["Food Science and Applied Nutrition", "Applied Chemistry", "Applied Physics", "Geology", "Biotechnology", "Applied Biology", "Industrial Chemistry"],
                                "Freshman Program" => []
                            ];
                            // Show default option only if no department is selected
                            if (empty($php_selected_department)) {
                                echo '<option value="" disabled selected>-- Select College First --</option>';
                            }
                            if ($php_selected_college && isset($php_departments_data[$php_selected_college])) {
                                if (empty($php_departments_data[$php_selected_college]) && $php_selected_college === "Freshman Program") {
                                    echo '<option value="N/A" ' . ($php_selected_department == "N/A" ? 'selected' : '') . '>N/A (Freshman)</option>';
                                } else {
                                    foreach ($php_departments_data[$php_selected_college] as $dept) {
                                        echo "<option value=\"" . htmlspecialchars($dept) . "\" " . ($php_selected_department == $dept ? 'selected' : '') . ">" . htmlspecialchars($dept) . "</option>";
                                    }
                                }
                            }
                            ?>
                        </select>
                        <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                var collegeSelect = document.getElementById("college");
                                var deptSelect = document.getElementById("department");
                                var departmentsData = {
                                    "Engineering": [
                                        "Electrical and Computer Engineering",
                                        "Civil Engineering",
                                        "Chemical Engineering",
                                        "Mechanical Engineering",
                                        "Environmental Engineering",
                                        "Mining Engineering",
                                        "Software Engineering",
                                        "Electromechanical Engineering",
                                        "Architecture"
                                    ],
                                    "Applied Science": [
                                        "Food Science and Applied Nutrition",
                                        "Applied Chemistry",
                                        "Applied Physics",
                                        "Geology",
                                        "Biotechnology",
                                        "Applied Biology",
                                        "Industrial Chemistry"
                                    ],
                                    "Freshman Program": []
                                };
                                var preSelectedDept = <?php echo json_encode(getValue('department', $form_data)); ?>;
                                var preSelectedCollege = <?php echo json_encode(getValue('college', $form_data)); ?>;

                                function populateDepartments(selectedCollege, selectedDept) {
                                    deptSelect.innerHTML = "";
                                    if (!selectedCollege || !departmentsData[selectedCollege]) {
                                        deptSelect.innerHTML = '<option value="" disabled selected>-- Select College First --</option>';
                                        deptSelect.disabled = true;
                                        return;
                                    }
                                    deptSelect.disabled = false;
                                    if (selectedCollege === "Freshman Program") {
                                        deptSelect.innerHTML = '<option value="N/A" selected>N/A (Freshman)</option>';
                                        deptSelect.disabled = true;
                                        return;
                                    }
                                    departmentsData[selectedCollege].forEach(function(dept) {
                                        var opt = document.createElement("option");
                                        opt.value = dept;
                                        opt.textContent = dept;
                                        if (selectedDept && selectedDept === dept) {
                                            opt.selected = true;
                                        }
                                        deptSelect.appendChild(opt);
                                    });
                                }

                                collegeSelect.addEventListener("change", function() {
                                    populateDepartments(this.value, null);
                                });

                                // On page load
                                if (preSelectedCollege) {
                                    populateDepartments(preSelectedCollege, preSelectedDept);
                                }
                            });
                        </script>
                    </div>
                </div>
                <!-- ** MODIFIED: Static Stream Selection Group - Always Visible ** -->
                <div class="form-group" id="streamGroupStatic"> <!-- Changed ID slightly for clarity -->
                    <label for="stream_choice_static">Stream Choice <span style="font-weight:normal; color:#777;">(If applicable, e.g., for ECE Year 4 & 5)</span></label>
                    <select id="stream_choice_static" name="stream_choice"> <!-- Name is still 'stream_choice' -->
                        <option value="" <?php echo empty(getValue('stream_choice', $form_data)) ? 'selected' : ''; ?>>-- Not Applicable / Select Stream --</option>
                        <?php
                        $ece_streams = ["Computer", "Control", "Communication", "Power"];
                        $php_selected_stream = getValue('stream_choice', $form_data);
                        foreach ($ece_streams as $stream) {
                            echo "<option value=\"" . htmlspecialchars($stream) . "\" " . ($php_selected_stream == $stream ? 'selected' : '') . ">" . htmlspecialchars($stream) . " Engineering</option>";
                        }
                        ?>
                    </select>
                </div>
                <!-- End Stream Selection -->
                <div class="form-note">
                    <strong>NB:</strong> Please ensure you select your correct <strong>College</strong> and <strong>Department</strong>. If you are a Freshman, select "Freshman Program" for college and department will be N/A, and if you don't have a <strong>stream</strong> in your departement just skip the form for the stream.
                </div>
                <!-- File Attachment -->
                <div class="form-group">
                    <label for="supporting_file">Attach Supporting File <span style="font-weight:normal; color:#777;">(Optional, e.g., ID Card, Previous Transcript, Birth Cirtificate PDF Only!)</span></label>
                    <input type="file" id="supporting_file" name="supporting_file" accept=".pdf,.jpg,.jpeg,.png">
                    <?php $current_file = getValue('supporting_document_filename', $form_data); // Assuming you add this field to DB
                    if (!empty($current_file)): ?>
                        <p class="sub-label" style="color:green; margin-top:5px;">Current file: <?php echo htmlspecialchars($current_file); ?> (Uploading a new file will replace this)</p>
                    <?php endif; ?>
                    <?php
                    // Show the uploaded file name in green if it exists (like pre-filled)
                    $current_file = getValue('supporting_file', $form_data);
                    if (!empty($current_file)): ?>
                        <div style="color: green; margin-bottom: 8px; font-size: 0.95em;">
                            <i class="fas fa-file"></i>
                            Submitted file: <?php echo htmlspecialchars($current_file); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <!-- == Current Residence Information == -->
                <h2 class="form-section-header"><i class="fas fa-map-marker-alt"></i>Current Residence Information</h2>
                <!-- ... (All residence fields as before) ... -->
                <div class="form-group">
                    <label for="res_street_address">Subcity</label>
                    <input type="text" id="res_street_address" name="res_street_address" value="<?php echo getValue('res_street_address', $form_data); ?>" required>
                </div>
                <div class="form-group">
                    <label for="res_street_address_2">Street Address<span style="font-weight:normal; color:#777;">(Optional)</span></label>
                    <input type="text" id="res_street_address_2" name="res_street_address_2" value="<?php echo getValue('res_street_address_2', $form_data); ?>">
                </div>
                <div class="form-row two-col">
                    <div class="form-group">
                        <label for="res_city">City</label>
                        <input type="text" id="res_city" name="res_city" value="<?php echo getValue('res_city', $form_data); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="res_state_province">State</label>
                        <input type="text" id="res_state_province" name="res_state_province" value="<?php echo getValue('res_state_province', $form_data); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="res_postal_code">Postal Number</label>
                    <input type="text" id="res_postal_code" name="res_postal_code" value="<?php echo getValue('res_postal_code', $form_data); ?>" required>
                </div>

                <div class="form-group">
                    <label>Home Phone Number <span style="font-weight:normal; color:#777;">(Optional)</span></label>
                    <div class="form-row split-col">
                        <div>
                            <input type="tel" id="res_home_area_code" name="res_home_area_code" placeholder="Area Code" value="<?php echo getValue('res_home_area_code', $form_data); ?>">
                        </div>
                        <div>
                            <input type="tel" id="res_home_phone_number" name="res_home_phone_number" placeholder="Phone Number" value="<?php echo getValue('res_home_phone_number', $form_data); ?>">
                        </div>
                    </div>
                </div>
                <!-- == Parent/Guardian Residence Information == -->
                <h2 class="form-section-header"><i class="fas fa-user-shield"></i>Parent/Guardian Information</h2>
                <!-- ... (All parent/guardian fields as before) ... -->
                <div class="checkbox-group">
                    <input type="checkbox" id="parent_diff_address_check" name="parent_diff_address_check" value="1" <?php echo !empty(getValue('parent_diff_address', $form_data)) ? 'checked' : ''; ?>>
                    <label for="parent_diff_address_check">Parent/Guardian address is different from student's current address</label>
                </div>

                <div id="parent_residence_section" style="<?php echo !empty(getValue('parent_diff_address', $form_data)) ? 'display: block;' : 'display: none;'; ?>">
                    <div class="form-group">
                        <label for="parent_street_address">Subcity</label>
                        <input type="text" id="parent_street_address" name="parent_street_address" value="<?php echo getValue('parent_street_address', $form_data); ?>">
                    </div>
                    <div class="form-group">
                        <label for="parent_street_address_2">Street Address<span style="font-weight:normal; color:#777;">(Optional)</span></label>
                        <input type="text" id="parent_street_address_2" name="parent_street_address_2" value="<?php echo getValue('parent_street_address_2', $form_data); ?>">
                    </div>
                    <div class="form-row two-col">
                        <div class="form-group">
                            <label for="parent_city">City</label>
                            <input type="text" id="parent_city" name="parent_city" value="<?php echo getValue('parent_city', $form_data); ?>">
                        </div>
                        <div class="form-group">
                            <label for="parent_state_province">State</label>
                            <input type="text" id="parent_state_province" name="parent_state_province" value="<?php echo getValue('parent_state_province', $form_data); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="parent_postal_code">Postal Number</label>
                        <input type="text" id="parent_postal_code" name="parent_postal_code" value="<?php echo getValue('parent_postal_code', $form_data); ?>">
                    </div>
                </div>

                <!-- == Submission == -->
                <div class="submit-button-container">
                    <button type="submit" class="cta">Submit Registration</button>
                </div>
            </form>

            <div style="text-align: center; margin-top: 3rem;">
                <a href="dashboard.php" class="cta cta-outline">← Back to Dashboard</a>
            </div>
        </div>
    </section>
</main>8

<?php
// Close DB connection
if (isset($conn) && $conn instanceof mysqli && $conn->thread_id) {
    $conn->close();
}
include 'footer.php';
?>