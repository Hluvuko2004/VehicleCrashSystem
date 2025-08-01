<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once "../database/db.php";
require_once '../admin/maintenance_check.php'; // Adjust the path as needed
checkMaintenance('emergencyResponder'); // or 'emergencyResponder', or 'ambulance'

$idno = $password = "";
$errors = [];



if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $idno = trim($_POST["idno"]);
    $password = $_POST["password"];

    if (empty($idno) || empty($password)) {
        $errors[] = "Both ID and Password are required.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM emergency_responders WHERE id_number = ?");
        $stmt->execute([$idno]);
        $responder = $stmt->fetch();

        if ($responder) {
            if ($responder['status'] !== 'Active') {
                $errors[] = "Account is deactivated. Contact admin.";
            } elseif (password_verify($password, $responder['password'])) {
                $_SESSION['responder_id'] = $responder['responder_id'];
                $_SESSION['responder_name'] = $responder['name'];
                header("Location: emergency_landing.php");
                exit();
            } else {
                $errors[] = "Incorrect password.";
            }
        } else {
            $errors[] = "ID not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Emergency Responder Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <style>
    body { font-family: Arial, sans-serif; padding: 40px; background: #f5f5f5; }
    .container { max-width: 500px; margin: auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 8px rgba(0,0,0,0.1); }
    input[type="text"], input[type="password"] {
      width: 100%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ccc;
    }
    button {
      width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 5px;
    }
    .error { color: red; padding: 10px; background: #ffe0e0; border-radius: 5px; margin-bottom: 10px; }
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

<div class="container">
   <a class="back-button" href="https://carcrashsystem.liveblog365.com/landing.php">&larr; Back to Dashboard</a>
   
  <h2>Emergency Responder Login</h2>

  <?php if (!empty($errors)): ?>
    <div class="error">
      <?php foreach ($errors as $err): ?>
        <p><?= htmlspecialchars($err) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="POST">
    <input type="text" name="idno" placeholder="Responder ID" value="<?= htmlspecialchars($idno) ?>" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Login</button>
  </form>
</div>

</body>
</html>
