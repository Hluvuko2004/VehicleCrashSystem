<?php
session_start();
require_once "../database/db.php";

require '../includes/PHPMailer.php';
require '../includes/SMTP.php';
require '../includes/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$successMessage = "";
$errorMessage = "";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Handle status toggling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_user'])) {
        $userId = $_POST['user_id'];
        $currentStatus = $_POST['current_status'];
        $newStatus = $currentStatus === 'Active' ? 'Deactivated' : 'Active';

        // Update user status
        $stmt = $pdo->prepare("UPDATE users SET user_status = ? WHERE userid = ?");
        $stmt->execute([$newStatus, $userId]);

        // Send email if reactivated
        if ($newStatus === 'Active') {
            $stmt = $pdo->prepare("SELECT name, surname, email FROM users WHERE userid = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if ($user && !empty($user['email'])) {
                $mail = new PHPMailer(true);

                try {
                    // SMTP setup
                     $mail = new PHPMailer();
            $mail->SMTPDebug = 0;

            $mail->isSMTP();
            $mail->Host = "smtp.gmail.com";
            $mail->SMTPAuth = true;
            $mail->SMTPSecure = "ssl";
            $mail->Port = 465;
            $mail->Username = "mampacalvin4@gmail.com"; // Change to your email
            $mail->Password = "dunb kapk qukh kned"; // Use App Password

                    // Recipients
                    $mail->setFrom("mampacalvin4@gmail.com", "Vehicle Crash Detector");
                    $mail->addAddress($user['email']);

                    // Email content
                    $mail->isHTML(true);
                    $mail->Subject = 'Your Account Has Been Reactivated';
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 30px;'>
                            <div style='max-width: 600px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1);'>
                                <h2 style='color: #2c3e50;'>Hi " . htmlspecialchars($user['name']) . " " . htmlspecialchars($user['surname']) . ",</h2>
                                <p style='font-size: 16px; color: #333;'>We are pleased to inform you that your account has been <strong style='color: green;'>reactivated</strong> by the administrator.</p>
                                <p style='font-size: 16px; color: #333;'>You can now log back into your account and continue using our services.</p>
                                <a href='https://carcrashsystem.liveblog365.com/' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background-color: #2980b9; color: white; text-decoration: none; border-radius: 5px;'>Log In Now</a>
                                <p style='margin-top: 30px; font-size: 14px; color: #888;'>Thank you,<br>Crash Detector Admin Team</p>
                            </div>
                        </div>
                    ";

                    $mail->send();
                    $successMessage = "User reactivated and email sent successfully.";
                } catch (Exception $e) {
                    $errorMessage = "User reactivated, but email failed: {$mail->ErrorInfo}";
                }
            }
        } else {
            $successMessage = "User status updated successfully.";
        }
    }
}

// Fetch users
$users = $pdo->query("SELECT userid, name, surname, email, user_status FROM users")->fetchAll();
$responders = $pdo->query("SELECT responder_id, name, status FROM emergency_responders")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users & Emergency Responders</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7f9;
            margin: 0;
            display: flex;
        }

        .main-content {
            margin-left: 240px;
            padding: 40px 20px;
            flex: 1;
            background: #f4f7f9;
            min-height: 100vh;
            display: flex;
            justify-content: center;
        }

        .content-wrapper {
            max-width: 1000px;
            width: 100%;
        }

        h2 {
            color: #2c3e50;
        }

        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            margin: 20px 0;
            border-radius: 8px;
            overflow-x: auto;
        }

        th, td {
            padding: 14px 18px;
            border-bottom: 1px solid #ccc;
            text-align: left;
            white-space: nowrap;
        }

        th {
            background-color: #2980b9;
            color: white;
        }

        button {
            background-color: #27ae60;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        button.deactivate {
            background-color: #c0392b;
        }

        button:hover {
            opacity: 0.9;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<?php include "./includes/sidebar.php"; ?>

<div class="main-content">
    <div class="content-wrapper">

        <?php if ($successMessage): ?>
            <div class="alert success"><?= htmlspecialchars($successMessage) ?></div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="alert error"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <h2>Manage Users</h2>
        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Toggle Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['userid']) ?></td>
                        <td><?= htmlspecialchars($user['name'] . ' ' . $user['surname']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= htmlspecialchars($user['user_status']) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="user_id" value="<?= $user['userid'] ?>">
                                <input type="hidden" name="current_status" value="<?= $user['user_status'] ?>">
                                <button
                                    type="submit"
                                    name="toggle_user"
                                    class="<?= $user['user_status'] === 'Active' ? 'deactivate' : '' ?>"
                                >
                                    <?= $user['user_status'] === 'Active' ? 'Deactivate' : 'Reactivate' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2>Manage Emergency Responders</h2>
        <table>
            <thead>
                <tr>
                    <th>Responder ID</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Toggle Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($responders as $responder): ?>
                    <tr>
                        <td><?= htmlspecialchars($responder['responder_id']) ?></td>
                        <td><?= htmlspecialchars($responder['name']) ?></td>
                        <td><?= htmlspecialchars($responder['status']) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="responder_id" value="<?= $responder['responder_id'] ?>">
                                <input type="hidden" name="current_status" value="<?= $responder['status'] ?>">
                                <button
                                    type="submit"
                                    name="toggle_responder"
                                    class="<?= $responder['status'] === 'Active' ? 'deactivate' : '' ?>"
                                >
                                    <?= $responder['status'] === 'Active' ? 'Deactivate' : 'Reactivate' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>
</div>

</body>
</html>
