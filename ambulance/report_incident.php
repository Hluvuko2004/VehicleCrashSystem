<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['ambulance_id'])) {
    header("Location: ambulance_login.php");
    exit;
}
date_default_timezone_set('Africa/Johannesburg');

$ambulance_id = $_SESSION['ambulance_id'];
$ambulance_name = $_SESSION['ambulance_name'];

// Check if this ambulance has a crash assigned
$hasCrashAssigned = false;
$crashStmt = $pdo->prepare("SELECT crash_id FROM crash WHERE ambulance_id = ? AND crash_status = 'Assigned'");
$crashStmt->execute([$ambulance_id]);
$assignedCrash = $crashStmt->fetch();
if ($assignedCrash) {
    $hasCrashAssigned = true;
}

$systemMessage = "";
$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userMessage = trim($_POST['message']);
    $action = $_POST['action'];

    if (!empty($userMessage) && $action !== 'none') {
        if ($action === 'disable') {
            $updateStmt = $pdo->prepare("UPDATE ambulance SET ambulance_status = 'Not Active' WHERE ambulance_id = ?");
            $updateStmt->execute([$ambulance_id]);

            if ($assignedCrash) {
                $crash_id = $assignedCrash['crash_id'];

                $findAvailable = $pdo->prepare("SELECT ambulance_id, ambulance_name FROM ambulance WHERE ambulance_status = 'Active' AND ambulance_id != ? LIMIT 1");
                $findAvailable->execute([$ambulance_id]);
                $available = $findAvailable->fetch();

                if ($available) {
                    $newAmbulanceId = $available['ambulance_id'];
                    $reassignStmt = $pdo->prepare("UPDATE crash SET ambulance_id = ? WHERE crash_id = ?");
                    $reassignStmt->execute([$newAmbulanceId, $crash_id]);

                    $reassignAmbulanceStmt = $pdo->prepare("UPDATE ambulance SET ambulance_status = 'Assigned' WHERE ambulance_id = ?");
                    $reassignAmbulanceStmt->execute([$newAmbulanceId]);

                    $systemMessage .= "[System] Crash ID $crash_id reassigned to Ambulance ID $newAmbulanceId.<br>";
                } else {
                    $systemMessage .= "[Alert] No available ambulance found to take over Crash ID $crash_id.<br>";
                }
            }

            $systemMessage .= "[Note] Ambulance status changed to Not Active.";
        } elseif ($action === 'request' && $hasCrashAssigned) {
            $crash_id = $assignedCrash['crash_id'];

            $findAvailable = $pdo->prepare("SELECT ambulance_id, ambulance_name, location FROM ambulance WHERE ambulance_status = 'Active' AND ambulance_id != ? LIMIT 1");
            $findAvailable->execute([$ambulance_id]);
            $available = $findAvailable->fetch();

            if ($available) {
                $newAmbulanceId = $available['ambulance_id'];
                $newAmbulanceName = $available['ambulance_name'];
                $newAmbulanceLocation = $available['location'];

                $reassignAmbulanceStmt = $pdo->prepare("UPDATE ambulance SET ambulance_status = 'Assigned' WHERE ambulance_id = ?");
                $reassignAmbulanceStmt->execute([$newAmbulanceId]);

                $updateCrash = $pdo->prepare("UPDATE crash SET additional_ambulance_id = ? WHERE crash_id = ?");
                $updateCrash->execute([$newAmbulanceId, $crash_id]);

                sleep(5);
                $systemMessage .= "[Success] Additional Ambulance ID $newAmbulanceId ($newAmbulanceName) assigned to Crash ID $crash_id.<br>";
                $systemMessage .= "[Info] Ambulance Location: $newAmbulanceLocation";
            } else {
                sleep(5);
                $systemMessage .= "[Alert] No available ambulance found to assist with Crash ID $crash_id.";
            }
        } elseif ($action === 'request' && !$hasCrashAssigned) {
            $systemMessage .= "[Note] No crash is currently assigned to you. Cannot request another ambulance.";
        }

        $fullMessageToSave = $userMessage . "\n\n" . strip_tags(str_replace("<br>", "\n", $systemMessage));
        $created_at = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("INSERT INTO ambulance_messages (ambulance_id, ambulance_name, message, is_read, created_at) VALUES (?, ?, ?, 0,?)");
        $stmt->execute([$ambulance_id, $ambulance_name, $fullMessageToSave, $created_at]);

        $success = "Message sent successfully.";
    } else {
        $error = "Incident and Action are required.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report Incident</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f7f9fb;
            margin: 0;
            padding: 0;
        }

        .wrapper {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 60px 20px;
        }

        .container {
            background-color: #fff;
            width: 100%;
            max-width: 650px;
            padding: 40px 30px;
            border-radius: 16px;
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(20px);}
            to {opacity: 1; transform: translateY(0);}
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
            font-size: 28px;
        }

        label {
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
            color: #34495e;
        }

        select {
            width: 100%;
            padding: 14px;
            font-size: 16px;
            border-radius: 10px;
            border: 1px solid #ccd1d9;
            margin-bottom: 25px;
            background-color: #f9f9f9;
            transition: border-color 0.3s;
        }

        select:focus {
            border-color: #3498db;
            outline: none;
            background-color: #fff;
        }

        .btn {
            padding: 12px 20px;
            font-size: 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: background 0.3s;
            margin-right: 10px;
        }

        .btn-primary {
            background-color: #3498db;
            color: #fff;
        }

        .btn-primary:hover {
            background-color: #2980b9;
        }

        .btn-secondary {
            background-color: #bdc3c7;
            color: #2c3e50;
            text-decoration: none;
        }

        .btn-secondary:hover {
            background-color: #95a5a6;
            color: white;
        }

        .message {
            margin-bottom: 20px;
            padding: 14px;
            border-radius: 10px;
            font-weight: 500;
            animation: fadeIn 0.4s ease;
        }

        .success {
            background-color: #dff0d8;
            color: #2e7d32;
        }

        .error {
            background-color: #f2dede;
            color: #c62828;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        @media (max-width: 480px) {
            .form-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .form-actions .btn {
                width: 100%;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="container">
        <h2>Report an Incident</h2>

        <?php if (!empty($success)): ?>
            <div class="message success"><?= htmlspecialchars($success) ?></div>
        <?php elseif (!empty($error)): ?>
            <div class="message error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($systemMessage)): ?>
            <div class="message"><?= $systemMessage ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="message">Describe the Incident:</label>
                <select name="message" id="incident_type" required>
                    <option value="">-- Select an Incident --</option>
                </select>
            </div>

            <div class="form-group">
                <label for="action">Choose an Action:</label>
                <select name="action" id="action" required onchange="updateIncidentOptions()">
                    <option value="">-- Select Action --</option>
                    <option value="disable">Disable Ambulance</option>
                    <?php if ($hasCrashAssigned): ?>
                        <option value="request">Request Another Ambulance</option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-actions">
                <a href="ambulance_landing.php" class="btn btn-secondary">← Back</a>
                <button type="submit" class="btn btn-primary">Send Report</button>
            </div>
        </form>
    </div>
</div>

<script>
function updateIncidentOptions() {
    const action = document.getElementById('action').value;
    const incidentSelect = document.getElementById('incident_type');

    incidentSelect.innerHTML = '<option value="">-- Select an Incident --</option>';

    let options = [];

    if (action === 'disable') {
        options = [
            'Flat Tire',
            'Engine Failure',
            'Fuel Issue',
            'Technical Breakdown',
            'No Driver Available',
            'Battery Problem',
            'Involved in a Collision'
        ];
    } else if (action === 'request') {
        options = [
            'Traffic Jam',
            'Heavily Injured Patient Requires Support',
            'Multiple Casualties',
            'Medical Emergency in Ambulance',
            'Ambulance Stuck in Mud/Flood',
            'Backup Required for Equipment'
        ];
    }

    options.forEach(optionText => {
        const option = document.createElement('option');
        option.value = optionText;
        option.textContent = optionText;
        incidentSelect.appendChild(option);
    });

    incidentSelect.disabled = options.length === 0;
}
</script>

</body>
</html>
