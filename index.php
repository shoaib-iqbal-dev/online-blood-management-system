<?php
session_start();

// Check if user is logged in
if (isset($_SESSION['role'])) {
    // Redirect based on role
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: blood_bank/dashboard.php");
            exit;
        case 'recipient':
            header("Location: recipient/dashboard.php");
            exit;
        case 'donor':
            header("Location: donor/dashboard.php");
            exit;
		case 'hospital':
            header("Location: hospital/dashboard.php");
            exit;	
        default:
            // Optional: redirect unknown roles to login
            header("Location: login.php");
            exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Blood Bank Management System</title>
  <style>
    /* ---------- COLOR PALETTE ---------- */
    :root {
      --primary-red: #d32f2f;
      --dark-red: #b71c1c;
      --accent-red: #f44336;
      --white: #ffffff;
      --light-gray: #f5f5f5;
      --dark-gray: #333333;
      --medium-gray: #777777;
      --blue: #1565c0;
      --light-blue: #bbdefb;
    }

    /* ---------- RESET ---------- */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      background: var(--light-gray);
      color: var(--dark-gray);
      overflow-x: hidden;
    }

    /* ---------- NAVBAR ---------- */
    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 15px 50px;
      background: var(--dark-red);
      top: 0;
      z-index: 100;
    }

    header h1 {
      font-size: 22px;
      letter-spacing: 1px;
      color: var(--white);
    }

    nav a {
      color: var(--white);
      margin-left: 25px;
      text-decoration: none;
      font-weight: 500;
      transition: 0.3s;
    }

    nav a:hover {
      color: var(--light-blue);
    }

    /* ---------- HERO SECTION ---------- */
    .hero {
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      padding: 80px 20px;
      min-height: 70vh;
      background: linear-gradient(135deg, var(--primary-red), var(--accent-red));
      color: var(--white);
    }

    .hero h2 {
      font-size: 40px;
      margin-bottom: 15px;
    }

    .hero p {
      font-size: 18px;
      max-width: 700px;
      margin-bottom: 25px;
      line-height: 1.6;
      color: #f5f5f5;
    }

    .hero .btn {
      background: var(--white);
      color: var(--dark-red);
      padding: 12px 25px;
      border: none;
      border-radius: 30px;
      text-decoration: none;
      font-weight: 600;
      transition: 0.3s;
    }

    .hero .btn:hover {
      background: var(--light-blue);
      color: var(--dark-red);
    }

    /* ====== ABOUT SECTION ====== */
    .about {
      text-align: center;
      padding: 60px 20px;
      background: var(--white);
    }

    .about h3 {
      font-size: 26px;
      color: var(--dark-red);
      margin-bottom: 15px;
    }

    .about p {
      max-width: 800px;
      margin: auto;
      font-size: 17px;
      line-height: 1.6;
      color: var(--dark-gray);
    }

    /* ---------- ROLES SECTION ---------- */
    .roles {
      display: flex;
      justify-content: center;
      align-items: center;
      flex-wrap: wrap;
      gap: 30px;
      padding: 60px 30px;
      background: var(--light-gray);
      color: var(--dark-gray);
    }

    .role-card {
      background: var(--white);
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      width: 300px;
      text-align: center;
      padding: 30px 20px;
      transition: transform 0.3s, box-shadow 0.3s;
      border-top: 4px solid var(--primary-red);
    }

    .role-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }

    .role-card h3 {
      color: var(--dark-red);
      font-size: 22px;
      margin-bottom: 10px;
    }

    .role-card p {
      font-size: 15px;
      margin-bottom: 20px;
      line-height: 1.5;
      color: var(--medium-gray);
    }

    .role-card a {
      display: inline-block;
      background: var(--primary-red);
      color: var(--white);
      padding: 10px 20px;
      border-radius: 25px;
      text-decoration: none;
      font-weight: 600;
      transition: 0.3s;
    }

    .role-card a:hover {
      background: var(--accent-red);
    }

    /* ---------- CONTACT SECTION ---------- */
    .contact {
      background: var(--white);
      padding: 60px 20px;
      text-align: center;
    }

    .contact h3 {
      font-size: 26px;
      color: var(--dark-red);
      margin-bottom: 20px;
    }

    .contact p {
      font-size: 17px;
      color: var(--dark-gray);
      margin-bottom: 40px;
    }

    .contact form {
      max-width: 600px;
      margin: auto;
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .contact input,
    .contact textarea {
      padding: 12px 15px;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 15px;
      font-family: 'Poppins', sans-serif;
      resize: none;
    }

    .contact textarea {
      height: 120px;
    }

    .contact button {
      background: var(--primary-red);
      color: var(--white);
      border: none;
      padding: 12px;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s;
    }

    .contact button:hover {
      background: var(--accent-red);
    }

    /* ---------- FOOTER ---------- */
    footer {
      text-align: center;
      padding: 20px;
      background: var(--dark-red);
      font-size: 14px;
      color: var(--white);
    }

    /* ---------- RESPONSIVE ---------- */
    @media (max-width: 768px) {
      header {
        flex-direction: column;
        text-align: center;
        padding: 15px;
      }

      nav {
        margin-top: 10px;
      }

      .hero h2 {
        font-size: 28px;
      }

      .roles {
        flex-direction: column;
      }

      .role-card {
        width: 90%;
      }

      .contact form {
        width: 90%;
      }
    }
  </style>
</head>
<body>

  <header>
    <h1>Blood Bank Management System</h1>
    <nav>
      <a href="#">Home</a>
      <a href="#about">About</a>
      <a href="#roles">Join Us</a>
      <a href="#contact">Contact Us</a>
      <a href="login.php">Login</a>
      <a href="register.php">Register</a>
    </nav>
  </header>

  <section class="hero">
    <h2>Welcome to the Blood Bank Management System</h2>
    <p>Connecting donors, recipients, and hospitals through a unified platform to save lives faster and smarter.</p>
    <a href="register.php" class="btn">Get Started</a>
  </section>

  <section class="about" id="about">
    <h3>About Our System</h3>
    <p>
      The Online Blood Bank Management System bridges the gap between blood donors, recipients, and hospitals.
      It simplifies blood donation and transfusion management, allowing hospitals to request blood, donors to register easily,
      and recipients to find matching blood types quickly — all in one platform.
    </p>
  </section>

  <section class="roles" id="roles">
    <div class="role-card">
      <h3>🩸 Donor</h3>
      <p>Donate blood and help save lives. View your donation history and next eligibility date.</p>
      <a href="register.php">Register as Donor</a>
    </div>

    <div class="role-card">
      <h3>🏥 Hospital</h3>
      <p>Request specific blood types,track availability, and coordinate with blood banks.</p>
      <a href="register.php">Register as Hospital</a>
    </div>

    <div class="role-card">
      <h3>❤️ Recipient</h3>
      <p>Find the right blood type, request blood, and track your request progress anytime.</p>
      <a href="register.php">Register as Recipient</a>
    </div>
	
	<div class="role-card">
  <h3>🏦 Blood Bank</h3>
  <p>Register your blood bank to manage inventory, donors, and blood requests efficiently.</p>
  <a href="register.php">Register as Blood Bank</a>
</div>

  </section>

  <!-- ✅ NEW CONTACT US SECTION -->
  <section class="contact" id="contact">
  <h3>Contact Us</h3>
  <p>Have questions or suggestions? We’d love to hear from you. Fill out the form below and our team will get back to you soon.</p>

  <form action="save_message.php" method="POST" class="contact-form">
    <input type="text" name="name" placeholder="Your Name" required>
    <input type="email" name="email" placeholder="Your Email" required>
    <textarea name="message" placeholder="Your Message" rows="5" required></textarea>
    <button type="submit">Send Message</button>
  </form>
</section>


  <footer>
    © 2025 Blood Bank Management System | Developed by Shoaib Iqbal
  </footer>

</body>
</html>
