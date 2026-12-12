<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function flash_set($type, $message) {
    $_SESSION['flash'] = [$type, $message];
}

function flash_get() {
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return ($_SESSION['role'] ?? '') === 'ADMIN';
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    if (!is_logged_in() || !is_admin()) {
        header('Location: login.php');
        exit;
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function status_badge($status) {
    $map = [
        'APPROVED'    => 'success',
        'CHECKED-OUT' => 'primary',
        'CANCELLED'   => 'danger',
        'PAID'        => 'success',
        'FAILED'      => 'danger',
        'UNPAID'      => 'warning',
    ];
    $color = $map[$status] ?? 'secondary';
    $text = ($color === 'warning') ? ' text-dark' : '';
    return '<span class="badge bg-' . $color . $text . '">' . e($status) . '</span>';
}

function nav_link($file, $label, $current) {
    $active = ($current === $file) ? ' active' : '';
    echo '<li class="nav-item"><a class="nav-link' . $active . '" href="' . $file . '">' . $label . '</a></li>';
}