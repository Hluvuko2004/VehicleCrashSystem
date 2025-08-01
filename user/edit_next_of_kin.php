<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../database/db.php';

$user_id = $_SESSION['user_id'];
$kin_id = $_GET['id'] ?? null;

if (!$kin_id) {
    $_SESSION['error_message'] = "No Next of Kin ID provided.";
    header("Location: add_next_of_kin.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM next_of_kin WHERE kin_id = ? AND userid = ?");
$stmt->execute([$kin_id, $user_id]);
$kin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$kin) {
    $_SESSION['error_message'] = "Next of Kin not found.";
    header("Location: add_next_of_kin.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Next of Kin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <a href="add_next_of_kin.php" class="btn btn-secondary mb-3">&larr; Back</a>
    <h2>Edit Next of Kin</h2>
    <form action="add_next_of_kin.php" method="POST">
        <input type="hidden" name="kin_id" value="<?= htmlspecialchars($kin['kin_id']) ?>">

        <div class="mb-3">
            <label for="name" class="form-label">Full Name*</label>
            <input type="text" class="form-control" name="name" readonly value="<?= htmlspecialchars($kin['name']) ?>">
        </div>
        <div class="mb-3">
    <label for="email" class="form-label">Email (Optional)</label>
    <input type="email" class="form-control" name="email"
           pattern="^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$"
           title="Enter a valid email like example@domain.com"
           value="<?= htmlspecialchars($kin['email']) ?>">
     </div>

        <div class="mb-3">
            <label for="address" class="form-label">Address*</label>
            <textarea class="form-control" name="address" rows="3" required><?= htmlspecialchars($kin['address']) ?></textarea>
        </div>
        <div class="mb-3">
            <label for="phone1" class="form-label">Phone 1*</label>
            <input type="text" class="form-control" name="phone1" required value="<?= htmlspecialchars($kin['phone1']) ?>">
        </div>
        <div class="mb-3">
            <label for="phone2" class="form-label">Phone 2</label>
            <input type="text" class="form-control" name="phone2" value="<?= htmlspecialchars($kin['phone2']) ?>">
        </div>
        <div class="mb-3">
    <label for="relation" class="form-label">Relation</label>
    <select class="form-select" name="relation" id="relation-select">
        <?php
        $relations = ['Father', 'Mother', 'Brother', 'Sister', 'Spouse', 'Uncle', 'Aunt', 'Cousin', 'Friend', 'Guardian', 'Other'];
        foreach ($relations as $relation) {
            $selected = ($kin['relation'] === $relation) ? 'selected' : '';
            echo "<option value=\"$relation\" $selected>$relation</option>";
        }
        ?>
    </select>
</div>

<div class="mb-3" id="custom-relation-div" style="display: none;">
    <label for="custom_relation" class="form-label">Specify Relation</label>
    <input type="text" class="form-control" name="custom_relation" id="custom_relation"
        value="<?= htmlspecialchars(!in_array($kin['relation'], $relations) ? $kin['relation'] : '') ?>">
</div>


        </div>
           </div>
    <div class="text-center">
        <button type="submit" class="btn btn-primary">Update Next of Kin</button>
    </div>
</form>


    </form>
</div>
<script>
    const relationSelect = document.getElementById('relation-select');
    const customRelationDiv = document.getElementById('custom-relation-div');
    const customInput = document.getElementById('custom_relation');

    function toggleCustomRelation() {
        if (relationSelect.value === 'Other') {
            customRelationDiv.style.display = 'block';
            customInput.required = true;
        } else {
            customRelationDiv.style.display = 'none';
            customInput.required = false;
        }
    }

    // Initialize on load
    toggleCustomRelation();

    // Listen for changes
    relationSelect.addEventListener('change', toggleCustomRelation);
</script>

</body>

</html>
