<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? $_POST['cat_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM cats WHERE cat_id = ? AND owner_id = ? AND is_active = 1");
$stmt->execute([$id, $uid]);
$cat = $stmt->fetch();
if (!$cat) {
    flash_set('danger', 'Cat not found.');
    header('Location: cats.php');
    exit;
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
        flash_set('success', 'Cat updated successfully.');
        header('Location: cats.php');
        exit;
    }
    $cat = ['name' => $name, 'breed' => $breed, 'age' => $age, 'colour' => $colour, 'gender' => $gender];
}

$pageTitle = 'Edit Cat';
require 'header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="text-brand mb-3">Edit Cat</h3>
                <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                <form method="post">
                    <input type="hidden" name="cat_id" value="<?= $id ?>">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" name="name" value="<?= e($cat['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Breed</label>
                        <input type="text" class="form-control" name="breed" value="<?= e($cat['breed']) ?>">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Age (years)</label>
                            <input type="number" class="form-control" name="age" min="0" value="<?= e($cat['age']) ?>" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender" required>
                                <option value="Female" <?= $cat['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                                <option value="Male" <?= $cat['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Colour</label>
                        <input type="text" class="form-control" name="colour" value="<?= e($cat['colour']) ?>">
                    </div>
                    <button type="submit" class="btn btn-brand">Update</button>
                    <a class="btn btn-outline-secondary" href="cats.php">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>