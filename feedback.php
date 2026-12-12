<?php
require 'config.php';
require 'functions.php';
require_login();
$uid = $_SESSION['user_id'];
$error = '';
$v = ['name' => '', 'rating' => '', 'comment' => ''];

// Must have at least one paid reservation
$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE user_id = ? AND status = 'PAID'");
$stmt->execute([$uid]);
$hasPaid = $stmt->fetchColumn() > 0;

if ($hasPaid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['name']    = trim($_POST['name'] ?? '');
    $v['rating']  = $_POST['rating'] ?? '';
    $v['comment'] = trim($_POST['comment'] ?? '');

    if ($v['name'] === '' || strlen($v['name']) > 50) {
        $error = 'Please enter your name (maximum 50 characters).';
    } elseif (!is_numeric($v['rating']) || $v['rating'] < 0 || $v['rating'] > 5) {
        $error = 'Rating must be between 0 and 5.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO feedback (user_id, name, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$uid, $v['name'], $v['rating'], $v['comment']]);
        flash_set('success', 'Feedback submitted successfully. Thank you!');
        header('Location: feedback.php');
        exit;
    }
}

$pageTitle = 'Feedback';
require 'header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="text-brand mb-3">Submit Feedback</h3>

                <?php if (!$hasPaid): ?>
                    <div class="alert alert-info mb-0">
                        You must complete a payment before submitting feedback.
                    </div>
                <?php else: ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Your name</label>
                            <input type="text" class="form-control" name="name" maxlength="50"
                                   value="<?= e($v['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rating (0-5)</label>
                            <input type="number" class="form-control" name="rating" min="0" max="5"
                                   step="0.5" value="<?= e($v['rating']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Comment</label>
                            <textarea class="form-control" name="comment" rows="4"
                                      maxlength="255"><?= e($v['comment']) ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-brand">Submit</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>