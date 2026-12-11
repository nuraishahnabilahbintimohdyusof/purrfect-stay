<?php
session_start();
require 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || strlen($username) > 20) {
        $error = 'Username tidak sah (maksimum 20 aksara).';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimum 6 aksara.';
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'Username sudah wujud.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
            $stmt->execute([$username, $hash]);
            $success = 'Pendaftaran berjaya! Sila login.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Register - Purrfect Stay</title>
</head>
<body>
    <h2>Register</h2>
    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p style="color:green;"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <form method="post">
        <p>Username:<br><input type="text" name="username" maxlength="20" required></p>
        <p>Password:<br><input type="password" name="password" required></p>
        <button type="submit">Register</button>
    </form>
    <p>Dah ada akaun? <a href="login.php">Login</a></p>
</body>
</html>