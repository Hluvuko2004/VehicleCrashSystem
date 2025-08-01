<?php
require_once "../database/db.php";

if (isset($_POST['ambulance_id'])) {
    $ambulance_id = $_POST['ambulance_id'];

    // Fetch current status
    $stmt = $pdo->prepare("SELECT ambulance_status FROM ambulance WHERE ambulance_id = ?");
    $stmt->execute([$ambulance_id]);
    $ambulance = $stmt->fetch();

    if (!$ambulance) {
        echo "Ambulance not found!";
        exit;
    }

    $current_status = $ambulance['ambulance_status'];
    $new_status = $current_status; // Default to no change

    if ($current_status === 'Assigned') {
        echo "Cannot manually change status while ambulance is assigned to a crash.";
        exit;
    } elseif ($current_status === 'Active') {
        $new_status = 'Not Active';
    } elseif ($current_status === 'Not Active') {
        $new_status = 'Active';
    }

    // Update status
    $stmt = $pdo->prepare("UPDATE ambulance SET ambulance_status = ? WHERE ambulance_id = ?");
    $stmt->execute([$new_status, $ambulance_id]);

    echo "Ambulance status updated to: $new_status";
}
?>
