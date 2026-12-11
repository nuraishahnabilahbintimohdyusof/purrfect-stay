<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? $_POST['res_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM reservations
    WHERE res_id = ? AND user_id = ? AND status = 'APPROVED'");
$stmt->execute([$id, $uid]);
$res = $stmt->fetch();
if (!$res) {
    die('Reservation not found or cannot be paid.');
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE res_id = ? AND status = 'PAID'");
$stmt->execute([$id]);
if ($stmt->fetchColumn() > 0) {
    header('Location: receipt.php?id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO payments (res_id, user_id, amount, status)
        VALUES (?, ?, ?, 'PAID')");
    $stmt->execute([$id, $uid, $res['total_price']]);
    header('Location: receipt.php?id=' . $id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>Payment</title>
</head>
<body>
    <h2>Payment</h2>
    <p>Reservation #<?= $res['res_id'] ?> - Room <?= htmlspecialchars($res['room_label']) ?></p>
    <p>Total: <b>RM<?= number_format($res['total_price'], 2) ?></b></p>
    <form method="post">
        <input type="hidden" name="res_id" value="<?= $res['res_id'] ?>">
        <button type="submit">Confirm Payment</button>
        <a href="reservations.php">Cancel</a>
    </form>
</body>
</html>