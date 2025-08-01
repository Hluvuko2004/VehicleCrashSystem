<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Initialize filter variables
$statusFilter = $_GET['status'] ?? '';
$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';

// Build query dynamically based on filters
$whereClauses = [];
$params = [];

if (!empty($statusFilter)) {
    $whereClauses[] = "user_status = :status";
    $params[':status'] = $statusFilter;
}
if (!empty($fromDate)) {
    $whereClauses[] = "DATE(created_at) >= :from_date";
    $params[':from_date'] = $fromDate;
}
if (!empty($toDate)) {
    $whereClauses[] = "DATE(created_at) <= :to_date";
    $params[':to_date'] = $toDate;
}

$whereSQL = '';
if ($whereClauses) {
    $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
}

// Export CSV logic
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmt = $pdo->prepare("SELECT userid, name, surname, id_number, email, phone, address, user_status, created_at FROM users $whereSQL ORDER BY created_at ASC");
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=registered_users.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'ID Number', 'Email', 'Phone', 'Address', 'Status', 'Created']);

    foreach ($users as $user) {
        fputcsv($output, [
            $user['userid'],
            $user['name'] . ' ' . $user['surname'],
            $user['id_number'],
            $user['email'],
            $user['phone'],
            $user['address'],
            $user['user_status'],
            $user['created_at'],
        ]);
    }

    fclose($output);
    exit;
}

// Fetch users (for display)
$stmt = $pdo->prepare("SELECT userid, name, surname, id_number, email, phone, address, user_status, created_at, updated_at FROM users $whereSQL ORDER BY created_at ASC");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Users</title>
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

        .main-content {
            margin-left: 240px;
            padding: 40px 20px;
            flex: 1;
            background: #f4f7f9;
            min-height: 100vh;
        }

        h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }

        form.filter-form {
            margin-bottom: 20px;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: center;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        form.filter-form label {
            font-weight: bold;
        }

        form.filter-form input,
        form.filter-form select {
            padding: 8px 12px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        .table-container {
            overflow-x: auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        th, td {
            padding: 12px 16px;
            border-bottom: 1px solid #ccc;
        }

        th {
            background-color: #2980b9;
            color: white;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        .status-active {
            color: green;
            font-weight: bold;
        }

        .status-deactivated {
            color: red;
            font-weight: bold;
        }

        .export-btn {
            margin-left: auto;
            background-color: #2980b9;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
        }

        .export-btn:hover {
            background-color: #3498db;
        }
    </style>
</head>
<body>

<?php include "./includes/sidebar.php"; ?>

<div class="main-content">
    <h2>All Registered Users</h2>

    <form class="filter-form" method="get">
        <label for="status">Status:</label>
        <select name="status" id="status">
            <option value="">All</option>
            <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
            <option value="Deactivated" <?= $statusFilter === 'Deactivated' ? 'selected' : '' ?>>Deactivated</option>
        </select>

        <label for="from_date">From:</label>
        <input type="date" name="from_date" id="from_date" value="<?= htmlspecialchars($fromDate) ?>">

        <label for="to_date">To:</label>
        <input type="date" name="to_date" id="to_date" value="<?= htmlspecialchars($toDate) ?>">

        <button type="submit">Filter</button>

        <a class="export-btn" href="?export=csv&status=<?= urlencode($statusFilter) ?>&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>">📁 Export CSV</a>
    </form>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>ID Number</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($users) > 0): ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['userid']) ?></td>
                            <td><?= htmlspecialchars($user['name'] . ' ' . $user['surname']) ?></td>
                            <td><?= htmlspecialchars($user['id_number']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['phone']) ?></td>
                            <td><?= htmlspecialchars($user['address']) ?></td>
                            <td>
                                <span class="<?= $user['user_status'] === 'Active' ? 'status-active' : 'status-deactivated' ?>">
                                    <?= htmlspecialchars($user['user_status']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($user['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align:center;">No users found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
