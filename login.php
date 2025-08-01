<?php
header('Content-Type: application/json');

require_once "./database/db.php";

// Get POST data safely
$id_number = isset($_POST['id_number']) ? $_POST['id_number'] : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if (empty($id_number) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "Please provide id_number and password"]);
    exit();
}

try {
    // Prepare and execute the query using PDO
    $stmt = $pdo->prepare("SELECT name, surname, id_number FROM users WHERE id_number = :id_number AND password = :password");
    $stmt->execute([
        ':id_number' => $id_number,
        ':password' => $password  // Note: passwords should be hashed in real apps!
    ]);

    if ($stmt->rowCount() === 1) {
        $row = $stmt->fetch();
        echo json_encode([
            "status" => "success",
            "name" => $row['name'],
            "surname" => $row['surname'],
            "id_number" => $row['id_number']
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid credentials"]);
    }
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
