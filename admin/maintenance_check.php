<?php
require_once "../database/db.php";

function checkMaintenance($sectionName) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT status FROM maintenance WHERE section = :section");
        $stmt->execute(['section' => $sectionName]);
        $status = $stmt->fetchColumn();

       if ($status === 'maintenance') {
    header('Location: /maintenance_notice.php');
    exit();
}
    } catch (PDOException $e) {
        // Optional: log error or handle gracefully
        die("Maintenance check failed: " . $e->getMessage());
    }
}
?>
