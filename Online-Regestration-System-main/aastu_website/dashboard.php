<?php
// --- Session MUST be started before ANY output ---
session_start();

// --- Includes ---
require_once 'db_connect.php'; // Establishes $conn

// --- Authentication Check (Student Role) ---
if (!isset($_SESSION['user_id'])) {
  // Not logged in
  header("Location: login.php");
  exit;
}
// Optional: Redirect non-students away if this is strictly for students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
  // Logged in, but wrong role for this dashboard
  $_SESSION['error'] = "Access denied to student dashboard.";
  // Redirect them to their correct dashboard or login
  if ($_SESSION['role'] === 'dept_head') {
    header("Location: dept_dashboard.php");
  } else {
    header("Location: login.php"); // Fallback
  }
  exit;
}

// --- Variables ---
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$page_title = "Student Dashboard"; // For header include

// --- Fetch Student Specific Info (including approval status) ---
$reg_status_msg = "Complete your registration.";
$cost_sharing_status_msg = "Submit your cost sharing form.";
$approval_status_text = "Not Submitted"; // Default text
$approval_status_class = "status-pending"; // Default CSS class
$db_fetch_error = null; // Initialize error variable
$rejection_reason_display = null; // Initialize

// Check connection before proceeding
if ($conn && $conn instanceof mysqli) {

  // Check registration status AND approval status
  $stmt_profile = $conn->prepare("SELECT id, dept_approval_status, dept_rejection_reason FROM student_profiles WHERE user_id = ?");
  if ($stmt_profile) {
    $stmt_profile->bind_param("i", $user_id);
    $stmt_profile->execute();
    $result_profile = $stmt_profile->get_result();
    if ($result_profile->num_rows > 0) {
      $profile = $result_profile->fetch_assoc();
      $reg_status_msg = "View/Update Registration"; // They have a profile

      // Set approval status text and class based on DB value
      switch ($profile['dept_approval_status']) {
        case 'approved':
          $approval_status_text = "Approved";
          $approval_status_class = "status-approved";
          break;
        case 'rejected':
          $approval_status_text = "Rejected";
          $approval_status_class = "status-rejected";
          break;
        case 'pending':
        default:
          $approval_status_text = "Pending Approval";
          $approval_status_class = "status-pending";
          break;
      }

      // Show rejection reason if rejected and reason exists
      if (isset($profile['dept_approval_status']) && $profile['dept_approval_status'] === 'rejected' && !empty($profile['dept_rejection_reason'])) {
        $rejection_reason_display = htmlspecialchars($profile['dept_rejection_reason']);
      }
    } else {
      // Keep defaults: Registration not submitted
      $reg_status_msg = "Complete your registration.";
      $approval_status_text = "Not Submitted";
      $approval_status_class = "status-pending";
    }
    $stmt_profile->close();
  } else {
    $db_fetch_error = "Error checking registration status."; // User-friendly
    error_log("Profile Check Error (User ID: $user_id): " . $conn->error); // Detailed log
  }

  // Check cost sharing status (only if no previous error)
  if (!$db_fetch_error) {
    $stmt_cost = $conn->prepare("SELECT id FROM cost_sharing_forms WHERE user_id = ?");
    if ($stmt_cost) {
      $stmt_cost->bind_param("i", $user_id);
      $stmt_cost->execute();
      $result_cost = $stmt_cost->get_result();
      if ($result_cost->num_rows > 0) {
        $cost_sharing_status_msg = "View Submitted Form";
      } else {
        $cost_sharing_status_msg = "Submit your cost sharing form.";
      }
      $stmt_cost->close();
    } else {
      $db_fetch_error = "Error checking cost sharing status."; // User-friendly
      error_log("Cost Check Error (User ID: $user_id): " . $conn->error); // Detailed log
    }
  }

  // Close connection now that DB operations for this page are done
  $conn->close();
} else {
  // Connection failed in db_connect.php
  $db_fetch_error = "Database connection error. Please try again later.";
  error_log("DB Connection error on student dashboard load.");
}


// --- Include Header ---
// MUST come after all session/header logic and potential redirects
include 'header.php';
?>

