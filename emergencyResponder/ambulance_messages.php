<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['responder_name'])) {
    header("Location: emergency_login.php");
    exit;
}

$responder_name = $_SESSION['responder_name'];
$view_all = isset($_GET['view_all']) && $_GET['view_all'] == '1';

// Process filters
$filters = [
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'is_read' => $_GET['is_read'] ?? 'all',
    'ambulance_id' => $_GET['ambulance_id'] ?? '',
    'ambulance_name' => $_GET['ambulance_name'] ?? '',
];

// Build WHERE clauses
$whereClauses = [];
$params = [];

if (!empty($filters['date_from'])) {
    $whereClauses[] = 'created_at >= :date_from';
    $params['date_from'] = $filters['date_from'] . ' 00:00:00';
}
if (!empty($filters['date_to'])) {
    $whereClauses[] = 'created_at <= :date_to';
    $params['date_to'] = $filters['date_to'] . ' 23:59:59';
}
if ($filters['is_read'] === 'read') {
    $whereClauses[] = 'is_read = 1';
} elseif ($filters['is_read'] === 'unread') {
    $whereClauses[] = 'is_read = 0';
}
if (!empty($filters['ambulance_id'])) {
    $whereClauses[] = 'ambulance_id = :ambulance_id';
    $params['ambulance_id'] = $filters['ambulance_id'];
}
if (!empty($filters['ambulance_name'])) {
    $whereClauses[] = 'ambulance_name LIKE :ambulance_name';
    $params['ambulance_name'] = '%' . $filters['ambulance_name'] . '%';
}

// Add current month filter if not viewing all
if (!$view_all && empty($filters['date_from']) && empty($filters['date_to'])) {
    $currentMonthStart = date('Y-m-01 00:00:00');
    $currentMonthEnd = date('Y-m-t 23:59:59');
    $whereClauses[] = 'created_at BETWEEN :month_start AND :month_end';
    $params['month_start'] = $currentMonthStart;
    $params['month_end'] = $currentMonthEnd;
}

$whereSQL = '';
if (!empty($whereClauses)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
}

// Fetch filtered messages
$sql = "SELECT message_id, message, created_at, is_read, ambulance_id, ambulance_name
        FROM ambulance_messages
        $whereSQL
        ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count unique ambulances
