<?php
session_start(); // Start session at the very beginning

require_once 'db_connect.php';

// Abstracted: Database connection is handled in db_connect.php
// $conn is expected to be defined and connected in db_connect.php
if ($conn->connect_error) {
  // In a real app, log this error and show a user-friendly message
  die("Connection failed: " . $conn->connect_error);
}
// Set character set for consistency
$conn->set_charset("utf8mb4");

// Fetch comments
$comments = [];
$comments_error = null;
$stmt_comments = $conn->prepare("SELECT name, comment, created_at FROM blog_comments ORDER BY created_at DESC LIMIT 10"); // Limit comments shown
if ($stmt_comments) {
  if ($stmt_comments->execute()) {
    $result_comments = $stmt_comments->get_result();
    while ($row = $result_comments->fetch_assoc()) {
      $comments[] = $row;
    }
    $result_comments->free();
  } else {
    $comments_error = "Error fetching comments: " . $stmt_comments->error;
    error_log($comments_error); // Log server-side
  }
  $stmt_comments->close();
} else {
  $comments_error = "Error preparing comments query: " . $conn->error;
  error_log($comments_error);
}
// Connection will be closed at the end or by footer.php if it handles it.
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="style.css"> <!-- Your main stylesheet -->
  <link rel="icon" type="image/png" href="./images/logo_icon.png" sizes="64x64" style="border-radius:50%;">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <title>AASTU Insights: News, Research & Campus Life - AASTU University Blog</title>

  <style>
    /* --- General Blog Page Enhancements --- */
    body {
      line-height: 1.7;
      /* Improved readability */
      color: #444;
    }

    .section-padding {
      padding: 60px 0;
    }

    .container {
      /* Assuming .container is defined in style.css for width and centering */
      max-width: 1200px;
      /* Or your preferred max-width */
      margin: 0 auto;
      padding: 0 15px;
    }

    /* --- Blog Hero Section --- */
    #blog-hero {
      min-height: 50vh;
      /* Or adjust as needed */
      position: relative;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
    }

    #blog-hero .elementor-background-video-container {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: 0;
      overflow: hidden;
    }

    #blog-hero .elementor-background-video-hosted {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    #blog-hero .elementor-background-overlay {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 30, 80, 0.6);
      /* Darker, bluish overlay for better text contrast */
      z-index: 1;
    }

    #blog-hero .hero.container {
      /* Ensure .hero.container is used if defined in style.css */
      position: relative;
      z-index: 2;
      color: #fff;
    }

    #blog-hero h1 {
      font-size: 4rem;
      /* Adjust as needed */
      margin-bottom: 0.5rem;
      font-weight: 700;
      text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
    }

    #blog-hero h1 span {
      /* For "Blog" */
      color: var(--primary-color, #00c6a9);
      /* Use your theme's primary color */
    }

    #blog-hero .hero-subtitle strong {
      /* For "AASTU" */
      font-size: 2.8rem;
      display: block;
      margin-top: -10px;
      /* Pull it closer to the main title */
      font-weight: 600;
    }

    #blog-hero .hero-tagline {
      font-size: 1.6rem;
      margin-top: 1rem;
      color: rgba(255, 255, 255, 0.85);
      font-weight: 300;
    }

    /* --- Blog Content Area (Main Content & Sidebar) --- */
    .blog-content .row {
      display: flex;
      flex-wrap: wrap;
      gap: 30px;
      /* Space between main content and sidebar */
    }

    .blog-left {
      flex: 1;
      /* Takes more space */
      min-width: 65%;
      /* Ensure it doesn't get too squished */
    }

    .blog-right {
      flex-basis: 300px;
      /* Fixed base width for sidebar */
      flex-grow: 0;
      /* Don't grow beyond flex-basis */
    }

    /* --- Single Blog Post Styling (blog-left) --- */
    .blog-post-main img {
      width: 100%;
      max-height: 450px;
      /* Limit image height */
      object-fit: cover;
      border-radius: 8px;
      margin-bottom: 25px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .blog-post-main .post-meta {
      font-size: 1.8rem;
      color: #777;
      margin-bottom: 15px;
    }

    .blog-post-main .post-meta span {
      margin-right: 15px;
    }

    .blog-post-main .post-meta .fa-solid {
      margin-right: 5px;
      color: var(--primary-color, #00c6a9);
    }

    .blog-post-main h2.post-title {
      font-size: 2.8rem;
      color: #2c3e50;
      margin-bottom: 20px;
      line-height: 1.3;
    }

    .blog-post-main p {
      margin-bottom: 1.5em;
      font-size: 1.7rem;
      color: #555;
    }

    .blog-post-main blockquote {
      border-left: 4px solid var(--primary-color, #00c6a9);
      padding-left: 20px;
      margin: 20px 0;
      font-style: italic;
      color: #666;
    }

    /* --- Comments Section Styling --- */
    .comments-section {
      margin-top: 40px;
      padding-top: 30px;
      border-top: 1px solid #e0e0e0;
    }

    .comments-section h3,
    .comment-box h3 {
      font-size: 2.4rem;
      color: #333;
      margin-bottom: 25px;
    }

    .comments-list .comment {
      background-color: #f9f9f9;
      padding: 15px;
      border-radius: 5px;
      margin-bottom: 15px;
      border-left: 3px solid var(--accent-color, #3498db);
      /* Use your theme's accent color */
    }

    .comments-list .comment-author {
      font-weight: bold;
      color: #2c3e50;
    }

    .comments-list .comment-date {
      font-size: 1em;
      color: #888;
      margin-left: 10px;
    }

    .comments-list .comment-text {
      margin-top: 8px;
      line-height: 1.6;
      color: #444;
    }

    .comment-box .comment-form input[type="text"],
    .comment-box .comment-form input[type="email"],
    .comment-box .comment-form textarea {
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border: 1px solid #ccc;
      border-radius: 4px;
      font-size: 1.4rem;
      box-sizing: border-box;
    }

    .comment-box .comment-form textarea {
      resize: vertical;
      min-height: 100px;
    }

    .comment-box .comment-form button[type="submit"] {
      background-color: var(--primary-color, #00c6a9);
      color: white;
      padding: 12px 25px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 1rem;
      transition: background-color 0.3s ease;
    }

    .comment-box .comment-form button[type="submit"]:hover {
      background-color: var(--primary-dark-color, #009a83);
    }

    .no-comments {
      color: #777;
      font-style: italic;
    }

    /* --- Sidebar Styling (blog-right) --- */
    .blog-right .sidebar-widget {
      background-color: #f8f9fa;
      padding: 20px;
      border-radius: 5px;
      margin-bottom: 30px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .blog-right .sidebar-widget h3,
    .blog-right .sidebar-widget h4 {
      font-size: 2rem;
      color: #333;
      margin-top: 0;
      margin-bottom: 20px;
      border-bottom: 2px solid var(--primary-color, #00c6a9);
      padding-bottom: 10px;
    }

    .blog-right .category-list div,
    .blog-right .ejournal-links ul li {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px dashed #e0e0e0;
      font-size: 1.5rem;
    }

    .blog-right .category-list div:last-child,
    .blog-right .ejournal-links ul li:last-child {
      border-bottom: none;
    }

    .blog-right .category-list a,
    .blog-right .ejournal-links a {
      color: #0056b3;
      /* var(--link-color, #0056b3); */
      text-decoration: none;
      transition: color 0.3s ease;
    }

    .blog-right .category-list a:hover,
    .blog-right .ejournal-links a:hover {
      color: var(--primary-color, #00c6a9);
      text-decoration: underline;
    }

    .blog-right .category-list .category-count {
      background-color: #e9ecef;
      color: #495057;
      padding: 3px 8px;
      border-radius: 10px;
      font-size: 0.8em;
    }

    .blog-right .edu-digital-era-section {
      margin-top: 20px;
      /* Add some space if it's not the first widget */
    }

    .blog-right .edu-title {
      font-weight: 600;
      color: #2c3e50;
      margin-bottom: 15px;
      font-size: 1.1rem;
      line-height: 1.4;
    }

    .blog-right .edu-images {
      display: flex;
      gap: 10px;
      margin-bottom: 15px;
    }

    .blog-right .edu-images img {
      width: calc(50% - 5px);
      height: auto;
      border-radius: 4px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .blog-right .edu-highlight {
      text-align: center;
      font-size: 1.1rem;
      margin-bottom: 20px;
      color: #333;
    }

    .blog-right .edu-highlight span {
      color: var(--danger-color, red);
      /* Define --danger-color in your main CSS */
      font-weight: bold;
    }

    .blog-right .ejournal-links ul {
      list-style: none;
      padding: 0;
    }

    .blog-right .ejournal-links ul li a {
      display: block;
      /* Make the whole area clickable */
    }

    .blog-right .ejournal-links ul li .fa-solid {
      /* If you add icons to links */
      margin-right: 8px;
      color: var(--primary-color, #00c6a9);
    }


    /* --- Responsive Adjustments --- */
    @media (max-width: 991px) {

      /* Tablet */
      .blog-left {
        min-width: 100%;
        order: 1;
      }

      .blog-right {
        flex-basis: 100%;
        order: 2;
        margin-top: 30px;
      }

      #blog-hero h1 {
        font-size: 3rem;
      }

      #blog-hero .hero-subtitle strong {
        font-size: 2.2rem;
      }

      #blog-hero .hero-tagline {
        font-size: 1.3rem;
      }
    }

    @media (max-width: 768px) {

      /* Mobile */
      #blog-hero h1 {
        font-size: 2.5rem;
      }

      .blog-post-main h2.post-title {
        font-size: 1.8rem;
      }
    }
  </style>

</head>

<body>
  <!------------- Header (Assuming this is from your include or main structure) --------------->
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
            <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
            <li><a href="index.php" class="<?php echo ($current_page == 'index.php' ? 'active' : ''); ?>">Home</a></li>
            <li><a href="blog.php" class="<?php echo ($current_page == 'blog.php' ? 'active' : ''); ?>">Blog</a></li>
            <li><a href="course.php" class="<?php echo ($current_page == 'course.php' ? 'active' : ''); ?>">Courses</a></li>
            <li><a href="about.php" class="<?php echo ($current_page == 'about.php' ? 'active' : ''); ?>">About</a></li>
            <li><a href="contact.php" class="<?php echo ($current_page == 'contact.php' ? 'active' : ''); ?>">Contact</a></li>

            <?php if (isset($_SESSION['user_id'])): ?>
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
              <li><a href="login.php" class="<?php echo ($current_page == 'login.php' ? 'active' : ''); ?>">Login</a></li>
              <li><a href="register.php" class="<?php echo ($current_page == 'register.php' ? 'active' : ''); ?>">Register</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </nav>
    </div>
  </section>
  <!------------------ End Header ---------------->

  <!-------- Blog Hero Section  --------------->
  <section id="blog-hero">
    <div class="elementor-background-video-container">
      <video class="elementor-background-video-hosted elementor-html5-video" autoplay muted playsinline loop>
        <source src="./images/Blog - AASTU University.mp4" type="video/mp4">
      </video>
      <div class="elementor-background-overlay"></div>
    </div>
    <div class="hero container">
      <div>
        <h1>AASTU <span>Insights</span></h1>
        <p class="hero-subtitle"><strong>UNIVERSITY BLOG</strong></p>
        <p class="hero-tagline">News, Research, Campus Life, and Program Updates</p>
      </div>
    </div>
  </section>
  <!---------------- End Blog Hero Section  ------------------->

  <!-------------- Blog Page Content ---------------->
  <section class="blog-content section-padding">
    <div class="container">
      <div class="row">
        <article class="blog-left blog-post-main">
          <img src="./images/የአገልግሎት-ጥራት-የምስክር-ወረቀት.jpg" alt="AASTU Service Quality Certificate">
          <div class="post-meta">
            <span><i class="fa-solid fa-calendar-days"></i> October 26, 2023</span>
            <span><i class="fa-solid fa-user"></i> By AASTU Admin</span>
            <span><i class="fa-solid fa-tag"></i> University News</span>
          </div>
          <h2 class="post-title">AASTU's Commitment to Excellence: Programs and Innovations for 2025</h2>
          <p>At Addis Ababa Science and Technology University (AASTU), we believe in the transformative power of innovation to uplift societies and drive economic growth. As Ethiopia's premier institution dedicated to science and technology education, AASTU is unwavering in its commitment to cultivating a dynamic learning ecosystem that champions critical thinking, creativity, and the relentless pursuit of knowledge.</p>

          <h3>A Hub of Innovation</h3>
          <p>Our university transcends traditional learning; it's a vibrant nexus of innovation where students, esteemed faculty, and dedicated researchers converge to tackle the most pressing challenges of our era. Boasting state-of-the-art facilities, including advanced laboratories and a comprehensive digital library, AASTU provides the essential resources for pioneering research and development.</p>

          <h3>Diverse and Dynamic Community</h3>
          <p>We take immense pride in our diverse and energetic community, comprising over 12,000 students and 800 faculty members hailing from varied backgrounds and disciplines. This rich diversity is a cornerstone of our innovative ethos, fostering a fertile ground for the cross-pollination of ideas and the development of holistic, impactful solutions.</p>

          <blockquote>"Innovation distinguishes between a leader and a follower. At AASTU, we are dedicated to nurturing the leaders of tomorrow."</blockquote>

          <h3>Future-Ready Academic Programs</h3>
          <p>AASTU's academic offerings are meticulously designed to arm students with the indispensable skills required in the globalized economy. Our comprehensive undergraduate and postgraduate programs span across critical fields such as engineering, applied sciences, and technology management, meticulously preparing graduates to spearhead innovation and lead with confidence.</p>

          <h3>Looking Ahead</h3>
          <p>As we cast our gaze towards the future, AASTU remains steadfast in its dedication to achieving excellence in teaching, research, and innovation. We are committed to producing highly competent graduates who will not only contribute significantly to Ethiopia's technological advancement but also emerge as influential leaders, both locally and on the global stage.</p>
          <p>Join us at AASTU as we continue to push the boundaries of what's possible and collectively shape a brighter future through the synergistic power of cutting-edge education and relentless innovation.</p>


          <aside class="blog-right">
            <div class="sidebar-widget">
              <h4 class="edu-title">Challenges & Opportunities for Education in Ethiopia's Digital Era</h4>
              <div class="edu-images">
                <img src="./images/Picture 1.jpg" alt="Students using technology in Ethiopia">
                <img src="./images/Picture 2.jpg" alt="Digital learning environment">
              </div>
            </div>

            <!-- MoU of AASTU Section -->
            <section id="mou-section" class="section-padding" style="padding-top: 0;">
              <h2 style="font-style: italic; font-family: 'Times New Roman', serif; font-size: 2.8rem; text-decoration: underline; text-decoration-color: #AE8A2F; text-align:center; margin-bottom:2.5rem;">
                MoU of AASTU
              </h2>
              <div class="mou-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
                <div class="mou-card" style="background: #fff; border-radius: 10px; box-shadow: 0 4px 16px rgba(10,35,81,0.08); padding: 2rem; text-align: center; display: flex; flex-direction: column; align-items: center;">
                  <h3 style="font-family: 'Times New Roman', serif; font-size: 2.2rem; font-style: italic; color: #0a2351; margin-bottom: 1rem;">MoU with Huawei</h3>
                  <a href="#"><img src="https://www.aastu.edu.et/wp-content/uploads/2025/04/p2-1.jpg" alt="MoU with Huawei" style="width: 100%; max-width: 180px; border-radius: 8px; margin-bottom: 1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06);"></a>
                  <p style="font-family: 'Times New Roman', serif; color: #333; font-size: 1.7rem;">MoU signed with Huawei for ICT collaboration focusing on digital infrastructure, research, and student training.</p>
                </div>
                <div class="mou-card" style="background: #fff; border-radius: 10px; box-shadow: 0 4px 16px rgba(10,35,81,0.08); padding: 2rem; text-align: center; display: flex; flex-direction: column; align-items: center;">
                  <h3 style="font-family: 'Times New Roman', serif; font-size: 2.2rem; font-style: italic; color: #0a2351; margin-bottom: 1rem;">MoU with Cyber-Zeb Consulting</h3>
                  <a href="#"><img src="https://www.aastu.edu.et/wp-content/uploads/2025/04/p2.jpg" alt="MoU with Cyber-Zeb Consulting" style="width: 100%; max-width: 180px; border-radius: 8px; margin-bottom: 1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06);"></a>
                  <p style="font-family: 'Times New Roman', serif; color: #333; font-size: 1.7rem;">MoU Signed with Cyber-Zeb Consulting for Cybersecurity Capacity Building and Technology Transfer.</p>
                </div>
                <div class="mou-card" style="background: #fff; border-radius: 10px; box-shadow: 0 4px 16px rgba(10,35,81,0.08); padding: 2rem; text-align: center; display: flex; flex-direction: column; align-items: center;">
                  <h3 style="font-family: 'Times New Roman', serif; font-size: 2.2rem; font-style: italic; color: #0a2351; margin-bottom: 1rem;">MoU with Ethiopian Mineral Corporation</h3>
                  <a href="#"><img src="https://www.aastu.edu.et/wp-content/uploads/2025/04/mou.jpg" alt="MoU with Ethiopian Mineral Corporation" style="width: 100%; max-width: 180px; border-radius: 8px; margin-bottom: 1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06);"></a>
                  <p style="font-family: 'Times New Roman', serif; color: #333; font-size: 1.7rem;">MoU Signed with Ethiopian Mineral Corporation for Joint Research and Mineral Resource Development.</p>
                </div>
                <div class="mou-card" style="background: #fff; border-radius: 10px; box-shadow: 0 4px 16px rgba(10,35,81,0.08); padding: 2rem; text-align: center; display: flex; flex-direction: column; align-items: center;">
                  <h3 style="font-family: 'Times New Roman', serif; font-size: 2.2rem; font-style: italic; color: #0a2351; margin-bottom: 1rem;">MoU with UESTC (University of Electronic Science and Technology of China)</h3>
                  <a href="#"><img src="https://www.aastu.edu.et/wp-content/uploads/2025/04/p1.jpg" alt="MoU with UESTC (University of Electronic Science and Technology of China)" style="width: 100%; max-width: 180px; border-radius: 8px; margin-bottom: 1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06);"></a>
                  <p style="font-family: 'Times New Roman', serif; color: #333; font-size: 1.7rem;">MoU Signed with UESTC to Strengthen Academic Cooperation and Joint Research Initiatives.</p>
                </div>
              </div>
              <div style="text-align: center; margin-top: 20px;">
                <a href="#" class="read-more" style="color: #fff; background-color: #11284D; padding: 10px 28px; text-decoration: none; border-radius: 4px; font-size: 1.1rem; font-family: 'Times New Roman', serif; transition: background 0.3s;">Read More</a>
              </div>
            </section>

            <div class="sidebar-widget">
              <h4>E-Journal Access</h4>
              <div class="ejournal-links">
                <ul>
                  <li><a href="https://www.emerald.com/insight/" target="_blank" rel="noopener"><i class="fa-solid fa-link"></i> Emerald Insight</a></li>
                  <li><a href="https://link.springer.com/" target="_blank" rel="noopener"><i class="fa-solid fa-link"></i> SpringerLink</a></li>
                  <li><a href="https://heinonline.org/HOL/Welcome" target="_blank" rel="noopener"><i class="fa-solid fa-link"></i> HeinOnline</a></li>
                  <li><a href="https://ieeexplore.ieee.org/Xplore/home.jsp" target="_blank" rel="noopener"><i class="fa-solid fa-link"></i> IEEE Xplore</a></li>
                  <li><a href="http://www.tandfonline.com/" target="_blank" rel="noopener"><i class="fa-solid fa-link"></i> Taylor & Francis Online</a></li>
                  <li><a href="https://onlinelibrary.wiley.com/" target="_blank" rel="noopener"><i class="fa-solid fa-link"></i> Wiley Online Library</a></li>
                  <li><a href="https://www.scopus.com/search/form.uri?display=basic" target="_blank" rel="noopener"><i class="fa-solid fa-link"></i> Scopus</a></li>
                </ul>
              </div>
            </div>
          </aside>
        </article>

        <!-- Comments Section -->
        <section class="comments-section">
          <h3>Join the Conversation (<?php echo count($comments); ?>)</h3>
          <?php if ($comments_error): ?>
            <p class="no-comments error-message"><?php echo htmlspecialchars($comments_error); ?> Could not load comments at this time.</p>
          <?php elseif (!empty($comments)): ?>
            <div class="comments-list">
              <?php foreach ($comments as $comment): ?>
                <div class="comment">
                  <strong class="comment-author"><?php echo htmlspecialchars($comment['name']); ?></strong>
                  <span class="comment-date"><?php echo date("F j, Y, g:i a", strtotime($comment['created_at'])); ?></span>
                  <p class="comment-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="no-comments">Be the first to share your thoughts!</p>
          <?php endif; ?>

          <div class="comment-box">
            <h3>Leave a Comment</h3>
            <form class="comment-form" action="comment_process.php" method="POST">
              <input type="text" name="commenter_name" placeholder="Your Name (Required)" required>
              <input type="email" name="commenter_email" placeholder="Your Email (Required, not published)" required>
              <textarea rows="5" name="comment_text" placeholder="Your insightful comment... (Required)" required></textarea>
              <button type="submit">Post Comment</button>
            </form>
          </div>
        </section>
      </div>
    </div>
  </section>
  <!-------------- End Blog Page Content ---------------->

  <!--------------------- Footer------------------------->
  <footer id="footer">
    <div class="footer container">
      <div class="brand"><img src="./images/logo2.png" alt="AASTU University Logo"></div>
      <div class="social-icon">
        <div class="social-item"><a href="https://www.facebook.com/aastuethiopia" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a></div>
        <div class="social-item"><a href="https://www.instagram.com/aastuethiopia" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a></div>
        <div class="social-item"><a href="https://twitter.com/aastuethiopia" target="_blank" rel="noopener" aria-label="Twitter / X"><i class="fab fa-x-twitter"></i></a></div>
        <div class="social-item"><a href="https://www.linkedin.com/school/aastuethiopia" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a></div>
        <div class="social-item"><a href="https://www.youtube.com/@aastuethiopia" target="_blank" rel="noopener" aria-label="YouTube"><i class="fab fa-youtube"></i></a></div>
      </div>
      <p>Copyright © <?php echo date("Y"); ?> AASTU University. All rights reserved</p>
    </div>
  </footer>
  <!---------------- End Footer ------------------->

  <script src="./app.js"></script>
  <?php
  if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
  }
  ?>
</body>

</html>