<style>
  /*-- HOW TO APPLY Notification Bar --*/
  #how-to-apply-bar {
    background: linear-gradient(90deg, #0a2351 80%, #ae8a2f 100%);
    color: #fff;
    padding: 1.5rem 2rem 1.5rem 2.5rem;
    position: relative;
    border-radius: 0 0 12px 12px;
    box-shadow: 0 4px 18px rgba(10, 35, 81, 0.08);
    margin-top: 5.3rem;
    margin-bottom: 2.5rem;
    z-index: 100;
    font-family: var(--font-secondary, 'Segoe UI', Arial, sans-serif);
  }

  #how-to-apply-bar h2 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 1rem;
    letter-spacing: 1px;
    color: #ffd700;
  }

  #how-to-apply-bar .apply-steps {
    display: flex;
    flex-wrap: wrap;
    gap: 2.2rem;
    margin-bottom: 0.5rem;
  }

  #how-to-apply-bar .apply-step {
    flex: 1 1 220px;
    min-width: 180px;
    background: rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    padding: 1rem 1.2rem 1rem 1rem;
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    box-shadow: 0 2px 8px rgba(10, 35, 81, 0.05);
  }

  #how-to-apply-bar .apply-step-icon {
    font-size: 1.7rem;
    margin-top: 2px;
    color: #ffd700;
    flex-shrink: 0;
  }

  #how-to-apply-bar .apply-step-content {
    font-size: 1.4rem;
    color: #fff;
  }

  #how-to-apply-bar .apply-step-title {
    font-weight: 600;
    font-size: 1.8rem;
    margin-bottom: 2px;
    color: #ffd700;
  }

  #how-to-apply-bar .close-apply-bar {
    position: absolute;
    top: 12px;
    right: 18px;
    background: none;
    border: none;
    color: #fff;
    font-size: 1.7rem;
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.2s;
  }

  #how-to-apply-bar .close-apply-bar:hover {
    opacity: 1;
  }

  /* Tablet: 2 columns, less margin-top */
  @media (max-width: 900px) {
    #how-to-apply-bar {
      margin-top: 6.5rem;
      /* Increase for mobile nav bar height */
    }

    #how-to-apply-bar .apply-steps {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 1rem;
      margin-top: 0;
    }
  }

  /* Mobile: 1 column, even more margin-top if needed */
  @media (max-width: 600px) {
    #how-to-apply-bar {
      margin-top: 7.5rem;
      /* Adjust as needed for your mobile nav bar */
    }

    #how-to-apply-bar .apply-steps {
      grid-template-columns: 1fr;
      gap: 0.7rem;
      margin-top: 0;
    }
  }
</style>
<div id="how-to-apply-bar">
  <button class="close-apply-bar" aria-label="Close notification" onclick="hideHowToApplyBar()">&times;</button>
  <h2><i class="fas fa-info-circle"></i> HOW TO APPLY</h2>
  <div class="apply-steps">
    <div class="apply-step">
      <span class="apply-step-icon"><i class="fas fa-user-plus"></i></span>
      <div class="apply-step-content">
        <div class="apply-step-title">1. Create a Student Account</div>
        <div>Register on the Portal as a Student of AASTU. Must have an account on the student portal to apply to AASTU.</div>
      </div>
    </div>
    <div class="apply-step">
      <span class="apply-step-icon"><i class="fas fa-file-invoice-dollar"></i></span>
      <div class="apply-step-content">
        <div class="apply-step-title">2. Apply Your Cost Sharing form</div>
        <div>Fill all the necessary data under the cost sharing form.</div>
      </div>
    </div>
    <div class="apply-step">
      <span class="apply-step-icon"><i class="fas fa-id-card"></i></span>
      <div class="apply-step-content">
        <div class="apply-step-title">3. Apply Your Student Registration form</div>
        <div>Fill and save your profile, academic, and residential information under the Student Registration form.</div>
      </div>
    </div>
    <div class="apply-step">
      <span class="apply-step-icon"><i class="fas fa-upload"></i></span>
      <div class="apply-step-content">
        <div class="apply-step-title">4. Upload Documents</div>
        <div>Upload your necessary documents in Student Registration form under the academic profile section.</div>
      </div>
    </div>
    <div class="apply-step">
      <span class="apply-step-icon"><i class="fas fa-money-check-alt"></i></span>
      <div class="apply-step-content">
        <div class="apply-step-title">5. Complete Payment</div>
        <div>If you need to make a payment, please go to the administration office.</div>
      </div>
    </div>
    <div class="apply-step">
      <span class="apply-step-icon"><i class="fas fa-graduation-cap"></i></span>
      <div class="apply-step-content">
        <div class="apply-step-title">6. Review Grades & Courses</div>
        <div>Track your status and performance on the platform.</div>
      </div>
    </div>
  </div>
