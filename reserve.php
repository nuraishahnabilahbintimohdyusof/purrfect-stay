<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = $_SESSION['user_id'];
$error = '';

$rooms = $pdo->query("SELECT * FROM room_types ORDER BY room_type_id")->fetchAll();
$services = $pdo->query("SELECT * FROM services ORDER BY service_id")->fetchAll();

$stmt = $pdo->prepare("SELECT cat_id, name FROM cats WHERE owner_id = ? AND is_active = 1 ORDER BY cat_id");
$stmt->execute([$uid]);
$cats = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomId   = (int)($_POST['room_type_id'] ?? 0);
    $date     = $_POST['res_date'] ?? '';
    $selected = array_values(array_unique(array_map('intval', $_POST['cats'] ?? [])));
    $svcPost  = $_POST['services'] ?? [];

    try {
        // 1. Find room type
        $room = null;
        foreach ($rooms as $r) {
            if ((int)$r['room_type_id'] === $roomId) { $room = $r; }
        }
        if (!$room) throw new Exception('Please select a room type.');

        // 2. Validate date
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) throw new Exception('Invalid date.');
        if ($date < date('Y-m-d')) throw new Exception('Date cannot be in the past.');

        // 3. Validate cats (must be own cats and fit the room capacity)
        $myIds = array_map('intval', array_column($cats, 'cat_id'));
        if (!$selected || array_diff($selected, $myIds)) {
            throw new Exception('Please select your cat(s).');
        }
        if (count($selected) < $room['min_cats'] || count($selected) > $room['max_cats']) {
            throw new Exception('The ' . $room['name'] . ' room accepts ' .
                $room['min_cats'] . '-' . $room['max_cats'] . ' cat(s) only.');
        }

        // 4. Calculate extra services
        $svcPrice = [];
        foreach ($services as $s) { $svcPrice[(int)$s['service_id']] = $s['price']; }
        $extras = [];
        $total = (float)$room['price'];
        foreach ($selected as $catId) {
            $chosen = array_unique(array_map('intval', $svcPost[$catId] ?? []));
            foreach ($chosen as $sid) {
                if (!isset($svcPrice[$sid])) continue;
                $extras[] = [$catId, $sid, $svcPrice[$sid]];
                $total += (float)$svcPrice[$sid];
            }
        }

        // 5. Save (transaction: everything succeeds or nothing is saved)
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT room_label FROM reservations
            WHERE room_type_id = ? AND res_date = ? AND status <> 'CANCELLED' FOR UPDATE");
        $stmt->execute([$roomId, $date]);
        $used = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($used) >= (int)$room['total_rooms']) {
            throw new Exception('No ' . $room['name'] . ' rooms available on this date.');
        }
        $label = '';
        for ($i = 1; $i <= (int)$room['total_rooms']; $i++) {
            if (!in_array($room['name'] . '-' . $i, $used, true)) {
                $label = $room['name'] . '-' . $i;
                break;
            }
        }

        $stmt = $pdo->prepare("INSERT INTO reservations
            (user_id, room_type_id, room_label, res_date, num_cats, total_price, status)
            VALUES (?, ?, ?, ?, ?, ?, 'APPROVED')");
        $stmt->execute([$uid, $roomId, $label, $date, count($selected), $total]);
        $resId = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO reservation_services (res_id, cat_id, service_id, price)
            VALUES (?, ?, ?, ?)");
        foreach ($extras as $e) {
            $stmt->execute([$resId, $e[0], $e[1], $e[2]]);
        }

        $pdo->commit();
        flash_set('success', 'Reservation #' . $resId . ' confirmed. Room: ' . $label .
            '. Total: RM' . number_format($total, 2) . '.');
        header('Location: reservations.php');
        exit;

    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'System error. Please try again.';
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $ex->getMessage();
    }
}

$pageTitle = 'Make Reservation';
require 'header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="text-brand mb-3">Make Reservation</h3>
                <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

                <?php if (!$cats): ?>
                    <div class="alert alert-info mb-0">
                        You have no cats yet. <a href="cat_add.php" class="alert-link">Add a cat first</a>.
                    </div>
                <?php else: ?>
                <form method="post">
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label">Room type</label>
                            <select class="form-select" name="room_type_id" required>
                                <option value="">-- Select --</option>
                                <?php foreach ($rooms as $r): ?>
                                <option value="<?= (int)$r['room_type_id'] ?>">
                                    <?= e($r['name']) ?> -
                                    <?= (int)$r['min_cats'] ?>-<?= (int)$r['max_cats'] ?> cat(s) -
                                    RM<?= number_format($r['price'], 2) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="res_date"
                                   min="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <h6 class="mt-4">Select cats and additional services</h6>
                    <?php foreach ($cats as $c): ?>
                    <div class="card mb-2">
                        <div class="card-body py-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="cats[]"
                                       value="<?= (int)$c['cat_id'] ?>" id="cat<?= (int)$c['cat_id'] ?>">
                                <label class="form-check-label fw-bold" for="cat<?= (int)$c['cat_id'] ?>">
                                    🐱 <?= e($c['name']) ?>
                                </label>
                            </div>
                            <div class="ms-4 mt-1">
                                <?php foreach ($services as $s): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox"
                                           name="services[<?= (int)$c['cat_id'] ?>][]"
                                           value="<?= (int)$s['service_id'] ?>"
                                           id="svc<?= (int)$c['cat_id'] ?>_<?= (int)$s['service_id'] ?>">
                                    <label class="form-check-label small"
                                           for="svc<?= (int)$c['cat_id'] ?>_<?= (int)$s['service_id'] ?>">
                                        <?= e($s['name']) ?> (RM<?= number_format($s['price'], 2) ?>)
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <button type="submit" class="btn btn-brand mt-3">Submit Reservation</button>
                    <a class="btn btn-outline-secondary mt-3" href="dashboard.php">Cancel</a>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>