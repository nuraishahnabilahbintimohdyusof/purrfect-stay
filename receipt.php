<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT r.*, rt.name AS room_name
    FROM reservations r
    JOIN room_types rt ON rt.room_type_id = r.room_type_id
    WHERE r.res_id = ? AND r.user_id = ?");
$stmt->execute([$id, $uid]);
$res = $stmt->fetch();
if (!$res) {
    die('Receipt not found.');
}

$stmt = $pdo->prepare("SELECT * FROM payments
    WHERE res_id = ? AND status = 'PAID' ORDER BY payment_id DESC LIMIT 1");
$stmt->execute([$id]);
$pay = $stmt->fetch();
if (!$pay) {
    die('No payment found for this reservation.');
}

$stmt = $pdo->prepare("SELECT s.name AS service_name, c.name AS cat_name, rs.price
    FROM reservation_services rs
    JOIN services s ON s.service_id = rs.service_id
    JOIN cats c ON c.cat_id = rs.cat_id
    WHERE rs.res_id = ?");
$stmt->execute([$id]);
$svcs = $stmt->fetchAll();

// Room charge = reservation total minus extra services (price at time of booking)
$svcTotal = 0;
foreach ($svcs as $s) {
    $svcTotal += $s['price'];
}
$roomCharge = $res['total_price'] - $svcTotal;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>Receipt</title>
</head>
<body>
    <h2>OFFICIAL RECEIPT</h2>
    <p>Purrfect Stay Cat Motel</p>
    <p>
        Payment No.: <b><?= $pay['payment_id'] ?></b><br>
        User: <?= htmlspecialchars($_SESSION['username']) ?><br>
        Payment date: <?= htmlspecialchars($pay['paid_at']) ?><br>
        Reservation date: <?= htmlspecialchars($res['res_date']) ?>
    </p>
    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <td>Room <?= htmlspecialchars($res['room_label']) ?> (<?= htmlspecialchars($res['room_name']) ?>)</td>
            <td align="right">RM<?= number_format($roomCharge, 2) ?></td>
        </tr>
        <?php foreach ($svcs as $s): ?>
        <tr>
            <td><?= htmlspecialchars($s['service_name']) ?> (<?= htmlspecialchars($s['cat_name']) ?>)</td>
            <td align="right">RM<?= number_format($s['price'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td><b>TOTAL PAID</b></td>
            <td align="right"><b>RM<?= number_format($pay['amount'], 2) ?></b></td>
        </tr>
    </table>
    <p>Thank you for choosing Purrfect Stay Cat Motel!</p>
    <p><a href="reservations.php">Back</a></p>
</body>
</html>