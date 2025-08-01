<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$success = '';
$error = '';

// Generate next available ER ID
$stmt = $pdo->query("SELECT id_number FROM emergency_responders ORDER BY id_number DESC LIMIT 1");
$lastId = $stmt->fetchColumn();

if ($lastId && preg_match('/^ER(\d+)$/', $lastId, $matches)) {
    $nextNumber = (int)$matches[1] + 1;
} else {
    $nextNumber = 1001; // Start from ER1001 if table is empty or malformed ID
}
$nextId = 'ER' . $nextNumber;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_number = $_POST['id_number'];
    $name = trim($_POST['name']);
    $password = $_POST['password'];

    if (empty($id_number) || empty($name) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM emergency_responders WHERE id_number = ?");
        $stmt->execute([$id_number]);
        if ($stmt->fetch()) {
            $error = "Responder with this ID number already exists.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO emergency_responders (id_number, name, password, status, created_at) VALUES (?, ?, ?, 'Active', NOW())");
            $stmt->execute([$id_number, $name, $hashedPassword]);
            $success = "Emergency Responder added successfully.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Emergency Responder</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", sans-serif;
            background-color: #f5f7fa;
        }

        /* Sidebar is included via PHP include */
        .main-content {
            margin-left: 260px;
            padding: 40px 20px;
            transition: margin-left 0.3s ease-in-out;
        }

        .form-box {
            background: white;
            max-width: 600px;
            padding: 30px;
            margin: auto;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 25px;
        }

        label {
            font-weight: bold;
            display: block;
            margin-bottom: 6px;
            margin-top: 15px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        button {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 6px;
            font-size: 16px;
            margin-top: 20px;
            cursor: pointer;
        }

        button:hover {
            background-color: #2980b9;
        }

        .message {
            text-align: center;
            margin-top: 15px;
            font-weight: bold;
        }

        .success {
            color: green;
        }

        .error {
            color: red;
        }

        /* Responsive layout */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 20px 15px;
            }

            .form-box {
                width: 100%;
                padding: 20px;
            }
        }
		select {
		width: 100%;
		padding: 12px;
		border: 1px solid #ccc;
		border-radius: 6px;
		background-color: #fff;
		font-size: 16px;
		appearance: none;
		-webkit-appearance: none;
		-moz-appearance: none;
		background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 5'%3E%3Cpath fill='%233498db' d='M2 0L0 2h4L2 0zM2 5L0 3h4L2 5z'/%3E%3C/svg%3E");
		background-repeat: no-repeat;
		background-position: right 12px center;
		background-size: 12px 12px;
		cursor: pointer;
	   }

	select:focus {
		outline: none;
		border-color: #3498db;
		box-shadow: 0 0 5px rgba(52, 152, 219, 0.5);
	}

    </style>
</head>
<body>

<?php include "./includes/sidebar.php"; ?>

<div class="main-content">
    <div class="form-box">
        <h2>Add Emergency Responder</h2>
        <form method="post">
            <label for="id_number">ID Number:</label>
			<select id="id_number" name="id_number" required>
				<option value="<?= htmlspecialchars($nextId) ?>"><?= htmlspecialchars($nextId) ?></option>
			</select>


            <label for="name">Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Add Responder</button>
        </form>

        <?php if ($success): ?>
            <p class="message success"><?= htmlspecialchars($success) ?></p>
        <?php elseif ($error): ?>
            <p class="message error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
