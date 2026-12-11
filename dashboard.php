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
    <ul>
        <li><a href="cats.php">Kucing Saya</a></li>
        <li><a href="reserve.php">Buat Tempahan</a></li>
        <li><a href="reservations.php">Tempahan Saya</a></li>
    </ul>
    <p><a href="logout.php">Logout</a></p>
</body>
</html>