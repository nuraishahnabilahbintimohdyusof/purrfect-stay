<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>Dashboard - Purrfect Stay</title>
</head>
<body>
    <h2>Purrfect Stay Cat Motel</h2>
    <p>Welcome, <b><?= htmlspecialchars($_SESSION['username']) ?></b>
       (<?= htmlspecialchars($_SESSION['role']) ?>)</p>
    <ul>
        <li><a href="cats.php">My Cats</a></li>
        <li><a href="reserve.php">Make Reservation</a></li>
        <li><a href="reservations.php">My Reservations</a></li>
        <li><a href="feedback.php">Submit Feedback</a></li>
        <?php if ($_SESSION['role'] === 'ADMIN'): ?>
        <li><a href="admin.php">Admin Panel</a></li>
        <?php endif; ?>
    </ul>
    <p><a href="logout.php">Logout</a></p>
</body>
</html>