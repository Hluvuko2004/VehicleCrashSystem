<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once "../database/db.php";
require_once '../admin/maintenance_check.php'; // Adjust the path as needed
checkMaintenance('user'); // or 'emergencyResponder', or 'ambulance'


require '../includes/PHPMailer.php';
require '../includes/SMTP.php';
require '../includes/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$idno = $password = "";
$errors = [];
$success = "";
$fp_message = "";
$contact_message = "";
$show_contact_form = false;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["login_submit"])) {
    $idno = trim($_POST["idno"]);
    $password = $_POST["password"];

    $maxAttempts = 5;
    $lockoutTime = 15 * 60;

    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }

    $now = time();
    $attempts = $_SESSION['login_attempts'][$idno] ?? ['count' => 0, 'last_attempt' => 0];
    
	
    if (empty($idno) || empty($password)) {
        $errors[] = "Both ID Number and password are required.";
    } elseif ($attempts['count'] >= $maxAttempts) {
        // Deactivate the account in the database
        $update = $pdo->prepare("UPDATE users SET user_status = 'Deactivated' WHERE id_number = ?");
        $update->execute([$idno]);

        $errors[] = "You have reached the maximum login attempts. Your account has been deactivated. Please contact admin.";
		$show_contact_form = true; // Trigger contact form
    } else {
        // Fetch user by ID number
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id_number = ?");
        $stmt->execute([$idno]);
        $user = $stmt->fetch();

        if ($user) {
            if ($user['user_status'] !== 'Active') {
                $errors[] = "Account is deactivated. Contact the admin to reactivate your account.";
				$show_contact_form = true; // Trigger contact form
            } elseif (password_verify($password, $user['password'])) {
                // Successful login
                unset($_SESSION['login_attempts'][$idno]);

                $_SESSION['user_id'] = $user['userid'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_surname'] = $user['surname'];

                header("Location: landing_page.php");
                exit();
            } else {
                // Failed login
                $attempts['count'] += 1;
                $attempts['last_attempt'] = $now;
                $_SESSION['login_attempts'][$idno] = $attempts;

                $remaining = $maxAttempts - $attempts['count'];
                if ($remaining > 0) {
                    $errors[] = "Invalid ID Number or password. You have $remaining attempt(s) left.";
                } else {
                    $update = $pdo->prepare("UPDATE users SET user_status = 'Deactivated' WHERE id_number = ?");
                    $update->execute([$idno]);
                    $errors[] = "You have reached the maximum login attempts. Your account has been deactivated. Please contact admin.";
                }
            }
        } else {
            $errors[] = "Invalid ID Number or password.";
        }
    }
}

// Forgot Password
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["forgot_submit"])) {
    $fp_idno = trim($_POST["forgot_idno"]);

    if (!empty($fp_idno)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id_number = ?");
        $stmt->execute([$fp_idno]);
        $user = $stmt->fetch();

        if ($user) {
            $tempPassword = bin2hex(random_bytes(4)); // 8-character temp password
            $hashed = password_hash($tempPassword, PASSWORD_DEFAULT);

            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id_number = ?");
            $update->execute([$hashed, $fp_idno]);

            $to = $user['email'];
            $mail = new PHPMailer();
            $mail->isSMTP();
            $mail->Host = "smtp.gmail.com";
            $mail->SMTPAuth = true;
            $mail->SMTPSecure = "tls";
            $mail->Port = 587;
            $mail->Username = "mampacalvin4@gmail.com"; // Change to your email
            $mail->Password = "dunb kapk qukh kned"; // Use App Password
            $mail->Subject = "Temporary Password - Vehicle Crash Detector";
            $mail->setFrom("mampacalvin4@gmail.com", "Vehicle Crash Detector");
            $mail->addAddress($to);
            $mail->isHTML(true);

            $mail->Body = "
            <div style='font-family: Arial, sans-serif; background-color: #f9f9f9; padding: 20px; border-radius: 10px; max-width: 600px; margin: auto;'>
              <div style='background-color: #004085; padding: 15px; border-radius: 10px 10px 0 0; color: white; text-align: center;'>
                <h2>Hello, {$user['name']} {$user['surname']}</h2>
              </div>
              <div style='padding: 20px; background-color: white; border: 1px solid #ddd; border-top: none;'>
                <p>You requested a password reset.</p>
                <p>Your temporary password is:</p>
                <p style='font-size: 18px; font-weight: bold; color: #004085;'>$tempPassword</p>
                <p>Please <strong>login</strong> and change your password immediately.Note that your password will reflect on your Mobile Application after 24Hours.</p>
                <div style='text-align: center; margin: 20px 0;'>
                  <a href='https://carcrashsystem.liveblog365.com/'
                     style='background-color: #28a745; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Login Now</a>
                </div>
                <p>If you did not request this, ignore this email.</p>
                <p>Regards,<br><strong>Vehicle Crash Detector Team</strong></p>
              </div>
            </div>";

            if (!$mail->send()) {
                $fp_message = "<div class='message error'>Password updated but email could not be sent.</div>";
            } else {
                $fp_message = "<div class='message success'>Temporary password sent to your email.</div>";
            }
        } else {
            $fp_message = "<div class='message error'>ID Number not found or user has no email address.</div>";
        }
    } else {
        $fp_message = "<div class='message error'>Please enter your ID Number.</div>";
    }
}


