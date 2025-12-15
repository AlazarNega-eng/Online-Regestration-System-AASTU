<?php
session_start();

// Assuming admin_registration_settings.php is in an 'admin' subdirectory
require_once 'db_connect.php'; // db_connect.php is in the parent directory
require_once 'helpers.php';    // helpers.php is in the parent directory

$page_title = "Registration Settings";

// --- Authentication Check ---
$allowed_roles = ['admin', 'registrar'];
if (
  !isset($_SESSION['user_id']) ||
  !isset($_SESSION['role']) ||
  !in_array($_SESSION['role'], $allowed_roles)
) {
  $_SESSION['error'] = "Access denied. You must be an administrator or registrar to view this page.";
  if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
  }
  header("Location: login.php"); // login.php is in the parent directory
  exit;
}
// ... your session/auth code above ...

// Fetch all registration periods
$periods = [];
if ($conn && $conn instanceof mysqli) {
  $sql = "SELECT * FROM registration_periods ORDER BY academic_year DESC, year_level, semester_in_year";
  $result = $conn->query($sql);
  if ($result) {
    while ($row = $result->fetch_assoc()) {
      $periods[] = $row;
    }
    $result->free();
  }
}

// Generate a CSRF token if one doesn't exist
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle add new period
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_period'])) {
  // CSRF check as before...
  if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid CSRF token. Please try again.";
    header("Location: admin_registration_settings.php");
    exit;
  }
  $academic_year = trim($_POST['academic_year']);
  $year_level = trim($_POST['year_level']);
  $semester_in_year = trim($_POST['semester_in_year']);
  $max_credit_load = (int)$_POST['max_credit_load'];
  $is_active = (int)$_POST['is_active'];
  if ($academic_year && $year_level && $semester_in_year && $max_credit_load > 0) {
    $stmt = $conn->prepare("INSERT INTO registration_periods (academic_year, year_level, semester_in_year, max_credit_load, is_active) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssii", $academic_year, $year_level, $semester_in_year, $max_credit_load, $is_active);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success'] = "Registration period added.";
  } else {
    $_SESSION['error'] = "All fields are required.";
  }
  header("Location: admin_registration_settings.php");
  exit;
}

// Handle toggle active/inactive
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['toggle_active'], $_POST['period_id'])) {
  $period_id = (int)$_POST['period_id'];
  $result = $conn->query("SELECT is_active FROM registration_periods WHERE id = $period_id");
  $row = $result->fetch_assoc();
  $new_status = $row['is_active'] ? 0 : 1;
  $conn->query("UPDATE registration_periods SET is_active = $new_status WHERE id = $period_id");
  $_SESSION['success'] = "Registration period status updated.";
  header("Location: admin_registration_settings.php");
  exit;
}

// Handle delete
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_period'], $_POST['period_id'])) {
  $period_id = (int)$_POST['period_id'];
  $conn->query("DELETE FROM registration_periods WHERE id = $period_id");
  $_SESSION['success'] = "Registration period deleted.";
  header("Location: admin_registration_settings.php");
  exit;
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_registration_status'])) {
  // Only handle the registration status checkbox
  if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['error'] = "Invalid CSRF token. Please try again.";
    header("Location: admin_registration_settings.php");
    exit;
  }
  $registration_open_value = isset($_POST['registration_open']) ? '1' : '0';
  if (update_setting('registration_open', $registration_open_value, $conn)) {
    $_SESSION['success'] = "Registration status updated successfully.";
  } else {
    $_SESSION['error'] = "Failed to update registration status.";
  }
  header("Location: admin_registration_settings.php");
  exit;
}

// Fetch current settings for display
$registration_open = get_setting('registration_open', '0', $conn) === '1';
$current_academic_year = get_setting('current_registration_academic_year', date('Y') . '/' . (date('Y') + 1), $conn);
$current_semester = get_setting('current_registration_semester', 'Year I, Semester I', $conn);
$max_credit_load_regular = (int)get_setting('max_credit_load_regular', '21', $conn);

// Semester options
$semester_options = [
  "Year I, Semester I",
  "Year I, Semester II",
  "Year II, Semester I",
  "Year II, Semester II",
  "Year III, Semester I",
  "Year III, Semester II",
  "Year IV, Semester I",
  "Year IV, Semester II",
  "Year V, Semester I",
  "Year V, Semester II"
];

// Path to header and footer are ../ as this file is in admin/
include 'header.php'; // Include header
?>

