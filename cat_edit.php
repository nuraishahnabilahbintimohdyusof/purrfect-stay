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
    die('Cat not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name'] ?? '');
    $breed  = trim($_POST['breed'] ?? '');
    $age    = $_POST['age'] ?? '';
    $colour = trim($_POST['colour'] ?? '');
    $gender = $_POST['gender'] ?? '';

    if ($name === '') {
        $error = 'Name cannot be empty.';
    } elseif (!ctype_digit((string)$age)) {
        $error = 'Age must be a number, 0 or more.';
    } elseif (!in_array($gender, ['Female', 'Male'], true)) {
        $error = 'Invalid gender.';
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
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>Edit Cat</title>
</head>
<body>
    <h2>Edit Cat</h2>
    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="cat_id" value="<?= $id ?>">
        <p>Name:<br><input type="text" name="name" value="<?= htmlspecialchars($cat['name']) ?>" required></p>
        <p>Breed:<br><input type="text" name="breed" value="<?= htmlspecialchars($cat['breed']) ?>"></p>
        <p>Age (years):<br><input type="number" name="age" min="0" value="<?= htmlspecialchars($cat['age']) ?>" required></p>
        <p>Colour:<br><input type="text" name="colour" value="<?= htmlspecialchars($cat['colour']) ?>"></p>
        <p>Gender:<br>
            <select name="gender" required>
                <option value="Female" <?= $cat['gender']==='Female' ? 'selected' : '' ?>>Female</option>
                <option value="Male" <?= $cat['gender']==='Male' ? 'selected' : '' ?>>Male</option>
            </select>
        </p>
        <button type="submit">Update</button>
        <a href="cats.php">Cancel</a>
    </form>
</body>
</html>