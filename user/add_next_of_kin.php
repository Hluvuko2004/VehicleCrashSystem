<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
date_default_timezone_set('Africa/Johannesburg');

require_once '../database/db.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_surname = $_SESSION['user_surname'];
$initials = strtoupper(substr($user_name, 0, 1) . substr($user_surname, 0, 1));

function isValidName($name) {
    return preg_match("/^[a-zA-Z\s]+$/", $name);
}
function isValidPhone($phone) {
    return preg_match('/^(?:\+27|0)[6-8][0-9]{8}$/', $phone);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $email = trim($_POST['email']);
    $phone1 = trim($_POST['phone1']);
    $phone2 = trim($_POST['phone2']);
    $relation = ($_POST['relation'] === 'Other') ? trim($_POST['custom_relation']) : trim($_POST['relation']);
    $kin_id = $_POST['kin_id'] ?? null;

    if (empty($name) || empty($address) || empty($phone1)) {
        $_SESSION['error_message'] = "Full Name, Address, and Phone 1 are required.";
    } elseif (!isValidName($name)) {
        $_SESSION['error_message'] = "Full Name can only contain letters and spaces.";
    } elseif (!isValidPhone($phone1)) {
        $_SESSION['error_message'] = "Phone 1 must be a valid South African number starting with +27 or 0.";
    } elseif (!empty($phone2) && !isValidPhone($phone2)) {
        $_SESSION['error_message'] = "Phone 2 must be a valid South African number starting with +27 or 0.";
    } else {
        try {
            if ($email !== '') {
                if ($kin_id) {
                    $check = $pdo->prepare("SELECT kin_id FROM next_of_kin WHERE userid = ? AND email = ? AND kin_id != ?");
                    $check->execute([$user_id, $email, $kin_id]);
                } else {
                    $check = $pdo->prepare("SELECT kin_id FROM next_of_kin WHERE userid = ? AND email = ?");
                    $check->execute([$user_id, $email]);
                }

                if ($check->rowCount() > 0) {
                    $_SESSION['error_message'] = "This email address is already used for another Next of Kin.";
                    header("Location: add_next_of_kin.php");
                    exit();
                }
            }

            if ($kin_id) {
                $stmt = $pdo->prepare("UPDATE next_of_kin SET name = ?, email = ?, address = ?, phone1 = ?, phone2 = ?, relation = ? WHERE kin_id = ? AND userid = ?");
                $stmt->execute([$name, $email, $address, $phone1, $phone2, $relation, $kin_id, $user_id]);
                $_SESSION['success_message'] = "Next of Kin updated successfully!";
            } else {
                $created_at = date('Y-m-d H:i:s');
                $stmt = $pdo->prepare("INSERT INTO next_of_kin (userid, name, email, address, phone1, phone2, relation, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $name, $email, $address, $phone1, $phone2, $relation, $created_at]);
                $_SESSION['success_message'] = "Next of Kin added successfully!";
            }

            header("Location: add_next_of_kin.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "An error occurred: " . $e->getMessage();
            header("Location: add_next_of_kin.php");
            exit();
        }
    }

    header("Location: add_next_of_kin.php");
    exit();
}

if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM next_of_kin WHERE kin_id = ? AND userid = ?");
        $stmt->execute([$delete_id, $user_id]);
        $_SESSION['success_message'] = "Next of Kin deleted successfully!";
        header("Location: add_next_of_kin.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Failed to delete: " . $e->getMessage();
        header("Location: add_next_of_kin.php");
        exit();
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM next_of_kin WHERE userid = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $kinList = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $kinList = [];
    $_SESSION['error_message'] = "Failed to load Next of Kin: " . $e->getMessage();
}
?>

<!-- HTML starts -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Next of Kin Manager</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
        }
        .navbar {
            background: #334e68;
            color: white;
            padding: 15px 30px;
        }
        .navbar h2 {
            font-size: 20px;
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
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .table-responsive {
            overflow-x: auto;
        }
        table th, table td {
            white-space: nowrap;
        }
        @media (max-width: 576px) {
            .navbar h2 {
                font-size: 16px;
            }
            .user-circle {
                width: 32px;
                height: 32px;
                font-size: 14px;
            }
            table th, table td {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<div class="navbar d-flex justify-content-between align-items-center">
    <h2>Next of Kin Manager</h2>
    <div class="d-flex align-items-center gap-3">
        <a href="edit_profile.php"><div class="user-circle"><?= $initials ?></div></a>
        <a class="logout-link" href="logout.php">Logout</a>
    </div>
</div>

<div class="container mt-4">
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
    <?php elseif (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="landing_page.php" class="btn btn-secondary">&larr; Back</a>
        <button id="showFormBtn" class="btn btn-success">+ Add Next of Kin</button>
    </div>

    <div id="addForm" class="card" style="display: none;">
        <div class="card-body">
            <button id="closeFormBtn" class="btn btn-danger mb-3">Close</button>
            <form action="add_next_of_kin.php" method="POST">
                <input type="hidden" name="kin_id" value="">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name*</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email*</label>
                        <input type="email" class="form-control" name="email"
                            pattern="^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$"
                            title="Enter a valid email like example@domain.com" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Address*</label>
                    <textarea class="form-control" name="address" rows="3" required></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone 1*</label>
                        <input type="text" class="form-control" name="phone1" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone 2</label>
                        <input type="text" class="form-control" name="phone2">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Relation*</label>
                    <select class="form-select" name="relation" id="relation" required onchange="toggleCustomRelation(this.value)">
                        <option value="" disabled selected>Select Relation</option>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Brother">Brother</option>
                        <option value="Sister">Sister</option>
                        <option value="Spouse">Spouse</option>
                        <option value="Friend">Friend</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="mb-3" id="customRelationDiv" style="display: none;">
                    <label class="form-label">Specify Relation</label>
                    <input type="text" class="form-control" name="custom_relation" id="custom_relation">
                </div>
                <button type="submit" class="btn btn-primary">Save Next of Kin</button>
            </form>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">Next of Kin List</div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Address</th>
                        <th>Email</th>
                        <th>Phone 1</th>
                        <th>Phone 2</th>
                        <th>Relation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kinList as $kin): ?>
                        <tr>
                            <td><?= htmlspecialchars($kin['name']) ?></td>
                            <td><?= nl2br(htmlspecialchars($kin['address'])) ?></td>
                            <td><?= htmlspecialchars($kin['email']) ?></td>
                            <td><?= htmlspecialchars($kin['phone1']) ?></td>
                            <td><?= htmlspecialchars($kin['phone2']) ?></td>
                            <td><?= htmlspecialchars($kin['relation']) ?></td>
                            <td>
                                <a href="edit_next_of_kin.php?id=<?= $kin['kin_id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                <button class="btn btn-danger btn-sm" onclick="deleteKin(<?= $kin['kin_id'] ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($kinList)): ?>
                        <tr><td colspan="7">No next of kin added yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('showFormBtn').addEventListener('click', function () {
        document.getElementById('addForm').style.display = 'block';
        this.style.display = 'none';
    });

    document.getElementById('closeFormBtn').addEventListener('click', function () {
        document.getElementById('addForm').style.display = 'none';
        document.getElementById('showFormBtn').style.display = 'inline-block';
    });

    function toggleCustomRelation(value) {
        const customDiv = document.getElementById('customRelationDiv');
        if (value === 'Other') {
            customDiv.style.display = 'block';
        } else {
            customDiv.style.display = 'none';
            document.getElementById('custom_relation').value = '';
        }
    }

    function deleteKin(kinId) {
        if (confirm('Are you sure you want to delete this entry?')) {
            window.location.href = `add_next_of_kin.php?delete=${kinId}`;
        }
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
