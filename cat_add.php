<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = $_SESSION['user_id'];
$error = '';
$v = ['name' => '', 'breed' => '', 'age' => '', 'colour' => '', 'gender' => 'Female'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['name']   = trim($_POST['name'] ?? '');
    $v['breed']  = trim($_POST['breed'] ?? '');
    $v['age']    = $_POST['age'] ?? '';
    $v['colour'] = trim($_POST['colour'] ?? '');
    $v['gender'] = $_POST['gender'] ?? '';

    $count = $pdo->prepare("SELECT COUNT(*) FROM cats WHERE owner_id = ? AND is_active = 1");
    $count->execute([$uid]);

    if ($v['name'] === '') {
        $error = 'Name cannot be empty.';
    } elseif (!ctype_digit((string)$v['age'])) {
        $error = 'Age must be a number, 0 or more.';
    } elseif (!in_array($v['gender'], ['Female', 'Male'], true)) {
        $error = 'Invalid gender.';
    } elseif ($count->fetchColumn() >= 50) {
        $error = 'Maximum of 50 cats reached.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO cats (owner_id, name, breed, age, colour, gender) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$uid, $v['name'], $v['breed'], (int)$v['age'], $v['colour'], $v['gender']]);
        flash_set('success', 'Cat added successfully.');
        header('Location: cats.php');
        exit;
    }
}

$pageTitle = 'Add Cat';
require 'header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="text-brand mb-3">Add Cat</h3>
                <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" name="name" value="<?= e($v['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Breed</label>
                        <input type="text" class="form-control" name="breed" value="<?= e($v['breed']) ?>">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Age (years)</label>
                            <input type="number" class="form-control" name="age" min="0" value="<?= e($v['age']) ?>" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender" required>
                                <option value="Female" <?= $v['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                                <option value="Male" <?= $v['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Colour</label>
                        <input type="text" class="form-control" name="colour" value="<?= e($v['colour']) ?>">
                    </div>
                    <button type="submit" class="btn btn-brand">Save</button>
                    <a class="btn btn-outline-secondary" href="cats.php">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>