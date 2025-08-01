<?php
ignore_user_abort(true);
set_time_limit(0); // Let it run forever

file_put_contents("log.txt", "Started at: " . date("Y-m-d H:i:s") . "\n", FILE_APPEND);
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['responder_id'])) {
    header("Location: login.php");
    exit();
}

$responder_name = $_SESSION['responder_name'];

// Fetch today's crashes with both ambulance_id and additional_ambulance_id
$stmt = $pdo->prepare("
    SELECT 
        c.crash_id,
        c.userid,
        c.time,
        c.location,
        c.latitude,
        c.longitude,
        c.crash_status,
        c.ambulance_id,
        c.additional_ambulance_id,
        a1.ambulance_name AS primary_ambulance_name,
        a2.ambulance_name AS additional_ambulance_name
    FROM crash c
    LEFT JOIN ambulance a1 ON c.ambulance_id = a1.ambulance_id
    LEFT JOIN ambulance a2 ON c.additional_ambulance_id = a2.ambulance_id
    WHERE DATE(c.time) = CURDATE()
    ORDER BY c.time DESC
");
$stmt->execute();
$crashes_today = $stmt->fetchAll();

// ✅ Insert "Minor" crashes into crash_history if not already present
foreach ($crashes_today as $crash) {
    if (strtolower($crash['crash_status']) === 'Minor') {
        // Check if already exists in crash_history
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM crash_history WHERE crash_id = ?");
        $checkStmt->execute([$crash['crash_id']]);
        $exists = $checkStmt->fetchColumn();

        if (!$exists) {
            // Insert into crash_history
            $insertStmt = $pdo->prepare("
                INSERT INTO crash_history (crash_id, userid, crash_time, crash_location, longitude, latitude, crash_status, created_at)
                VALUES (:crash_id, :userid, :crash_time, :crash_location, :longitude, :latitude, :crash_status, NOW())
            ");
            $insertStmt->execute([
                'crash_id' => $crash['crash_id'],
                'userid' => $crash['userid'],
                'crash_time' => $crash['time'],
                'crash_location' => $crash['location'],
                'longitude' => $crash['longitude'],
                'latitude' => $crash['latitude'],
                'crash_status' => $crash['crash_status']
            ]);
        }
    }
}

// Fetch all ambulance statuses
$stmt = $pdo->prepare("SELECT ambulance_id, ambulance_name, ambulance_status, location FROM ambulance");
$stmt->execute();
$ambulances = $stmt->fetchAll();

// Fetch crash assignments (for map or real-time dashboard)
$stmt = $pdo->prepare("
    SELECT 
        c.crash_id,
        c.time,
        c.crash_status,
        c.ambulance_id,
        c.latitude AS crash_latitude,
        c.longitude AS crash_longitude,
        a.ambulance_name,
        a.latitude AS ambulance_latitude,
        a.longitude AS ambulance_longitude,
        a.ambulance_status
    FROM crash c
    JOIN ambulance a ON c.ambulance_id = a.ambulance_id
    WHERE DATE(c.time) = CURDATE() AND c.ambulance_id IS NOT NULL AND a.ambulance_status = 'Assigned'
    ORDER BY c.time DESC
");
$stmt->execute();
$crash_assignments = $stmt->fetchAll();

// Get unread ambulance messages count
$sql = "SELECT COUNT(*) FROM ambulance_messages WHERE is_read = 0";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$unread_count = $stmt->fetchColumn();  // This fetches the COUNT(*) result as an integer

// Generate next available 'IMR' ambulance name
$stmt = $pdo->prepare("SELECT ambulance_name FROM ambulance WHERE ambulance_name LIKE 'IMR%'");
$stmt->execute();
$existingNames = $stmt->fetchAll(PDO::FETCH_COLUMN);

$maxNumber = 0;

foreach ($existingNames as $name) {
    if (preg_match('/IMR(\d+)/', $name, $matches)) {
        $num = (int)$matches[1];
        if ($num > $maxNumber) {
            $maxNumber = $num;
        }
    }
}

$nextAmbulanceName = 'IMR' . ($maxNumber + 1);

sleep(30); // Simulate long task

file_put_contents("log.txt", "Finished at: " . date("Y-m-d H:i:s") . "\n", FILE_APPEND);
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Emergency Responder Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f4f9;
        }

        .navbar {
            background: #334e68;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
        }

        .container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            padding: 20px;
            box-sizing: border-box;
        }

        .block {
            background: #ffffff;
            border-radius: 5px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 15px;
            flex: 1 1 calc(48% - 20px);
            min-width: 300px;
            max-height: 500px;
            overflow-y: auto;
        }

        .block h3 {
            font-size: 18px;
            color: #334e68;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #007bff;
            color: white;
            padding: 10px;
            text-align: left;
        }

        td {
            padding: 10px;
            border: 1px solid #ddd;
        }

        .status {
            padding: 5px;
            color: white;
            border-radius: 5px;
            display: inline-block;
            font-size: 12px;
        }

        .status-assigned { background-color: #ffcc00; }
        .status-notactive { background-color: red; }
        .status-resolved { background-color: green; }
        .status-active { background-color: #28a745; }
        .status-pending { background-color: red; }
		.status-minor { background-color: orange; }

        .update-btn {
            background-color: #007bff;
            color: white;
            padding: 8px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .update-btn:hover {
            background-color: #0056b3;
        }

        .update-btn:disabled {
            background-color: gray;
            cursor: not-allowed;
        }

        .add-ambulance-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px 40px;
        }

        .add-ambulance-form label {
            font-weight: bold;
            color: #334e68;
            margin-bottom: 5px;
        }

        .add-ambulance-form input,
        .add-ambulance-form select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }

        .full-width {
            grid-column: span 2;
        }

        form .update-btn {
            background-color: #334e68;
            font-weight: bold;
        }

        form .update-btn:hover {
            background-color: #223344;
        }

        .success-message {
            color: green;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        @media (max-width: 768px) {
            .block {
                flex: 1 1 100%;
            }

            .add-ambulance-form {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>

<!-- Add Font Awesome (for icons) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

<div class="navbar">
    <h2>Welcome, <?= htmlspecialchars($responder_name) ?></h2>

    <!-- Message Icon with Unread Badge -->
    <a href="ambulance_messages.php" class="message-icon" style="position: relative; color: white; text-decoration: none; margin-right: 15px;">
        <i class="fas fa-bell" style="font-size: 24px;"></i>
        <span class="badge" 
              style="
                position: absolute;
                top: -5px;
                right: -10px;
                background: red;
                color: white;
                border-radius: 50%;
                padding: 3px 7px;
                font-size: 12px;
                font-weight: bold;
                ">
            <?= $unread_count ?? 0 ?>
        </span>
    </a>

    <a href="emergency_logout.php" style="color: white;">Logout</a>
</div>




<div class="container">

    <!-- Block 1: Today's Crashes -->
    <div class="block">
    <h3>Today's Active Crash Incidents</h3>
    <table>
        <thead>
            <tr>
                <th>Crash ID</th>
                <th>Time</th>
                <th>Location</th>
                <th>Status</th>
                <th>Ambulance(s) Assigned</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($crashes_today as $crash): ?>
                <tr>
                    <td><?= htmlspecialchars($crash['crash_id']) ?></td>
                    <td><?= htmlspecialchars($crash['time']) ?></td>
                    <td><?= htmlspecialchars($crash['location']) ?></td>
                    <td>
                        <span class="status 
                            <?= $crash['crash_status'] == 'Assigned' ? 'status-assigned' : '' ?>
                            <?= $crash['crash_status'] == 'Pending' ? 'status-pending' : '' ?>
                            <?= $crash['crash_status'] == 'Resolved' ? 'status-resolved' : '' ?>
                            <?= $crash['crash_status'] == 'Minor' ? 'status-minor' : '' ?>
                            <?= empty($crash['crash_status']) ? 'status-pending' : '' ?>">
                            <?= htmlspecialchars($crash['crash_status']) ?>
                        </span>
                    </td>
                    <td>
                        <?= htmlspecialchars($crash['ambulance_id']) ?>
                        <?php if (!empty($crash['additional_ambulance_id'])): ?>
                            , <?= htmlspecialchars($crash['additional_ambulance_id']) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>


    <!-- Block 2: Ambulance Status -->
    <div class="block">
        <h3>Ambulance Statuses</h3>
        <table>
            <thead>
                <tr>
                    <th>Ambulance</th>
                    <th>Status</th>
                    <th>Location</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ambulances as $ambulance): ?>
                    <tr>
                        <td><?= htmlspecialchars($ambulance['ambulance_id']) ?> (<?= htmlspecialchars($ambulance['ambulance_name']) ?>)</td>
                        <td>
                            <span class="status 
                                <?= $ambulance['ambulance_status'] == 'Assigned' ? 'status-assigned' : '' ?>
                                <?= $ambulance['ambulance_status'] == 'Active' ? 'status-active' : '' ?>
                                <?= $ambulance['ambulance_status'] == 'Not Active' ? 'status-notactive' : '' ?>">
                                <?= htmlspecialchars($ambulance['ambulance_status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($ambulance['location']) ?></td>
                        <td>
                            <button 
                                class="update-btn" 
                                data-ambulance="<?= $ambulance['ambulance_id'] ?>" 
                                onclick="updateStatus(this)"
                                <?= $ambulance['ambulance_status'] === 'Assigned' ? 'disabled' : '' ?>
                            >
                                Update Status
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Block 3: Add Ambulance -->
    <div class="block">
        <h3>Add New Ambulance</h3>

        <?php if (isset($_GET['success'])): ?>
            <p class="success-message">Ambulance added successfully!</p>
        <?php endif; ?>

        <form action="add_ambulance.php" method="POST" class="add-ambulance-form">
            <div>
    <label for="ambulance_name">Ambulance Name</label>
    <input type="text" name="ambulance_name" id="ambulance_name" value="<?= htmlspecialchars($nextAmbulanceName) ?>" readonly>
</div>


            <div>
                <label for="ambulance_status">Status</label>
                <select name="ambulance_status" id="ambulance_status" required>
                    <option value="Active">Active</option>
                    <option value="Not Active">Not Active</option>
                </select>
            </div>

            <div>
                <label for="contact_number">Contact Number</label>
                <input type="text" name="contact_number" id="contact_number" required>
            </div>

            <div class="full-width">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required>
            </div>

            <div class="full-width">
                <button type="submit" class="update-btn">Add Ambulance</button>
            </div>
        </form>
    </div>

<div class="block fourth-block">
    <h3>Assigned Ambulances</h3>
    <table>
        <thead>
            <tr>
                <th>Ambulance ID</th>
                <th>Ambulance Name</th>
                <th>Crash ID</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($crash_assignments as $item): ?>
                <?php if ($item['crash_status'] === 'Assigned' && $item['ambulance_status'] === 'Assigned'): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['ambulance_id']) ?></td>
                        <td><?= htmlspecialchars($item['ambulance_name']) ?></td>
                        <td><?= htmlspecialchars($item['crash_id']) ?></td>
                        <td>
                            <form action="view_destination.php" method="GET" target="_blank">
                                <input type="hidden" name="amb_lat" value="<?= htmlspecialchars($item['ambulance_latitude']) ?>">
                                <input type="hidden" name="amb_lng" value="<?= htmlspecialchars($item['ambulance_longitude']) ?>">
                                <input type="hidden" name="crash_lat" value="<?= htmlspecialchars($item['crash_latitude']) ?>">
                                <input type="hidden" name="crash_lng" value="<?= htmlspecialchars($item['crash_longitude']) ?>">
								<input type="hidden" name="ambulance_id" value="<?= htmlspecialchars($item['ambulance_id']) ?>">
                                <button type="submit" class="update-btn">View Destination</button>
                            </form>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>



	
	<div id="map-container" style="width: 100%; height: 400px; margin-top: 20px; display: none;">
    <div id="map" style="width: 100%; height: 100%;"></div>
</div>


</div>

<script>
    // Auto-refresh every 20 seconds
    setInterval(fetchData, 50000);

    function fetchData() {
        location.reload();
    }
	
	

    function updateStatus(button) {
        const ambulanceId = $(button).data("ambulance");
        $.ajax({
            url: "update_ambulance_status.php",
            method: "POST",
            data: { ambulance_id: ambulanceId },
            success: function (response) {
                alert(response.trim());
                fetchData();
            },
            error: function () {
                alert("Error updating ambulance status.");
            }
        });
    }

    // Optional: auto-assign ambulances every 20 seconds
    setInterval(() => {
        $.ajax({
            url: "auto_assign_ambulance.php",
            method: "GET",
            success: function (response) {
                try {
                    const data = JSON.parse(response);
                    if (data.status === 'error') {
                        console.warn(data.message);
                    } else if (data.assigned > 0) {
                        console.log(`${data.assigned} ambulances assigned.`);
                        fetchData();
                    }
                } catch (err) {
                    console.error("Failed to parse auto-assignment response.");
                }
            }
        });
    }, 50000);

// Optionally, repeat the sync every 5 or 10 minutes silently
setInterval(() => {
    $.ajax({
        url: "https://carcrashsystem.liveblog365.com/sync_crash_data.php",
        method: "GET",
        success: function(response) {
            console.log("Periodic sync ran silently.");
        },
        error: function() {
            console.warn("Periodic sync failed.");
        }
    });
}, 5000); // every 300,000 ms = 5 minutes

</script>

</body>
</html>
