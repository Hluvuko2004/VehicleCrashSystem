<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$success = '';
$error = '';

// Handle status update to 'viewed'
if (isset($_GET['view_id'])) {
    $view_id = $_GET['view_id'];

    $stmt = $pdo->prepare("UPDATE admin_messages SET status = 'Viewed' WHERE message_id = ?");
    if ($stmt->execute([$view_id])) {
        $success = "Message marked as viewed.";
    } else {
        $error = "Failed to update message status.";
    }
}

// Fetch messages
$stmt = $pdo->prepare("SELECT * FROM admin_messages ORDER BY created_at DESC");
$stmt->execute();
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View User Messages</title>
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

        .message-card {
            background: white;
            padding: 20px;
            margin: 10px 0;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .message-card h3 {
            color: #2c3e50;
        }

        .message-card p {
            color: #555;
            margin: 10px 0;
        }

        .message-card .status {
            font-weight: bold;
            color: #e67e22;
        }

        .message-card .viewed {
            color: green;
        }

        .message-card button {
            background-color: #2980b9;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        .message-card button:hover {
            background-color: #1c5980;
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
    <h2>User Messages</h2>

    <?php if ($success): ?>
        <p class="message success"><?= htmlspecialchars($success) ?></p>
    <?php elseif ($error): ?>
        <p class="message error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if (empty($messages)): ?>
        <p>No messages found.</p>
    <?php else: ?>
        <?php foreach ($messages as $msg): ?>
            <div class="message-card">
                <h3>ID Number: <?= htmlspecialchars($msg['id_number']) ?></h3>
                <p><strong>Message:</strong> <?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                <p><strong>Status:</strong> 
                    <span class="<?= $msg['status'] === 'viewed' ? 'viewed' : 'status' ?>">
                        <?= ucfirst($msg['status']) ?>
                    </span>
                </p>
                <p><strong>Sent At:</strong> <?= date('Y-m-d H:i', strtotime($msg['created_at'])) ?></p>

                <?php if ($msg['status'] === 'Pending'): ?>
                    <a href="view_user_messages.php?view_id=<?= $msg['message_id'] ?>" onclick="return confirm('Mark this message as viewed?');">
                        <button>Mark as Viewed</button>
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>
