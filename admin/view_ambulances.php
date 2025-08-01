<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// CSV EXPORT
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=ambulances.csv');

    $filterQuery = "SELECT * FROM ambulance";
    $whereClauses = [];
    $filterParams = [];

    if (!empty($_GET['status'])) {
        $whereClauses[] = "ambulance_status = :status";
        $filterParams[':status'] = $_GET['status'];
    }

    if (!empty($_GET['created_at'])) {
        $whereClauses[] = "DATE(created_at) = :created_at";
        $filterParams[':created_at'] = $_GET['created_at'];
    }

    if ($whereClauses) {
        $filterQuery .= " WHERE " . implode(" AND ", $whereClauses);
    }

    $filterQuery .= " ORDER BY ambulance_status ASC, created_at ASC";

    $stmt = $pdo->prepare($filterQuery);
    $stmt->execute($filterParams);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Status', 'Location', 'Contact', 'Created At', 'How many time(s) worked']);
    foreach ($rows as $row) {
        fputcsv($output, [
            $row['ambulance_id'],
            $row['ambulance_name'],
            $row['ambulance_status'],
            $row['location'],
            $row['contact_number'],
            $row['created_at'],
            $row['daily_count']
        ]);
    }
    fclose($output);
    exit;
}

// Regular Page Load
$filterQuery = "SELECT * FROM ambulance";
$whereClauses = [];
$filterParams = [];

if (!empty($_GET['status'])) {
    $whereClauses[] = "ambulance_status = :status";
    $filterParams[':status'] = $_GET['status'];
}

if (!empty($_GET['created_at'])) {
    $whereClauses[] = "DATE(created_at) = :created_at";
    $filterParams[':created_at'] = $_GET['created_at'];
}

if ($whereClauses) {
    $filterQuery .= " WHERE " . implode(" AND ", $whereClauses);
}

$filterQuery .= " ORDER BY ambulance_status ASC, created_at ASC";

$stmt = $pdo->prepare($filterQuery);
$stmt->execute($filterParams);
$ambulances = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Ambulances</title>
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

        .table-container {
            width: 100%;
            overflow-x: auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }

        .table-container::-webkit-scrollbar {
            height: 8px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background-color: #ccc;
            border-radius: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th, td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #ccc;
        }

        th {
            background-color: #2980b9;
            color: white;
            position: sticky;
            top: 0;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        .status-active {
            color: green;
            font-weight: bold;
        }

        .status-busy {
            color: red;
            font-weight: bold;
        }

        .status-assigned {
            color: orange;
            font-weight: bold;
        }

        .filter-container {
            margin-bottom: 20px;
            padding: 20px;
            background-color: #ecf0f1;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .filter-container select, .filter-container input {
            padding: 8px;
            margin-right: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .filter-container button {
            padding: 8px 16px;
            background-color: #2980b9;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .filter-container button:hover {
            background-color: #3498db;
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

    <h2>All Ambulances</h2>

    <div class="filter-container">
        <form method="GET">
            <label for="status">Status:</label>
            <select name="status" id="status">
                <option value="">-- Select Status --</option>
                <option value="Active" <?= (isset($_GET['status']) && $_GET['status'] == 'Active') ? 'selected' : '' ?>>Active</option>
                <option value="Assigned" <?= (isset($_GET['status']) && $_GET['status'] == 'Assigned') ? 'selected' : '' ?>>Assigned</option>
                <option value="Not Active" <?= (isset($_GET['status']) && $_GET['status'] == 'Not Active') ? 'selected' : '' ?>>Not Active</option>
            </select>

            <label for="created_at">Creation Date:</label>
            <input type="date" name="created_at" id="created_at" value="<?= htmlspecialchars($_GET['created_at'] ?? '') ?>">

            <button type="submit">Filter</button>
            <button type="submit" name="export" value="csv" style="background-color: green;">Export CSV</button>
        </form>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Location</th>
                    <th>Contact</th>
                    <th>Created At</th>
                    <th>How many time(s) worked</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ambulances as $amb): ?>
                    <tr>
                        <td><?= htmlspecialchars($amb['ambulance_id']) ?></td>
                        <td><?= htmlspecialchars($amb['ambulance_name']) ?></td>
                        <td>
                            <span class="<?= strtolower(str_replace(' ', '-', $amb['ambulance_status'])) ?>">
                                <?= htmlspecialchars($amb['ambulance_status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($amb['location']) ?></td>
                        <td><?= htmlspecialchars($amb['contact_number']) ?></td>
                        <td><?= htmlspecialchars($amb['created_at']) ?></td>
                        <td><?= htmlspecialchars($amb['daily_count']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function toggleSidebar() {
        document.querySelector('.sidebar').classList.toggle('active');
    }
</script>

</body>
</html>
