<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../database/db.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_surname = $_SESSION['user_surname'];
$initials = strtoupper(substr($user_name, 0, 1) . substr($user_surname, 0, 1));

// Fetch crash history from the database with filters
$query = "SELECT crash_id, crash_time, crash_location, crash_status, ambulance_id, additional_ambulance_id, latitude, longitude
          FROM crash_history
          WHERE userid = :userid";

$params = ['userid' => $user_id];

if (!empty($_GET['status'])) {
    $query .= " AND crash_status = :status";
    $params['status'] = $_GET['status'];
}
if (!empty($_GET['date'])) {
    $query .= " AND DATE(crash_time) = :date";
    $params['date'] = $_GET['date'];
}

$query .= " ORDER BY crash_time DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$crashHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch ambulance data if available
$ambulanceStmt = $pdo->prepare("SELECT ambulance_id, ambulance_name FROM ambulance");
$ambulanceStmt->execute();
$ambulanceMap = [];
foreach ($ambulanceStmt->fetchAll(PDO::FETCH_ASSOC) as $ambulance) {
    $ambulanceMap[$ambulance['ambulance_id']] = $ambulance['ambulance_name'];
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=crash_history.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Crash Time', 'Location', 'Status', 'Ambulance']);

    foreach ($crashHistory as $crash) {
        $primary = $ambulanceMap[$crash['ambulance_id']] ?? 'N/A';
        $additional = !empty($crash['additional_ambulance_id']) 
            ? ($ambulanceMap[$crash['additional_ambulance_id']] ?? $crash['additional_ambulance_id']) 
            : null;
        $ambulances = $additional ? "$primary, $additional" : $primary;

        fputcsv($output, [
            $crash['crash_time'],
            $crash['crash_location'],
            $crash['crash_status'],
            $ambulances
        ]);
    }

    fclose($output);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crash History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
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
        .card {
            margin-top: 30px;
            background-color: #ffffff;
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            font-weight: bold;
            font-size: 18px;
        }
        table th, table td {
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
        }
        @media (max-width: 768px) {
            table th, table td {
                white-space: normal;
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="container-fluid">
        <h2>Crash History</h2>
        <div class="navbar-right">
            <a href="edit_profile.php"><div class="user-circle"><?= $initials ?> </div></a>
            <a class="logout-link" href="logout.php">Logout</a>
        </div>
    </div>
</div>

<div class="container mt-5">
    <a href="landing_page.php" class="btn btn-secondary mb-3">&larr; Back</a>

    <!-- Filter and Export Form -->
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-3">
            <label for="status" class="form-label">Crash Status</label>
            <select name="status" id="status" class="form-select">
                <option value="">All</option>
                <option value="Resolved" <?= ($_GET['status'] ?? '') == 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                <option value="Pending" <?= ($_GET['status'] ?? '') == 'Pending' ? 'selected' : '' ?>>Pending</option>
            </select>
        </div>
        <div class="col-md-3">
            <label for="date" class="form-label">Crash Date</label>
            <input type="date" name="date" id="date" value="<?= htmlspecialchars($_GET['date'] ?? '') ?>" class="form-control">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">Apply Filter</button>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" name="export" value="csv" class="btn btn-success w-100">Export CSV</button>
        </div>
    </form>

    <!-- Crash History Table -->
    <div class="card">
        <div class="card-header">Your Crash History</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle text-center">
                    <thead>
                        <tr>
                            <th>Crash Time</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Ambulance</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($crashHistory) > 0): ?>
                            <?php foreach ($crashHistory as $crash): ?>
                                <tr>
                                    <td><?= htmlspecialchars($crash['crash_time']) ?></td>
                                    <td style="word-break: break-word;"><?= htmlspecialchars($crash['crash_location']) ?></td>
                                    <td><?= htmlspecialchars($crash['crash_status']) ?></td>
                                    <td>
                                        <?php 
                                            $primary = $ambulanceMap[$crash['ambulance_id']] ?? 'N/A';
                                            $additional = !empty($crash['additional_ambulance_id']) 
                                                ? ($ambulanceMap[$crash['additional_ambulance_id']] ?? $crash['additional_ambulance_id']) 
                                                : null;
                                            echo $additional ? "$primary, $additional" : $primary;
                                        ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($crash['latitude']) && !empty($crash['longitude'])): ?>
                                            <button class="btn btn-sm btn-primary w-100 mb-1" onclick="viewOnMap(<?= $crash['latitude'] ?>, <?= $crash['longitude'] ?>)">
                                                View on Map
                                            </button>
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">No crash records found for the selected filters.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function viewOnMap(lat, lng) {
        const mapUrl = `https://www.google.com/maps?q=${lat},${lng}`;
        window.open(mapUrl, '_blank');
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.min.js"></script>
</body>
</html>
