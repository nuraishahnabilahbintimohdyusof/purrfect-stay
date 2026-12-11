<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? $_POST['cat_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM cats WHERE cat_id = ? AND owner_id = ? AND is_active = 1");
$stmt->execute([$id, $uid]);
$cat = $stmt->fetch();
if (!$cat) {
    die('Kucing tidak dijumpai.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name'] ?? '');
    $breed  = trim($_POST['breed'] ?? '');
    $age    = $_POST['age'] ?? '';
    $colour = trim($_POST['colour'] ?? '');
    $gender = $_POST['gender'] ?? '';

    if ($name === '') {
        $error = 'Nama tidak boleh kosong.';
    } elseif (!ctype_digit((string)$age)) {
        $error = 'Umur mesti nombor 0 atau lebih.';
    } elseif (!in_array($gender, ['Female', 'Male'], true)) {
        $error = 'Jantina tidak sah.';
    } else {
        $stmt = $pdo->prepare(
            "UPDATE cats SET name=?, breed=?, age=?, colour=?, gender=? WHERE cat_id=? AND owner_id=?"
        );
        $stmt->execute([$name, $breed, (int)$age, $colour, $gender, $id, $uid]);
        header('Location: cats.php');
        exit;
    }
    $cat = ['name'=>$name, 'breed'=>$breed, 'age'=>$age, 'colour'=>$colour, 'gender'=>$gender];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Kucing</title>
</head>
<body>
    <h2>Edit Kucing</h2>
    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="cat_id" value="<?= $id ?>">
        <p>Nama:<br><input type="text" name="name" value="<?= htmlspecialchars($cat['name']) ?>" required></p>
        <p>Baka:<br><input type="text" name="breed" value="<?= htmlspecialchars($cat['breed']) ?>"></p>
        <p>Umur (tahun):<br><input type="number" name="age" min="0" value="<?= htmlspecialchars($cat['age']) ?>" required></p>
        <p>Warna:<br><input type="text" name="colour" value="<?= htmlspecialchars($cat['colour']) ?>"></p>
        <p>Jantina:<br>
            <select name="gender" required>
                <option value="Female" <?= $cat['gender']==='Female' ? 'selected' : '' ?>>Female</option>
                <option value="Male" <?= $cat['gender']==='Male' ? 'selected' : '' ?>>Male</option>
            </select>
        </p>
        <button type="submit">Kemas kini</button>
        <a href="cats.php">Batal</a>
    </form>
</body>
</html>