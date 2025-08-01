<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once "../database/db.php";

if (!isset($_SESSION['ambulance_id'])) {
    header("Location: ambulance_login.php");
    exit;
}

$ambulance_id = $_SESSION['ambulance_id'];

// Resolve crash
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_crash_id'])) {
    $crash_id = $_POST['resolve_crash_id'];

    // Get crash details
    $stmt = $pdo->prepare("SELECT * FROM crash WHERE crash_id = ?");
    $stmt->execute([$crash_id]);
    $crashData = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($crashData) {
        $primaryResolved = false;
        $additionalResolved = false;

        // Mark the ambulance as resolved (in a new column)
        if ($crashData['ambulance_id'] == $ambulance_id && is_null($crashData['primary_resolved_by'])) {
            $pdo->prepare("UPDATE crash SET primary_resolved_by = ? WHERE crash_id = ?")->execute([$ambulance_id, $crash_id]);
            $primaryResolved = true;
        }

        if ($crashData['additional_ambulance_id'] == $ambulance_id && is_null($crashData['additional_resolved_by'])) {
            $pdo->prepare("UPDATE crash SET additional_resolved_by = ? WHERE crash_id = ?")->execute([$ambulance_id, $crash_id]);
            $additionalResolved = true;
        }

        // Insert into crash_history only once
        $historyExists = $pdo->prepare("SELECT 1 FROM crash_history WHERE crash_id = ?");
        $historyExists->execute([$crash_id]);
        if (!$historyExists->fetch()) {
            $insert = $pdo->prepare("INSERT INTO crash_history (crash_id, userid, crash_time, crash_location, longitude, latitude, ambulance_id, additional_ambulance_id, crash_status)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insert->execute([
                $crashData['crash_id'],
                $crashData['userid'],
                $crashData['time'],
                $crashData['location'],
                $crashData['longitude'],
                $crashData['latitude'],
                $crashData['ambulance_id'],
                $crashData['additional_ambulance_id'],
                'Resolved'
            ]);
        }

        // If both ambulances have resolved, mark the crash as Resolved
        $updatedCrash = $pdo->prepare("SELECT primary_resolved_by, additional_resolved_by FROM crash WHERE crash_id = ?");
        $updatedCrash->execute([$crash_id]);
        $afterUpdate = $updatedCrash->fetch(PDO::FETCH_ASSOC);

        if (
            (!is_null($crashData['ambulance_id']) && $afterUpdate['primary_resolved_by'] == $crashData['ambulance_id']) &&
            (
                (is_null($crashData['additional_ambulance_id']) && is_null($afterUpdate['additional_resolved_by'])) ||
                (!is_null($crashData['additional_ambulance_id']) && $afterUpdate['additional_resolved_by'] == $crashData['additional_ambulance_id'])
            )
        ) {
            $pdo->prepare("UPDATE crash SET crash_status = 'Resolved' WHERE crash_id = ?")->execute([$crash_id]);
        }

        // Update ambulance back to active
        $pdo->prepare("UPDATE ambulance SET ambulance_status = 'Active' WHERE ambulance_id = ?")->execute([$ambulance_id]);
    }

    header("Location: ambulance_landing.php");
    exit;
}

