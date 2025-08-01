<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once "../database/db.php";
require_once '../admin/maintenance_check.php'; // Adjust the path as needed
checkMaintenance('ambulance'); // or 'emergencyResponder', or 'ambulance'

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ambulance_name = $_POST['ambulance_name'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM ambulance WHERE ambulance_name = ?");
    $stmt->execute([$ambulance_name]);
    $ambulance = $stmt->fetch();

    if ($ambulance && password_verify($password, $ambulance['password'])) {
        $_SESSION['ambulance_id'] = $ambulance['ambulance_id'];
        $_SESSION['ambulance_name'] = $ambulance['ambulance_name'];
        header("Location: ambulance_landing.php");
        exit;
    } else {
        $error = "Invalid credentials.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ambulance Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #e9eff5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            padding: 20px;
        }

        .login-box {
            background: white;
            padding: 30px 40px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }

        .login-box h2 {
            text-align: center;
            color: #334e68;
            margin-bottom: 20px;
        }

        .login-box input[type="text"],
        .login-box input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .login-box button {
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .login-box button:hover {
            background-color: #0056b3;
        }

        .error {
            color: red;
            text-align: center;
            margin-top: 10px;
        }

        .back-button {
            display: inline-block;
            margin-bottom: 15px;
            text-align: center;
            background-color: #6c757d;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .back-button:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>

<div class="login-box">
    <a class="back-button" href="https://carcrashsystem.liveblog365.com/landing.php">&larr; Back to Dashboard</a>
    <h2>Ambulance Login</h2>
    <form method="post">
        <input type="text" name="ambulance_name" placeholder="Ambulance Name" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
    </form>
</div>

</body>
</html>
