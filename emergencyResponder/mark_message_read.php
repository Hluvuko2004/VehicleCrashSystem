<?php
session_start();
header('Content-Type: application/json');

// Check if responder is logged in
if (!isset($_SESSION['responder_name'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    http_response_code(401);
    exit;
}

// Read the raw POST data (assuming JSON)
$data = json_decode(file_get_contents('php://input'), true);

// Validate input
if (!isset($data['message_id']) || !is_numeric($data['message_id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid message ID']);
    http_response_code(400);
    exit;
}

$message_id = (int)$data['message_id'];

try {
    require_once "../database/db.php"; // your PDO connection

    // Prepare and execute update query
    $stmt = $pdo->prepare("UPDATE ambulance_messages SET is_read = 1 WHERE message_id = :id");
    $stmt->bindParam(':id', $message_id, PDO::PARAM_INT);

    if ($stmt->execute()) {
        // Check if a row was actually updated
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true]);
        } else {
            // No row updated — message_id might not exist or already read
            echo json_encode(['success' => false, 'error' => 'Message not found or already read']);
            http_response_code(404);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update message']);
        http_response_code(500);
    }
} catch (PDOException $e) {
    // Log error internally (optional)
    // error_log("DB error: " . $e->getMessage());

    echo json_encode(['success' => false, 'error' => 'Server error']);
    http_response_code(500);
}