// Load only crashes where the logged in ambulance is still assigned
$stmt = $pdo->prepare("
    SELECT crash_id, time, ambulance_id, additional_ambulance_id, location, latitude, longitude 
    FROM crash 
    WHERE crash_status = 'Assigned'
    AND (ambulance_id = ? OR additional_ambulance_id = ?)
");
$stmt->execute([$ambulance_id, $ambulance_id]);
$assigned_crashes = $stmt->fetchAll();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ambulance Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #ecf0f1;
            margin: 0;
            padding: 0;
        }

        .navbar {
            background: #34495e;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            flex-wrap: wrap;
        }

        .navbar h2 {
            font-size: 20px;
            margin: 0;
        }

        .navbar .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .navbar .logout-btn:hover {
            background: #c0392b;
        }

        .container {
            padding: 40px 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        h3 {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 20px;
        }

        .table-wrapper {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            min-width: 600px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        th, td {
            padding: 16px 20px;
            border-bottom: 1px solid #e0e0e0;
            text-align: left;
            white-space: nowrap;
        }

        tr:hover {
            background: #f7f9f9;
        }

        button {
            background-color: #27ae60;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        button:hover {
            background-color: #2ecc71;
        }

        .right-panel {
            margin-top: 40px;
            padding: 0 30px;
        }

        .map-placeholder {
            overflow-x: auto;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }

        .map-placeholder #map {
            width: 100%;
            height: 350px;
            min-width: 300px;
            border-radius: 10px;
        }

        .status-panel {
            margin: 20px 0;
            padding: 20px;
            background-color: #f1c40f;
            border-radius: 8px;
            font-size: 16px;
            color: #2c3e50;
        }

        .status-panel p {
            margin: 0;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .navbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .navbar h2 {
                font-size: 18px;
            }

            .navbar .logout-btn {
                font-size: 12px;
                padding: 6px 12px;
                margin-top: 10px;
            }

            table, th, td {
                font-size: 14px;
            }

            button {
                font-size: 12px;
                padding: 6px 12px;
            }

            .right-panel {
                padding: 0 20px;
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <h2>Ambulance: <?= htmlspecialchars($_SESSION['ambulance_name']) ?></h2>
    <a class="logout-btn" href="ambulance_logout.php">Logout</a>
</div>

<div class="container">
    <div class="status-panel" id="status">Updating location...</div>
    
    <h3>Assigned Crashes</h3>
    <?php if (count($assigned_crashes) > 0): ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Crash ID</th>
                        <th>Time</th>
                        <th>Location</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assigned_crashes as $crash): ?>
                        <tr>
                            <td><?= htmlspecialchars($crash['crash_id']) ?></td>
                            <td><?= htmlspecialchars($crash['time']) ?></td>
                            <td><?= htmlspecialchars($crash['location']) ?></td>
                            <td>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="resolve_crash_id" value="<?= $crash['crash_id'] ?>">
                                    <button type="submit">Mark as Resolved</button>
                                </form>
                                <form action="view_direction.php" method="get" style="display:inline;">
								<input type="hidden" name="lat" value="<?= $crash['latitude'] ?>">
								<input type="hidden" name="lng" value="<?= $crash['longitude'] ?>">
								<input type="hidden" name="ambulance_id" value="<?= $crash['ambulance_id'] ?>">
								<button type="submit" style="margin-left: 10px;">View Directions</button>
							</form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p style="color:#888;">No assigned crashes at the moment.</p>
    <?php endif; ?>
</div>

<div style="margin: 20px 0; text-align: center;">
    <a href="report_incident.php" style="background: #2980b9; color: white; padding: 10px 20px; border-radius: 25px; text-decoration: none; font-size: 14px; display: inline-block;">
        Report Incident
    </a>
</div>

<div class="right-panel">
    <h3>Crash Location Map</h3>
    <div class="map-placeholder">
        <div id="map"></div>
    </div>
</div>

<script>
    const crashLocations = <?= json_encode($assigned_crashes) ?>;

    function initMap() {
        if (!crashLocations.length) return;

        const center = {
            lat: parseFloat(crashLocations[0].latitude),
            lng: parseFloat(crashLocations[0].longitude)
        };

        const map = new google.maps.Map(document.getElementById('map'), {
            zoom: 17,
            center: center,
            mapTypeId: google.maps.MapTypeId.HYBRID
        });

        crashLocations.forEach(crash => {
            new google.maps.Marker({
                position: {
                    lat: parseFloat(crash.latitude),
                    lng: parseFloat(crash.longitude)
                },
                map: map,
                title: `Crash ID: ${crash.crash_id}\n${crash.location}`
            });
        });
    }

    function viewOnMap(destLat, destLng) {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const originLat = position.coords.latitude;
                const originLng = position.coords.longitude;
                const url = `https://www.google.com/maps/dir/?api=1&origin=${originLat},${originLng}&destination=${destLat},${destLng}&travelmode=driving`;
                window.open(url, '_blank');
            }, function(error) {
                alert("Unable to get your current location.");
            });
        } else {
            alert("Geolocation is not supported by this browser.");
        }
    }

    setInterval(function() {
        location.reload();
    }, 60000);

    function updateAmbulanceLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function (position) {
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;

                fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lon=${longitude}&lat=${latitude}`)
                    .then(response => response.json())
                    .then(data => {
                        const location = data.display_name || "Unknown Location";
                        const dataToSend = { latitude, longitude, location };

                        fetch('update_ambulance_location.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(dataToSend)
                        }).then(response => response.text())
                          .then(result => {
                              document.getElementById('status').innerText = `Updated: ${new Date().toLocaleTimeString()} - ${location}`;

                          console.log("Server Response:", result);
                      })
                      .catch(err => console.error("Server Error:", err));
                })
                .catch(error => {
                    console.error("Reverse geocoding error:", error);
                });
        }, function (error) {
            error => {
				console.error("Geolocation error:", error);
				document.getElementById('status').innerText = `Failed to get location: ${error.message}`;
}	
        });
    } else {
        console.error("Geolocation not supported.");
        document.getElementById('status').innerText = "Geolocation not supported.";
    }
}


    setInterval(updateAmbulanceLocation, 5000);
    updateAmbulanceLocation();
</script>

<script async defer
  src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD7afCb8w-WgufUsfucM1pkeFLos-OuU0A&callback=initMap">
</script>

</body>
</html>
