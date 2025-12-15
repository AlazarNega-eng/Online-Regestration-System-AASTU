<?php
// --- Session MUST be started before ANY output ---
session_start();

// --- Includes ---
require_once 'db_connect.php';
require_once 'helpers.php'; // For getValue

// --- Authentication & Role Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['registrar', 'dept_head'])) {
    $_SESSION['error'] = "Access denied.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    header("Location: login.php");
    exit;
}

// --- Get Profile ID ---
$profile_id_from_url = filter_input(INPUT_GET, 'profile_id', FILTER_VALIDATE_INT);
if (!$profile_id_from_url) {
    $_SESSION['error'] = "Invalid or missing profile ID.";
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    $back_page = ($_SESSION['role'] === 'registrar') ? 'admin_manage_students.php' : 'dept_view_students.php';
    header("Location: " . $back_page);
    exit;
}

// --- Fetch Profile Data ---
$profile_data = null;
$fetch_error = null;
if (!$conn || !($conn instanceof mysqli) || !$conn->thread_id) {
    $fetch_error = "Database connection error.";
    error_log("Student View: DB conn error for profile ID: " . $profile_id_from_url);
} else {
    $sql = "SELECT sp.*, u.username
            FROM student_profiles sp
            JOIN users u ON sp.user_id = u.id
            WHERE sp.id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $profile_id_from_url);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $profile_data = $result->fetch_assoc();
            } else {
                $fetch_error = "No student profile found with ID: " . htmlspecialchars($profile_id_from_url);
            }
        } else {
            $fetch_error = "DB error executing profile fetch: " . $stmt->error;
            error_log($fetch_error);
        }
        $stmt->close();
    } else {
        $fetch_error = "DB error preparing profile fetch: " . $conn->error;
        error_log($fetch_error);
    }
    if (isset($conn) && $conn instanceof mysqli) $conn->close(); // Close connection after this specific fetch
}

$page_title = "View Student Registration";
if ($profile_data && (isset($profile_data['first_name']) || isset($profile_data['username']))) {
    $page_title .= " - " . htmlspecialchars(trim(getValue('first_name', $profile_data) . ' ' . getValue('last_name', $profile_data)) ?: getValue('username', $profile_data));
}

include 'header.php';
?>

