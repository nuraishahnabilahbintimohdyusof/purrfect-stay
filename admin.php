<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'ADMIN') {
    header('Location: login.php');
    exit;
}

$pages = [
    'users'         => 'Users',
    'cats'          => 'All Cats',
    'reservations'  => 'Reservations',
    'payments'      => 'Payments',
    'cancellations' => 'Cancellations',
    'feedback'      => 'Feedback',
];
$page = $_GET['page'] ?? 'users';
if (!isset($pages[$page])) { $page = 'users'; }

function renderTable($headers, $rows) {
    if (!$rows) {
        echo '<p>No records found.</p>';
        return;
    }
    echo '<table border="1" cellpadding="6" cellspacing="0"><tr>';
    foreach ($headers as $h) {
        echo '<th>' . htmlspecialchars($h) . '</th>';
    }
    echo '</tr>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars((string)$cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel</title>
</head>
<body>
    <h2>Admin Panel</h2>
    <p>
        <?php foreach ($pages as $key => $label): ?>
            <a href="admin.php?page=<?= $key ?>"><?= $key === $page ? '<b>' . $label . '</b>' : $label ?></a> |
        <?php endforeach; ?>
        <a href="dashboard.php">Dashboard</a>
    </p>
    <h3><?= htmlspecialchars($pages[$page]) ?></h3>

    <?php
    switch ($page) {

        case 'users':
            $rows = $pdo->query("SELECT user_id, username, role, created_at
                FROM users ORDER BY user_id")->fetchAll();
            renderTable(['ID', 'Username', 'Role', 'Registered'], $rows);
            break;

        case 'cats':
            $rows = $pdo->query("SELECT c.cat_id, u.username, c.name, c.breed, c.age, c.colour, c.gender
                FROM cats c JOIN users u ON u.user_id = c.owner_id
                WHERE c.is_active = 1 ORDER BY c.cat_id")->fetchAll();
            renderTable(['ID', 'Owner', 'Name', 'Breed', 'Age', 'Colour', 'Gender'], $rows);
            break;

        case 'reservations':
            $rows = $pdo->query("SELECT r.res_id, u.username, r.room_label, r.res_date, r.num_cats,
                    IFNULL(GROUP_CONCAT(CONCAT(s.name, ' (', c.name, ')') SEPARATOR ', '), '-') AS extras,
                    r.total_price, r.status
                FROM reservations r
                JOIN users u ON u.user_id = r.user_id
                LEFT JOIN reservation_services rs ON rs.res_id = r.res_id
                LEFT JOIN services s ON s.service_id = rs.service_id
                LEFT JOIN cats c ON c.cat_id = rs.cat_id
                GROUP BY r.res_id
                ORDER BY r.res_id DESC")->fetchAll();
            renderTable(['ID', 'User', 'Room', 'Date', 'Cats', 'Extra Services', 'Total (RM)', 'Status'], $rows);
            $booked = $pdo->query("SELECT IFNULL(SUM(total_price), 0) FROM reservations
                WHERE status <> 'CANCELLED'")->fetchColumn();
            echo '<p><b>Total booked value (excluding cancelled): RM ' . number_format($booked, 2) . '</b></p>';
            break;

        case 'payments':
            $rows = $pdo->query("SELECT p.payment_id, u.username, p.res_id, p.amount, p.status, p.paid_at
                FROM payments p JOIN users u ON u.user_id = p.user_id
                ORDER BY p.payment_id DESC")->fetchAll();
            renderTable(['Payment ID', 'User', 'Reservation', 'Amount (RM)', 'Status', 'Paid At'], $rows);
            $paid = (float)$pdo->query("SELECT IFNULL(SUM(amount), 0) FROM payments
                WHERE status = 'PAID'")->fetchColumn();
            $refunds = (float)$pdo->query("SELECT IFNULL(SUM(refund_amount), 0)
                FROM cancellations")->fetchColumn();
            echo '<p>Total paid: RM ' . number_format($paid, 2) . '<br>';
            echo 'Total refunded: RM ' . number_format($refunds, 2) . '<br>';
            echo '<b>Net revenue: RM ' . number_format($paid - $refunds, 2) . '</b></p>';
            break;

        case 'cancellations':
            $rows = $pdo->query("SELECT c.cancel_id, c.res_id, u.username, c.cancel_date,
                    c.refund_amount, c.reason
                FROM cancellations c
                JOIN reservations r ON r.res_id = c.res_id
                JOIN users u ON u.user_id = r.user_id
                ORDER BY c.cancel_id DESC")->fetchAll();
            renderTable(['Cancel ID', 'Reservation', 'User', 'Date', 'Refund (RM)', 'Reason'], $rows);
            break;

        case 'feedback':
            $rows = $pdo->query("SELECT f.feedback_id, u.username, f.name, f.rating, f.comment, f.created_at
                FROM feedback f JOIN users u ON u.user_id = f.user_id
                ORDER BY f.feedback_id DESC")->fetchAll();
            renderTable(['ID', 'Username', 'Name', 'Rating', 'Comment', 'Submitted'], $rows);
            $avg = $pdo->query("SELECT ROUND(AVG(rating), 1) FROM feedback")->fetchColumn();
            if ($avg !== null && $avg !== false) {
                echo '<p><b>Average rating: ' . htmlspecialchars((string)$avg) . ' / 5</b></p>';
            }
            break;
    }
    ?>
</body>
</html>