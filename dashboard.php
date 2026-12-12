<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM cats WHERE owner_id = ? AND is_active = 1");
$stmt->execute([$uid]);
$catCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations
    WHERE user_id = ? AND status = 'APPROVED' AND res_date >= CURDATE()");
$stmt->execute([$uid]);
$upcoming = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations r
    WHERE r.user_id = ? AND r.status = 'APPROVED'
      AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.res_id = r.res_id AND p.status = 'PAID')");
$stmt->execute([$uid]);
$unpaid = (int)$stmt->fetchColumn();

$pageTitle = 'Dashboard';
require 'header.php';
?>
<h2 class="text-brand mb-4">Welcome, <?= e($_SESSION['username']) ?> 👋</h2>

<?php if ($unpaid > 0): ?>
<div class="alert alert-warning">
    You have <strong><?= $unpaid ?></strong> unpaid reservation(s).
    <a href="reservations.php" class="alert-link">Pay now</a>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card shadow-sm">
            <div class="card-body">
                <div class="text-muted">My Cats</div>
                <div class="stat-number"><?= $catCount ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm">
            <div class="card-body">
                <div class="text-muted">Upcoming Reservations</div>
                <div class="stat-number"><?= $upcoming ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm">
            <div class="card-body">
                <div class="text-muted">Unpaid Reservations</div>
                <div class="stat-number"><?= $unpaid ?></div>
            </div>
        </div>
    </div>
</div>

<h5 class="text-brand">Quick Actions</h5>
<div class="d-flex flex-wrap gap-2">
    <a class="btn btn-brand" href="reserve.php">+ Make Reservation</a>
    <a class="btn btn-outline-secondary" href="cat_add.php">+ Add Cat</a>
    <a class="btn btn-outline-secondary" href="reservations.php">My Reservations</a>
    <a class="btn btn-outline-secondary" href="feedback.php">Submit Feedback</a>
    <?php if (is_admin()): ?>
        <a class="btn btn-dark" href="admin.php">Admin Panel</a>
    <?php endif; ?>
</div>
<?php require 'footer.php'; ?>