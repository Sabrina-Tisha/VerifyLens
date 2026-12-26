<?php
require_once 'config/db.php';
include 'includes/header.php';

$selectedCategory = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$searchQuery      = trim($_GET['q'] ?? '');

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$sql = "SELECT c.id, c.title, c.claim_text, c.created_at,
               cat.id AS category_id, cat.name AS category_name,
               v.verdict, v.rationale, v.published_at,
               u.full_name AS reviewer_name,
               (SELECT COUNT(*) FROM evidence e WHERE e.claim_id = c.id) AS evidence_count
        FROM claims c
        JOIN verifications v ON c.id = v.claim_id
        LEFT JOIN categories cat ON c.category_id = cat.id
        LEFT JOIN users u ON v.reviewed_by = u.id
        WHERE c.status = 'published'";

$params = [];

if ($selectedCategory > 0) {
    $sql .= " AND c.category_id = ?";
    $params[] = $selectedCategory;
}

if ($searchQuery !== '') {
    $sql .= " AND (c.title LIKE ? OR c.claim_text LIKE ? OR v.rationale LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY v.published_at DESC, c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$publishedClaims = $stmt->fetchAll();
?>

<div class="p-4 p-md-5 mb-4 bg-white rounded-3 shadow-sm border-0">
    <span class="badge bg-info text-dark mb-2">Human-Reviewed Verification</span>
    <h1 class="display-6 fw-bold mb-2">Verify Claims with Transparent Evidence</h1>
    <p class="text-muted mb-4 col-lg-8 px-0">
        Submit viral claims, inspect supporting and opposing sources, and read clear verdicts backed by documented proof.
    </p>
    <div class="d-flex flex-wrap gap-2">
        <a href="/verifylens/submit_claim.php" class="btn btn-dark px-4">Submit a Claim</a>
        <?php if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'reviewer'], true)): ?>
            <a href="/verifylens/admin/" class="btn btn-outline-dark">Review Queue</a>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="fw-semibold small text-muted me-1">Categories:</span>
                <a href="/verifylens/index.php"
                   class="btn btn-sm <?php echo $selectedCategory === 0 ? 'btn-dark' : 'btn-outline-secondary'; ?>">
                    All
                </a>
                <?php foreach ($categories as $cat): ?>
                    <?php $isActive = ($selectedCategory === (int)$cat['id']); ?>
                    <a href="/verifylens/index.php?category=<?php echo (int)$cat['id']; ?><?php echo $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : ''; ?>"
                       class="btn btn-sm <?php echo $isActive ? 'btn-dark' : 'btn-outline-secondary'; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="/verifylens/index.php" class="d-flex gap-2">
                <?php if ($selectedCategory > 0): ?>
                    <input type="hidden" name="category" value="<?php echo $selectedCategory; ?>">
                <?php endif; ?>
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Search fact-checks..."
                       value="<?php echo htmlspecialchars($searchQuery); ?>">
                <button type="submit" class="btn btn-sm btn-info text-dark fw-semibold">Search</button>
            </form>
        </div>
    </div>
</div>

<?php if (empty($publishedClaims)): ?>
    <div class="alert alert-info">
        No published fact-checks match this filter yet.
        <a href="/verifylens/index.php" class="alert-link ms-1">Reset filters</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($publishedClaims as $item): ?>
            <?php
            $verdictBadge = match($item['verdict']) {
                'Verified'   => 'bg-success',
                'False'      => 'bg-danger',
                'Misleading' => 'bg-warning text-dark',
                default      => 'bg-secondary'
            };
            ?>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-secondary">
                                <?php echo htmlspecialchars($item['category_name'] ?? 'General'); ?>
                            </span>
                            <span class="badge <?php echo $verdictBadge; ?>">
                                <?php echo htmlspecialchars($item['verdict']); ?>
                            </span>
                        </div>

                        <h2 class="h5 fw-bold mb-2">
                            <a href="/verifylens/claim.php?id=<?php echo (int)$item['id']; ?>" class="text-decoration-none text-dark">
                                <?php echo htmlspecialchars($item['title']); ?>
                            </a>
                        </h2>

                        <p class="text-muted small mb-3">
                            <?php echo htmlspecialchars(mb_strimwidth($item['rationale'], 0, 170, '...')); ?>
                        </p>

                        <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center small text-muted">
                            <span>
                                <strong><?php echo (int)$item['evidence_count']; ?></strong> evidence source(s)
                            </span>
                            <a href="/verifylens/claim.php?id=<?php echo (int)$item['id']; ?>" class="btn btn-sm btn-outline-dark">
                                Read Full Check &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>