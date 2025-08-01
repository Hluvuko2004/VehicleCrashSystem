<?php

session_start();
// Database Connection
include('config.php');
// Fetch messages from your SQL database table
$sql = "SELECT tutorName FROM tbtutors ORDER BY tutorName DESC LIMIT 100"; // Adjust the query as needed
$result = $con->query($sql);


$messages = array(); // Array to store messages

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Push each message into the $messages array
        $messages[] = array(
            'message' => $row['tutorName']
        );
    }
}he database connection
$con->close();

// Return the messages data as JSON
header('Content-Type: application/json');
echo json_encode($messages);
?>
