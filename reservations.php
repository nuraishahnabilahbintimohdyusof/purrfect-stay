<?php
require 'config.php';
require 'functions.php';
require_login();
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

$pageTitle = 'My Reservations';
require 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="text-brand mb-0">My Reservations</h2>
    <a class="btn btn-brand" href="reserve.php">+ Make Reservation</a>
</div>

<?php if (!$list): ?>
    <div class="alert alert-info">No reservations yet.</div>
<?php else: ?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th><th>Room</th><th>Date</th><th>Cats</th>
                    <th>Extra Services</th><th>Total (RM)</th>
                    <th>Status</th><th>Payment</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($list as $r): ?>
                <?php
                $svcStmt->execute([$r['res_id']]);
                $svcs = $svcStmt->fetchAll();
                ?>
                <tr>
                    <td><?= (int)$r['res_id'] ?></td>
                    <td><?= e($r['room_label']) ?> <small class="text-muted">(<?= e($r['room_name']) ?>)</small></td>
                    <td><?= e($r['res_date']) ?></td>
                    <td><?= (int)$r['num_cats'] ?></td>
                    <td>
                        <?php if (!$svcs): ?>-<?php endif; ?>
                        <?php foreach ($svcs as $s): ?>
                            <div class="small"><?= e($s['service_name']) ?> (<?= e($s['cat_name']) ?>)</div>
                        <?php endforeach; ?>
                    </td>
                    <td><?= number_format($r['total_price'], 2) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td>
                        <?php if ($r['status'] === 'CANCELLED'): ?>
                            -
                        <?php else: ?>
                            <?= status_badge($r['paid'] ? 'PAID' : 'UNPAID') ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <?php if ($r['status'] === 'APPROVED' && !$r['paid']): ?>
                            <a class="btn btn-sm btn-success" href="pay.php?id=<?= (int)$r['res_id'] ?>">Pay</a>
                            <a class="btn btn-sm btn-outline-danger" href="cancel.php?id=<?= (int)$r['res_id'] ?>">Cancel</a>
                        <?php elseif ($r['status'] === 'APPROVED' && $r['paid']): ?>
                            <a class="btn btn-sm btn-outline-primary" href="receipt.php?id=<?= (int)$r['res_id'] ?>">Receipt</a>
                            <form method="post" action="checkout.php" class="d-inline"
                                  onsubmit="return confirm('Check out your cats now?');">
                                <input type="hidden" name="res_id" value="<?= (int)$r['res_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-primary">Check-out</button>
                            </form>
                            <a class="btn btn-sm btn-outline-danger" href="cancel.php?id=<?= (int)$r['res_id'] ?>">Cancel</a>
                        <?php elseif ($r['status'] === 'CHECKED-OUT'): ?>
                            <a class="btn btn-sm btn-outline-primary" href="receipt.php?id=<?= (int)$r['res_id'] ?>">Receipt</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require 'footer.php'; ?>