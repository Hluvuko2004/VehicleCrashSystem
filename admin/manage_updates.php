<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$success = '';
$error = '';

// Handle deletion of updates
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];

    // Check if the ID exists in the database
    $stmt = $pdo->prepare("SELECT file_path FROM management_updates WHERE update_id = ?");
    $stmt->execute([$delete_id]);
    $update = $stmt->fetch();

    if ($update) {
        // Delete the file if it exists
        if ($update['file_path'] && file_exists($update['file_path'])) {
            unlink($update['file_path']);
        }

        // Delete the update from the database
        $stmt = $pdo->prepare("DELETE FROM management_updates WHERE update_id = ?");
        if ($stmt->execute([$delete_id])) {
            $success = "Message deleted successfully.";
        } else {
            $error = "Failed to delete the message.";
        }
    } else {
        $error = "Message not found.";
    }
}

// Fetch all updates from the database
$stmt = $pdo->prepare("SELECT * FROM management_updates ORDER BY created_at DESC");
$stmt->execute();
$updates = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Updates</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            display: flex;
        }

        .sidebar {
            width: 240px;
            background-color: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            padding: 20px;
        }

        .sidebar h2 {
            font-size: 20px;
            color: #ecf0f1;
            margin-bottom: 20px;
        }

        .sidebar a {
            display: block;
            color: #ecf0f1;
            padding: 12px 0;
            text-decoration: none;
        }

        .sidebar a:hover {
            background-color: #34495e;
            padding-left: 10px;
        }

        .main-content {
            margin-left: 240px;
            padding: 40px 20px;
            flex: 1;
            background: #f4f7f9;
            min-height: 100vh;
        }

        .update-card {
            background: white;
            padding: 20px;
            margin: 10px 0;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .update-card h3 {
            color: #2c3e50;
        }

        .update-card p {
            color: #555;
            margin: 10px 0;
        }

        .update-card button {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        .update-card button:hover {
            background-color: #c0392b;
        }

        .message {
            text-align: center;
            margin-top: 15px;
            font-weight: bold;
        }

        .success { color: green; }
        .error { color: red; }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

<?php include "./includes/sidebar.php"; ?>

<div class="main-content">
    <h2>Manage Updates</h2>

    <?php if ($success): ?>
        <p class="message success"><?= htmlspecialchars($success) ?></p>
    <?php elseif ($error): ?>
        <p class="message error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if (empty($updates)): ?>
        <p>No updates available.</p>
    <?php else: ?>
        <?php foreach ($updates as $update): ?>
            <div class="update-card">
                <h3><?= htmlspecialchars($update['title']) ?></h3>
                <p><strong>Content:</strong> <?= nl2br(htmlspecialchars($update['content'])) ?></p>
                <p><strong>Created At:</strong> <?= date('Y-m-d H:i', strtotime($update['created_at'])) ?></p>

                <?php if ($update['file_path']): ?>
                    <p><strong>Attached File:</strong> <a href="<?= htmlspecialchars($update['file_path']) ?>" target="_blank">View File</a></p>
                <?php endif; ?>

                <a href="manage_updates.php?delete_id=<?= $update['update_id'] ?>" onclick="return confirm('Are you sure you want to delete this update?');">
                    <button>Delete Update</button>
                </a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>
