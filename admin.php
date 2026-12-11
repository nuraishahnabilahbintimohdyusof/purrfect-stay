<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'ADMIN') {
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];
$myId = (int)$_SESSION['user_id'];

$pages = [
    'users'         => 'Users',
    'cats'          => 'All Cats',
    'room_types'    => 'Room Types',
    'services'      => 'Services',
    'reservations'  => 'Reservations',
    'payments'      => 'Payments',
    'cancellations' => 'Cancellations',
    'feedback'      => 'Feedback',
];
$page = $_GET['page'] ?? 'users';
if (!isset($pages[$page])) { $page = 'users'; }

function flash($type, $msg) {
    $_SESSION['flash'] = [$type, $msg];
}

function hiddenFields($action) {
    global $csrf;
    return '<input type="hidden" name="csrf" value="' . $csrf . '">'
         . '<input type="hidden" name="action" value="' . $action . '">';
}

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

/* ---------- Handle form actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
            throw new Exception('Invalid request. Please try again.');
        }
        $action = $_POST['action'] ?? '';

        if ($action === 'set_role') {
            $uid  = (int)($_POST['user_id'] ?? 0);
            $role = $_POST['role'] ?? '';
            if (!in_array($role, ['USER', 'ADMIN'], true)) {
                throw new Exception('Invalid role.');
            }
            if ($uid === $myId) {
                throw new Exception('You cannot change your own role.');
            }
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE user_id = ?");
            $stmt->execute([$role, $uid]);
            flash('ok', 'Role updated.');

        } elseif ($action === 'delete_user') {
            $uid = (int)($_POST['user_id'] ?? 0);
            if ($uid === $myId) {
                throw new Exception('You cannot delete your own account.');
            }
            $stmt = $pdo->prepare("SELECT
                (SELECT COUNT(*) FROM cats WHERE owner_id = ?) +
                (SELECT COUNT(*) FROM reservations WHERE user_id = ?) +
                (SELECT COUNT(*) FROM payments WHERE user_id = ?) +
                (SELECT COUNT(*) FROM feedback WHERE user_id = ?)");
            $stmt->execute([$uid, $uid, $uid, $uid]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cannot delete: this user has cats, reservations, payments or feedback.');
            }
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$uid]);
            flash('ok', 'User deleted.');

        } elseif ($action === 'save_room') {
            $id       = (int)($_POST['room_type_id'] ?? 0);
            $name     = trim($_POST['name'] ?? '');
            $min      = $_POST['min_cats'] ?? '';
            $max      = $_POST['max_cats'] ?? '';
            $price    = $_POST['price'] ?? '';
            $total    = $_POST['total_rooms'] ?? '';
            $features = trim($_POST['features'] ?? '');

            if ($name === '' || strlen($name) > 30) {
                throw new Exception('Room name is required (maximum 30 characters).');
            }
            if (!ctype_digit((string)$min) || (int)$min < 1) {
                throw new Exception('Minimum cats must be 1 or more.');
            }
            if (!ctype_digit((string)$max) || (int)$max < (int)$min) {
                throw new Exception('Maximum cats must be at least the minimum.');
            }
            if (!is_numeric($price) || $price <= 0 || $price > 9999) {
                throw new Exception('Price must be greater than 0.');
            }
            if (!ctype_digit((string)$total) || (int)$total < 1) {
                throw new Exception('Total rooms must be 1 or more.');
            }
            if (strlen($features) > 150) {
                throw new Exception('Features text is too long (maximum 150 characters).');
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE room_types
                    SET name=?, min_cats=?, max_cats=?, price=?, total_rooms=?, features=?
                    WHERE room_type_id=?");
                $stmt->execute([$name, (int)$min, (int)$max, $price, (int)$total, $features, $id]);
                flash('ok', 'Room type updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO room_types
                    (name, min_cats, max_cats, price, total_rooms, features)
                    VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, (int)$min, (int)$max, $price, (int)$total, $features]);
                flash('ok', 'Room type added.');
            }

        } elseif ($action === 'delete_room') {
            $id = (int)($_POST['room_type_id'] ?? 0);
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE room_type_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cannot delete: reservations exist for this room type.');
            }
            $stmt = $pdo->prepare("DELETE FROM room_types WHERE room_type_id = ?");
            $stmt->execute([$id]);
            flash('ok', 'Room type deleted.');

        } elseif ($action === 'save_service') {
            $id    = (int)($_POST['service_id'] ?? 0);
            $name  = trim($_POST['name'] ?? '');
            $price = $_POST['price'] ?? '';

            if ($name === '' || strlen($name) > 50) {
                throw new Exception('Service name is required (maximum 50 characters).');
            }
            if (!is_numeric($price) || $price <= 0 || $price > 9999) {
                throw new Exception('Price must be greater than 0.');
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE services SET name=?, price=? WHERE service_id=?");
                $stmt->execute([$name, $price, $id]);
                flash('ok', 'Service updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO services (name, price) VALUES (?, ?)");
                $stmt->execute([$name, $price]);
                flash('ok', 'Service added.');
            }

        } elseif ($action === 'delete_service') {
            $id = (int)($_POST['service_id'] ?? 0);
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservation_services WHERE service_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Cannot delete: this service is used in reservations.');
            }
            $stmt = $pdo->prepare("DELETE FROM services WHERE service_id = ?");
            $stmt->execute([$id]);
            flash('ok', 'Service deleted.');

        } elseif ($action === 'delete_feedback') {
            $id = (int)($_POST['feedback_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM feedback WHERE feedback_id = ?");
            $stmt->execute([$id]);
            flash('ok', 'Feedback deleted.');

        } else {
            throw new Exception('Unknown action.');
        }

    } catch (PDOException $e) {
        $code = $e->errorInfo[1] ?? 0;
        if ($code == 1062) {
            flash('err', 'That name already exists.');
        } elseif ($code == 1451) {
            flash('err', 'Cannot delete: this record is in use.');
        } else {
            flash('err', 'System error. Please try again.');
        }
    } catch (Exception $e) {
        flash('err', $e->getMessage());
    }
    header('Location: admin.php?page=' . $page);
    exit;
}

/* ---------- Load row for editing ---------- */
$editRow = null;
if (isset($_GET['edit']) && in_array($page, ['room_types', 'services'], true)) {
    if ($page === 'room_types') {
        $stmt = $pdo->prepare("SELECT * FROM room_types WHERE room_type_id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
    }
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch() ?: null;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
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

    <?php if ($flash): ?>
        <p style="color:<?= $flash[0] === 'ok' ? 'green' : 'red' ?>;"><?= htmlspecialchars($flash[1]) ?></p>
    <?php endif; ?>

    <?php if ($page === 'users'): ?>
        <?php $rows = $pdo->query("SELECT user_id, username, role, created_at
            FROM users ORDER BY user_id")->fetchAll(); ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr><th>ID</th><th>Username</th><th>Role</th><th>Registered</th><th>Action</th></tr>
            <?php foreach ($rows as $u): ?>
            <tr>
                <td><?= $u['user_id'] ?></td>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td>
                    <?php if ((int)$u['user_id'] === $myId): ?>
                        <?= htmlspecialchars($u['role']) ?> (you)
                    <?php else: ?>
                    <form method="post" action="admin.php?page=users" style="display:inline">
                        <?= hiddenFields('set_role') ?>
                        <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                        <select name="role">
                            <option value="USER" <?= $u['role'] === 'USER' ? 'selected' : '' ?>>USER</option>
                            <option value="ADMIN" <?= $u['role'] === 'ADMIN' ? 'selected' : '' ?>>ADMIN</option>
                        </select>
                        <button type="submit">Update</button>
                    </form>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($u['created_at']) ?></td>
                <td>
                    <?php if ((int)$u['user_id'] === $myId): ?>
                        -
                    <?php else: ?>
                    <form method="post" action="admin.php?page=users" style="display:inline"
                          onsubmit="return confirm('Delete this user?');">
                        <?= hiddenFields('delete_user') ?>
                        <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                        <button type="submit">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

    <?php elseif ($page === 'cats'): ?>
        <?php
        $rows = $pdo->query("SELECT c.cat_id, u.username, c.name, c.breed, c.age, c.colour, c.gender
            FROM cats c JOIN users u ON u.user_id = c.owner_id
            WHERE c.is_active = 1 ORDER BY c.cat_id")->fetchAll();
        renderTable(['ID', 'Owner', 'Name', 'Breed', 'Age', 'Colour', 'Gender'], $rows);
        ?>

    <?php elseif ($page === 'room_types'): ?>
        <?php
        $rows = $pdo->query("SELECT * FROM room_types ORDER BY room_type_id")->fetchAll();
        $e = $editRow ?: ['room_type_id' => '', 'name' => '', 'min_cats' => 1, 'max_cats' => 1,
                          'price' => '', 'total_rooms' => 1, 'features' => ''];
        ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr><th>ID</th><th>Name</th><th>Cats (min-max)</th><th>Price (RM)</th>
                <th>Total Rooms</th><th>Features</th><th>Action</th></tr>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= $r['room_type_id'] ?></td>
                <td><?= htmlspecialchars($r['name']) ?></td>
                <td><?= $r['min_cats'] ?>-<?= $r['max_cats'] ?></td>
                <td><?= number_format($r['price'], 2) ?></td>
                <td><?= $r['total_rooms'] ?></td>
                <td><?= htmlspecialchars($r['features']) ?></td>
                <td>
                    <a href="admin.php?page=room_types&edit=<?= $r['room_type_id'] ?>">Edit</a>
                    <form method="post" action="admin.php?page=room_types" style="display:inline"
                          onsubmit="return confirm('Delete this room type?');">
                        <?= hiddenFields('delete_room') ?>
                        <input type="hidden" name="room_type_id" value="<?= $r['room_type_id'] ?>">
                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <h4><?= $editRow ? 'Edit Room Type #' . $e['room_type_id'] : 'Add Room Type' ?></h4>
        <form method="post" action="admin.php?page=room_types">
            <?= hiddenFields('save_room') ?>
            <input type="hidden" name="room_type_id" value="<?= htmlspecialchars((string)$e['room_type_id']) ?>">
            <p>Name:<br><input type="text" name="name" maxlength="30" value="<?= htmlspecialchars($e['name']) ?>" required></p>
            <p>Minimum cats:<br><input type="number" name="min_cats" min="1" value="<?= htmlspecialchars((string)$e['min_cats']) ?>" required></p>
            <p>Maximum cats:<br><input type="number" name="max_cats" min="1" value="<?= htmlspecialchars((string)$e['max_cats']) ?>" required></p>
            <p>Price per night (RM):<br><input type="number" name="price" min="0.01" step="0.01" value="<?= htmlspecialchars((string)$e['price']) ?>" required></p>
            <p>Total rooms:<br><input type="number" name="total_rooms" min="1" value="<?= htmlspecialchars((string)$e['total_rooms']) ?>" required></p>
            <p>Features:<br><input type="text" name="features" maxlength="150" size="50" value="<?= htmlspecialchars((string)$e['features']) ?>"></p>
            <button type="submit"><?= $editRow ? 'Update' : 'Add' ?></button>
            <?php if ($editRow): ?><a href="admin.php?page=room_types">Cancel</a><?php endif; ?>
        </form>

    <?php elseif ($page === 'services'): ?>
        <?php
        $rows = $pdo->query("SELECT * FROM services ORDER BY service_id")->fetchAll();
        $e = $editRow ?: ['service_id' => '', 'name' => '', 'price' => ''];
        ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr><th>ID</th><th>Name</th><th>Price (RM)</th><th>Action</th></tr>
            <?php foreach ($rows as $s): ?>
            <tr>
                <td><?= $s['service_id'] ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= number_format($s['price'], 2) ?></td>
                <td>
                    <a href="admin.php?page=services&edit=<?= $s['service_id'] ?>">Edit</a>
                    <form method="post" action="admin.php?page=services" style="display:inline"
                          onsubmit="return confirm('Delete this service?');">
                        <?= hiddenFields('delete_service') ?>
                        <input type="hidden" name="service_id" value="<?= $s['service_id'] ?>">
                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <h4><?= $editRow ? 'Edit Service #' . $e['service_id'] : 'Add Service' ?></h4>
        <form method="post" action="admin.php?page=services">
            <?= hiddenFields('save_service') ?>
            <input type="hidden" name="service_id" value="<?= htmlspecialchars((string)$e['service_id']) ?>">
            <p>Name:<br><input type="text" name="name" maxlength="50" value="<?= htmlspecialchars($e['name']) ?>" required></p>
            <p>Price (RM):<br><input type="number" name="price" min="0.01" step="0.01" value="<?= htmlspecialchars((string)$e['price']) ?>" required></p>
            <button type="submit"><?= $editRow ? 'Update' : 'Add' ?></button>
            <?php if ($editRow): ?><a href="admin.php?page=services">Cancel</a><?php endif; ?>
        </form>

    <?php elseif ($page === 'reservations'): ?>
        <?php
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
        ?>

    <?php elseif ($page === 'payments'): ?>
        <?php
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
        ?>

    <?php elseif ($page === 'cancellations'): ?>
        <?php
        $rows = $pdo->query("SELECT c.cancel_id, c.res_id, u.username, c.cancel_date,
                c.refund_amount, c.reason
            FROM cancellations c
            JOIN reservations r ON r.res_id = c.res_id
            JOIN users u ON u.user_id = r.user_id
            ORDER BY c.cancel_id DESC")->fetchAll();
        renderTable(['Cancel ID', 'Reservation', 'User', 'Date', 'Refund (RM)', 'Reason'], $rows);
        ?>

    <?php elseif ($page === 'feedback'): ?>
        <?php $rows = $pdo->query("SELECT f.feedback_id, u.username, f.name, f.rating, f.comment, f.created_at
            FROM feedback f JOIN users u ON u.user_id = f.user_id
            ORDER BY f.feedback_id DESC")->fetchAll(); ?>
        <?php if (!$rows): ?>
            <p>No records found.</p>
        <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr><th>ID</th><th>Username</th><th>Name</th><th>Rating</th>
                <th>Comment</th><th>Submitted</th><th>Action</th></tr>
            <?php foreach ($rows as $f): ?>
            <tr>
                <td><?= $f['feedback_id'] ?></td>
                <td><?= htmlspecialchars($f['username']) ?></td>
                <td><?= htmlspecialchars($f['name']) ?></td>
                <td><?= htmlspecialchars((string)$f['rating']) ?></td>
                <td><?= htmlspecialchars((string)$f['comment']) ?></td>
                <td><?= htmlspecialchars($f['created_at']) ?></td>
                <td>
                    <form method="post" action="admin.php?page=feedback" style="display:inline"
                          onsubmit="return confirm('Delete this feedback?');">
                        <?= hiddenFields('delete_feedback') ?>
                        <input type="hidden" name="feedback_id" value="<?= $f['feedback_id'] ?>">
                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php
        $avg = $pdo->query("SELECT ROUND(AVG(rating), 1) FROM feedback")->fetchColumn();
        if ($avg !== null && $avg !== false) {
            echo '<p><b>Average rating: ' . htmlspecialchars((string)$avg) . ' / 5</b></p>';
        }
        ?>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>