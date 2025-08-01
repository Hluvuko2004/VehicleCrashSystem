<?php
require_once "../database/db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ambulance_name = $_POST['ambulance_name'];
    $ambulance_status = $_POST['ambulance_status'];
    $contact_number = $_POST['contact_number'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT INTO ambulance (ambulance_name, ambulance_status, contact_number, password, created_at, updated_at) 
                           VALUES (?, ?, ?, ?, NOW(), NOW())");
    $stmt->execute([$ambulance_name, $ambulance_status, $contact_number, $password]);

    header("Location: emergency_landing.php?success=1");
    exit();
}
?>
<?php
require_once "../database/db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ambulance_name = $_POST['ambulance_name'];
    $ambulance_status = $_POST['ambulance_status'];
    $contact_number = $_POST['contact_number'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT INTO ambulance (ambulance_name, ambulance_status, contact_number, password, created_at, updated_at) 
                           VALUES (?, ?, ?, ?, NOW(), NOW())");
    $stmt->execute([$ambulance_name, $ambulance_status, $contact_number, $password]);

    header("Location: emergency_landing.php?success=1");
    exit();
}
?>
