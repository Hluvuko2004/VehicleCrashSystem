<?php
require_once "../database/db.php";

$ambulance_id = $_GET['ambulance_id'] ?? null;

if (!$ambulance_id) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing ambulance_id']);
    exit;
}

$stmt = $pdo->prepare("SELECT latitude, longitude FROM ambulance WHERE ambulance_id = ?");
$stmt->execute([$ambulance_id]);
$ambulance = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');

if (!$ambulance) {
    echo json_encode(['error' => 'Ambulance not found']);
    exit;
}

echo json_encode([
    'latitude' => $ambulance['latitude'],
    'longitude' => $ambulance['longitude']
]);
exit;
