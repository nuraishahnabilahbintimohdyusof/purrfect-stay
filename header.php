<?php
// Needs functions.php loaded first. Optional: $pageTitle
$current = basename($_SERVER['SCRIPT_NAME']);
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' | Purrfect Stay' : 'Purrfect Stay' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-brand d-print-none">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">🐱 Purrfect Stay</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php
                nav_link('index.php', 'Home', $current);
                if (is_logged_in()) {
                    nav_link('dashboard.php', 'Dashboard', $current);
                    nav_link('cats.php', 'My Cats', $current);
                    nav_link('reserve.php', 'Make Reservation', $current);
                    nav_link('reservations.php', 'My Reservations', $current);
                    nav_link('feedback.php', 'Feedback', $current);
                    if (is_admin()) {
                        nav_link('admin.php', 'Admin Panel', $current);
                    }
                }
                ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (is_logged_in()): ?>
                    <span class="navbar-text text-white">
                        👤 <?= e($_SESSION['username']) ?>
                        <span class="badge bg-light text-dark"><?= e($_SESSION['role']) ?></span>
                    </span>
                    <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm" href="login.php">Login</a>
                    <a class="btn btn-light btn-sm" href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash[0]) ?> alert-dismissible fade show" role="alert">
        <?= e($flash[1]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>