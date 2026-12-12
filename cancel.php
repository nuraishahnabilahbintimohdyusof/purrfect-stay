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
    flash_set('danger', 'Reservation not found or cannot be cancelled.');
    header('Location: reservations.php');
    exit;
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
            flash_set('success', 'Reservation #' . $id . ' cancelled. Refund: RM' . number_format($refund, 2) . '.');
            header('Location: reservations.php');
            exit;
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Cancellation failed. Please try again.';
        }
    }
}

$pageTitle = 'Cancel Reservation';
require 'header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="text-brand mb-3">Cancel Reservation</h3>
                <p class="mb-1">Reservation <strong>#<?= (int)$res['res_id'] ?></strong>
                   - Room <?= e($res['room_label']) ?> (<?= e($res['res_date']) ?>)</p>
                <p class="mb-1">Reservation total: RM<?= number_format($res['total_price'], 2) ?></p>
                <p class="mb-1">Payment: <?= status_badge($paid ? 'PAID' : 'UNPAID') ?></p>
                <p class="mb-3">Refund amount: <strong>RM<?= number_format($refund, 2) ?></strong></p>

                <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                <form method="post">
                    <input type="hidden" name="res_id" value="<?= (int)$res['res_id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Reason for cancellation</label>
                        <input type="text" class="form-control" name="reason" maxlength="255" required>
                    </div>
                    <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
                    <a class="btn btn-outline-secondary" href="reservations.php">Back</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>