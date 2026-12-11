<?php
session_start();
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$uid = $_SESSION['user_id'];
$error = '';
$success = '';

// Must have at least one paid reservation
$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE user_id = ? AND status = 'PAID'");
$stmt->execute([$uid]);
$hasPaid = $stmt->fetchColumn() > 0;

if ($hasPaid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $rating  = $_POST['rating'] ?? '';
    $comment = trim($_POST['comment'] ?? '');

    if ($name === '' || strlen($name) > 50) {
        $error = 'Please enter your name (maximum 50 characters).';
    } elseif (!is_numeric($rating) || $rating < 0 || $rating > 5) {
        $error = 'Rating must be between 0 and 5.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO feedback (user_id, name, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$uid, $name, $rating, $comment]);
        $success = 'Feedback submitted successfully. Thank you!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="style.css">
    <title>Submit Feedback</title>
</head>
<body>
    <h2>Submit Feedback</h2>
    <p><a href="dashboard.php">Back</a></p>

    <?php if (!$hasPaid): ?>
        <p>You must complete a payment before submitting feedback.</p>
    <?php else: ?>
        <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <?php if ($success): ?><p style="color:green;"><?= htmlspecialchars($success) ?></p><?php endif; ?>
        <form method="post">
            <p>Your name:<br><input type="text" name="name" maxlength="50" required></p>
            <p>Rating (0-5):<br><input type="number" name="rating" min="0" max="5" step="0.5" required></p>
            <p>Comment:<br><textarea name="comment" rows="4" cols="40" maxlength="255"></textarea></p>
            <button type="submit">Submit</button>
        </form>
    <?php endif; ?>
</body>
</html>