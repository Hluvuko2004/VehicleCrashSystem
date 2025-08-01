<?php
session_start();
require_once "../database/db.php";

// Load PHPMailer
require '../includes/PHPMailer.php';
require '../includes/SMTP.php';
require '../includes/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$name = $surname = $idno = $email = $phone = $address = $password = $confirm = "";
$errors = [];
$success = "";

function isValidSouthAfricanID($idno) {
    if (strlen($idno) != 13 || !is_numeric($idno)) return false;
    $year = substr($idno, 0, 2);
    $month = substr($idno, 2, 2);
    $day = substr($idno, 4, 2);
    if (!checkdate($month, $day, "20" . $year)) return false;

    $sum = 0;
    $reverseID = strrev($idno);
    for ($i = 0; $i < 13; $i++) {
        $num = (int)$reverseID[$i];
        if ($i % 2 == 1) {
            $num *= 2;
            if ($num > 9) $num -= 9;
        }
        $sum += $num;
    }
    return $sum % 10 == 0;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $surname = trim($_POST["surname"]);
    $idno = trim($_POST["idno"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);
    $password = $_POST["password"];
    $confirm = $_POST["confirm"];

    if (empty($name) || empty($surname) || empty($idno) || empty($email) || empty($phone) || empty($address) || empty($password) || empty($confirm)) {
        $errors[] = "All fields are required.";
    }
    if (!isValidSouthAfricanID($idno)) {
        $errors[] = "ID Number must be a valid South African ID number.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (!preg_match('/^\d{10,15}$/', $phone)) {
        $errors[] = "Phone number must be 10 to 15 digits.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id_number = ?");
        $stmt->execute([$idno]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "ID Number already exists.";
        }
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, surname, id_number, email, phone, address, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $surname, $idno, $email, $phone, $address, $hashed])) {
            // Send confirmation email
            $mail = new PHPMailer();
            $mail->isSMTP();
            $mail->Host = "smtp.gmail.com";
            $mail->SMTPAuth = true;
            $mail->SMTPSecure = "tls";
            $mail->Port = 587;
            $mail->Username = "mampacalvin4@gmail.com"; // Change to your email
            $mail->Password = "xvytckxdxycvypcs"; // Use App Password
            $mail->Subject = "Welcome to Crash Detector!";
            $mail->setFrom("mampacalvin4@gmail.com", "Vehicle Crash Detector");
            $mail->addAddress($email);
            $mail->isHTML(true);

            $mail->Body = "
				<div style='font-family: Arial, sans-serif; color: #333; background-color: #f9f9f9; padding: 20px; border-radius: 10px; max-width: 600px; margin: auto;'>
				  <div style='background-color: #004085; padding: 15px; border-radius: 10px 10px 0 0; color: white; text-align: center;'>
					<h2 style='margin: 0;'>Welcome, $name $surname!</h2>
				  </div>
				  <div style='padding: 20px; background-color: white; border: 1px solid #ddd; border-top: none;'>
					<p style='font-size: 16px;'>Thank you for registering on our system.</p>
					<p style='font-size: 15px;'>Here are your registration details:</p>
					<ul style='list-style: none; padding-left: 0;'>
					  <li><strong>ID Number:</strong> $idno</li>
					  <li><strong>Email:</strong> $email</li>
					  <li><strong>Phone:</strong> $phone</li>
					  <li><strong>Address:</strong> $address</li>
					</ul>
					<p style='margin-top: 20px; font-size: 15px;'>You can now login and start using the platform:</p>
					<div style='text-align: center; margin: 20px 0;'>
					  <a href='https://carcrashsystem.liveblog365.com/' 
						 style='background-color: #28a745; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>
						 Login Here
					  </a>
					</div>
					<p style='font-size: 14px;'>If you did not initiate this registration, please ignore this message.</p>
					<p style='margin-top: 30px;'>Regards,<br><strong>Vehicle Crash Detector Team</strong></p>
				  </div>
				</div>
				";


            if (!$mail->send()) {
                $errors[] = "Registration successful but email could not be sent.";
            } else {
                $success = "Registration successful! A confirmation email has been sent. <a href='login.php'>Login here</a>.";
                $name = $surname = $idno = $email = $phone = $address = "";
            }
        } else {
            $errors[] = "Registration failed. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Registration</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    body { font-family: Arial, sans-serif; margin: 0; padding: 40px; background: #f7f7f7; }
    .container { max-width: 500px; margin: auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
    h2 { text-align: center; }
    input[type="text"], input[type="email"], input[type="password"], textarea {
      width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #ccc;
    }
    button {
      width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 5px;
    }
    .message { padding: 10px; margin-bottom: 15px; border-radius: 5px; }
    .error { background: #ffe0e0; color: #a00; }
    .success { background: #e0ffe0; color: #080; }
    @media(max-width: 600px) {
      .container { padding: 20px; }
    }
  </style>
</head>
<body>
<div class="container">
  <h2>User Registration</h2>

  <?php if (!empty($errors)): ?>
    <div class="message error">
      <?php foreach ($errors as $error): ?>
        <p><?= htmlspecialchars($error) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="message success"><?= $success ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="text" name="name" placeholder="First Name" value="<?= htmlspecialchars($name) ?>" required>
    <input type="text" name="surname" placeholder="Last Name" value="<?= htmlspecialchars($surname) ?>" required>
    <input type="text" name="idno" placeholder="South African ID Number" value="<?= htmlspecialchars($idno) ?>" required>
    <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($email) ?>" required>
    <input type="text" name="phone" placeholder="Phone Number" value="<?= htmlspecialchars($phone) ?>" required>
    <textarea name="address" placeholder="Address" required><?= htmlspecialchars($address) ?></textarea>
    <input type="password" name="password" placeholder="Password" required>
    <input type="password" name="confirm" placeholder="Confirm Password" required>
    <button type="submit">Register</button>
  </form>
  <p style="text-align:center; margin-top: 10px;">Already have an account? <a href="login.php">Login</a></p>
</div>
</body>
</html>
