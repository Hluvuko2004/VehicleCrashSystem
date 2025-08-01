<?php
session_start();
require_once "../database/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}
date_default_timezone_set('Africa/Johannesburg');
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $filePath = null;

    if (empty($title) || empty($content)) {
        $error = "Title and content are required.";
    } else {
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
                $error = "File size exceeds 5MB.";
            } else {
                $uploadDir = '../uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $filename = basename($_FILES['file']['name']);
                $targetFile = $uploadDir . time() . "_" . $filename;

                if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
                    $filePath = $targetFile;
                } else {
                    $error = "File upload failed.";
                }
            }
        }

        if (!$error) {
            $created_at = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare("INSERT INTO management_updates (title, content, created_at, file_path) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $content,$created_at ,$filePath]);
            $success = "Important message added successfully.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Important Message</title>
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
        }

        .sidebar a:hover {
            background-color: #34495e;
            padding-left: 10px;
        }

        .main-content {
            margin-left: 240px;
            padding: 40px 20px;
            flex: 1;
            background: #f4f7f9;
            min-height: 100vh;
        }

        .form-box {
            background: white;
            max-width: 600px;
            margin: auto;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        input[type="file"] {
            margin-bottom: 10px;
        }

        button[type="submit"] {
            background-color: #2980b9;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }

        button[type="submit"]:hover {
            background-color: #21618c;
        }

        .message {
            text-align: center;
            margin-top: 15px;
            font-weight: bold;
        }

        .success { color: green; }
        .error { color: red; }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 20px; }
        }

        #dropArea {
            border: 2px dashed #bbb;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            background: linear-gradient(145deg, #f0f4f7, #dfe7ed);
            box-shadow: 4px 4px 12px rgba(0, 0, 0, 0.05), -4px -4px 12px #ffffff;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        #dropArea:hover {
            background: #eaf2f7;
            transform: scale(1.02);
        }

        #dropArea p {
            margin: 0;
            font-size: 16px;
            color: #555;
        }

        #dropArea span#browseLink {
            color: #2980b9;
            font-weight: bold;
            cursor: pointer;
            text-decoration: underline;
        }

        #dropArea.dragover {
            background: #d0e7ff;
            border-color: #2980b9;
        }

        #filePreview img {
            max-width: 100%;
            max-height: 200px;
            border: 1px solid #ccc;
            border-radius: 6px;
            margin-top: 10px;
        }

        #filePreview p {
            font-style: italic;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<?php include "./includes/sidebar.php"; ?>

<div class="main-content">
    <div class="form-box">
        <h2>Add Important Message</h2>
        <form method="post" enctype="multipart/form-data">
            <label>Title:</label>
            <input type="text" name="title" required>

            <label>Content:</label>
            <textarea name="content" rows="6" required></textarea>

            <label>Optional File (PDF/Image - Max 5MB):</label>
            <div id="dropArea">
                <p>📁 Drag & Drop or <span id="browseLink">Choose File</span></p>
                <input type="file" name="file" id="fileInput" accept=".pdf,image/*" hidden>
            </div>
            <div id="filePreview"></div>

            <button type="submit">Add Message</button>
        </form>

        <?php if ($success): ?>
            <p class="message success"><?= htmlspecialchars($success) ?></p>
        <?php elseif ($error): ?>
            <p class="message error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
    </div>
</div>

<script>
    const dropArea = document.getElementById('dropArea');
    const fileInput = document.getElementById('fileInput');
    const previewDiv = document.getElementById('filePreview');
    const browseLink = document.getElementById('browseLink');

    // Click to open file selector
    browseLink.addEventListener('click', () => fileInput.click());

    // File input change
    fileInput.addEventListener('change', handleFile);

    // Drag & Drop handlers
    ['dragenter', 'dragover'].forEach(event => {
        dropArea.addEventListener(event, e => {
            e.preventDefault();
            dropArea.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach(event => {
        dropArea.addEventListener(event, e => {
            e.preventDefault();
            dropArea.classList.remove('dragover');
        });
    });

    dropArea.addEventListener('drop', e => {
        const file = e.dataTransfer.files[0];
        if (file) {
            fileInput.files = e.dataTransfer.files;
            handleFile();
        }
    });

    function handleFile() {
        previewDiv.innerHTML = '';
        const file = fileInput.files[0];
        if (!file) return;

        if (file.size > 5 * 1024 * 1024) {
            previewDiv.innerHTML = '<p style="color:red;">File is too large. Max allowed size is 5MB.</p>';
            fileInput.value = '';
            return;
        }

        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                previewDiv.appendChild(img);
            };
            reader.readAsDataURL(file);
        } else {
            previewDiv.innerHTML = `<p>Selected File: <strong>${file.name}</strong></p>`;
        }
    }
</script>

</body>
</html>
