<?php
require 'config.php';
require 'functions.php';
require_admin();

$csrf = csrf_token();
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

function hiddenFields($action) {
    global $csrf;
    return '<input type="hidden" name="csrf" value="' . $csrf . '">'
         . '<input type="hidden" name="action" value="' . $action . '">';
}

// $rawCols = column numbers that already contain safe HTML (e.g. badges)
function renderTable($headers, $rows, $rawCols = []) {
    if (!$rows) {
        echo '<div class="alert alert-info">No records found.</div>';
        return;
    }
    echo '<div class="card shadow-sm"><div class="table-responsive">';
    echo '<table class="table table-hover align-middle mb-0"><thead class="table-light"><tr>';
    foreach ($headers as $h) {
        echo '<th>' . e($h) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        $i = 0;
        foreach ($row as $cell) {
            echo '<td>' . (in_array($i, $rawCols, true) ? $cell : e($cell)) . '</td>';
            $i++;
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></div>';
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
            flash_set('success', 'Role updated.');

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
            flash_set('success', 'User deleted.');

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
                flash_set('success', 'Room type updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO room_types
                    (name, min_cats, max_cats, price, total_rooms, features)
                    VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, (int)$min, (int)$max, $price, (int)$total, $features]);
                flash_set('success', 'Room type added.');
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
            flash_set('success', 'Room type deleted.');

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
                flash_set('success', 'Service updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO services (name, price) VALUES (?, ?)");
                $stmt->execute([$name, $price]);
                flash_set('success', 'Service added.');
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
            flash_set('success', 'Service deleted.');

        } elseif ($action === 'delete_feedback') {
            $id = (int)($_POST['feedback_id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM feedback WHERE feedback_id = ?");
            $stmt->execute([$id]);
            flash_set('success', 'Feedback deleted.');

        } else {
            throw new Exception('Unknown action.');
        }

    } catch (PDOException $ex) {
        $code = $ex->errorInfo[1] ?? 0;
        if ($code == 1062) {
            flash_set('danger', 'That name already exists.');
        } elseif ($code == 1451) {
            flash_set('danger', 'Cannot delete: this record is in use.');
        } else {
            flash_set('danger', 'System error. Please try again.');
        }
    } catch (Exception $ex) {
        flash_set('danger', $ex->getMessage());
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

$pageTitle = 'Admin Panel';
require 'header.php';
?>
<h2 class="text-brand mb-3">Admin Panel</h2>

<ul class="nav nav-pills flex-wrap gap-1 mb-4">
    <?php foreach ($pages as $key => $label): ?>
    <li class="nav-item">
        <a class="nav-link <?= $key === $page ? 'active bg-brand' : 'text-brand' ?>"
           href="admin.php?page=<?= $key ?>"><?= e($label) ?></a>
    </li>
    <?php endforeach; ?>
</ul>

<h4 class="mb-3"><?= e($pages[$page]) ?></h4>

<?php if ($page === 'users'): ?>
    <?php $rows = $pdo->query("SELECT user_id, username, role, created_at
        FROM users ORDER BY user_id")->fetchAll(); ?>
    <div class="card shadow-sm"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr><th>ID</th><th>Username</th><th>Role</th><th>Registered</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $u): ?>
            <tr>
                <td><?= (int)$u['user_id'] ?></td>
                <td><?= e($u['username']) ?></td>
                <td>
                    <?php if ((int)$u['user_id'] === $myId): ?>
                        <?= e($u['role']) ?> <span class="text-muted">(you)</span>
                    <?php else: ?>
                    <form method="post" action="admin.php?page=users" class="d-flex gap-2">
                        <?= hiddenFields('set_role') ?>
                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                        <select name="role" class="form-select form-select-sm w-auto">
                            <option value="USER" <?= $u['role'] === 'USER' ? 'selected' : '' ?>>USER</option>
                            <option value="ADMIN" <?= $u['role'] === 'ADMIN' ? 'selected' : '' ?>>ADMIN</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                    </form>
                    <?php endif; ?>
                </td>
                <td><?= e($u['created_at']) ?></td>
                <td>
                    <?php if ((int)$u['user_id'] === $myId): ?>
                        -
                    <?php else: ?>
                    <form method="post" action="admin.php?page=users" class="d-inline"
                          onsubmit="return confirm('Delete this user?');">
                        <?= hiddenFields('delete_user') ?>
                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div></div>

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
    $f = $editRow ?: ['room_type_id' => '', 'name' => '', 'min_cats' => 1, 'max_cats' => 1,
                      'price' => '', 'total_rooms' => 1, 'features' => ''];
    ?>
    <div class="card shadow-sm mb-4"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr><th>ID</th><th>Name</th><th>Cats (min-max)</th><th>Price (RM)</th>
                <th>Total Rooms</th><th>Features</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= (int)$r['room_type_id'] ?></td>
                <td><?= e($r['name']) ?></td>
                <td><?= (int)$r['min_cats'] ?>-<?= (int)$r['max_cats'] ?></td>
                <td><?= number_format($r['price'], 2) ?></td>
                <td><?= (int)$r['total_rooms'] ?></td>
                <td><?= e($r['features']) ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary"
                       href="admin.php?page=room_types&edit=<?= (int)$r['room_type_id'] ?>">Edit</a>
                    <form method="post" action="admin.php?page=room_types" class="d-inline"
                          onsubmit="return confirm('Delete this room type?');">
                        <?= hiddenFields('delete_room') ?>
                        <input type="hidden" name="room_type_id" value="<?= (int)$r['room_type_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div></div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="text-brand"><?= $editRow ? 'Edit Room Type #' . (int)$f['room_type_id'] : 'Add Room Type' ?></h5>
            <form method="post" action="admin.php?page=room_types" class="row g-3">
                <?= hiddenFields('save_room') ?>
                <input type="hidden" name="room_type_id" value="<?= e($f['room_type_id']) ?>">
                <div class="col-md-4">
                    <label class="form-label">Name</label>
                    <input type="text" class="form-control" name="name" maxlength="30" value="<?= e($f['name']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Min cats</label>
                    <input type="number" class="form-control" name="min_cats" min="1" value="<?= e($f['min_cats']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Max cats</label>
                    <input type="number" class="form-control" name="max_cats" min="1" value="<?= e($f['max_cats']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Price (RM)</label>
                    <input type="number" class="form-control" name="price" min="0.01" step="0.01" value="<?= e($f['price']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Total rooms</label>
                    <input type="number" class="form-control" name="total_rooms" min="1" value="<?= e($f['total_rooms']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Features</label>
                    <input type="text" class="form-control" name="features" maxlength="150" value="<?= e($f['features']) ?>">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-brand"><?= $editRow ? 'Update' : 'Add' ?></button>
                    <?php if ($editRow): ?><a class="btn btn-outline-secondary" href="admin.php?page=room_types">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($page === 'services'): ?>
    <?php
    $rows = $pdo->query("SELECT * FROM services ORDER BY service_id")->fetchAll();
    $f = $editRow ?: ['service_id' => '', 'name' => '', 'price' => ''];
    ?>
    <div class="card shadow-sm mb-4"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr><th>ID</th><th>Name</th><th>Price (RM)</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $s): ?>
            <tr>
                <td><?= (int)$s['service_id'] ?></td>
                <td><?= e($s['name']) ?></td>
                <td><?= number_format($s['price'], 2) ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary"
                       href="admin.php?page=services&edit=<?= (int)$s['service_id'] ?>">Edit</a>
                    <form method="post" action="admin.php?page=services" class="d-inline"
                          onsubmit="return confirm('Delete this service?');">
                        <?= hiddenFields('delete_service') ?>
                        <input type="hidden" name="service_id" value="<?= (int)$s['service_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div></div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="text-brand"><?= $editRow ? 'Edit Service #' . (int)$f['service_id'] : 'Add Service' ?></h5>
            <form method="post" action="admin.php?page=services" class="row g-3">
                <?= hiddenFields('save_service') ?>
                <input type="hidden" name="service_id" value="<?= e($f['service_id']) ?>">
                <div class="col-md-7">
                    <label class="form-label">Name</label>
                    <input type="text" class="form-control" name="name" maxlength="50" value="<?= e($f['name']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Price (RM)</label>
                    <input type="number" class="form-control" name="price" min="0.01" step="0.01" value="<?= e($f['price']) ?>" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-brand"><?= $editRow ? 'Update' : 'Add' ?></button>
                    <?php if ($editRow): ?><a class="btn btn-outline-secondary" href="admin.php?page=services">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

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
    foreach ($rows as &$row) {
        $row['status'] = status_badge($row['status']);
    }
    unset($row);
    renderTable(['ID', 'User', 'Room', 'Date', 'Cats', 'Extra Services', 'Total (RM)', 'Status'], $rows, [7]);
    $booked = $pdo->query("SELECT IFNULL(SUM(total_price), 0) FROM reservations
        WHERE status <> 'CANCELLED'")->fetchColumn();
    ?>
    <div class="alert alert-secondary mt-3">
        Total booked value (excluding cancelled): <strong>RM <?= number_format($booked, 2) ?></strong>
    </div>

<?php elseif ($page === 'payments'): ?>
    <?php
    $rows = $pdo->query("SELECT p.payment_id, u.username, p.res_id, p.amount, p.status, p.paid_at
        FROM payments p JOIN users u ON u.user_id = p.user_id
        ORDER BY p.payment_id DESC")->fetchAll();
    foreach ($rows as &$row) {
        $row['status'] = status_badge($row['status']);
    }
    unset($row);
    renderTable(['Payment ID', 'User', 'Reservation', 'Amount (RM)', 'Status', 'Paid At'], $rows, [4]);
    $paid = (float)$pdo->query("SELECT IFNULL(SUM(amount), 0) FROM payments
        WHERE status = 'PAID'")->fetchColumn();
    $refunds = (float)$pdo->query("SELECT IFNULL(SUM(refund_amount), 0)
        FROM cancellations")->fetchColumn();
    ?>
    <div class="row g-3 mt-2">
        <div class="col-md-4">
            <div class="card stat-card shadow-sm"><div class="card-body">
                <div class="text-muted">Total paid</div>
                <div class="stat-number">RM <?= number_format($paid, 2) ?></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card shadow-sm"><div class="card-body">
                <div class="text-muted">Total refunded</div>
                <div class="stat-number">RM <?= number_format($refunds, 2) ?></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card shadow-sm"><div class="card-body">
                <div class="text-muted">Net revenue</div>
                <div class="stat-number">RM <?= number_format($paid - $refunds, 2) ?></div>
            </div></div>
        </div>
    </div>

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
        <div class="alert alert-info">No records found.</div>
    <?php else: ?>
    <div class="card shadow-sm"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr><th>ID</th><th>Username</th><th>Name</th><th>Rating</th>
                <th>Comment</th><th>Submitted</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $fb): ?>
            <tr>
                <td><?= (int)$fb['feedback_id'] ?></td>
                <td><?= e($fb['username']) ?></td>
                <td><?= e($fb['name']) ?></td>
                <td>⭐ <?= e($fb['rating']) ?></td>
                <td><?= e($fb['comment']) ?></td>
                <td><?= e($fb['created_at']) ?></td>
                <td>
                    <form method="post" action="admin.php?page=feedback" class="d-inline"
                          onsubmit="return confirm('Delete this feedback?');">
                        <?= hiddenFields('delete_feedback') ?>
                        <input type="hidden" name="feedback_id" value="<?= (int)$fb['feedback_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div></div>
    <?php $avg = $pdo->query("SELECT ROUND(AVG(rating), 1) FROM feedback")->fetchColumn(); ?>
    <?php if ($avg !== null && $avg !== false): ?>
        <div class="alert alert-secondary mt-3">Average rating: <strong><?= e($avg) ?> / 5</strong></div>
    <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

<?php require 'footer.php'; ?>