<!--
    IMPORTANT: Embedding such a large CSS block directly into a PHP file is generally not recommended
    for performance and maintainability. It's better to link to an external style.css file.
    This is done here as per specific request.
-->
<style>
  /* === Paste your ENTIRE style.css content here === */
  /* === This is the main CSS file for the AASTU website === */
  /* === Google Fonts === */
  @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Open+Sans:wght@400;600&display=swap");

  /* === CSS Variables === */
  :root {
    --primary-color: #0a2351;
    /* A deeper, more professional blue */
    --secondary-color: #f0f4f8;
    /* Light background grey/blue */
    --accent-color: #dc143c;
    /* Crimson accent */
    --text-dark: #333333;
    --text-light: #f8f9fa;
    --text-muted: #6c757d;
    --border-color: #dee2e6;
    --shadow-light: rgba(0, 0, 0, 0.1);
    --shadow-medium: rgba(0, 0, 0, 0.15);

    --font-primary: "Poppins", sans-serif;
    --font-secondary: "Open Sans", sans-serif;

    --header-height: 70px;
    /* --footer-height: 250px; /* Approximate footer height, adjust if known */
  }

  /* === Base Reset & Defaults === */
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  html {
    font-size: 62.5%;
    /* 1rem = 10px */
    scroll-behavior: smooth;
    scroll-padding-top: var(--header-height);
    /* Offset for fixed header */
  }

  body {
    font-family: var(--font-secondary);
    font-size: 1.6rem;
    /* Default font size */
    line-height: 1.7;
    color: var(--text-dark);
    background-color: var(--secondary-color);
    /* Ensure pages have a light bg by default */
    display: flex;
    flex-direction: column;
    min-height: 100vh;
  }

  main {
    flex-grow: 1;
    /* Ensures main content pushes footer down */
  }


  a {
    text-decoration: none;
    color: var(--accent-color);
    transition: color 0.3s ease;
  }

  a:hover {
    color: darkred;
  }

  img {
    max-width: 100%;
    height: auto;
    display: block;
  }

  ul {
    list-style: none;
  }

  h1,
  h2,
  h3,
  h4,
  h5,
  h6 {
    font-family: var(--font-primary);
    font-weight: 600;
    color: var(--primary-color);
    line-height: 1.3;
    margin-bottom: 1rem;
  }

  h1 {
    font-size: 3rem;
  }

  /* Adjusted for admin pages */
  h2 {
    font-size: 2.4rem;
  }

  h3 {
    font-size: 2rem;
  }

  h4 {
    font-size: 1.8rem;
  }


  p {
    margin-bottom: 1.5rem;
    color: var(--text-muted);
    font-size: 1.6rem;
  }

  .container {
    /* General container, might be used by header/footer */
    max-width: 1200px;
    width: 90%;
    margin: 0 auto;
    padding: 0 15px;
  }

  /* === Specific Styles for this Admin Settings Page === */
  .admin-settings-section {
    padding: 4rem 0 6rem 0;
    /* Adjusted padding */
    background-color: var(--secondary-color);
  }

  .admin-settings-container {
    max-width: 850px;
    margin: 0 auto;
    background: #fff;
    padding: 3rem 4rem;
    /* Good padding for forms */
    border-radius: 8px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e0e4e9;
    /* Subtle border */
  }

  .admin-settings-container h1 {
    text-align: center;
    margin-bottom: 3rem;
    font-size: 3.1rem;
    /* Consistent admin title size */
  }

  .form-group {
    margin-bottom: 2.5rem;
    /* Good spacing between form elements */
  }

  .form-group label {
    display: block;
    margin-bottom: 0.8rem;
    font-weight: 600;
    font-size: 2.2rem;
    color: #0a2351;
  }

  .form-group p.description {
    font-size: 1.5rem;
    color: var(--text-muted);
    margin-top: 0.5rem;
    /* Space between input and description */
    margin-bottom: 0;
    line-height: 1.5;
  }

  .form-group input[type="text"],
  .form-group input[type="number"],
  .form-group select {
    width: 100%;
    padding: 1rem 1.2rem;
    border: 1px solid #cbd5e0;
    /* Consistent border from your main CSS */
    border-radius: 6px;
    /* Consistent radius */
    font-size: 1.7rem;
    font-family: var(--font-secondary);
    box-sizing: border-box;
    background-color: #fdfdfe;
    /* Light background for inputs */
    color: #2d3748;
    /* Darker text in inputs */
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
  }

  .form-group input[type="checkbox"] {
    transform: scale(1.6);
    margin-right: 10px;
    vertical-align: middle;
    cursor: pointer;
  }

  .form-group .checkbox-label {
    /* For text next to checkbox */
    font-weight: 500;
    /* Normal weight for checkbox text */
    font-size: 2.5rem;
    color: #0a2351;
    /* Primary color for checkbox text */
    vertical-align: middle;
    cursor: pointer;
  }

  .form-group input:focus,
  .form-group select:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(10, 35, 81, 0.15);
    outline: none;
  }

  .submit-button-container {
    text-align: center;
    margin-top: 3.5rem;
    /* More space before save button */
    padding-top: 2rem;
    border-top: 1px solid #e8edf3;
    /* Subtle separator */
  }

  /* CTA button styles (re-using from your main CSS) */
  .cta {
    display: inline-block;
    padding: 12px 35px;
    background-color: var(--accent-color);
    color: var(--text-light) !important;
    /* Ensure text is light */
    border: 2px solid var(--accent-color);
    border-radius: 50px;
    font-size: 1.6rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(220, 20, 60, 0.3);
    cursor: pointer;
    text-decoration: none;
    /* Remove underline if it's an <a> tag */
  }

  .cta:hover {
    background-color: darkred;
    border-color: darkred;
    color: var(--text-light) !important;
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(220, 20, 60, 0.4);
  }


  /* Message styles (copied from your style.css) */
  .message {
    padding: 1rem 1.5rem;
    margin: 0 auto 2rem auto;
    /* Centered, good margin */
    max-width: 810px;
    /* Align with form container width */
    border-radius: 5px;
    font-size: 1.4rem;
    border: 1px solid transparent;
    text-align: left;
  }

  .message.error {
    background-color: #f8d7da;
    color: #721c24;
    border-color: #f5c6cb;
  }

  .message.success {
    background-color: #d4edda;
    color: #155724;
    border-color: #c3e6cb;
  }

  /* === Header === (Copied from your provided style.css) */
  #header {
    position: fixed;
    /* Or sticky, depending on desired behavior */
    width: 100%;
    top: 0;
    left: 0;
    z-index: 1000;
    background-color: var(--primary-color);
    /* Solid color for admin header */
    /* backdrop-filter: blur(5px); Remove blur if background is solid */
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    height: var(--header-height);
    transition: background-color 0.3s ease, box-shadow 0.3s ease;
  }

  /* #header.scrolled can be removed if header is always solid for admin */

  #header .container {
    height: 100%;
  }

  #header .nav-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 100%;
  }

  #header .brand a {
    display: flex;
    align-items: center;
  }

  #header .brand img {
    /* Styles for the logo in header */
    height: 45px;
    width: 45px;
    /* Ensure it's square if it's a circular logo */
    border-radius: 50%;
    object-fit: cover;
    transition: transform 0.3s ease;
  }

  #header .brand img:hover {
    transform: scale(1.05);
  }

  #header .nav-list ul {
    display: flex;
    align-items: center;
  }

  #header .nav-list ul li {
    margin-left: 3rem;
  }

  #header .nav-list ul a {
    font-size: 1.6rem;
    font-weight: 500;
    color: var(--text-light);
    text-transform: uppercase;
    padding: 1rem 0;
    position: relative;
    letter-spacing: 0.5px;
  }

  #header .nav-list ul a::after {
    content: "";
    position: absolute;
    bottom: 0;
    left: 0;
    width: 0;
    height: 2px;
    background-color: var(--accent-color);
    transition: width 0.3s ease;
  }

  #header .nav-list ul li a:hover::after,
  #header .nav-list ul li a.active::after {
    width: 100%;
  }

  #header .nav-list ul li a:hover,
  #header .nav-list ul li a.active {
    color: var(--accent-color);
  }

  /* Hamburger Menu */
  #header .hamburger {
    display: none;
    /* Usually hidden on desktop admin views */
  }

  /* ... (rest of hamburger styles if needed for responsive admin header) ... */
  @media (max-width: 992px) {
    #header .hamburger {
      display: flex;
    }

    #header .nav-list ul {
      position: fixed;
      top: var(--header-height);
      left: -100%;
      width: 100%;
      height: calc(100vh - var(--header-height));
      background-color: var(--primary-color);
      flex-direction: column;
      justify-content: center;
      align-items: center;
      transition: left 0.4s ease-in-out;
      overflow-y: auto;
      padding-bottom: 3rem;
    }

    #header .nav-list ul.active {
      left: 0;
    }

    #header .nav-list ul li {
      margin: 1.5rem 0;
    }

    #header .nav-list ul a {
      font-size: 2rem;
      padding: 1rem 2rem;
    }

    #header .nav-list ul a::after {
      display: none;
    }
  }


  /* === Footer === (Copied from your provided style.css) */
  #footer {
    background-color: var(--primary-color);
    color: var(--text-light);
    padding: 4rem 0 2rem;
    /* Adjusted padding for a more compact admin footer */
    text-align: center;
    /* position: relative; Ensure it's not fixed if body has min-height: 100vh and main flex-grow: 1 */
    width: 100%;
    margin-top: auto;
    /* Pushes to bottom due to flex container (body) */
  }

  #footer .brand img {
    /* Styles for the logo in footer */
    height: 50px;
    /* Slightly larger for footer if desired */
    width: 50px;
    margin: 0 auto 2rem;
    border-radius: 50%;
    object-fit: cover;
  }

  #footer .social-icon {
    display: flex;
    justify-content: center;
    margin-bottom: 2rem;
    gap: 1.5rem;
  }

  #footer .social-item a {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    width: 40px;
    height: 40px;
    background-color: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    color: var(--text-light);
    font-size: 1.8rem;
    /* Smaller icons */
    transition: background-color 0.3s ease, transform 0.3s ease;
  }

  #footer .social-item a:hover {
    background-color: var(--accent-color);
    transform: scale(1.1);
  }

  #footer p {
    /* Copyright text */
    color: rgba(255, 255, 255, 0.7);
    font-size: 1.4rem;
    margin-bottom: 0;
  }


  /* Dashboard Styles (for context, registrar_dashboard screenshot) */
  .dashboard-section {
    /* This class is used in registrar_dashboard.php */
    padding: 4rem 0 6rem 0;
    /* Consistent padding */
    /* background-color: var(--secondary-color); Already set for body */
  }

  .dashboard-container {
    /* Used in registrar_dashboard.php */
    max-width: 1000px;
    /* Matches registrar_dashboard.php */
    margin: 0 auto;
    padding: 0 15px;
  }

  .dashboard-welcome {
    /* Used in registrar_dashboard.php */
    background-color: #fff;
    padding: 2.5rem 3rem;
    border-radius: 8px;
    box-shadow: 0 3px 15px rgba(0, 0, 0, 0.07);
    margin-bottom: 3rem;
    text-align: center;
    /* As per registrar_dashboard screenshot */
  }

  .dashboard-welcome h2 {
    /* As per registrar_dashboard screenshot */
    color: var(--primary-color);
    margin-bottom: 0.5rem;
    font-size: 2.4rem;
    /* Match screenshot */
  }

  .dashboard-welcome p {
    /* As per registrar_dashboard screenshot */
    font-size: 1.6rem;
    color: var(--text-muted);
  }

  .dashboard-grid {
    /* Used in registrar_dashboard.php */
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    /* 3 cards per row on wider screens */
    gap: 3rem;
    /* More gap like screenshot */
  }

  .dashboard-card {
    /* Used in registrar_dashboard.php */
    background-color: #fff;
    padding: 3rem;
    /* More padding like screenshot */
    border-radius: 8px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    /* Slightly more pronounced shadow */
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    display: flex;
    flex-direction: column;
  }

  .dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
  }

  .dashboard-card i {
    /* For FontAwesome icons */
    font-size: 3.5rem;
    /* Adjust to match screenshot icon size */
    color: var(--accent-color);
    margin-bottom: 1.5rem;
  }

  .dashboard-card h3 {
    /* Card titles */
    color: var(--primary-color);
    margin-bottom: 1rem;
    font-size: 2rem;
    /* Match screenshot */
  }

  .dashboard-card p {
    /* Card descriptions */
    color: var(--text-muted);
    font-size: 1.5rem;
    /* Match screenshot */
    margin-bottom: 2rem;
    flex-grow: 1;
    /* Pushes button to bottom */
    line-height: 1.6;
  }

  .dashboard-card .cta {
    /* Buttons in cards */
    margin-top: auto;
    /* Pushes button to bottom */
    font-size: 1.5rem;
    padding: 10px 25px;
    border-radius: 5px;
    /* Buttons in cards are less rounded */
    background-color: var(--accent-color);
    /* Ensure CTA styles apply */
    color: white !important;
    border: 2px solid var(--accent-color);
  }

  .dashboard-card .cta:hover {
    background-color: darkred;
    border-color: darkred;
  }


  /* Admin Table Styles (for User Management, Course Management) */
  .list-section {
    /* Used for admin_manage_users.php, admin_manage_courses.php */
    padding: 4rem 0 6rem 0;
  }

  .list-container {
    /* Used for admin_manage_users.php, admin_manage_courses.php */
    max-width: 1100px;
    /* Appropriate for tables */
    margin: 0 auto;
    background: #fff;
    padding: 3rem;
    /* Good padding */
    border-radius: 8px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e0e4e9;
  }

  .list-container h1 {
    /* Page titles like "User Management" */
    text-align: center;
    margin-bottom: 2.5rem;
    font-size: 2.6rem;
  }

  .list-actions {
    /* Container for "Add New User/Course" */
    margin-bottom: 2rem;
    text-align: right;
  }

  .list-actions .cta {
    /* "Add New" button */
    font-size: 1.5rem;
    padding: 10px 20px;
    /* Slightly smaller than main CTA */
    border-radius: 5px;
  }

  .admin-table {
    /* Generic class for tables on these pages */
    width: 100%;
    border-collapse: collapse;
    margin-top: 1.5rem;
    font-size: 1.4rem;
  }

  .admin-table th,
  .admin-table td {
    padding: 12px 15px;
    /* Good padding for table cells */
    text-align: left;
    border-bottom: 1px solid #e8edf3;
    vertical-align: middle;
  }

  .admin-table th {
    background-color: #f8f9fc;
    /* Light grey header */
    font-weight: 600;
    color: #495057;
    /* Darker text for headers */
    text-transform: uppercase;
    /* Uppercase headers like screenshot */
    font-size: 1.3rem;
    /* Slightly smaller for headers */
    letter-spacing: 0.5px;
  }

  .admin-table tbody tr:hover td {
    background-color: #fdfdfe;
    /* Subtle hover */
  }

  .admin-table td .cta-small {
    /* For Edit, Delete, Manage Prereq buttons */
    padding: 6px 12px;
    font-size: 1.3rem;
    margin: 2px;
    /* Small margin around buttons */
    border-radius: 4px;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    border: 1px solid transparent;
    color: white !important;
    /* Default to white text */
    cursor: pointer;
  }

  .admin-table .cta-edit {
    background-color: #ffc107;
    border-color: #ffc107;
    color: #212529 !important;
  }

  /* Yellow for Edit */
  .admin-table .cta-edit:hover {
    background-color: #e0a800;
    border-color: #d39e00;
  }

  .admin-table .cta-delete {
    background-color: #dc3545;
    border-color: #dc3545;
  }

  /* Red for Delete */
  .admin-table .cta-delete:hover {
    background-color: #c82333;
    border-color: #bd2130;
  }

  .admin-table .cta-manage {
    background-color: #17a2b8;
    border-color: #17a2b8;
  }

  /* Info blue for Manage */
  .admin-table .cta-manage:hover {
    background-color: #138496;
    border-color: #117a8b;
  }

  .admin-table .status-active {
    color: #28a745;
    font-weight: bold;
  }

  .admin-table .status-inactive {
    color: #dc3545;
    font-weight: bold;
  }

  .no-results {
    text-align: center;
    padding: 3rem;
    font-size: 1.6rem;
    color: var(--text-muted);
  }

  /* Responsive Table for Admin lists (from your style.css) */
  @media (max-width: 992px) {
    .admin-table thead {
      display: none;
    }

    .admin-table tr {
      display: block;
      margin-bottom: 1.5rem;
      border: 1px solid #e0e4e9;
      border-radius: 6px;
      background-color: #fff;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .admin-table td {
      display: block;
      text-align: right;
      padding-left: 45% !important;
      /* Ensure high specificity */
      position: relative;
      border-bottom: 1px dotted #f0f0f0;
    }

    .admin-table td:last-child {
      border-bottom: none;
    }

    .admin-table td::before {
      content: attr(data-label);
      position: absolute;
      left: 15px;
      /* Adjust padding */
      width: calc(45% - 30px);
      padding-right: 10px;
      white-space: nowrap;
      text-align: left;
      font-weight: 600;
      color: #555;
    }

    .admin-table td[data-label="Actions"],
    .admin-table td[data-label="Status"] {
      text-align: center;
    }

    .admin-table td[data-label="Actions"]::before,
    .admin-table td[data-label="Status"]::before {
      display: none;
    }
  }
