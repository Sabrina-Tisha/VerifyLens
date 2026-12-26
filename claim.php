<?php
require_once 'config/db.php';
include 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: /verifylens/index.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT c.*, cat.name AS category_name,
            v.verdict, v.rationale, v.published_at,
            u.full_name AS reviewer_name
     FROM claims c
     JOIN verifications v ON c.id = v.claim_id
     LEFT JOIN categories cat ON c.category_id = cat.id
     LEFT JOIN users u ON v.reviewed_by = u.id
     WHERE c.id = ? AND c.status = 'published'"
);
$stmt->execute([$id]);
$claim = $stmt->fetch();

if (!$claim) {
    echo '<div class="alert alert-warning">Fact-check not found or not published yet.</div>';
    echo '<a href="/verifylens/index.php" class="btn btn-dark btn-sm">Back to Fact Checks</a>';
    include 'includes/footer.php';
    exit;
}

$evStmt = $pdo->prepare("SELECT * FROM evidence WHERE claim_id = ? ORDER BY created_at DESC");
$evStmt->execute([$id]);
$evidenceList = $evStmt->fetchAll();

$verdictBadge = match($claim['verdict']) {
    'Verified'   => 'bg-success',
    'False'      => 'bg-danger',
    'Misleading' => 'bg-warning text-dark',
    default      => 'bg-secondary'
};
?>

<div class="mb-3">
    <a href="/verifylens/index.php" class="btn btn-outline-secondary btn-sm">&larr; All Fact Checks</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap gap-2 mb-2">
            <span class="badge bg-secondary"><?php echo htmlspecialchars($claim['category_name'] ?? 'General'); ?></span>
            <span class="badge <?php echo $verdictBadge; ?>"><?php echo htmlspecialchars($claim['verdict']); ?></span>
        </div>

        <h1 class="h3 fw-bold mb-2"><?php echo htmlspecialchars($claim['title']); ?></h1>
        <p class="text-muted small mb-3">
            Reviewed by <?php echo htmlspecialchars($claim['reviewer_name'] ?? 'VerifyLens Team'); ?>
            <?php if (!empty($claim['published_at'])): ?>
                &bull; Published <?php echo date('M d, Y', strtotime($claim['published_at'])); ?>
            <?php endif; ?>
        </p>

        <div class="p-3 bg-light rounded border mb-3">
            <div class="fw-semibold small text-uppercase text-muted mb-1">Claim Submitted</div>
            <p class="mb-0"><?php echo nl2br(htmlspecialchars($claim['claim_text'])); ?></p>
        </div>

        <div class="p-3 bg-white rounded border border-dark-subtle">
            <div class="fw-semibold small text-uppercase text-muted mb-1">Verdict Rationale</div>
            <p class="mb-0"><?php echo nl2br(htmlspecialchars($claim['rationale'])); ?></p>
        </div>
    </div>
</div>

<h2 class="h5 fw-bold mb-3">Documented Evidence (<?php echo count($evidenceList); ?>)</h2>

<?php if (empty($evidenceList)): ?>
    <div class="alert alert-secondary">No evidence sources were attached to this verification.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($evidenceList as $ev): ?>
            <?php
            $stanceBadge = match($ev['stance']) {
                'supporting' => 'bg-success',
                'opposing'   => 'bg-danger',
                default      => 'bg-info text-dark'
            };
            ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-3">
                        <span class="badge <?php echo $stanceBadge; ?> mb-1">
                            <?php echo htmlspecialchars(ucfirst($ev['stance'])); ?>
                        </span>
                        <h3 class="h6 fw-bold mb-1"><?php echo htmlspecialchars($ev['source_title']); ?></h3>
                        <p class="small mb-2"><?php echo nl2br(htmlspecialchars($ev['summary'])); ?></p>
                        <a href="<?php echo htmlspecialchars($ev['source_url']); ?>" target="_blank" rel="noopener" class="small fw-semibold">
                            Open Source Link &nearr;
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>