<?php
require 'config.php';
require 'functions.php';

$rooms = $pdo->query("SELECT * FROM room_types ORDER BY price")->fetchAll();
$services = $pdo->query("SELECT * FROM services ORDER BY service_id")->fetchAll();

$pageTitle = 'Home';
require 'header.php';
?>
<div class="hero p-5 mb-5 rounded-3 text-center text-white">
    <h1 class="display-5 fw-bold">🐱 Purrfect Stay Cat Motel</h1>
    <p class="lead mb-4">A comfortable and safe place for your cat while you are away.</p>
    <?php if (is_logged_in()): ?>
        <a class="btn btn-light btn-lg" href="dashboard.php">Go to Dashboard</a>
    <?php else: ?>
        <a class="btn btn-light btn-lg me-2" href="register.php">Get Started</a>
        <a class="btn btn-outline-light btn-lg" href="login.php">Login</a>
    <?php endif; ?>
</div>

<h3 class="text-brand mb-3">Our Rooms</h3>
<div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-3 mb-5">
    <?php foreach ($rooms as $r): ?>
    <div class="col">
        <div class="card room-card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title"><?= e($r['name']) ?></h5>
                <div class="price">RM<?= number_format($r['price'], 2) ?> <small class="text-muted fs-6">/ night</small></div>
                <p class="mb-1 mt-2">🐈 <?= (int)$r['min_cats'] ?>-<?= (int)$r['max_cats'] ?> cat(s)</p>
                <p class="text-muted small"><?= e($r['features']) ?></p>
            </div>
            <?php if (is_logged_in()): ?>
            <div class="card-footer bg-white border-0">
                <a class="btn btn-brand btn-sm w-100" href="reserve.php">Book Now</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<h3 class="text-brand mb-3">Additional Services</h3>
<ul class="list-group shadow-sm mb-3">
    <?php foreach ($services as $s): ?>
    <li class="list-group-item d-flex justify-content-between">
        <span><?= e($s['name']) ?></span>
        <strong>RM<?= number_format($s['price'], 2) ?></strong>
    </li>
    <?php endforeach; ?>
</ul>
<?php require 'footer.php'; ?>