<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['ambulance_id'])) {
    http_response_code(403);
    echo "Not authorized";
    exit;
}

$ambulance_id = $_SESSION['ambulance_id'];

$stmt = $pdo->prepare("SELECT latitude, longitude FROM ambulance WHERE ambulance_id = ?");
$stmt->execute([$ambulance_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if ($data && !empty($data['latitude']) && !empty($data['longitude'])) {
    echo json_encode([
        "lat" => $data['latitude'],
        "lng" => $data['longitude']
    ]);
} else {
    http_response_code(404);
    echo "Coordinates not found.";
}

?>