</style>

<main>
  <section class="admin-settings-section">
    <div class="admin-settings-container">
      <h1>Registration Settings</h1>

      <?php if (isset($_SESSION['success'])): ?>
        <div class="message success"><?php echo htmlspecialchars($_SESSION['success']);
                                      unset($_SESSION['success']); ?></div>
      <?php endif; ?>
      <?php if (isset($_SESSION['error'])): ?>
        <div class="message error"><?php echo htmlspecialchars($_SESSION['error']);
                                    unset($_SESSION['error']); ?></div>
      <?php endif; ?>
      <!-- Registration Status Form -->
      <form action="admin_registration_settings.php" method="POST" style="margin-bottom:2rem;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group">
          <label for="registration_open" class="checkbox-label">
            <input type="checkbox" id="registration_open" name="registration_open" value="1" <?php echo $registration_open ? 'checked' : ''; ?>>
            <strong>Registration Status</strong>
          </label>
          <p class="description">Check this box to allow students to access the Student registration, Cost sharing and Course registration pages.</p>
        </div>
        <div class="submit-button-container">
          <button type="submit" name="save_registration_status" class="cta">Save</button>
        </div>
      </form>
      <!-- List of Registration Periods -->
      <h2>Active Registration Periods</h2>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Academic Year</th>
            <th>Year Level</th>
            <th>Semester</th>
            <th>Max Credit</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($periods as $period): ?>
            <tr>
              <td data-label="Academic Year"><?php echo htmlspecialchars($period['academic_year']); ?></td>
              <td data-label="Year Level"><?php echo htmlspecialchars($period['year_level']); ?></td>
              <td data-label="Semester"><?php echo htmlspecialchars($period['semester_in_year']); ?></td>
              <td data-label="Max Credit"><?php echo (int)$period['max_credit_load']; ?></td>
              <td data-label="Status">
                <?php echo $period['is_active'] ? '<span class="status-active">Active</span>' : '<span class="status-inactive">Inactive</span>'; ?>
              </td>
              <td data-label="Actions">
                <!-- Add edit/delete/toggle buttons as needed -->
                <form method="post" style="display:inline;">
                  <input type="hidden" name="period_id" value="<?php echo $period['id']; ?>">
                  <button type="submit" name="toggle_active" class="cta-small cta-edit">
                    <?php echo $period['is_active'] ? 'Deactivate' : 'Activate'; ?>
                  </button>
                </form>
                <form method="post" style="display:inline;" onsubmit="return confirm('Delete this period?');">
                  <input type="hidden" name="period_id" value="<?php echo $period['id']; ?>">
                  <button type="submit" name="delete_period" class="cta-small cta-delete">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- Add New Registration Period -->
      <h2 style="margin-top:2.5rem;">Add New Registration Period</h2>
      <form action="admin_registration_settings.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group">
          <label>Academic Year:</label>
          <input type="text" name="academic_year" required placeholder="e.g., 2024/2025">
        </div>
        <div class="form-group">
          <label>Year Level:</label>
          <select name="year_level" required>
            <option value="">Select Year</option>
            <option>Year I</option>
            <option>Year II</option>
            <option>Year III</option>
            <option>Year IV</option>
            <option>Year V</option>
          </select>
        </div>
        <div class="form-group">
          <label>Semester in Year:</label>
          <select name="semester_in_year" required>
            <option value="">Select Semester</option>
            <option>Semester I</option>
            <option>Semester II</option>
          </select>
        </div>
        <div class="form-group">
          <label>Max Credit Load:</label>
          <input type="number" name="max_credit_load" min="1" max="100" value="21" required>
        </div>
        <div class="form-group">
          <label>Status:</label>
          <select name="is_active">
            <option value="1">Active</option>
            <option value="0">Inactive</option>
          </select>
        </div>
        <div class="submit-button-container">
          <button type="submit" name="add_period" class="cta">Add Period</button>
        </div>
      </form>
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
      <div style="text-align: center; margin-top: 3rem;"><a href="registrar_dashboard.php" class="cta cta-outline">← Back to Dashboard</a></div>
      </form>
    </div>
  </section>
</main>

<?php
// Close connection if it was opened locally and not maintained by db_connect.php
if (isset($conn) && $conn instanceof mysqli && empty($GLOBALS['db_connection_persistent'])) { // Assuming $db_connection_persistent might be set in db_connect.php
  $conn->close();
}
include 'footer.php';
?>