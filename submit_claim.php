<?php
require_once 'config/db.php';
include 'includes/header.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $claim_text  = trim($_POST['claim_text'] ?? '');
    $source_url  = trim($_POST['source_url'] ?? '');

    if (strlen($title) < 5) {
        $errors[] = 'Claim headline must be at least 5 characters.';
    }
    if ($category_id <= 0) {
        $errors[] = 'Please select a valid category.';
    }
    if (strlen($claim_text) < 15) {
        $errors[] = 'Please provide full details of the claim (at least 15 characters).';
    }
    if ($source_url !== '' && !filter_var($source_url, FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a valid URL (starting with http:// or https://) or leave it blank.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO claims (user_id, category_id, title, claim_text, source_url, status)
             VALUES (?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([
            $_SESSION['user_id'],
            $category_id,
            $title,
            $claim_text,
            $source_url !== '' ? $source_url : null
        ]);

        $claimId = $pdo->lastInsertId();
        $log = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'SUBMIT_CLAIM', ?)"
        );
        $log->execute([$_SESSION['user_id'], "Submitted claim ID #{$claimId}: {$title}"]);

        $success = 'Your claim has been submitted and is now pending human review!';
        $_POST = [];
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h4 fw-bold mb-1">Submit a Claim for Fact-Checking</h2>
                <p class="text-muted small mb-4">
                    Share a viral post, news headline, or statement you want our reviewers to verify with evidence.
                </p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                        <a href="my_claims.php" class="alert-link ms-1">View my submitted claims</a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Claim Headline / Title</label>
                        <input type="text" name="title" class="form-control" required
                               placeholder="e.g., Drinking warm lemon water cures viral fever in 24 hours"
                               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                    <?php echo (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Claim Description & Context</label>
                        <textarea name="claim_text" rows="4" class="form-control" required
                                  placeholder="Describe where you saw this claim and what exactly it states..."><?php echo htmlspecialchars($_POST['claim_text'] ?? ''); ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Source Link <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="url" name="source_url" class="form-control"
                               placeholder="https://example.com/viral-post"
                               value="<?php echo htmlspecialchars($_POST['source_url'] ?? ''); ?>">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-dark px-4">Submit Claim</button>
                        <a href="my_claims.php" class="btn btn-outline-secondary">My Claims</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>