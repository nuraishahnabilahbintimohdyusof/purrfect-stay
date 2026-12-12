<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT r.*, rt.name AS room_name
    FROM reservations r
    JOIN room_types rt ON rt.room_type_id = r.room_type_id
    WHERE r.res_id = ? AND r.user_id = ?");
$stmt->execute([$id, $uid]);
$res = $stmt->fetch();
if (!$res) {
    flash_set('danger', 'Receipt not found.');
    header('Location: reservations.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM payments
    WHERE res_id = ? AND status = 'PAID' ORDER BY payment_id DESC LIMIT 1");
$stmt->execute([$id]);
$pay = $stmt->fetch();
if (!$pay) {
    flash_set('warning', 'No payment found for this reservation.');
    header('Location: reservations.php');
    exit;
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

$pageTitle = 'Receipt';
require 'header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="text-center mb-3">
                    <h3 class="text-brand mb-0">OFFICIAL RECEIPT</h3>
                    <div class="text-muted">🐱 Purrfect Stay Cat Motel</div>
                </div>
                <div class="row mb-3 small">
                    <div class="col-6">
                        Payment No.: <strong><?= (int)$pay['payment_id'] ?></strong><br>
                        User: <?= e($_SESSION['username']) ?>
                    </div>
                    <div class="col-6 text-end">
                        Payment date: <?= e($pay['paid_at']) ?><br>
                        Reservation date: <?= e($res['res_date']) ?>
                    </div>
                </div>
                <table class="table">
                    <tbody>
                        <tr>
                            <td>Room <?= e($res['room_label']) ?> (<?= e($res['room_name']) ?>)</td>
                            <td class="text-end">RM<?= number_format($roomCharge, 2) ?></td>
                        </tr>
                        <?php foreach ($svcs as $s): ?>
                        <tr>
                            <td><?= e($s['service_name']) ?> (<?= e($s['cat_name']) ?>)</td>
                            <td class="text-end">RM<?= number_format($s['price'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="table-light">
                            <td><strong>TOTAL PAID</strong></td>
                            <td class="text-end"><strong>RM<?= number_format($pay['amount'], 2) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
                <p class="text-center text-muted mb-3">Thank you for choosing Purrfect Stay Cat Motel!</p>
                <div class="d-print-none d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-brand" onclick="window.print()">🖨 Print</button>
                    <a class="btn btn-outline-secondary" href="reservations.php">Back</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>