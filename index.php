<?php
require_once 'config/db.php';
include 'includes/header.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>

<div class="p-4 p-md-5 mb-4 rounded-3 bg-white border shadow-sm">
    <div class="col-lg-8">
        <span class="badge bg-info text-dark mb-2">Human-Reviewed Verification</span>
        <h1 class="display-6 fw-bold">Verify Claims with Transparent Evidence</h1>
        <p class="lead text-muted">
            Submit viral claims, inspect supporting and opposing sources, and read clear verdicts backed by documented proof.
        </p>
        <a href="submit_claim.php" class="btn btn-dark px-4">Submit a Claim</a>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <span class="fw-semibold align-self-center me-2">Categories:</span>
    <?php foreach ($categories as $cat): ?>
        <span class="badge rounded-pill bg-secondary px-3 py-2">
            <?php echo htmlspecialchars($cat['name']); ?>
        </span>
    <?php endforeach; ?>
</div>

<div class="alert alert-success">
    Database connected successfully! Ready to display published fact-checks.
</div>

<?php include 'includes/footer.php'; ?>