<?php
require_once "../database/db.php";
// Get coordinates from URL
$crash_lat = $_GET['crash_lat'] ?? null;
$crash_lng = $_GET['crash_lng'] ?? null;
$ambulance_id = $_GET['ambulance_id'] ?? null;


// Validate
if (!$crash_lat || !$crash_lng) {
    echo "Missing coordinates.";
    exit;
}

 $stmt = $pdo->prepare("SELECT latitude, longitude FROM ambulance WHERE ambulance_id = ?");
    $stmt->execute([$ambulance_id]);
    $ambulance = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ambulance) {
        echo "Ambulance not found.";
        exit;
    }

    $amb_lat = $ambulance['latitude'];
    $amb_lng = $ambulance['longitude'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Destination</title>
    <style>
        #map {
            height: 60vh;
            width: 100%;
            border: 2px solid #ccc;
            margin-top: 10px;
        }
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .back-btn {
            padding: 8px 12px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }
        .back-btn:hover {
            background-color: #0056b3;
        }
        #durationDisplay {
            font-size: 16px;
            font-weight: bold;
            color: #333;
            margin: 10px 0;
        }
        iframe {
		position: absolute;
		left: -9999px;
		width: 1px;
		height: 1px;
		border: none;
	   }

    </style>
</head>
<body>

<div class="top-bar">
    <h2>Crash Destination Map</h2>
    <a href="emergency_landing.php" class="back-btn">← Back</a>
</div>

<p id="durationDisplay">Loading route info...</p>
<div id="map"></div>

<iframe id="emergencyIframe" src="emergency_landing.php"></iframe>

<script>
let map, directionsService, directionsRenderer;
const ambulanceLocation = { lat: parseFloat("<?= $amb_lat ?>"), lng: parseFloat("<?= $amb_lng ?>") };
const crashLocation = { lat: parseFloat("<?= $crash_lat ?>"), lng: parseFloat("<?= $crash_lng ?>") };

function initMap() {
    map = new google.maps.Map(document.getElementById("map"), {
        zoom: 13,
        center: crashLocation,
    });

    directionsService = new google.maps.DirectionsService();
    directionsRenderer = new google.maps.DirectionsRenderer({ map: map });

    new google.maps.Marker({
        position: ambulanceLocation,
        map: map,
        label: "A",
        title: "Ambulance Location",
        icon: "http://maps.google.com/mapfiles/ms/icons/blue-dot.png"
    });

    new google.maps.Marker({
        position: crashLocation,
        map: map,
        label: "Crash",
        title: "Crash Location",
        icon: "http://maps.google.com/mapfiles/ms/icons/red-dot.png"
    });

    updateRoute(); // initial
    setInterval(updateRoute, 20000); // every 20 seconds
   
}

function updateRoute() {
    directionsService.route(
        {
            origin: ambulanceLocation,
            destination: crashLocation,
            travelMode: google.maps.TravelMode.DRIVING
        },
        (response, status) => {
            if (status === "OK") {
                directionsRenderer.setDirections(response);
                const leg = response.routes[0].legs[0];
                const duration = leg.duration.text;
                const distance = leg.distance.text;
                document.getElementById("durationDisplay").innerHTML =
                    `Estimated time to reach crash: <strong>${duration}</strong> (${distance})`;
            } else {
                document.getElementById("durationDisplay").innerHTML =
                    "Route info unavailable.";
                console.error("Directions request failed due to " + status);
            }
        }
    );
}

setTimeout(() => {
  location.reload();
}, 60000);
</script>

<script async defer
  src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD7afCb8w-WgufUsfucM1pkeFLos-OuU0A&callback=initMap">
</script>

</body>
</html>