<main>
    <section class="view-section">
        <div class="view-container">
            <h1>Student Registration Details</h1>
            <?php
            if (isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            if (isset($_SESSION['success'])) {
                echo '<div class="message success">' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            if ($fetch_error && !$profile_data) {
                echo '<div class="message error">' . htmlspecialchars($fetch_error) . '</div>';
            }
            ?>

            <?php if ($profile_data): ?>

                <h2 class="view-section-header"><i class="fas fa-user"></i>Personal Information</h2>
                <dl class="view-grid">
                    <div class="view-item">
                        <dt>Full Name:</dt>
                        <dd><?php echo htmlspecialchars(getValue('first_name', $profile_data) . ' ' . getValue('last_name', $profile_data)); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Username:</dt>
                        <dd><?php echo htmlspecialchars(getValue('username', $profile_data)); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Birth Date:</dt>
                        <dd><?php echo htmlspecialchars(sprintf("%02d/%02d/%d", getValue('birth_month', $profile_data, '00'), getValue('birth_day', $profile_data, '00'), getValue('birth_year', $profile_data, '0000'))); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Gender:</dt>
                        <dd><?php echo htmlspecialchars(getValue('gender', $profile_data)); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Ethnicity:</dt>
                        <dd><?php echo htmlspecialchars(getValue('ethnicity', $profile_data, 'N/A')); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Email Address:</dt>
                        <dd><?php echo htmlspecialchars(getValue('email_address', $profile_data)); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Phone Number:</dt>
                        <dd><?php echo htmlspecialchars(getValue('phone_number', $profile_data)); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Department Approval:</dt>
                        <dd>
                            <span class="status-display status-<?php echo htmlspecialchars(strtolower(getValue('dept_approval_status', $profile_data, 'pending'))); ?>">
                                <?php echo htmlspecialchars(ucfirst(getValue('dept_approval_status', $profile_data, 'Pending'))); ?>
                            </span>
                        </dd>
                    </div>
                </dl>

                <h2 class="view-section-header"><i class="fas fa-university"></i>Academic Information</h2>
                <dl class="view-grid">
                    <div class="view-item">
                        <dt>College:</dt>
                        <dd><?php echo htmlspecialchars(getValue('college', $profile_data, 'N/A')); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Department:</dt>
                        <dd><?php echo htmlspecialchars(getValue('department', $profile_data, 'N/A')); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Stream:</dt>
                        <dd>
                            <?php
                            $stream = getValue('stream_choice', $profile_data, 'N/A');
                            echo htmlspecialchars($stream);
                            ?>
                        </dd>
                    </div>
                    <div class="view-item">
                        <dt>Year:</dt>
                        <dd><?php echo htmlspecialchars(getValue('grade_level', $profile_data, 'N/A')); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Current Semester:</dt>
                        <dd><?php echo htmlspecialchars(getValue('semester', $profile_data, 'N/A')); ?></dd>
                    </div>
                </dl>

                <!-- Supporting File Display -->
                <h2 class="view-section-header"><i class="fas fa-paperclip"></i>Supporting Document</h2>
                <dl class="view-grid">
                    <div class="view-item" style="grid-column: 1 / -1;">
                        <dt>Uploaded File:</dt>
                        <dd>
                            <?php
                            $supportingFile = getValue('supporting_file', $profile_data);
                            if (!empty($supportingFile) && file_exists($supportingFile)): // Check if file exists on server too
                            ?>
                                <a href="<?php echo htmlspecialchars($supportingFile); ?>" target="_blank">
                                    <i class="fas fa-file-alt"></i> <?php echo basename(htmlspecialchars($supportingFile)); ?> (View/Download)
                                </a>
                            <?php elseif (!empty($supportingFile)): ?>
                                <?php echo basename(htmlspecialchars($supportingFile)); ?> (File not found on server)
                            <?php else: ?>
                                No supporting file uploaded.
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>

                <h2 class="view-section-header"><i class="fas fa-home"></i>Current Residence Information</h2>
                <dl class="view-grid">
                    <div class="view-item" style="grid-column: 1 / -1;">
                        <dt>Address:</dt>
                        <dd><?php echo htmlspecialchars(getValue('res_street_address', $profile_data)); ?><?php $addr2 = getValue('res_street_address_2', $profile_data);
                                                                                                            echo !empty($addr2) ? '<br>' . htmlspecialchars($addr2) : ''; ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>City:</dt>
                        <dd><?php echo htmlspecialchars(getValue('res_city', $profile_data)); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>State:</dt>
                        <dd><?php echo htmlspecialchars(getValue('res_state_province', $profile_data)); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Postal Number:</dt>
                        <dd><?php echo htmlspecialchars(getValue('res_postal_code', $profile_data)); ?></dd>
                    </div>
                    <div class="view-item">
                        <dt>Home Phone:</dt>
                        <dd><?php $area = getValue('res_home_area_code', $profile_data);
                            $phone = getValue('res_home_phone_number', $profile_data);
                            echo htmlspecialchars(($area ? '(' . $area . ') ' : '') . $phone); ?></dd>
                    </div>
                </dl>

                <?php if (!empty(getValue('parent_diff_address', $profile_data))): ?>
                    <h2 class="view-section-header"><i class="fas fa-user-shield"></i>Parent/Guardian Residence Information</h2>
                    <dl class="view-grid">
                        <div class="view-item" style="grid-column: 1 / -1;">
                            <dt>Address:</dt>
                            <dd><?php echo htmlspecialchars(getValue('parent_street_address', $profile_data)); ?><?php $p_addr2 = getValue('parent_street_address_2', $profile_data);
                                                                                                                    echo !empty($p_addr2) ? '<br>' . htmlspecialchars($p_addr2) : ''; ?></dd>
                        </div>
                        <div class="view-item">
                            <dt>City:</dt>
                            <dd><?php echo htmlspecialchars(getValue('parent_city', $profile_data)); ?></dd>
                        </div>
                        <div class="view-item">
                            <dt>State:</dt>
                            <dd><?php echo htmlspecialchars(getValue('parent_state_province', $profile_data)); ?></dd>
                        </div>
                        <div class="view-item">
                            <dt>Postal Number:</dt>
                            <dd><?php echo htmlspecialchars(getValue('parent_postal_code', $profile_data)); ?></dd>
                        </div>
                    </dl>
                <?php endif; ?>

                <div class="view-item" style="margin-top: 2rem; grid-column: 1 / -1;">
                    <dt>Registration Submitted:</dt>
                    <dd><?php echo htmlspecialchars(isset($profile_data['registration_submitted_at']) ? date('F j, Y, g:i a', strtotime($profile_data['registration_submitted_at'])) : 'N/A'); ?></dd>
                </div>

                <!-- Approval Buttons (as before) -->
                <?php if ($_SESSION['role'] === 'registrar'): ?>
                    <div class="action-buttons">
                        <form action="process_registrar_approval.php" method="POST" style="display:inline;">
                            <input type="hidden" name="profile_id" value="<?php echo htmlspecialchars(getValue('id', $profile_data)); ?>">
                            <?php if (getValue('dept_approval_status', $profile_data, 'pending') !== 'approved'): ?>
                                <button type="submit" name="action" value="approve" class="cta" style="background-color:#28a745; border-color:#28a745;">Approve</button>
                            <?php endif; ?>
                            <?php if (getValue('dept_approval_status', $profile_data, 'pending') !== 'rejected'): ?>
                                <button type="submit" name="action" value="reject" class="cta cta-outline" style="border-color: red; color: red;">Reject</button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php endif; ?>

            <?php elseif (!$fetch_error) : ?>
                <p style="text-align:center; font-size:1.6rem; margin-top:2rem;">Student profile details could not be loaded or are not available.</p>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 3rem;">
                <?php
                $back_link_view = 'dashboard.php'; // Default for safety
                if (isset($_SESSION['role'])) {
                    if ($_SESSION['role'] === 'registrar') $back_link_view = 'admin_manage_students.php';
                    elseif ($_SESSION['role'] === 'dept_head') $back_link_view = 'dept_view_students.php';
                }
                ?>
                <a href="<?php echo $back_link_view; ?>" class="cta cta-outline">← Back to Student List</a>
            </div>
        </div>
    </section>
</main>

<?php
// Connection already closed after fetching data for this page
include 'footer.php';
?>