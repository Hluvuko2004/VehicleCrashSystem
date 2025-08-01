<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../database/db.php';

$user_name = $_SESSION['user_name'];
$user_surname = $_SESSION['user_surname'];
$initials = strtoupper(substr($user_name, 0, 1) . substr($user_surname, 0, 1));

$stmt = $pdo->query("SELECT * FROM management_updates ORDER BY created_at DESC");
$updates = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>All Management Updates</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f4f6f8;
      font-family: Arial, sans-serif;
    }
    .navbar {
      background: #334e68;
      color: white;
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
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
    .container {
      max-width: 900px;
      margin: 30px auto;
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 0 8px rgba(0,0,0,0.05);
    }
    .update-item {
      margin-bottom: 20px;
      padding: 15px;
      background: #f1f5f9;
      border-radius: 8px;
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

<div class="navbar">
  <h2>All Management Updates</h2>
  <div class="navbar-right">
    <a href="edit_profile.php"><div class="user-circle"><?= $initials ?></div></a>
    <a class="logout-link" href="logout.php">Logout</a>
  </div>
</div>


<div class="container">
  <a href="landing_page.php" class="btn btn-secondary mb-3">&larr; Back</a>
  <?php if (count($updates) > 0): ?>
    <?php foreach ($updates as $update): ?>
      <div class="update-item">
        <strong><?= htmlspecialchars($update['title']) ?></strong><br>
        <small><?= date('F j, Y, g:i a', strtotime($update['created_at'])) ?></small>
        <?php if (!empty($update['file_path'])): ?>
          <p><a href="<?= htmlspecialchars($update['file_path']) ?>" target="_blank" style="color: #007bff;">Download Attachment</a></p>
        <?php endif; ?>
        <p><?= nl2br(htmlspecialchars($update['content'])) ?></p>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <p>No updates found.</p>
  <?php endif; ?>
</div>

</body>
</html>
