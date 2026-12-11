<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name'] ?? '');
    $breed  = trim($_POST['breed'] ?? '');
    $age    = $_POST['age'] ?? '';
    $colour = trim($_POST['colour'] ?? '');
    $gender = $_POST['gender'] ?? '';

    $count = $pdo->prepare("SELECT COUNT(*) FROM cats WHERE owner_id = ? AND is_active = 1");
    $count->execute([$uid]);

    if ($name === '') {
        $error = 'Nama tidak boleh kosong.';
    } elseif (!ctype_digit((string)$age)) {
        $error = 'Umur mesti nombor 0 atau lebih.';
    } elseif (!in_array($gender, ['Female', 'Male'], true)) {
        $error = 'Jantina tidak sah.';
    } elseif ($count->fetchColumn() >= 50) {
        $error = 'Had maksimum 50 kucing dicapai.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO cats (owner_id, name, breed, age, colour, gender) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$uid, $name, $breed, (int)$age, $colour, $gender]);
        header('Location: cats.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Tambah Kucing</title>
</head>
<body>
    <h2>Tambah Kucing</h2>
    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <p>Nama:<br><input type="text" name="name" required></p>
        <p>Baka:<br><input type="text" name="breed"></p>
        <p>Umur (tahun):<br><input type="number" name="age" min="0" required></p>
        <p>Warna:<br><input type="text" name="colour"></p>
        <p>Jantina:<br>
            <select name="gender" required>
                <option value="Female">Female</option>
                <option value="Male">Male</option>
            </select>
        </p>
        <button type="submit">Simpan</button>
        <a href="cats.php">Batal</a>
    </form>
</body>
</html>