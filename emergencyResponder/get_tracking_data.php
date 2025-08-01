<?php
// Start session
session_start();

// Include database connection
require_once "../database/db.php";

// Check if the necessary parameters are passed
if (!isset($_GET['ambulance_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Ambulance ID is required']);
    exit();
}

$ambulance_id = $_GET['ambulance_id'];

// Fetch ambulance longitude and latitude
$stmt = $pdo->prepare("SELECT longitude, latitude FROM ambulance WHERE ambulance_id = ?");
$stmt->execute([$ambulance_id]);
$ambulance = $stmt->fetch();

// Check if ambulance data exists
if (!$ambulance) {
    echo json_encode(['status' => 'error', 'message' => 'Ambulance not found']);
    exit();
}

// Fetch the crash assigned to the ambulance (if any)
$stmt = $pdo->prepare("SELECT crash_id FROM crash WHERE ambulance_id = ?");
$stmt->execute([$ambulance_id]);
$crash = $stmt->fetch();

// Check if a crash is assigned to this ambulance
if (!$crash) {
    echo json_encode(['status' => 'error', 'message' => 'No crash assigned to this ambulance']);
    exit();
}

// Fetch crash location (longitude and latitude)
$stmt = $pdo->prepare("SELECT longitude, latitude FROM crash WHERE crash_id = ?");
$stmt->execute([$crash['crash_id']]);
$crashLocation = $stmt->fetch();

// Check if crash data exists
if (!$crashLocation) {
    echo json_encode(['status' => 'error', 'message' => 'Crash location not found']);
    exit();
}

// Prepare the response data
$response = [
    'ambulance' => $ambulance,
    'crash' => $crashLocation
];

// Return the data as JSON
echo json_encode($response);
?>
