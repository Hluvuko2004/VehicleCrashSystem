<?php
session_start();
require_once '../database/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    foreach ($_POST['status'] as $section => $status) {
        $stmt = $pdo->prepare("UPDATE maintenance SET status = :status WHERE section = :section");
        $stmt->execute([
            'status' => $status,
            'section' => $section
        ]);
    }
    header("Location: maintenance.php?success=1");
    exit();
}

// Fetch current statuses
$stmt = $pdo->query("SELECT section, status FROM maintenance ORDER BY section ASC");
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Maintenance Settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            box-sizing: border-box;
        }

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
            transition: transform 0.3s ease;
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
            transition: 0.3s;
        }

        .sidebar a:hover {
            background-color: #34495e;
            padding-left: 10px;
        }

        .sidebar-toggle {
            display: none;
            position: absolute;
            top: 20px;
            left: 20px;
            background: #2c3e50;
            color: white;
            border: none;
            padding: 10px;
            cursor: pointer;
            z-index: 1001;
        }

        .main-content {
            margin-left: 240px;
            padding: 40px 20px;
            flex: 1;
            background: #f4f7f9;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            max-width: 600px;
        }

        .form-container label {
            display: block;
            margin-bottom: 20px;
        }

        select {
            padding: 8px 12px;
            margin-left: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        button {
            margin-top: 20px;
            padding: 10px 20px;
            background: #1abc9c;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }

        .success-message {
            color: green;
            margin-bottom: 20px;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                top: 0;
                left: 0;
                z-index: 1000;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .sidebar-toggle {
                display: block;
            }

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

    <h2>🛠️ Maintenance Mode Control</h2>

    <?php if (isset($_GET['success'])): ?>
        <div class="success-message">✅ Maintenance settings updated successfully.</div>
    <?php endif; ?>

    <div class="form-container">
        <form method="POST">
            <?php foreach ($sections as $section): ?>
                <label>
                    <?= ucfirst($section['section']) ?>:
                    <select name="status[<?= htmlspecialchars($section['section']) ?>]">
                        <option value="live" <?= $section['status'] === 'live' ? 'selected' : '' ?>>Live</option>
                        <option value="maintenance" <?= $section['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                    </select>
                </label>
            <?php endforeach; ?>
            <button type="submit">💾 Save Changes</button>
        </form>
    </div>
</div>

<script>
    function toggleSidebar() {
        document.querySelector('.sidebar').classList.toggle('active');
    }
</script>

</body>
</html>
