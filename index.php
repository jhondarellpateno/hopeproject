<?php
$contact_sent = false;
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $contact_sent = true;
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>H ♡ P E</title>
    <link rel="stylesheet" href="css/landing-page.css" />
    <link rel="stylesheet" href="assets/css/global.css" />
    <link rel="stylesheet" href="assets/css/landing.css" />
</head>
  <body class="landing-page">
    <nav class="navbar">
      <div class="nav-container">
        <a href="#home"><img src="images/hope-logo.png" alt="Logo" class="logo" /></a>
        <ul>
          <li><a href="#home">Home</a></li>
          <li><a href="#about">About</a></li>
          <li><a href="#services">Services</a></li>
          <li><a href="#contact">Contact</a></li>
        </ul>

        <h4 class="login"><a href="html/mental-health-login.php">Login</a></h4>
        <h4 class="signup"><a href="html/mental-health-signup.php">Sign Up</a></h4>
      </div>
    </nav>
    <section class="home-section" id="home">
      <div>
        <div class="hero-copy">
          <h3>⦿ MENTAL HEALTH, WE CARE!</h3>
          <h1>A little support can make a <em>big difference</em></h1>
          <p>
            Even in the quietest corners of your mind, every small step toward
            healing echoes across your entire life.
          </p>
          <a href="html/mental-health-signup.php" class="hero-button">Get Started &nbsp; →</a>
        </div>
        <img src="images/side-background.png" alt="Mental Health" />
      </div>
    </section>

    <section class="about-section" id="about">
      <h2>ABOUT US</h2>
      <div>
        <p class="about-text">
          We are dedicated to bridging the gap between individuals seeking
          mental health support and qualified professionals providing care. By
          integrating essential guidance, clinical and psychological
          assessments, and comprehensive support service management into a
          single secure platform, we make mental health care accessible,
          organized, and confidential.
        </p>
      </div>
      <div class="mission-vision">
        <div class="mission">
          <h3>OUR MISSION</h3>
          <p>
            To empower individuals on their wellness journey by providing
            reliable, technology-driven tools for psychological assessment and
            continuous mental health support.
          </p>
        </div>
        <div class="vision">
          <h3>OUR VISION</h3>
          <p>
            A community where mental health resources are universally
            accessible, stigma-free, and seamlessly integrated into everyday
            life.
          </p>
        </div>
      </div>
    </section>

    <section class="services-section" id="services">
      <h2>OUR SERVICES</h2>
      <div class="services-container">
        <div class="service-card">
          <img class="service-image" src="images/assessment.jpg" alt="Assessment" />
          <h3>Psychological Assessment</h3>
          <p>
            Take standardized digital evaluations safely and confidentially to help identify needs, monitor progress, and guide personalized support plans.
          </p>
        </div>
        <div class="service-card">
          <img class="service-image" src="images/support.jpg" alt="Support" />
          <h3>Mental Health Guidance & Support</h3>
          <p>
            Access structured wellness resources, interactive tools, and direct guidance channels to help you navigate life's challenges.
          </p>
        </div>
        <div class="service-card">
          <img class="service-image" src="images/resources.jpg" alt="Resources" />
          <h3>Resource Management</h3>
          <p>
            Access to a curated selection of tools, articles, and community
            support networks to enhance your mental health journey.
          </p>
        </div>
      </div>
    </section>

    <main>
      <section class="contact-section" id="contact">
        <h2 class="contact-title">Contact Information</h2>
        <div class="contact-container">
          <div class="contact-info">
            <div class="info-card">
              <span class="info-label">EMAIL ADDRESS</span>
              <a href="mailto:hope@support.com" class="info-value">hope@support.com</a>
            </div>

            <div class="info-card">
              <span class="info-label">LOCATION</span>
              <p class="info-value">Guidance and Testing Office, Main Campus</p>
            </div>

            <div class="info-card">
              <span class="info-label">PHONE / HOTLINES</span>
              <div class="social-links">
                <a href="tel:+1234567890" class="info-value">+63 912 345 6789</a>
                <a href="tel:911" class="info-value">Emergency Line: 911</a>
              </div>
            </div>

            <div class="info-card">
              <span class="info-label">OPERATING HOURS</span>
              <p class="info-value">Monday – Friday: 8:00 AM – 5:00 PM</p>
            </div>
          </div>

          <form class="contact-form" method="POST" action="#contact">
            <h3 class="info-label contact-heading">MESSAGE US</h3>
            <?php if ($contact_sent): ?>
              <div class="notice-success">
                Thank you! Your message has been received.
              </div>
            <?php endif; ?>
            <div class="form-group">
              <input type="text" name="name" placeholder="Name" required />
            </div>
            <div class="form-group">
              <input type="email" name="email" placeholder="Email" required />
            </div>
            <div class="form-group">
              <textarea name="message" placeholder="Message" rows="5" required></textarea>
            </div>
            <button type="submit" name="send_message" class="submit-btn">Send Message</button>
          </form>
        </div>
      </section>
    </main>
  <script src="assets/js/animations.js" defer></script>
</body>
</html>
