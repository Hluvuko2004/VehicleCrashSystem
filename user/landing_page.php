<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'];
$user_surname = $_SESSION['user_surname'];
$initials = strtoupper(substr($user_name, 0, 1) . substr($user_surname, 0, 1));

require_once "../database/db.php";
$updates = [];

try {
    $stmt = $pdo->query("SELECT * FROM management_updates ORDER BY created_at DESC LIMIT 5");
    $updates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $updates = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Landing Page</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: #f4f6f8;
    }

    /* NAVIGATION */
    .navbar {
      background: #334e68;
      color: white;
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .navbar h2 {
      margin: 0;
      font-size: 20px;
    }

    .navbar-right {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .user-circle {
      width: 40px;
      height: 40px;
      background: #e0e7ff;
      color: #334e68;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
    }

    .logout-link {
      color: #e0e7ff;
      text-decoration: none;
      font-size: 14px;
    }

    .logout-link:hover {
      text-decoration: underline;
    }

    /* MAIN LAYOUT */
    .main-container {
      display: flex;
      flex-wrap: wrap;
      padding: 30px;
      gap: 20px;
    }

    .left-panel {
      flex: 1;
      min-width: 300px;
    }

    .feature-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
    }

    .feature-box {
      background: white;
      padding: 20px;
      border-radius: 10px;
      flex: 1 1 250px;
      text-align: center;
      box-shadow: 0 0 8px rgba(0,0,0,0.05);
      transition: transform 0.3s;
      cursor: pointer;
    }
	
	   .feature-box img {
	  width: 80px;
	  height: 80px;
	  object-fit: contain;
	  margin-bottom: 15px;
	}

    .feature-box:hover {
      transform: scale(1.03);
    }

    .feature-box img {
      width: 60px;
      height: 60px;
      margin-bottom: 10px;
    }

    .feature-box h3 {
      margin: 10px 0 5px;
      color: #334e68;
    }

    .feature-box p {
      font-size: 14px;
      color: #555;
    }

    .feature-box a {
      text-decoration: none;
      color: inherit;
    }

    .right-panel {
      flex: 1;
      min-width: 300px;
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 0 8px rgba(0,0,0,0.05);
    }

    .map-placeholder {
      width: 100%;
      height: 350px;
      background: url('https://maps.gstatic.com/tactile/basepage/pegman_sherlock.png') center/cover no-repeat;
      border-radius: 10px;
    }

    footer {
      text-align: center;
      padding: 15px;
      font-size: 14px;
      color: #333;
      margin-top: 30px;
    }

    @media (max-width: 768px) {
      .main-container {
        flex-direction: column;
      }


    }
  </style>
</head>
<body>

<div class="navbar">
  <h2>Welcome</h2>
  <div class="navbar-right">
    <a href="edit_profile.php"><div class="user-circle"><?= $initials ?> </div> </a>
    <a class="logout-link" href="logout.php">Logout</a>
  </div>
</div>

<div class="main-container">
  <!-- LEFT PANEL: Features -->
  <div class="left-panel">
    <div class="feature-grid">
      <div class="feature-box">
        <a href="add_next_of_kin.php">
          <img src="../images/nextofkin.jpg" alt="Next of Kin">
          <h3>Next of Kin</h3>
          <p>Add and manage your emergency contacts</p>
        </a>
      </div>

      <div class="feature-box">
        <a href="crash_history.php">
          <img src="../images/crashhistory.png" alt="Crash History">
          <h3>Crash History</h3>
          <p>View your past recorded crashes</p>
        </a>
      </div>

      <!-- Inside the 'Important Updates from Management' feature-box -->
<div class="feature-box">
  <a href="view_all_updates.php">
    <img src="../images/update.png" alt="Crash Map">
    <h3>Important Updates from Management</h3>
  </a>
  <?php if (count($updates) > 0): ?>
    <ul style="padding-left: 0; list-style-type: none;">
      <?php foreach (array_slice($updates, 0, 2) as $update): ?>
        <li style="margin-bottom: 15px; padding: 10px; background: #f1f5f9; border-radius: 8px;">
          <strong><?= htmlspecialchars($update['title']) ?></strong><br>
          <small><?= date('F j, Y, g:i a', strtotime($update['created_at'])) ?></small>
          <?php if (!empty($update['file_path'])): ?>
            <p><a href="<?= htmlspecialchars($update['file_path']) ?>" target="_blank" style="color: #007bff;">Download Attachment</a></p>
          <?php endif; ?>
          <p style="margin-top: 5px;"><?= nl2br(htmlspecialchars($update['content'])) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if (count($updates) > 2): ?>
      <a href="view_all_updates.php" class="btn btn-sm btn-outline-primary">View All Updates</a>
    <?php endif; ?>
  <?php else: ?>
    <p>No updates from management at the moment.</p>
  <?php endif; ?>
</div>

    </div>
  </div>

  <!-- RIGHT PANEL: Map -->
  <div class="right-panel">
    <h3>Current Location </h3>
    <div class="map-placeholder">
      <div id="map" style="width: 100%; height: 350px; border-radius: 10px;"></div>
    </div>
  </div>
</div>

</body>
<script>
// Function to get current location (latitude and longitude)
function getCurrentLocationAndUpdateMap() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            // Get latitude and longitude from the position object
            var userLat = position.coords.latitude;
            var userLng = position.coords.longitude;

            // Pass the coordinates to the hybridMap function
            hybridMap(userLat, userLng);
        }, function() {
            // Handle error if geolocation fails
            alert('Error: Unable to retrieve your location.');
        });
    } else {
        // Geolocation is not supported
        alert('Geolocation is not supported by this browser.');
    }
}

// Updated hybridMap function to accept dynamic coordinates
function hybridMap(lat, lng) {
    var location = { lat: lat, lng: lng };

    var map = new google.maps.Map(document.getElementById('map'), {
        zoom: 15,
        mapTypeId: google.maps.MapTypeId.HYBRID,
        center: location
    });

    var marker = new google.maps.Marker({
        position: location,
        map: map
    });
}

// Call the function to get the current location and update the map
getCurrentLocationAndUpdateMap();
</script>

<script async defer
  src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD7afCb8w-WgufUsfucM1pkeFLos-OuU0A&callback=hybridMap">
</script>
</html>
