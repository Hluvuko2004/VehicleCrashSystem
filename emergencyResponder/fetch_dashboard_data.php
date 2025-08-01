<?php
require_once "../database/db.php";

// Fetch crashes for today
$stmt = $pdo->prepare("SELECT crash_id, time, location, ambulance_id FROM crash WHERE DATE(time) = CURDATE() ORDER BY time DESC");
$stmt->execute();
$crashes = $stmt->fetchAll();

$crash_html = '';
foreach ($crashes as $crash) {
    $crash_html .= "<tr>
                        <td>" . htmlspecialchars($crash['crash_id']) . "</td>
                        <td>" . htmlspecialchars($crash['time']) . "</td>
                        <td>" . htmlspecialchars($crash['location']) . "</td>
                        <td id='ambulance-" . $crash['crash_id'] . "'>" . htmlspecialchars($crash['ambulance_id']) . "</td>
                        <td><span class='status status-assigned'>Assigned</span></td>
                        <td><span class='status status-pending'>Pending</span></td>
                        <td><span class='status status-resolved'>Resolved</span></td>
                    </tr>";
}

// Fetch ambulances and their daily count
$stmt = $pdo->prepare("SELECT ambulance_id, ambulance_status, location, daily_count FROM ambulance WHERE ambulance_status = 'Active'");
$stmt->execute();
$ambulances = $stmt->fetchAll();

// Sort ambulances by their daily count, ascending
usort($ambulances, function ($a, $b) {
    return $a['daily_count'] - $b['daily_count'];
});

$ambulance_html = '';
foreach ($ambulances as $ambulance) {
    $ambulance_html .= "<tr>
                            <td>" . htmlspecialchars($ambulance['ambulance_id']) . "</td>
                            <td><span class='status 
                                " . ($ambulance['ambulance_status'] == 'Assigned' ? 'status-assigned' : '') . "
                                " . ($ambulance['ambulance_status'] == 'Active' ? 'status-active' : '') . "
                                " . ($ambulance['ambulance_status'] == 'Idle' ? 'status-idle' : '') . "'>
                                " . htmlspecialchars($ambulance['ambulance_status']) . "
                            </span></td>
                            <td>" . htmlspecialchars($ambulance['location']) . "</td>
                            <td><button class='update-btn' data-ambulance='" . $ambulance['ambulance_id'] . "' onclick='updateStatus(this)'>Update Status</button></td>
                        </tr>";
}

// Return the updated HTML for crashes and ambulances
echo json_encode(['crashes' => $crash_html, 'ambulances' => $ambulance_html]);

// After assigning, update the daily count for the ambulance
if (isset($_POST['assign_crash_id']) && isset($_POST['ambulance_id'])) {
    $crash_id = $_POST['assign_crash_id'];
    $ambulance_id = $_POST['ambulance_id'];

    // Update the ambulance's daily count
    $stmt = $pdo->prepare("UPDATE ambulance SET daily_count = daily_count + 1 WHERE ambulance_id = :ambulance_id");
    $stmt->execute(['ambulance_id' => $ambulance_id]);

    // Assign the crash to the ambulance
    $stmt = $pdo->prepare("UPDATE crash SET ambulance_id = :ambulance_id WHERE crash_id = :crash_id");
    $stmt->execute(['ambulance_id' => $ambulance_id, 'crash_id' => $crash_id]);
    
    // Respond back with success message
    echo json_encode(['status' => 'success']);
}
?>
