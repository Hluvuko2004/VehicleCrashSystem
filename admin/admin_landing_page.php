<?php
session_start();
require_once "../database/db.php";

// Optional: Redirect if not logged in
// if (!isset($_SESSION['admin_id'])) {
//     header("Location: admin_login.php");
//     exit;
// }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: "Segoe UI", sans-serif;
            background-color: #f4f6f9;
        }

        .main-content {
            margin-left: 260px;
            padding: 30px;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .dashboard-header h1 {
            font-size: 28px;
            color: #2c3e50;
        }

        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .dashboard-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
        }

        .dashboard-card i {
            font-size: 36px;
            margin-bottom: 10px;
            color: #3498db;
        }

        .dashboard-card h4 {
            font-size: 18px;
            margin: 15px 0 10px;
            color: #2c3e50;
        }

        .dashboard-card a {
            text-decoration: none;
            color: #2980b9;
            font-weight: bold;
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
    <div class="dashboard-header">
        <h1>Admin Dashboard</h1>
        <p class="text-muted">Manage all core system functionalities</p>
    </div>

    <div class="card-grid">
        <div class="dashboard-card">
            <i class="bi bi-person-plus"></i>
            <h4>Manage Emergency Responder/Users</h4>
            <a href="reactivate.php">Manage</a>
        </div>
        <div class="dashboard-card">
            <i class="bi bi-megaphone"></i>
            <h4>Manage Important Message</h4>
            <a href="manage_updates.php">Manage</a>
        </div>
        <div class="dashboard-card">
            <i class="bi bi-truck"></i>
            <h4>View Ambulances</h4>
            <a href="view_ambulances.php">View</a>
        </div>
        <div class="dashboard-card">
            <i class="bi bi-people"></i>
            <h4>View Users</h4>
            <a href="view_users.php">View</a>
        </div>
        <div class="dashboard-card">
            <i class="bi bi-exclamation-triangle"></i>
            <h4>View Crashes</h4>
            <a href="view_crashes.php">View</a>
        </div>
        <div class="dashboard-card">
            <i class="bi bi-person-check"></i>
            <h4>Reactivate Accounts</h4>
            <a href="reactivate.php">Manage</a>
        </div>
        <div class="dashboard-card">
            <i class="bi bi-person-check"></i>
            <h4>Manage User Requests</h4>
            <a href="view_user_messages.php">Manage</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
