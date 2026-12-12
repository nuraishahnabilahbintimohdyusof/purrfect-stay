<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = $_SESSION['user_id'];

// Delete (soft delete): own cats only
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("UPDATE cats SET is_active = 0 WHERE cat_id = ? AND owner_id = ?");
    $stmt->execute([(int)$_POST['delete_id'], $uid]);
    flash_set('success', 'Cat deleted.');
    header('Location: cats.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM cats WHERE owner_id = ? AND is_active = 1 ORDER BY cat_id");
$stmt->execute([$uid]);
$cats = $stmt->fetchAll();

$pageTitle = 'My Cats';
require 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="text-brand mb-0">My Cats</h2>
    <a class="btn btn-brand" href="cat_add.php">+ Add Cat</a>
</div>

<?php if (!$cats): ?>
    <div class="alert alert-info">No cats registered yet. Add your first cat to start booking.</div>
<?php else: ?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th><th>Name</th><th>Breed</th><th>Age</th>
                    <th>Colour</th><th>Gender</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($cats as $c): ?>
                <tr>
                    <td><?= (int)$c['cat_id'] ?></td>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['breed']) ?></td>
                    <td><?= (int)$c['age'] ?></td>
                    <td><?= e($c['colour']) ?></td>
                    <td><?= e($c['gender']) ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="cat_edit.php?id=<?= (int)$c['cat_id'] ?>">Edit</a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this cat?');">
                            <input type="hidden" name="delete_id" value="<?= (int)$c['cat_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require 'footer.php'; ?>