$ambulanceCountSQL = "SELECT COUNT(DISTINCT ambulance_id) AS ambulance_count FROM ambulance_messages";
$ambulanceCountStmt = $pdo->query($ambulanceCountSQL);
$ambulanceCount = $ambulanceCountStmt->fetch(PDO::FETCH_ASSOC)['ambulance_count'];
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ambulance Incident Messages</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 1rem;
            background: #f9f9f9;
            color: #333;
        }
        .navbar {
            background-color: #2c3e50;
            color: #ecf0f1;
            padding: 0.8rem 1rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 4px;
        }
        .navbar a {
            color: #ecf0f1;
            text-decoration: none;
            font-weight: bold;
        }
        h3 {
            margin-bottom: 1rem;
        }
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
            background: #fff;
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        }
        .filter-form .form-group {
            flex: 1 1 150px;
            display: flex;
            flex-direction: column;
        }
        .filter-form label {
            margin-bottom: 0.3rem;
            font-weight: 600;
        }
        .filter-form input[type="date"],
        .filter-form input[type="text"],
        .filter-form select {
            padding: 0.4rem 0.6rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
        }
        .filter-form button {
            background-color: #27ae60;
            color: white;
            border: none;
            padding: 0.6rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            align-self: flex-end;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .filter-form button:hover {
            background-color: #219150;
        }
        .message-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .message {
            background: white;
            padding: 1rem;
            border-radius: 6px;
            box-shadow: 0 1px 6px rgba(0,0,0,0.1);
            position: relative;
            border-left: 5px solid transparent;
        }
        .message.unread {
            border-left-color: #f1c40f;
            background-color: #fffbea;
        }
        .message-content p {
            margin: 0.3rem 0;
        }
        .message-time {
            font-size: 0.85rem;
            color: #666;
            margin-top: 0.4rem;
        }
        .mark-read-btn {
            margin-top: 0.8rem;
            background-color: #27ae60;
            border: none;
            color: white;
            padding: 0.4rem 0.9rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.2s ease-in-out;
        }
        .mark-read-btn:hover:not(:disabled) {
            background-color: #219150;
        }
        .mark-read-btn:disabled {
            background-color: #95a5a6;
            cursor: default;
        }
    </style>
    <script>
        function markAsRead(messageId, btn) {
            fetch('mark_message_read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ message_id: messageId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    btn.disabled = true;
                    btn.textContent = 'Read';
                    btn.setAttribute('aria-disabled', 'true');
                    btn.style.backgroundColor = '#95a5a6';
                    btn.closest('.message').classList.remove('unread');
                } else {
                    alert('Failed to mark as read: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(() => alert('Error occurred.'));
        }
    </script>
</head>
<body>

<div class="navbar">
    <h2>Welcome, <?= htmlspecialchars($responder_name) ?></h2>
    <a href="javascript:history.back()" title="Go Back">
        <i class="fas fa-arrow-left"></i> Back
    </a>
</div>


<h3>Ambulance Incident Messages</h3>

<form method="GET" class="filter-form" aria-label="Filter messages">
    <div class="form-group">
        <label for="date_from">Date From</label>
        <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($filters['date_from']) ?>">
    </div>
    <div class="form-group">
        <label for="date_to">Date To</label>
        <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($filters['date_to']) ?>">
    </div>
    <div class="form-group">
        <label for="is_read">Read Status</label>
        <select id="is_read" name="is_read">
            <option value="all" <?= $filters['is_read'] === 'all' ? 'selected' : '' ?>>All</option>
            <option value="read" <?= $filters['is_read'] === 'read' ? 'selected' : '' ?>>Read</option>
            <option value="unread" <?= $filters['is_read'] === 'unread' ? 'selected' : '' ?>>Unread</option>
        </select>
    </div>
    <div class="form-group">
        <label for="ambulance_id">Ambulance ID</label>
        <input type="text" id="ambulance_id" name="ambulance_id" placeholder="Exact ID" value="<?= htmlspecialchars($filters['ambulance_id']) ?>">
    </div>
    <div class="form-group">
        <label for="ambulance_name">Ambulance Name</label>
        <input type="text" id="ambulance_name" name="ambulance_name" placeholder="Search name..." value="<?= htmlspecialchars($filters['ambulance_name']) ?>">
    </div>
    <div class="form-group" style="flex: 1 1 100px; min-width: 100px;">
        <button type="submit" aria-label="Apply Filters"><i class="fas fa-filter"></i> Filter</button>
    </div>
</form>

<?php if ($ambulanceCount > 5 && !$view_all): ?>
    <div style="margin-bottom: 1rem;">
        <a href="?view_all=1" style="color: #2980b9; font-weight: bold; text-decoration: underline;">
            View All Messages
        </a>
    </div>
<?php endif; ?>

<div class="message-list" aria-live="polite">
    <?php if (empty($messages)): ?>
        <p style="text-align:center; font-style: italic; color: #7f8c8d;">No messages found matching your criteria.</p>
    <?php else: ?>
        <?php foreach ($messages as $msg): ?>
            <div class="message <?= $msg['is_read'] == 0 ? 'unread' : '' ?>" role="article" aria-label="Message from ambulance <?= htmlspecialchars($msg['ambulance_name']) ?>">
                <div class="message-content">
                    <p><strong>Ambulance:</strong> <?= htmlspecialchars($msg['ambulance_name']) ?> (ID: <?= htmlspecialchars($msg['ambulance_id']) ?>)</p>
                    <p><?= nl2br(htmlspecialchars($msg['message'])) ?></p>
                    <div class="message-time" title="Message created at"><?= date('d M Y, H:i', strtotime($msg['created_at'])) ?></div>
                </div>
                <?php if ($msg['is_read'] == 0): ?>
                    <button
                        class="mark-read-btn"
                        onclick="markAsRead(<?= (int)$msg['message_id'] ?>, this)"
                        aria-label="Mark message from ambulance <?= htmlspecialchars($msg['ambulance_name']) ?> as read"
                    >
                        Mark as Read
                    </button>
                <?php else: ?>
                    <button
                        class="mark-read-btn"
                        disabled
                        aria-disabled="true"
                        aria-label="Message already marked as read"
                    >
                        Read
                    </button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>

</html>