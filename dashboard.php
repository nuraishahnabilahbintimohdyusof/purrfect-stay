<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Purrfect Stay</title>
</head>
<body>
    <h2>Purrfect Stay Cat Motel</h2>
    <p>Selamat datang, <b><?= htmlspecialchars($_SESSION['username']) ?></b>
       (<?= htmlspecialchars($_SESSION['role']) ?>)</p>
    <p><a href="logout.php">Logout</a></p>
</body>
</html>