<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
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
        // 1. Cari jenis bilik
        $room = null;
        foreach ($rooms as $r) {
            if ((int)$r['room_type_id'] === $roomId) { $room = $r; }
        }
        if (!$room) throw new Exception('Sila pilih jenis bilik.');

        // 2. Semak tarikh
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) throw new Exception('Tarikh tidak sah.');
        if ($date < date('Y-m-d')) throw new Exception('Tarikh tidak boleh pada masa lalu.');

        // 3. Semak kucing (mesti milik sendiri dan ikut kapasiti bilik)
        $myIds = array_map('intval', array_column($cats, 'cat_id'));
        if (!$selected || array_diff($selected, $myIds)) {
            throw new Exception('Sila pilih kucing anda.');
        }
        if (count($selected) < $room['min_cats'] || count($selected) > $room['max_cats']) {
            throw new Exception('Bilik ' . $room['name'] . ' untuk ' .
                $room['min_cats'] . '-' . $room['max_cats'] . ' kucing sahaja.');
        }

        // 4. Kira servis tambahan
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

        // 5. Simpan (guna transaction supaya semua berjaya atau semua batal)
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT room_label FROM reservations
            WHERE room_type_id = ? AND res_date = ? AND status <> 'CANCELLED' FOR UPDATE");
        $stmt->execute([$roomId, $date]);
        $used = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($used) >= (int)$room['total_rooms']) {
            throw new Exception('Tiada bilik ' . $room['name'] . ' kosong pada tarikh ini.');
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
        header('Location: reservations.php');
        exit;

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Ralat sistem. Sila cuba lagi.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Buat Tempahan</title>
</head>
<body>
    <h2>Buat Tempahan</h2>
    <p><a href="dashboard.php">Kembali</a></p>
    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <?php if (!$cats): ?>
        <p>Anda belum ada kucing. <a href="cat_add.php">Tambah kucing dahulu</a>.</p>
    <?php else: ?>
    <form method="post">
        <p>Jenis bilik:<br>
            <select name="room_type_id" required>
                <option value="">-- Pilih --</option>
                <?php foreach ($rooms as $r): ?>
                <option value="<?= $r['room_type_id'] ?>">
                    <?= htmlspecialchars($r['name']) ?> -
                    <?= $r['min_cats'] ?>-<?= $r['max_cats'] ?> kucing -
                    RM<?= number_format($r['price'], 2) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>Tarikh:<br>
            <input type="date" name="res_date" min="<?= date('Y-m-d') ?>" required>
        </p>

        <p>Pilih kucing dan servis tambahan:</p>
        <?php foreach ($cats as $c): ?>
        <fieldset style="margin-bottom:10px;">
            <label>
                <input type="checkbox" name="cats[]" value="<?= $c['cat_id'] ?>">
                <b><?= htmlspecialchars($c['name']) ?></b>
            </label><br>
            <?php foreach ($services as $s): ?>
            <label style="margin-left:20px;">
                <input type="checkbox" name="services[<?= $c['cat_id'] ?>][]" value="<?= $s['service_id'] ?>">
                <?= htmlspecialchars($s['name']) ?> (RM<?= number_format($s['price'], 2) ?>)
            </label><br>
            <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>

        <button type="submit">Hantar Tempahan</button>
    </form>
    <?php endif; ?>
</body>
</html>