</div>
<!-- Add this script to handle the "How to Apply" bar visibility--->
<script>
  function hideHowToApplyBar() {
    document.getElementById('how-to-apply-bar').style.display = 'none';
    sessionStorage.setItem('hideHowToApplyBar', '1');
  }

  document.addEventListener('DOMContentLoaded', function() {
    if (sessionStorage.getItem('hideHowToApplyBar') === '1') {
      document.getElementById('how-to-apply-bar').style.display = 'none';
    }
  });
</script>
<!-- Page Specific Content START -->
<section class="dashboard-section">
  <div class="dashboard-container">
    <div class="dashboard-welcome">
      <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>
      <p>This is your student portal. Access forms, view grades, and manage your information.</p>
      <?php
      // Display messages from other processes or DB errors
      if ($db_fetch_error) {
        echo '<div class="message error" style="margin-top: 1rem;">' . htmlspecialchars($db_fetch_error) . '</div>';
      }
      if (isset($_SESSION['success'])) {
        echo '<div class="message success" style="margin-top: 1rem;">' . htmlspecialchars($_SESSION['success']) . '</div>';
        unset($_SESSION['success']);
      }
      if (isset($_SESSION['error'])) {
        echo '<div class="message error" style="margin-top: 1rem;">' . htmlspecialchars($_SESSION['error']) . '</div>';
        unset($_SESSION['error']);
      }
      ?>
    </div>

    <div class="dashboard-grid">
      <div class="dashboard-card">
        <i class="fas fa-user-edit"></i>
        <h3>Student Registration</h3>
        <!-- Display Approval Status -->
        <span class="status <?php echo $approval_status_class; ?>"><?php echo $approval_status_text; ?></span>

        <?php if ($rejection_reason_display): ?>
          <div class="message error" style="text-align: left; margin-top: 10px; font-size: 1.3rem;">
            <strong>Reason for Rejection:</strong><br>
            <?php echo nl2br($rejection_reason_display); // nl2br to respect newlines in reason 
            ?>
          </div>
        <?php endif; ?>

        <p><?php echo $reg_status_msg; ?></p>
        <a href="student_registration.php" class="cta cta-outline">
          <?php echo ($approval_status_text === 'Rejected' || $approval_status_text === 'Not Submitted') ? 'Register / Re-apply' : 'View/Update Form'; ?>
        </a>
      </div>

      <div class="dashboard-card">
        <i class="fas fa-file-invoice-dollar"></i>
        <h3>Cost Sharing</h3>
        <p><?php echo $cost_sharing_status_msg; ?></p>
        <a href="cost_sharing.php" class="cta cta-outline">Go to Form</a>
      </div>

      <div class="dashboard-card">
        <i class="fas fa-graduation-cap"></i>
        <h3>View Grades</h3>
        <p>Check your academic performance and semester results.</p>
        <a href="view_grades.php" class="cta cta-outline">View Now</a>
      </div>

      <div class="dashboard-card">
        <i class="fas fa-book-open"></i>
        <h3>Available Course</h3>
        <p>View available courses and pre-requisite courses for the upcoming semester.</p>
        <a href="course_registration.php" class="cta cta-outline">View Now</a>
      </div>

      <div class="dashboard-card">
        <i class="fas fa-book"></i>
        <h3>My Enrolled Courses</h3>
        <p>See the list of courses you are currently enrolled in.</p>
        <a href="my_courses.php" class="cta cta-outline">View My Courses</a>
      </div>

      <div class="dashboard-card">
        <i class="fas fa-building"></i> <!-- Changed icon -->
        <h3>My Living & Schedule</h3> <!-- Changed title -->
        <p>Find your dormitory, class schedule, and academic calendar.</p>
        <a href="student_activities.php" class="cta cta-outline">View Details</a>
      </div>
    </div>
  </div>
</section>
<!-- Page Specific Content END -->

<?php
// --- Include Footer ---
include 'footer.php';
?>