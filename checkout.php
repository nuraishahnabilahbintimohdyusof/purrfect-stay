<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['res_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE reservations SET status = 'CHECKED-OUT'
        WHERE res_id = ? AND user_id = ? AND status = 'APPROVED'
          AND EXISTS (SELECT 1 FROM payments p
                       WHERE p.res_id = reservations.res_id AND p.status = 'PAID')");
    $stmt->execute([$id, $uid]);
    if ($stmt->rowCount() === 1) {
        flash_set('success', 'Check-out complete for reservation #' . $id . '. Thank you!');
    } else {
        flash_set('danger', 'Check-out failed. Payment is required first.');
    }
}
header('Location: reservations.php');
exit;