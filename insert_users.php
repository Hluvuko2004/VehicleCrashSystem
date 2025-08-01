<?php

require_once "./database/db.php"; // AwardSpace DB connection

// PHPMailer files
require './includes/PHPMailer.php';
require './includes/SMTP.php';
require './includes/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

date_default_timezone_set('Africa/Johannesburg');


ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$profreehost_api = "http://vehiclecrashdetector.onlinewebshop.net/get_users_list.php"; // ProFreeHost API

// Fetch data using cURL
$ch = curl_init($profreehost_api);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if (!$data || !isset($data["success"]) || !$data["success"]) {
    die(json_encode(["success" => false, "message" => "Failed to fetch or invalid response from ProFreeHost API."]));
}

$inserted = 0;

foreach ($data["data"] as $user) {
    $check = $pdo->prepare("SELECT userid FROM users WHERE id_number = ? OR email = ?");
    $check->execute([$user["id_number"], $user["email"]]);

    if ($check->rowCount() === 0) {
        $insert = $pdo->prepare("
            INSERT INTO users (userid, name, surname, id_number, email, phone, address, password, user_status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $user_status = $user["user_status"] ?? "active";
        $created_at = $user["created_at"] ?? date("Y-m-d H:i:s");
        $updated_at = $user["updated_at"] ?? date("Y-m-d H:i:s");

        $success = $insert->execute([
            $user["userid"],
            $user["name"],
            $user["surname"],
            $user["id_number"],
            $user["email"],
            $user["phone"],
            $user["address"],
            $user["password"],
            $user_status,
            $created_at,
            $updated_at
        ]);

        if ($success) {
            $inserted++;

            // --- Send Welcome Email ---
            try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Debug output for troubleshooting
    $mail->Debugoutput = 'echo'; // Or 'error_log' to log to server error log

    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'mampacalvin4@gmail.com';
    $mail->Password = 'xvytckxdxycvypcs';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom('mampacalvin4@gmail.com', 'Vehicle Crash Detector');
    $mail->addAddress($user['email']);
    $mail->isHTML(true);
    $mail->Subject = 'Welcome to Crash Detector!';

    $mail->Body = "
        <div style='font-family: Arial, sans-serif; color: #333; background-color: #f9f9f9; padding: 20px; border-radius: 10px; max-width: 600px; margin: auto;'>
          <div style='background-color: #004085; padding: 15px; border-radius: 10px 10px 0 0; color: white; text-align: center;'>
            <h2 style='margin: 0;'>Welcome, {$user['name']} {$user['surname']}!</h2>
          </div>
          <div style='padding: 20px; background-color: white; border: 1px solid #ddd; border-top: none;'>
            <p style='font-size: 16px;'>Thank you for registering on our system.</p>
            <p style='font-size: 15px;'>Here are your registration details:</p>
            <ul style='list-style: none; padding-left: 0;'>
              <li><strong>ID Number:</strong> {$user['id_number']}</li>
              <li><strong>Email:</strong> {$user['email']}</li>
              <li><strong>Phone:</strong> {$user['phone']}</li>
              <li><strong>Address:</strong> {$user['address']}</li>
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

    $mail->send();
} catch (Exception $e) {
    error_log('Mailer Error: ' . $mail->ErrorInfo);
    error_log('Exception: ' . $e->getMessage());
}

        }
    }
}

echo json_encode([
    "success" => true,
    "inserted" => $inserted,
    "message" => "$inserted new user(s) inserted into AwardSpace DB."
]);
