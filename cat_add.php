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
        $error = 'Name cannot be empty.';
    } elseif (!ctype_digit((string)$age)) {
        $error = 'Age must be a number, 0 or more.';
    } elseif (!in_array($gender, ['Female', 'Male'], true)) {
        $error = 'Invalid gender.';
    } elseif ($count->fetchColumn() >= 50) {
        $error = 'Maximum of 50 cats reached.';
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
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>Add Cat</title>
</head>
<body>
    <h2>Add Cat</h2>
    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post">
        <p>Name:<br><input type="text" name="name" required></p>
        <p>Breed:<br><input type="text" name="breed"></p>
        <p>Age (years):<br><input type="number" name="age" min="0" required></p>
        <p>Colour:<br><input type="text" name="colour"></p>
        <p>Gender:<br>
            <select name="gender" required>
                <option value="Female">Female</option>
                <option value="Male">Male</option>
            </select>
        </p>
        <button type="submit">Save</button>
        <a href="cats.php">Cancel</a>
    </form>
</body>
</html>