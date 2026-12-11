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
<html>
<head>
    <meta charset="UTF-8">
    <title>Tempahan Saya</title>
</head>
<body>
    <h2>Tempahan Saya</h2>
    <p><a href="reserve.php">+ Buat Tempahan</a> | <a href="dashboard.php">Kembali</a></p>

    <?php if (!$list): ?>
        <p>Belum ada tempahan.</p>
    <?php else: ?>
    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>ID</th><th>Bilik</th><th>Tarikh</th><th>Kucing</th>
            <th>Servis Tambahan</th><th>Jumlah (RM)</th>
            <th>Status</th><th>Bayaran</th><th>Tindakan</th>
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
            <td><?= $r['paid'] ? 'Dibayar' : 'Belum' ?></td>
            <td>
                <?php if ($r['status'] === 'APPROVED' && !$r['paid']): ?>
                    <a href="pay.php?id=<?= $r['res_id'] ?>">Bayar</a> |
                    <a href="cancel.php?id=<?= $r['res_id'] ?>">Batal</a>
                <?php elseif ($r['status'] === 'APPROVED' && $r['paid']): ?>
                    <a href="receipt.php?id=<?= $r['res_id'] ?>">Resit</a> |
                    <a href="cancel.php?id=<?= $r['res_id'] ?>">Batal</a>
                    <form method="post" action="checkout.php" style="display:inline"
                          onsubmit="return confirm('Check-out kucing sekarang?');">
                        <input type="hidden" name="res_id" value="<?= $r['res_id'] ?>">
                        <button type="submit">Check-out</button>
                    </form>
                <?php elseif ($r['status'] === 'CHECKED-OUT'): ?>
                    <a href="receipt.php?id=<?= $r['res_id'] ?>">Resit</a>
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