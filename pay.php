<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? $_POST['res_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM reservations
    WHERE res_id = ? AND user_id = ? AND status = 'APPROVED'");
$stmt->execute([$id, $uid]);
$res = $stmt->fetch();
if (!$res) {
    flash_set('danger', 'Reservation not found or cannot be paid.');
    header('Location: reservations.php');
    exit;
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
    flash_set('success', 'Payment successful!');
    header('Location: receipt.php?id=' . $id);
    exit;
}

$pageTitle = 'Payment';
require 'header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="text-brand mb-3">Payment</h3>
                <p class="mb-1">Reservation <strong>#<?= (int)$res['res_id'] ?></strong></p>
                <p class="mb-1">Room: <?= e($res['room_label']) ?></p>
                <p class="mb-3">Date: <?= e($res['res_date']) ?></p>
                <div class="alert alert-secondary text-center">
                    <div class="small text-muted">Total to pay</div>
                    <div class="price">RM<?= number_format($res['total_price'], 2) ?></div>
                </div>
                <form method="post">
                    <input type="hidden" name="res_id" value="<?= (int)$res['res_id'] ?>">
                    <button type="submit" class="btn btn-success w-100 mb-2">Confirm Payment</button>
                    <a class="btn btn-outline-secondary w-100" href="reservations.php">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>