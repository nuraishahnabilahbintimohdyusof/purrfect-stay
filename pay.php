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
    die('Tempahan tidak dijumpai atau tidak boleh dibayar.');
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
<html>
<head>
    <meta charset="UTF-8">
    <title>Bayaran</title>
</head>
<body>
    <h2>Bayaran</h2>
    <p>Tempahan #<?= $res['res_id'] ?> - Bilik <?= htmlspecialchars($res['room_label']) ?></p>
    <p>Jumlah: <b>RM<?= number_format($res['total_price'], 2) ?></b></p>
    <form method="post">
        <input type="hidden" name="res_id" value="<?= $res['res_id'] ?>">
        <button type="submit">Sahkan Bayaran</button>
        <a href="reservations.php">Batal</a>
    </form>
</body>
</html>