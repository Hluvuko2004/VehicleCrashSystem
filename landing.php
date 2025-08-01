<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Vehicle Crash Detection System</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

  <style>
    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(to right, #1e3c72, #2a5298);
      color: #fff;
    }

    nav {
      background: #111;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 15px 20px;
      flex-wrap: wrap;
    }

    .logo {
      color: #ff9800;
      font-size: 1.5rem;
      font-weight: bold;
    }

    .nav-links {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 15px;
    }

    .nav-links a {
      color: #fff;
      text-decoration: none;
      font-size: 0.95rem;
      transition: color 0.3s;
    }

    .nav-links a:hover {
      color: #ff9800;
    }

    header {
      text-align: center;
      padding: 60px 20px 30px;
    }

    header h1 {
      font-size: 2.8rem;
      margin-bottom: 10px;
    }

    header p {
      font-size: 1.2rem;
      max-width: 800px;
      margin: auto;
    }

    .video-slider {
      width: 100%;
      overflow: hidden;
      margin: 40px 0;
      display: flex;
      justify-content: center;
    }

    .slider {
      display: flex;
      width: 400%;
      animation: slide 30s infinite alternate ease-in-out;
    }

    .slider video {
      width: 100vw;
      max-width: 1000px;
      height: 280px;
      object-fit: cover;
      border-radius: 10px;
      margin: 0 auto;
    }

    @keyframes slide {
      0% { transform: translateX(0%); }
      33% { transform: translateX(-100%); }
      66% { transform: translateX(-200%); }
      100% { transform: translateX(-300%); }
    }

    .features {
      padding: 40px 20px;
      text-align: center;
    }

    .features h2 {
      font-size: 2rem;
      margin-bottom: 30px;
    }

    .feature-grid {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 25px;
    }

    .feature {
      background: rgba(255, 255, 255, 0.1);
      padding: 20px;
      border-radius: 10px;
      width: 280px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
    }

    .feature h3 {
      color: #ffcc80;
    }

    .cta-buttons {
      text-align: center;
      margin: 40px 0;
      flex-wrap: wrap;
    }

    .btn {
      background: #ff9800;
      color: white;
      padding: 12px 25px;
      margin: 10px;
      border: none;
      border-radius: 5px;
      text-decoration: none;
      font-weight: bold;
      transition: transform 0.3s ease, background 0.3s ease;
      display: inline-block;
    }

    .btn:hover {
      background: #e88e00;
      transform: scale(1.05);
    }

    footer {
      background: #111;
      text-align: center;
      padding: 20px;
      font-size: 0.9rem;
      color: #ccc;
    }

    @media (max-width: 1024px) {
      header h1 {
        font-size: 2.2rem;
      }

      .slider video {
        height: 250px;
      }

      .feature-grid {
        gap: 20px;
      }
    }

    @media (max-width: 768px) {
      nav {
        flex-direction: column;
        align-items: flex-start;
      }

      .nav-links {
        width: 100%;
        flex-direction: column;
        gap: 10px;
        margin-top: 10px;
      }

      header h1 {
        font-size: 1.8rem;
      }

      header p {
        font-size: 1rem;
      }

      .slider {
        flex-direction: column;
        animation: none;
      }

      .slider video {
        width: 100%;
        height: 200px;
      }

      .feature {
        width: 90%;
      }

      .btn {
        width: 80%;
        max-width: 300px;
      }
    }

    @media (max-width: 480px) {
      header h1 {
        font-size: 1.6rem;
      }

      .slider video {
        height: 180px;
      }

      .btn {
        font-size: 0.9rem;
        padding: 10px 20px;
      }
    }
  </style>
</head>
<body>

  <nav>
    <div class="logo"><i class="fas fa-car-crash"></i> Crash Detector</div>
    <div class="nav-links">
      <a href="https://carcrashsystem.liveblog365.com/admin/admin_login.php"><i class="fas fa-user-shield"></i> Admin</a>
      <a href="https://carcrashsystem.liveblog365.com/emergencyResponder/emergency_login.php"><i class="fas fa-ambulance"></i> Emergency Responder</a>
      <a href="https://carcrashsystem.liveblog365.com/user/login.php"><i class="fas fa-user"></i> User</a>
      <a href="https://carcrashsystem.liveblog365.com/ambulance/ambulance_login.php"><i class="fas fa-user-md"></i> Paramedic</a>
    </div>
  </nav>

  <header>
    <h1>Welcome to the Vehicle Crash Detection System</h1>
    <p>Smart, real-time crash detection and emergency response system designed to save lives and reduce response time dramatically.</p>
  </header>

  <section class="video-slider">
    <div class="slider">
      <video src="animation/carcrashing.mp4" autoplay muted loop></video>
      <video src="animation/ambulance.mp4" autoplay muted loop></video>
      <video src="animation/hospital.mp4" autoplay muted loop></video>
      <video src="animation/carcrashing.mp4" autoplay muted loop></video>
    </div>
  </section>

  <section class="features">
    <h2>System Highlights</h2>
    <div class="feature-grid">
      <div class="feature">
        <h3>AI Crash Detection</h3>
        <p>Detects crashes using motion and GPS data from smartphones and vehicles.</p>
      </div>
      <div class="feature">
        <h3>Instant Alerts</h3>
        <p>Emergency contacts and responders are notified within seconds of a crash.</p>
      </div>
      <div class="feature">
        <h3>Medical Assistance</h3>
        <p>Paramedics receive crash details and location automatically.</p>
      </div>
      <div class="feature">
        <h3>Reliable & Secure</h3>
        <p>Your data is encrypted and securely handled for your safety.</p>
      </div>
    </div>
  </section>

  <section class="cta-buttons">
    <a href="https://carcrashsystem.liveblog365.com/admin/admin_login.php" class="btn"><i class="fas fa-user-shield"></i> Admin Portal</a>
    <a href="https://carcrashsystem.liveblog365.com/emergencyResponder/emergency_login.php" class="btn"><i class="fas fa-ambulance"></i> Emergency Portal</a>
    <a href="https://carcrashsystem.liveblog365.com/user/login.php" class="btn"><i class="fas fa-user"></i> User Login</a>
    <a href="https://carcrashsystem.liveblog365.com/ambulance/ambulance_login.php" class="btn"><i class="fas fa-user-md"></i> Paramedic Zone</a>
  </section>

  <footer>
    <p>&copy; 2025 Vehicle Crash Detection System</p>
    <p>123 Safety Street, Tech City, South Africa | support@crashdetect.com</p>
  </footer>

</body>
</html>
