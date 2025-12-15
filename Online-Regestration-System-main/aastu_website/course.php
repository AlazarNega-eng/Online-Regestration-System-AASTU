<?php session_start(); // Start session at the very beginning 
$page_title = 'AASTU Courses';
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
  <title>AASTU University - Courses & Programs</title>
</head>

<body>
  <!-------- Course Hero Section  --------------->
  <section id="course-hero" class="hero-section" style="min-height: 50vh;">
    <div class="hero-background">
      <img src="./images/Graduation Hall.jpg" alt="Students in a lecture hall or studying">
    </div>
    <div class="hero container">
      <div>
        <h1>Our Academic <span>Programs</span></h1>
        <p style="font-size: 1.8rem; margin-top: 1rem; color: rgba(255,255,255,0.8);">Explore Bachelor's and Postgraduate Degrees</p>
        <a href="#services" type="button" class="cta">View Program Areas</a>
      </div>
    </div>
  </section>
  <!---------------- End Course Hero Section  ------------------->

  <!-------------- Courses / Programs Section ----------------->
  <section id="services" class="section-padding">
    <div class="services container">
      <div class="service-top">
        <h2 class="section-title">Programs <span>W</span>e Offer</h2>
        <p style="text-align: center; max-width: 700px; margin: -3rem auto 5rem;">AASTU provides a range of specialized programs at both undergraduate and postgraduate levels designed to foster innovation and expertise.</p>
      </div>
      <div class="service-bottom">
        <div class="service-item">
          <div class="icon">
            <i class="fas fa-cogs fa-3x" style="color: var(--primary-color);"></i>
          </div>
          <h2>Engineering Programs</h2>
          <h5>
            (Bachelor & Postgraduate) <br> Chemical Engineering <br> Civil Engineering <br>
            <span id="more-text" style="display: none;">
              Electrical and Computer Engineering<br> Mechanical Engineering<br> Environmental Engineering <br>
              Mining Engineering <br> Software Engineering <br> Electromechanical Engineering <br> Architecture
            </span>
          </h5>

          <a href="#services" class="cta" onclick="toggleRead(event)">Read more</a>

        </div>


        <div class="service-item">
          <div class="icon"><i class="fas fa-flask fa-3x" style="color: var(--primary-color);"></i></div>
          <h3>Applied Science & Technology</h3>
          <h5>
            (Bachelor & Postgraduate) <br>
            Biotechnology <br>
            Food Science and Applied Nutrition <br>
            <span id="more-applied-text" style="display: none;">
              Geology <br>
              Industrial Chemistry <br> 
              Applied Biology <br>
              Applied Physics <br>
              Applied Mathematics <br>          
             </span>
          </h5>

          <a href="#services" class="cta" onclick="toggleApplied(event)">Read more</a>
        </div>

      </div>
    </div>
    <div style="text-align: center; margin-top: 4rem;">
      <a href="contact.php" class="cta cta-outline">Inquire About Admissions</a> <!-- Link to contact.php -->
    </div>
    </div>
  </section>
  <!--------------------- End Courses Section ----------------->

  <!--------------- Facilities Section ------------------->
  <section id="projects" class="section-padding" style="background-color: var(--secondary-color);">
    <div class="projects container">
      <div class="projects-header">
        <h2 class="section-title">Our <span>Facilities</span></h2>
      </div>
      <div class="all-projects">
        <div class="project-item">
          <div class="project-info">
            <h3>Digital Library</h3>
            <p>Our fully equipped digital library features over 550 internet-connected desktops, granting students access to extensive online journals, databases, and academic resources for research and study.<br>
              Digital library is established using Caliber digital library software. Digital contents (over 37,000 eBooks) are organized, built and accessible for users via internet in the campus network. The library is also equipped with various e-Journals.
              The digital library has over 550 internet connected desktop computers facility open for walk-in service. The computer facility has huge advantage for students who has no personal laptops.
              For efficient student service, the library's computers are governed by a strict Library Computers User Policy and Guideline.
              You need a facility for ONLINE exam or training? The digital library utilizes its computers and space facilities for trainings, workshops, online exams and other related purposes—for both internal and external users.
            </p>
          </div>
          <div class="project-img"><img src="./images/library.png" alt="AASTU Digital Library interior with rows of computers"></div>
        </div>
        <div class="project-item">
          <div class="project-info">
            <h3>Laboratories & Research Centers</h3>
            <p>We house advanced, specialized laboratories and dedicated centers of excellence, such as the Nuclear Reactor Technology Center, enabling hands-on learning and cutting-edge research.<br>
              AASTU to support the learning, research and community service avails various services at its premises. ICT Directorate is in charge of managing the central ICT infrastructure, the databases, interfaces, portals and websites.
              The service delivery is organized into five categories:<br>

              Technology for Teaching and Learning
              ICT infrastructure and services
              Application system development and administration
              Training and consultancy
              Technical support and maintenance
              For efficient task execution, each part is discharged by specialized team Infrastructure:
              The University owns a campus LAN system with standardized datacenter, fiber backbone and horizontal cabling. Wi-Fi is also available to support mobility. Virtualized servers were also deployed to host available systems.
            </p>
          </div>
          <div class="project-img"><img src="./images/labratory.jpg" alt="Students working in a modern AASTU science laboratory"></div>
        </div>
        <div class="project-item">
          <div class="project-info">
            <h3>Student Accommodation</h3>
            <p>AASTU provides well-maintained dormitory accommodations, generally housing four students per room. These facilities offer a comfortable and secure living environment, often exceeding standards at other Ethiopian universities.<br>
              As part of its commitment to fostering a conducive environment for learning, AASTU have on-campus dormitory accommodations designed to meet the needs of its diverse student body. These dormitories
              serve as more than just living spaces; they are integral to the student experience, offering a blend of comfort, community, and support services.</p>
          </div>
          <div class="project-img"><img src="./images/dorm.jpg" alt="Clean and organized student dormitory room at AASTU"></div>
        </div>
      </div>
    </div>
  </section>
  <!---------------- End Facilities Section ------------------>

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