// Handle contact message to admin
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["send_admin_message"])) {
    $contact_idno = trim($_POST["contact_idno"]);
    $admin_message = trim($_POST["admin_message"]);

    if (!empty($contact_idno) && !empty($admin_message)) {
        $stmt = $pdo->prepare("INSERT INTO admin_messages (id_number, message, created_at,status) VALUES (?, ?, NOW(), 'Pending')");
        $stmt->execute([$contact_idno, $admin_message]);

        $success = "Your message has been sent to the admin. You will receive a response soon.";
    } else {
        $errors[] = "Please enter a message.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f7f7f7;
      padding: 40px;
    }
    .container {
      max-width: 500px;
      margin: auto;
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    h2 {
      text-align: center;
      margin-bottom: 20px;
    }
    input[type="text"], input[type="password"] {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      border-radius: 5px;
      border: 1px solid #ccc;
    }
    button {
      width: 100%;
      padding: 10px;
      background: #007bff;
      color: white;
      border: none;
      border-radius: 5px;
      font-size: 16px;
    }
    .message {
      padding: 10px;
      margin-bottom: 15px;
      border-radius: 5px;
    }
    .error {
      background: #ffe0e0;
      color: #a00;
    }
    .success {
      background: #e0ffe0;
      color: #080;
    }
    @media(max-width: 600px) {
      .container {
        padding: 20px;
      }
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

<div class="container">
   <a class="back-button" href="https://carcrashsystem.liveblog365.com/landing.php">&larr; Back to Dashboard</a>
   
  <h2>User Login</h2>

  <?php if (!empty($errors)): ?>
    <div class="message error">
      <?php foreach ($errors as $error): ?>
        <p><?= htmlspecialchars($error) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php if (!empty($success)): ?>
  <div class="message success" id="successMessage">
    <?= htmlspecialchars($success) ?>
  </div>
<?php endif; ?>

<?php if (!empty($fp_message)) echo $fp_message; ?>


  <form method="POST">
    <input type="text" name="idno" placeholder="ID Number" value="<?= htmlspecialchars($idno) ?>" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit" name="login_submit">Login</button>
  </form>

  <p style="text-align:center; margin-top: 10px;">
    Don't have an account? <a href="http://vehiclecrashdetector.onlinewebshop.net/user/register.php">Register here</a>
  </p>
</div>

<!-- Forgot Password Trigger -->
<p style="text-align:center;">
  <a href="#" onclick="document.getElementById('forgotModal').style.display='block'">Forgot Password?</a>
</p>

<!-- Forgot Password Modal -->
<div id="forgotModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:#00000090; z-index:1000; padding-top:60px;">
  <div style="background:white; max-width:400px; margin:auto; padding:20px; border-radius:10px; position:relative;">
    <span onclick="document.getElementById('forgotModal').style.display='none'" style="position:absolute; top:10px; right:15px; font-size:20px; cursor:pointer;">&times;</span>
    <h3 style="text-align:center;">Reset Password</h3>
    <?= $fp_message ?>
    <form method="POST">
      <input type="text" name="forgot_idno" placeholder="Enter your ID Number" style="width:100%; padding:10px; margin:15px 0;" required>
      <button type="submit" name="forgot_submit" style="width:100%; padding:10px; background:#007bff; color:white; border:none; border-radius:5px;">Send Temporary Password</button>
    </form>
  </div>
</div>

<?php if ($show_contact_form): ?>
  <div class="container" style="margin-top:20px;">
    <h3 style="text-align:center;">Contact Admin</h3>
	<p style="text-align:center;">Why is the account deactivated!</p>
    <form method="POST">
      <textarea name="admin_message" placeholder="Write your message to the admin..." rows="4" style="width:100%; padding:10px; border-radius:5px; border:1px solid #ccc;" required></textarea>
      <input type="hidden" name="contact_idno" value="<?= htmlspecialchars($idno) ?>">
      <button type="submit" name="send_admin_message" style="margin-top:10px;">Send Message</button>
    </form>
  </div>
<?php endif; ?>

<script>
  // Run the insert_users.php silently on page load
  fetch('https://carcrashsystem.liveblog365.com/insert_users.php')
    .then(response => {
      if (!response.ok) {
        console.error('Silent insert_users.php failed.');
      }
    })
    .catch(error => console.error('Error calling insert_users.php:', error));
</script>
<script>
  setTimeout(function() {
    location.reload();
  }, 60000); // 60,000 milliseconds = 60 seconds
</script>


</body>



</html>
