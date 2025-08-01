<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Initialize filtering
$filterField = $_GET['filter_field'] ?? '';
$filterValue = $_GET['filter_value'] ?? '';
$export = isset($_GET['export']);

$query = "SELECT * FROM crash";
$params = [];

if ($filterField && $filterValue) {
    switch ($filterField) {
        case 'userid':
            $query .= " WHERE userid = :value";
            $params['value'] = $filterValue;
            break;
        case 'crash_date':
            $query .= " WHERE DATE(time) = :value";
            $params['value'] = $filterValue;
            break;
        case 'crash_status':
            $query .= " WHERE crash_status = :value";
            $params['value'] = $filterValue;
            break;
        case 'ambulance_id':
            $query .= " WHERE ambulance_id = :value";
            $params['value'] = $filterValue;
            break;
    }
}

$query .= " ORDER BY time DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$crashes = $stmt->fetchAll();

// Handle export to CSV
if ($export) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="crash_report.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Crash ID', 'User ID', 'Time', 'Location', 'Latitude', 'Longitude', 'Status', 'Ambulance ID', 'Additional Ambulance ID']);
    foreach ($crashes as $row) {
        fputcsv($output, [
            $row['crash_id'],
            $row['userid'],
            $row['time'],
            $row['location'],
            $row['latitude'],
            $row['longitude'],
            $row['crash_status'],
            $row['ambulance_id'] ?? 'N/A',
            $row['additional_ambulance_id'] ?? 'N/A'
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
    <title>View Crashes</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
            transition: transform 0.3s ease;
        }
        .sidebar h2 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #ecf0f1;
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
            height: 100vh;
            overflow-y: auto;
            transition: margin-left 0.3s ease;
        }
        h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .filter-box {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .filter-box label {
            font-weight: bold;
            color: #2c3e50;
        }

        .filter-box select,
        .filter-box input[type="text"],
        .filter-box input[type="date"] {
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            min-width: 160px;
        }

        .filter-box button {
            background-color: #2980b9;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .filter-box button:hover {
            background-color: #1c5980;
        }

        .filter-box a {
            background-color: #bdc3c7;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            color: #2c3e50;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .filter-box a:hover {
            background-color: #95a5a6;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            min-width: 800px;
        }

        th, td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #ccc;
            white-space: nowrap;
        }

        th {
            background-color: #2980b9;
            color: white;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        .status-pending {
            color: red;
            font-weight: bold;
        }

        .status-minor {
            color: orange;
            font-weight: bold;
        }

        .status-assigned {
            color: goldenrod;
            font-weight: bold;
        }

        .status-resolved {
            color: green;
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
    <h2>All Detected Crashes</h2>

    <form class="filter-box" method="GET">
        <label for="filter_field">Filter by:</label>
        <select name="filter_field" id="filter_field" onchange="updateFilterInput()" required>
            <option value="">-- Select Filter --</option>
            <option value="userid" <?= $filterField == 'userid' ? 'selected' : '' ?>>User ID</option>
            <option value="crash_date" <?= $filterField == 'crash_date' ? 'selected' : '' ?>>Crash Date</option>
            <option value="crash_status" <?= $filterField == 'crash_status' ? 'selected' : '' ?>>Status</option>
            <option value="ambulance_id" <?= $filterField == 'ambulance_id' ? 'selected' : '' ?>>Ambulance ID</option>
        </select>

        <span id="filter-input-area"></span>

        <button type="submit">Apply Filter</button>
        <a href="view_crashes.php">Reset</a>
        <?php if (!empty($crashes)) : ?>
            <button type="submit" name="export" value="1" style="background-color: #27ae60;">Export</button>
        <?php endif; ?>
    </form>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Crash ID</th>
                    <th>User ID</th>
                    <th>Time</th>
                    <th>Location</th>
                    <th>Latitude</th>
                    <th>Longitude</th>
                    <th>Status</th>
                    <th>Ambulance ID</th>
                    <th>Additional Ambulance ID</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($crashes as $crash): 
                    $statusClass = 'status-pending';
                    switch (strtolower($crash['crash_status'])) {
                        case 'minor': $statusClass = 'status-minor'; break;
                        case 'assigned': $statusClass = 'status-assigned'; break;
                        case 'resolved': $statusClass = 'status-resolved'; break;
                    }
                ?>
                <tr>
                    <td><?= htmlspecialchars($crash['crash_id']) ?></td>
                    <td><?= htmlspecialchars($crash['userid']) ?></td>
                    <td><?= htmlspecialchars($crash['time']) ?></td>
                    <td><?= htmlspecialchars($crash['location']) ?></td>
                    <td><?= htmlspecialchars($crash['latitude']) ?></td>
                    <td><?= htmlspecialchars($crash['longitude']) ?></td>
                    <td><span class="<?= $statusClass ?>"><?= htmlspecialchars($crash['crash_status']) ?></span></td>
                    <td><?= htmlspecialchars($crash['ambulance_id'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($crash['additional_ambulance_id'] ?? 'N/A') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function updateFilterInput() {
        const field = document.getElementById('filter_field').value;
        const inputArea = document.getElementById('filter-input-area');
        let html = '';
        if (field === 'crash_date') {
            html = `<input type="date" name="filter_value" required>`;
        } else if (field === 'crash_status') {
            html = `
                <select name="filter_value" required>
                    <option value="Pending">Pending</option>
                    <option value="Minor">Minor</option>
                    <option value="Assigned">Assigned</option>
                    <option value="Resolved">Resolved</option>
                </select>`;
        } else {
            html = `<input type="text" name="filter_value" placeholder="Enter value" required>`;
        }

        inputArea.innerHTML = html;

        const urlParams = new URLSearchParams(window.location.search);
        const value = urlParams.get('filter_value');
        if (value) {
            const input = inputArea.querySelector('input, select');
            if (input) input.value = value;
        }
    }

    window.onload = updateFilterInput;
</script>
</body>
</html>
