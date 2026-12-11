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
    die('Reservation not found or cannot be cancelled.');
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE res_id = ? AND status = 'PAID'");
$stmt->execute([$id]);
$paid = $stmt->fetchColumn() > 0;
$refund = $paid ? (float)$res['total_price'] : 0.00;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');
    if ($reason === '') {
        $error = 'Please state the reason for cancellation.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE reservations SET status = 'CANCELLED'
                WHERE res_id = ? AND user_id = ? AND status = 'APPROVED'");
            $stmt->execute([$id, $uid]);
            if ($stmt->rowCount() !== 1) {
                throw new Exception('Reservation cannot be cancelled.');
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
            $error = 'Cancellation failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>Cancel Reservation</title>
</head>
<body>
    <h2>Cancel Reservation</h2>
    <p>Reservation #<?= $res['res_id'] ?> - Room <?= htmlspecialchars($res['room_label']) ?>
       (<?= htmlspecialchars($res['res_date']) ?>)</p>
    <p>Reservation total: RM<?= number_format($res['total_price'], 2) ?></p>
    <p>Payment: <?= $paid ? 'Paid' : 'Unpaid' ?></p>
    <p>Refund amount: <b>RM<?= number_format($refund, 2) ?></b></p>

    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="res_id" value="<?= $res['res_id'] ?>">
        <p>Reason for cancellation:<br>
            <input type="text" name="reason" maxlength="255" size="40" required>
        </p>
        <button type="submit">Confirm Cancellation</button>
        <a href="reservations.php">Back</a>
    </form>
</body>
</html>