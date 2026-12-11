<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT r.*, rt.name AS room_name,
        (SELECT COUNT(*) FROM payments p
          WHERE p.res_id = r.res_id AND p.status = 'PAID') AS paid
    FROM reservations r
    JOIN room_types rt ON rt.room_type_id = r.room_type_id
    WHERE r.user_id = ?
    ORDER BY r.res_id DESC");
$stmt->execute([$uid]);
$list = $stmt->fetchAll();

$svcStmt = $pdo->prepare("SELECT s.name AS service_name, c.name AS cat_name
    FROM reservation_services rs
    JOIN services s ON s.service_id = rs.service_id
    JOIN cats c ON c.cat_id = rs.cat_id
    WHERE rs.res_id = ?");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>My Reservations</title>
</head>
<body>
    <h2>My Reservations</h2>
    <p><a href="reserve.php">+ Make Reservation</a> | <a href="dashboard.php">Back</a></p>

    <?php if (!$list): ?>
        <p>No reservations yet.</p>
    <?php else: ?>
    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>ID</th><th>Room</th><th>Date</th><th>Cats</th>
            <th>Extra Services</th><th>Total (RM)</th>
            <th>Status</th><th>Payment</th><th>Action</th>
        </tr>
        <?php foreach ($list as $r): ?>
        <?php
            $svcStmt->execute([$r['res_id']]);
            $svcs = $svcStmt->fetchAll();
        ?>
        <tr>
            <td><?= $r['res_id'] ?></td>
            <td><?= htmlspecialchars($r['room_label']) ?> (<?= htmlspecialchars($r['room_name']) ?>)</td>
            <td><?= htmlspecialchars($r['res_date']) ?></td>
            <td><?= $r['num_cats'] ?></td>
            <td>
                <?php if (!$svcs): ?>-<?php endif; ?>
                <?php foreach ($svcs as $s): ?>
                    <?= htmlspecialchars($s['service_name']) ?>
                    (<?= htmlspecialchars($s['cat_name']) ?>)<br>
                <?php endforeach; ?>
            </td>
            <td><?= number_format($r['total_price'], 2) ?></td>
            <td><?= htmlspecialchars($r['status']) ?></td>
            <td><?= $r['paid'] ? 'Paid' : 'Unpaid' ?></td>
            <td>
                <?php if ($r['status'] === 'APPROVED' && !$r['paid']): ?>
                    <a href="pay.php?id=<?= $r['res_id'] ?>">Pay</a> |
                    <a href="cancel.php?id=<?= $r['res_id'] ?>">Cancel</a>
                <?php elseif ($r['status'] === 'APPROVED' && $r['paid']): ?>
                    <a href="receipt.php?id=<?= $r['res_id'] ?>">Receipt</a> |
                    <a href="cancel.php?id=<?= $r['res_id'] ?>">Cancel</a>
                    <form method="post" action="checkout.php" style="display:inline"
                          onsubmit="return confirm('Check out your cats now?');">
                        <input type="hidden" name="res_id" value="<?= $r['res_id'] ?>">
                        <button type="submit">Check-out</button>
                    </form>
                <?php elseif ($r['status'] === 'CHECKED-OUT'): ?>
                    <a href="receipt.php?id=<?= $r['res_id'] ?>">Receipt</a>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</body>
</html>