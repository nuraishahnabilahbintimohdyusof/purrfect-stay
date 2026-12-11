<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT r.*, rt.name AS room_name, rt.price AS room_price
    FROM reservations r
    JOIN room_types rt ON rt.room_type_id = r.room_type_id
    WHERE r.res_id = ? AND r.user_id = ?");
$stmt->execute([$id, $uid]);
$res = $stmt->fetch();
if (!$res) {
    die('Resit tidak dijumpai.');
}

$stmt = $pdo->prepare("SELECT * FROM payments
    WHERE res_id = ? AND status = 'PAID' ORDER BY payment_id DESC LIMIT 1");
$stmt->execute([$id]);
$pay = $stmt->fetch();
if (!$pay) {
    die('Belum ada bayaran untuk tempahan ini.');
}

$stmt = $pdo->prepare("SELECT s.name AS service_name, c.name AS cat_name, rs.price
    FROM reservation_services rs
    JOIN services s ON s.service_id = rs.service_id
    JOIN cats c ON c.cat_id = rs.cat_id
    WHERE rs.res_id = ?");
$stmt->execute([$id]);
$svcs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Resit</title>
</head>
<body>
    <h2>OFFICIAL RECEIPT</h2>
    <p>Purrfect Stay Cat Motel</p>
    <p>
        No. Bayaran: <b><?= $pay['payment_id'] ?></b><br>
        Pengguna: <?= htmlspecialchars($_SESSION['username']) ?><br>
        Tarikh bayaran: <?= htmlspecialchars($pay['paid_at']) ?><br>
        Tarikh tempahan: <?= htmlspecialchars($res['res_date']) ?>
    </p>
    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <td>Bilik <?= htmlspecialchars($res['room_label']) ?> (<?= htmlspecialchars($res['room_name']) ?>)</td>
            <td align="right">RM<?= number_format($res['room_price'], 2) ?></td>
        </tr>
        <?php foreach ($svcs as $s): ?>
        <tr>
            <td><?= htmlspecialchars($s['service_name']) ?> (<?= htmlspecialchars($s['cat_name']) ?>)</td>
            <td align="right">RM<?= number_format($s['price'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td><b>JUMLAH DIBAYAR</b></td>
            <td align="right"><b>RM<?= number_format($pay['amount'], 2) ?></b></td>
        </tr>
    </table>
    <p>Terima kasih kerana memilih Purrfect Stay Cat Motel!</p>
    <p><a href="reservations.php">Kembali</a></p>
</body>
</html>