<?php 
$page_title = 'Contact AASTU';
include 'header.php';
?>

<!-------- Contact Hero Section  --------------->
<section id="contact-hero" class="hero-section">
  <div class="hero-background">
    <img src="./images/landscape2.jpg" alt="AASTU campus building or entrance">
  </div>
  <div class="hero container">
    <div>
      <h1>Contact <span>Us</span></h1>
      <a href="#contact-content" type="button" class="cta">Get In Touch</a>
    </div>
  </div>
</section>
<!---------------- End Contact Hero Section  ------------------->

<!--------------- Contact Content ---------------->
<section id="contact-content" class="contact-section section-padding">
  <div class="container">
    <div class="location">
      <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3941.9400012182355!2d38.80717847587176!3d8.885170691222042!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x164b82a7e392203f%3A0xb05f440eacc98f9f!2sAddis%20Ababa%20Science%20and%20Technology%20University!5e0!3m2!1sen!2set!4v1745789050082!5m2!1sen!2set" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>

    <div class="contact-container">
      <div class="row">
        <div class="contact-col contact-info">
          <div class="contact-item">
            <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
            <div class="contact-details">
              <h5>Address</h5>
              <p>Addis Ababa Science and Technology University (AASTU)<br>Tulu Dimtu, P.O. Box 16417<br>Addis Ababa, Ethiopia</p>
            </div>
          </div>
          <div class="contact-item">
            <div class="contact-icon"><i class="fas fa-phone-alt"></i></div>
            <div class="contact-details">
              <h5>Phone</h5>
              <p>Tel: +251 11 888 0610 <br> (Mon - Sat, 10 AM - 6 PM)</p>
            </div>
          </div>
          <div class="contact-item">
            <div class="contact-icon"><i class="fas fa-envelope"></i></div>
            <div class="contact-details">
              <h5>Email</h5>
              <p>pir@aastu.edu.et <br> (Email us your queries)</p>
            </div>
          </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
          <div class="success-message">Your message has been sent successfully!</div>
        <?php elseif (isset($_GET['error'])): ?>
          <div class="error-message">There was an error sending your message. Please try again.</div>
        <?php endif; ?>

        <div class="contact-col contact-form">
          <h3>Send us a Message</h3>
          <form action="contact_process.php" method="POST">
            <input type="text" name="full_name" placeholder="Enter your name" required>
            <input type="email" name="email_address" placeholder="Enter your email address" required>
            <input type="text" name="subject" placeholder="Enter your subject" required>
            <textarea rows="8" name="message" placeholder="Message" required></textarea>
            <button type="submit" class="submit-btn">Send Message</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
<!--------------- End Contact Content ---------------->

<?php include 'footer.php'; ?>