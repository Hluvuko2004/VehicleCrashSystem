<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['ambulance_id'])) {
    http_response_code(403);
    echo "Not authorized";
    exit;
}

$ambulance_id = $_SESSION['ambulance_id'];
$data = json_decode(file_get_contents("php://input"), true);

// Print incoming data for debugging
echo "<pre>";
print_r($data);
echo "</pre>";

if (!empty($data['latitude']) && !empty($data['longitude'])) {
    $latitude = $data['latitude'];
    $longitude = $data['longitude'];
    $location = $data['location'];

    // Update latitude, longitude
    $stmt = $pdo->prepare("UPDATE ambulance SET latitude = ?, longitude = ?, updated_at = NOW() WHERE ambulance_id = ?");
    $stmt->execute([$latitude, $longitude, $ambulance_id]);

    if ($location) {
        $stmt = $pdo->prepare("UPDATE ambulance SET location = ? WHERE ambulance_id = ?");
        $stmt->execute([$location, $ambulance_id]);
        echo "Location updated: $location";
    } else {
        echo "Coordinates updated without location.";
    }
} else {
    http_response_code(400);
    echo "Invalid data";
}
?>
