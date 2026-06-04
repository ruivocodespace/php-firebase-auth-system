<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            align-items: flex-start;
            padding-top: 80px;
        }

        .info-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #3498db;
            text-align: left;
        }
    </style>
</head>

<body>

    <div class="dash-container">
        <h1>Welcome to the System!</h1>
        <p>Restricted area protected by PHP session + Firebase.</p>

        <div class="info-box">
            <p><strong>Your Email:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
            <p><strong>Your ID in the Database:</strong> <?php echo htmlspecialchars($_SESSION['uid']); ?></p>
        </div>

        <button class="btn-google" style="background-color: #7f8c8d;" onclick="window.location.href='logout.php'">Sign Out</button>
    </div>

</body>

</html>