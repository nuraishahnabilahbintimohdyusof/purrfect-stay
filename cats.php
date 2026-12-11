<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];

// Padam (soft delete): hanya kucing milik sendiri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("UPDATE cats SET is_active = 0 WHERE cat_id = ? AND owner_id = ?");
    $stmt->execute([(int)$_POST['delete_id'], $uid]);
    header('Location: cats.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM cats WHERE owner_id = ? AND is_active = 1 ORDER BY cat_id");
$stmt->execute([$uid]);
$cats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Kucing Saya</title>
</head>
<body>
    <h2>Kucing Saya</h2>
    <p><a href="cat_add.php">+ Tambah Kucing</a> | <a href="dashboard.php">Kembali</a></p>

    <?php if (!$cats): ?>
        <p>Belum ada kucing didaftarkan.</p>
    <?php else: ?>
    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>ID</th><th>Nama</th><th>Baka</th><th>Umur</th>
            <th>Warna</th><th>Jantina</th><th>Tindakan</th>
        </tr>
        <?php foreach ($cats as $c): ?>
        <tr>
            <td><?= $c['cat_id'] ?></td>
            <td><?= htmlspecialchars($c['name']) ?></td>
            <td><?= htmlspecialchars($c['breed']) ?></td>
            <td><?= $c['age'] ?></td>
            <td><?= htmlspecialchars($c['colour']) ?></td>
            <td><?= $c['gender'] ?></td>
            <td>
                <a href="cat_edit.php?id=<?= $c['cat_id'] ?>">Edit</a>
                <form method="post" style="display:inline"
                      onsubmit="return confirm('Padam kucing ini?');">
                    <input type="hidden" name="delete_id" value="<?= $c['cat_id'] ?>">
                    <button type="submit">Padam</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</body>
</html>