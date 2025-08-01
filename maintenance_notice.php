<!-- maintenance_notice.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Site Under Maintenance</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            background: #1e272e;
            color: #ecf0f1;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            text-align: center;
            flex-direction: column;
            padding: 20px;
        }
        img {
            max-width: 300px;
            margin-bottom: 30px;
        }
        h1 {
            font-size: 42px;
            margin-bottom: 15px;
            color: #f5f6fa;
        }
        p {
            font-size: 20px;
            max-width: 600px;
            margin-bottom: 30px;
            line-height: 1.5;
            color: #dcdde1;
        }
        button {
            background: #00a8ff;
            color: white;
            padding: 12px 25px;
            font-size: 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        button:hover {
            background: #0097e6;
        }
    </style>
</head>
<body>

    <img 
        src="https://static.vecteezy.com/system/resources/previews/021/192/806/non_2x/system-maintenance-and-troubleshooting-illustration-website-under-constructions-server-update-and-repairs-vector.jpg" 
        alt="Maintenance"
    />

    <h1>🚧 Site Under Maintenance</h1>
    <p>We’re performing some scheduled maintenance right now to improve our system.<br>
       We’ll be back online shortly. Thank you for your patience!</p>

    <button onclick="window.location.href='https://carcrashsystem.liveblog365.com/landing.php'">
    🔙 Go Back to Main Page
</button>


</body>
</html>
