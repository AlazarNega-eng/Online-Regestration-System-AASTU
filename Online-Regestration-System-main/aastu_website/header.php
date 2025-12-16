<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']); // Get current page name for active links
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="style.css">
  <!-- Standardized circular favicon for all pages -->
  <link rel="icon" type="image/png" href="./images/logo_icon.png" sizes="64x64" style="border-radius:50%;">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <!-- Dynamically set the title -->
  <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'AASTU University'; ?></title>
  <!-- Add any page-specific CSS links here if needed -->
</head>

<body>
  <!------------- Header --------------->
  <section id="header">
    <div class="header container">
      <nav class="nav-bar">
        <div class="brand">
          <a href="index.php">
            <img src="./images/logo2.png" alt="AASTU University Logo">
          </a>
        </div>
        <div class="nav-list">
          <div class="hamburger">
            <div class="bar"></div>
          </div>
          <ul>
            <!-- Main Nav Links -->
            <li><a href="index.php" class="<?php echo ($current_page == 'index.php' ? 'active' : ''); ?>">Home</a></li>
            <li><a href="blog.php" class="<?php echo ($current_page == 'blog.php' ? 'active' : ''); ?>">Blog</a></li>
            <li><a href="course.php" class="<?php echo ($current_page == 'course.php' ? 'active' : ''); ?>">Courses</a></li>
            <li><a href="about.php" class="<?php echo ($current_page == 'about.php' ? 'active' : ''); ?>">About</a></li>
            <li><a href="contact.php" class="<?php echo ($current_page == 'contact.php' ? 'active' : ''); ?>">Contact</a></li>

            <!-- Dynamic Login/Logout/Dashboard Links -->
            <?php if (isset($_SESSION['user_id'])): ?>
              <!-- Logged In User -->
              <?php
              $dashboard_link = 'dashboard.php';
              if (isset($_SESSION['role'])) {
                if ($_SESSION['role'] === 'dept_head') {
                  $dashboard_link = 'dept_dashboard.php';
                } elseif ($_SESSION['role'] === 'registrar') {
                  $dashboard_link = 'registrar_dashboard.php';
                } elseif ($_SESSION['role'] === 'staff') {
                  $dashboard_link = 'staff_dashboard.php';
                }
              }
              ?>
              <li><a href="<?php echo $dashboard_link; ?>" class="<?php echo ($current_page == $dashboard_link ? 'active' : ''); ?>">Dashboard</a></li>
              <li style="margin-left: auto; display: flex; align-items: center;">
                <span style="color: #eee; padding: 1rem 0; font-size: 1.6rem; margin-right: 1.5rem;">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="logout.php" style="padding-left: 1rem;">Logout</a>
              </li>
            <?php else: ?>
              <!-- Logged Out User -->
              <li><a href="login.php" class="<?php echo ($current_page == 'login.php' ? 'active' : ''); ?>">Login</a></li>
              <li><a href="register.php" class="<?php echo ($current_page == 'register.php' ? 'active' : ''); ?>">Register</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </nav>
    </div>
  </section>
  <!------------------ End Header ---------------->

  <!-- Start of Main Content Area -->
  <main>
    <!-- Add loading overlay -->
    <div class="loading-overlay" id="loadingOverlay">
      <div class="loader"></div>
      <div class="loading-text">Loading...</div>
    </div>

    <script>
      // Show loading overlay
      function showLoading(message = 'Loading...') {
        const overlay = document.getElementById('loadingOverlay');
        const loadingText = overlay.querySelector('.loading-text');
        loadingText.textContent = message;
        overlay.style.display = 'flex';
        
        // Store the time when loading started
        overlay.dataset.startTime = Date.now();
      }

      // Hide loading overlay
      function hideLoading() {
        const overlay = document.getElementById('loadingOverlay');
        const startTime = parseInt(overlay.dataset.startTime) || 0;
        const elapsedTime = Date.now() - startTime;
        const minimumDisplayTime = 500; // Minimum display time in milliseconds (0.5 seconds)
        
        // If the loading was shown for less than the minimum time, wait before hiding
        if (elapsedTime < minimumDisplayTime) {
          setTimeout(() => {
            overlay.style.display = 'none';
          }, minimumDisplayTime - elapsedTime);
        } else {
          overlay.style.display = 'none';
        }
      }

      // Add loading state to all forms
      document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
          form.addEventListener('submit', function() {
            this.classList.add('loading');
            const submitButton = this.querySelector('button[type="submit"]');
            if (submitButton) {
              submitButton.classList.add('loading');
            }
            showLoading('Processing...');
          });
        });

        // Add loading state to all links except those with no-loading class
        const links = document.querySelectorAll('a:not([target="_blank"]):not(.no-loading)');
        links.forEach(link => {
          link.addEventListener('click', function(e) {
            const href = this.getAttribute('href') || '';

            // Do NOT show loading for in-page anchors or JS pseudo-links
            if (
              href.startsWith('#') ||                    // same-page section links
              href.toLowerCase().startsWith('javascript:') // javascript:void(0) etc.
            ) {
              return;
            }

            showLoading('Loading page...');
          });
        });
      });

      // Handle browser back/forward navigation
      window.addEventListener('pageshow', function(event) {
        // Hide loading when page is shown (including back/forward navigation)
        hideLoading();
      });

      window.addEventListener('popstate', function(event) {
        // Hide loading when browser history changes
        hideLoading();
      });

      // Show loading on page load
      window.addEventListener('load', function() {
        hideLoading();
      });

      // Handle page unload
      window.addEventListener('beforeunload', function() {
        hideLoading();
      });
    </script>
  </main>
</body>
</html>