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
    die('Tempahan tidak dijumpai atau tidak boleh dibatalkan.');
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE res_id = ? AND status = 'PAID'");
$stmt->execute([$id]);
$paid = $stmt->fetchColumn() > 0;
$refund = $paid ? (float)$res['total_price'] : 0.00;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');
    if ($reason === '') {
        $error = 'Sila nyatakan sebab pembatalan.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE reservations SET status = 'CANCELLED'
                WHERE res_id = ? AND user_id = ? AND status = 'APPROVED'");
            $stmt->execute([$id, $uid]);
            if ($stmt->rowCount() !== 1) {
                throw new Exception('Tempahan tidak boleh dibatalkan.');
            }

            $stmt = $pdo->prepare("INSERT INTO cancellations
                (res_id, cancel_date, refund_amount, reason)
                VALUES (?, CURDATE(), ?, ?)");
            $stmt->execute([$id, $refund, $reason]);

            $pdo->commit();
            header('Location: reservations.php');
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Pembatalan gagal. Sila cuba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Batal Tempahan</title>
</head>
<body>
    <h2>Batal Tempahan</h2>
    <p>Tempahan #<?= $res['res_id'] ?> - Bilik <?= htmlspecialchars($res['room_label']) ?>
       (<?= htmlspecialchars($res['res_date']) ?>)</p>
    <p>Jumlah tempahan: RM<?= number_format($res['total_price'], 2) ?></p>
    <p>Bayaran: <?= $paid ? 'Sudah dibayar' : 'Belum dibayar' ?></p>
    <p>Jumlah bayaran balik: <b>RM<?= number_format($refund, 2) ?></b></p>

    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="res_id" value="<?= $res['res_id'] ?>">
        <p>Sebab pembatalan:<br>
            <input type="text" name="reason" maxlength="255" size="40" required>
        </p>
        <button type="submit">Sahkan Pembatalan</button>
        <a href="reservations.php">Kembali</a>
    </form>
</body>
</html>