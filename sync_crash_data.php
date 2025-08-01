<?php
// ProFreeHost DB connection
require_once "./database/db.php"; // Make sure this connects to your ProFreeHost DB

// PHPMailer includes
require './includes/PHPMailer.php';
require './includes/SMTP.php';
require './includes/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$awardspace_api = "http://vehiclecrashdetector.onlinewebshop.net/get_crash_data.php";

// Fetch data from AwardSpace
$ch = curl_init($awardspace_api);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

// Check if we got valid data
if (!$data || !$data['success']) {
    echo "Failed to fetch data: " . ($data['message'] ?? "Unknown error");
    exit;
}

$inserted = 0;
$skipped = 0;
try {
    foreach ($data['data'] as $crash) {
        // Check if crash already exists
        $check = $pdo->prepare("SELECT crash_id FROM crash WHERE crash_id = ?");
        $check->execute([$crash['crash_id']]);
        if ($check->rowCount() > 0) {
            $skipped++;
            continue;
        }

       $userCheckStmt = $pdo->prepare("SELECT name FROM users WHERE userid = ?");
$userCheckStmt->execute([$crash['userid']]);
$userInfo = $userCheckStmt->fetch(PDO::FETCH_ASSOC);

if (!$userInfo) {
    // Create dummy user
    $dummyUser = $pdo->prepare("INSERT INTO users (userid, name, email) VALUES (?, ?, ?)");
    $dummyUser->execute([$crash['userid'], 'Unknown', 'unknown@example.com']);
    $userInfo = ['name' => 'Unknown'];
}


        // Insert crash
        $stmt = $pdo->prepare("INSERT INTO crash (crash_id, userid, time, location, latitude, longitude, crash_status)
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $crash['crash_id'],
            $crash['userid'],
            $crash['time'],
            $crash['location'],
            $crash['latitude'],
            $crash['longitude'],
            $crash['crash_status']
        ]);
        $inserted++;

        // --- Send Email to Next of Kin ---
        $stmt2 = $pdo->prepare("SELECT name, email, phone1, phone2, relation FROM next_of_kin WHERE userid = ?");
        $stmt2->execute([$crash['userid']]);
        $nextOfKinList = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        $emergencyContact = "0646941625";

        foreach ($nextOfKinList as $kin) {
            $toEmail = $kin['email'];
            if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = "smtp.gmail.com";
                $mail->SMTPAuth = true;
                $mail->Username = "mampacalvin4@gmail.com";
                $mail->Password = "dunb kapk qukh kned";
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('no-reply@vehiclecrashdetector.com', 'Crash Detector System');
                $mail->addAddress($toEmail);
                $mail->isHTML(true);
                $mail->Subject = '🚨 Crash Alert: Your Relative is in an Accident';

                $mail->Body = "
                    <div style='font-family: Arial, sans-serif; background-color: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #ddd; max-width: 600px; margin: auto;'>
                        <h2 style='color: #d32f2f;'>🚨 Crash Alert Notification</h2>
                        <p>Dear <strong>{$kin['name']}</strong>,</p>
                        <p>Your relative <strong>(: {$userInfo['name']})</strong> has been involved in a crash. Please review the details below:</p>
                        <table style='width: 100%; border-collapse: collapse; margin-top: 15px;'>
                            <tr>
                                <td style='padding: 8px; border: 1px solid #ccc; font-weight: bold;'>Location</td>
                                <td style='padding: 8px; border: 1px solid #ccc;'>{$crash['location']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px; border: 1px solid #ccc; font-weight: bold;'>Your Relation</td>
                                <td style='padding: 8px; border: 1px solid #ccc;'>{$kin['relation']}</td>
                            </tr>
                        </table>
                        <p style='margin-top: 20px;'>If you're able to assist, please reach out to them or emergency responders immediately.</p>
                        <div style='margin-top: 20px; background-color: #fce4ec; padding: 10px 15px; border-left: 5px solid #d32f2f;'>
                            <strong>🚑 Emergency Responder Contact:</strong> $emergencyContact
                        </div>
                        <p style='margin-top: 30px; font-size: 14px; color: #555;'>Stay safe,<br><strong>Vehicle Crash Detector System</strong></p>
                    </div>
                ";

                $mail->AltBody = "Dear {$kin['name']},\n\nYour relative (: {$userInfo['name']}) has been involved in a crash.\n\n"
                               . "Crash Status: {$crash['crash_status']}\nLocation: {$crash['location']}\nLatitude: {$crash['latitude']}\nLongitude: {$crash['longitude']}\n"
                               . "Relation: {$kin['relation']}\n\nEmergency Responder Contact: $emergencyContact\n\nStay safe,\nVehicle Crash Detector System";

                $mail->send();
            } catch (Exception $e) {
                error_log("PHPMailer Error for {$kin['email']}: " . $mail->ErrorInfo);
            }
        }
    }

    echo "✅ Synced successfully: $inserted inserted, $skipped skipped (already exists).";
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage();
}
?>
