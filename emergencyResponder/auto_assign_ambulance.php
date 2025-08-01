<?php
require_once "../database/db.php";

// Fetch all unassigned crashes for today
$stmt = $pdo->prepare("SELECT crash_id FROM crash WHERE DATE(time) = CURDATE() AND crash_status = 'Pending'");
$stmt->execute();
$unassigned_crashes = $stmt->fetchAll();

// Fetch ambulances that are active AND have not been assigned to a crash today
$stmt = $pdo->prepare("
    SELECT a.ambulance_id, a.daily_count
    FROM ambulance a
    WHERE a.ambulance_status = 'Active'
	AND a.location != 'Location A'
    AND NOT EXISTS (
        SELECT 1 FROM crash c
        WHERE c.ambulance_id = a.ambulance_id
        AND DATE(c.time) = CURDATE()
        AND c.crash_status = 'Assigned'
    )
");
$stmt->execute();
$available_ambulances = $stmt->fetchAll();

// Sort ambulances by lowest daily_count first
usort($available_ambulances, function ($a, $b) {
    return $a['daily_count'] - $b['daily_count'];
});

$assigned_count = 0;

foreach ($unassigned_crashes as $crash) {
    if (empty($available_ambulances)) {
        echo json_encode(['status' => 'error', 'message' => 'No available ambulances to assign!']);
        exit;
    }

    // Assign the ambulance with the least daily_count
    $ambulance = array_shift($available_ambulances);
    $ambulance_id = $ambulance['ambulance_id'];
    $crash_id = $crash['crash_id'];

    // Update crash with ambulance assignment
    $update_crash = $pdo->prepare("UPDATE crash SET ambulance_id = ?, crash_status = 'Assigned' WHERE crash_id = ?");
    $update_crash->execute([$ambulance_id, $crash_id]);

    // Update ambulance status and increment daily_count
    $update_ambulance = $pdo->prepare("UPDATE ambulance SET ambulance_status = 'Assigned', daily_count = daily_count + 1 WHERE ambulance_id = ?");
    $update_ambulance->execute([$ambulance_id]);

    $assigned_count++;
}

echo json_encode(['status' => 'success', 'assigned' => $assigned_count]);
exit;
