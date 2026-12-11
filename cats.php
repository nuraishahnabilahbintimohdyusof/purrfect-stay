<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];

// Delete (soft delete): own cats only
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
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>My Cats</title>
</head>
<body>
    <h2>My Cats</h2>
    <p><a href="cat_add.php">+ Add Cat</a> | <a href="dashboard.php">Back</a></p>

    <?php if (!$cats): ?>
        <p>No cats registered yet.</p>
    <?php else: ?>
    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>ID</th><th>Name</th><th>Breed</th><th>Age</th>
            <th>Colour</th><th>Gender</th><th>Action</th>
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
                      onsubmit="return confirm('Delete this cat?');">
                    <input type="hidden" name="delete_id" value="<?= $c['cat_id'] ?>">
                    <button type="submit">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</body>
</html>