<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../database/db.php';

$user_id = $_SESSION['user_id'];
$message = "";

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE userid = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Extract initials for navbar
$initials = strtoupper(substr($user['name'], 0, 1) . substr($user['surname'], 0, 1));

// Phone validation
function isValidPhone($phone) {
    return preg_match('/^(?:\+27|0)[6-8][0-9]{8}$/', $phone);
}

// Password validation
function isStrongPassword($password) {
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d.*\d)(?=.*[\W_]).{8,}$/', $password);
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($phone) || empty($address)) {
        $message = "Email, phone, and address are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } elseif (!isValidPhone($phone)) {
        $message = "Phone must be a valid South African number starting with +27 or 0.";
    } elseif (!empty($password) && !isStrongPassword($password)) {
        $message = "Password must be at least 8 characters long with 1 uppercase, 1 lowercase, 2 digits, and 1 special character.";
    } else {
        try {
            $fields = [$email, $phone, $address];
            $sql = "UPDATE users SET email = ?, phone = ?, address = ?, updated_at = NOW()";

            if (!empty($password)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $sql .= ", password = ?";
                $fields[] = $hashedPassword;
            }

            $sql .= " WHERE userid = ?";
            $fields[] = $user_id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($fields);

            $message = "Profile updated successfully! Note: changes may take up to 24 hours to reflect in the system.";
        } catch (Exception $e) {
            $message = "Error updating profile: " . $e->getMessage();
        }
    }
}

// Handle deactivation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deactivate'])) {
    $stmt = $pdo->prepare("UPDATE users SET user_status = 'Deactivated', updated_at = NOW() WHERE userid = ?");
    $stmt->execute([$user_id]);
    session_destroy();
    header("Location: login.php?message=Account deactivated.");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
        }
        .container {
            margin-top: 60px;
            max-width: 600px;
        }
        .card {
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .readonly {
            background-color: #e9ecef;
        }
        .navbar {
            background: #334e68;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar h2 {
            margin: 0;
            font-size: 20px;
        }
        .navbar-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-circle {
            width: 40px;
            height: 40px;
            background: #e0e7ff;
            color: #334e68;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .logout-link {
            color: #e0e7ff;
            text-decoration: none;
            font-size: 14px;
        }
        .logout-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div class="container-fluid">
        <h2>Edit Profile</h2>
        <div class="navbar-right">
            <a href="edit_profile.php"><div class="user-circle"><?= $initials ?> </div> </a>
            <a class="logout-link" href="logout.php">Logout</a>
        </div>
    </div>
</div>

<div class="container">
    <a href="landing_page.php" class="btn btn-secondary my-3">&larr; Back</a>
    <div class="card">
        <h3 class="mb-4">Edit Profile</h3>

        <?php if ($message): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">First Name</label>
                <input type="text" class="form-control readonly" value="<?= htmlspecialchars($user['name']) ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label">Last Name</label>
                <input type="text" class="form-control readonly" value="<?= htmlspecialchars($user['surname']) ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label">ID Number</label>
                <input type="text" class="form-control readonly" value="<?= htmlspecialchars($user['id_number']) ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label">Email*</label>
                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Phone*</label>
                <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Address*</label>
                <textarea class="form-control" name="address" rows="3" required><?= htmlspecialchars($user['address']) ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">New Password (leave blank to keep current)</label>
                <input type="password" class="form-control" name="password" placeholder="New secure password">
            </div>
            <button type="submit" name="update" class="btn btn-primary">Update Profile</button>
        </form>

        <form method="POST" onsubmit="return confirm('Are you sure you want to deactivate your account?');" class="mt-4">
            <button type="submit" name="deactivate" class="btn btn-danger w-100">Deactivate Profile</button>
        </form>
    </div>
</div>

</body>
</html>
