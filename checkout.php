<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['res_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE reservations SET status = 'CHECKED-OUT'
        WHERE res_id = ? AND user_id = ? AND status = 'APPROVED'
          AND EXISTS (SELECT 1 FROM payments p
                       WHERE p.res_id = reservations.res_id AND p.status = 'PAID')");
    $stmt->execute([$id, $uid]);
}
header('Location: reservations.php');
exit;