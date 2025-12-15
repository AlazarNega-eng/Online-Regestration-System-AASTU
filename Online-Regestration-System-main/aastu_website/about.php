<?php session_start(); // Start session at the very beginning 
$page_title = 'About AASTU University';
include 'header.php';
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
  <title>About AASTU University</title>
</head>

<body>
  <!-------- About Hero Section  --------------->
  <section id="about-hero" class="hero-section">
    <div class="hero-background">
      <img src="./images/Graduation Hall.jpg" alt="AASTU Campus or Graduation Scene">
    </div>
    <div class="hero container">
      <div>
        <h1>About <span>AASTU</span></h1>
        <a href="#about-content" type="button" class="cta">Explore Our Story</a>
      </div>
    </div>
  </section>
  <!---------------- End About Hero Section  ------------------->

  <!---------------- About Content Section ------------------------>
  <section id="about-content" class="section-padding">
    <div class="about container">
      <div class="about-top">
        <h2 class="section-title">Our <span>University</span></h2>
        <p>Addis Ababa Science and Technology University (AASTU) is Ethiopia's premier institution for science and technology education, dedicated to excellence in teaching, research, and innovation.</p>
      </div>
      <div class="about-bottom">
        <div class="about-item">
          <i class="fas fa-history fa-2x" style="color: var(--accent-color); margin-bottom: 1rem;"></i>
          <h3>History & Mission</h3>
          <p>Established in 2011 with the vision of becoming a center of excellence in Africa. Our mission is to produce competent graduates who contribute to Ethiopia's technological advancement through quality education and research.</p>
        </div>
        <div class="about-item">
          <i class="fas fa-university fa-2x" style="color: var(--accent-color); margin-bottom: 1rem;"></i>
          <h3>Campus & Facilities</h3>
          <p>Our modern Tulu Dimtu campus features state-of-the-art labs, a digital library, comfortable accommodations, and specialized research centers, providing an ideal environment for learning and innovation.</p>
        </div>
        <div class="about-item">
          <i class="fas fa-sitemap fa-2x" style="color: var(--accent-color); margin-bottom: 1rem;"></i>
          <h3>Leadership & Governance</h3>
          <p>Governed by a board of trustees and led by President Dr. Dereje Engida. Our structure includes six colleges focusing on engineering, applied sciences, and technology management.</p>
        </div>
      </div>
    </div>
  </section>
  <!--------------------- End About Content Section ----------------->

  <!--------------- Statistics Section ------------------->
  <section id="stats" class="section-padding">
    <div class="stats container">
      <div class="stats-header">
        <h2 class="section-title">AASTU <span>By Numbers</span></h2>
      </div>
      <div class="all-stats">
        <div class="stat-item">
          <h1 class="count" data-target="12000">0</h1>
          <p>Students Enrolled</p>
        </div>
        <div class="stat-item">
          <h1 class="count" data-target="800">0</h1>
          <p>Faculty Members</p>
        </div>
        <div class="stat-item">
          <h1 class="count" data-target="25">0</h1>
          <p>Undergraduate Programs</p>
        </div>
        <div class="stat-item">
          <h1 class="count" data-target="15">0</h1>
          <p>Postgraduate Programs</p>
        </div>
      </div>
      <script>
        // Helper to check if element is in viewport
        function isInViewport(el) {
          const rect = el.getBoundingClientRect();
          return (
            rect.top < window.innerHeight && rect.bottom > 0
          );
        }

        // Animate count for a single counter
        function animateCounter(counter, speed) {
          const target = +counter.getAttribute('data-target');
          let count = +counter.innerText.replace(/\D/g, '');
          let increment = Math.ceil(target / speed);

          function updateCount() {
            count += increment;
            if (count > target) count = target;
            counter.innerText = count.toLocaleString() + (target >= 1000 ? '+' : (target > 20 ? '+' : ''));
            if (count < target) {
              counter._counting = true;
              setTimeout(updateCount, 30);
            } else {
              counter.innerText = target.toLocaleString() + (target >= 1000 ? '+' : (target > 20 ? '+' : ''));
              counter._counting = false;
            }
          }
          updateCount();
        }

        // Reset counter to 0
        function resetCounter(counter) {
          counter.innerText = '0';
          counter._counting = false;
        }

        document.addEventListener('DOMContentLoaded', function () {
          const counters = document.querySelectorAll('.count');
          const speed = 120; // Slower speed

          function handleScroll() {
            counters.forEach(counter => {
              if (isInViewport(counter)) {
                if (!counter._counting && counter.innerText === '0') {
                  animateCounter(counter, speed);
                }
              } else {
                if (counter.innerText !== '0') {
                  resetCounter(counter);
                }
              }
            });
          }

          window.addEventListener('scroll', handleScroll);
          // Also trigger on load in case already in view
          handleScroll();
        });
      </script>
    </div>
  </section>
  <!---------------- End Statistics Section ------------------>

  <!--------------------- Footer ------------------------->
  <footer id="footer">
    <div class="footer container">
      <div class="brand"><img src="./images/logo2.png" alt="AASTU University Logo"></div>
      <div class="social-icon">
        <div class="social-item"><a href="https://www.facebook.com/aastuethiopia" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a></div>
        <div class="social-item"><a href="https://www.instagram.com/aastuethiopia" aria-label="Instagram"><i class="fab fa-instagram"></i></a></div>
        <div class="social-item"><a href="https://twitter.com/aastuethiopia" aria-label="Twitter / X"><i class="fab fa-x-twitter"></i></a></div>
        <div class="social-item"><a href="https://www.linkedin.com/school/aastuethiopia" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a></div>
        <div class="social-item"><a href="https://www.youtube.com/@aastuethiopia" aria-label="YouTube"><i class="fab fa-youtube"></i></a></div>
      </div>
      <p>Copyright © 2025 AASTU University. All rights reserved</p>
    </div>
  </footer>
  <!---------------- End Footer ------------------->

  <script src="./app.js"></script>
</body>

</html>