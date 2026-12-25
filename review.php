<?php
require_once __DIR__ . '/auth.php';
include __DIR__ . '/../includes/header.php';

$claim_id = (int)($_GET['id'] ?? 0);
if ($claim_id <= 0) {
    header('Location: index.php');
    exit;
}

$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_evidence') {
        $stance       = $_POST['stance'] ?? 'context';
        $source_title = trim($_POST['source_title'] ?? '');
        $source_url   = trim($_POST['source_url'] ?? '');
        $summary      = trim($_POST['summary'] ?? '');

        if (!in_array($stance, ['supporting', 'opposing', 'context'], true)) {
            $errors[] = 'Invalid evidence stance.';
        }
        if ($source_title === '' || $summary === '') {
            $errors[] = 'Source title and summary are required.';
        }
        if (!filter_var($source_url, FILTER_VALIDATE_URL)) {
            $errors[] = 'Please provide a valid evidence URL.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                "INSERT INTO evidence (claim_id, stance, source_title, source_url, summary, added_by)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$claim_id, $stance, $source_title, $source_url, $summary, $_SESSION['user_id']]);

            $pdo->prepare("UPDATE claims SET status = 'in_review' WHERE id = ? AND status = 'pending'")
                ->execute([$claim_id]);

            $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'ADD_EVIDENCE', ?)")
                ->execute([$_SESSION['user_id'], "Added {$stance} evidence to claim #{$claim_id}"]);

            $message = 'Evidence added successfully.';
        }
    } elseif ($action === 'publish_verdict') {
        $verdict   = $_POST['verdict'] ?? '';
        $rationale = trim($_POST['rationale'] ?? '');

        if (!in_array($verdict, ['Verified', 'False', 'Misleading', 'Unverified'], true)) {
            $errors[] = 'Please select a valid verdict.';
        }
        if (strlen($rationale) < 10) {
            $errors[] = 'Rationale must be at least 10 characters.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                "INSERT INTO verifications (claim_id, verdict, rationale, reviewed_by)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   verdict = VALUES(verdict),
                   rationale = VALUES(rationale),
                   reviewed_by = VALUES(reviewed_by),
                   published_at = CURRENT_TIMESTAMP"
            );
            $stmt->execute([$claim_id, $verdict, $rationale, $_SESSION['user_id']]);

            $pdo->prepare("UPDATE claims SET status = 'published' WHERE id = ?")
                ->execute([$claim_id]);

            $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'PUBLISH_VERDICT', ?)")
                ->execute([$_SESSION['user_id'], "Published verdict '{$verdict}' for claim #{$claim_id}"]);

            $message = 'Verdict saved and claim published to the public feed!';
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT c.*, u.full_name AS author_name, cat.name AS category_name
     FROM claims c
     JOIN users u ON c.user_id = u.id
     LEFT JOIN categories cat ON c.category_id = cat.id
     WHERE c.id = ?"
);
$stmt->execute([$claim_id]);
$claim = $stmt->fetch();

if (!$claim) {
    echo '<div class="alert alert-danger">Claim not found.</div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$ev_stmt = $pdo->prepare("SELECT * FROM evidence WHERE claim_id = ? ORDER BY created_at DESC");
$ev_stmt->execute([$claim_id]);
$evidence_list = $ev_stmt->fetchAll();

$v_stmt = $pdo->prepare("SELECT * FROM verifications WHERE claim_id = ?");
$v_stmt->execute([$claim_id]);
$verification = $v_stmt->fetch();
?>

<div class="mb-3">
    <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; Back to Review Queue</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?php echo htmlspecialchars($err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div>
                <span class="badge bg-secondary mb-2"><?php echo htmlspecialchars($claim['category_name'] ?? 'General'); ?></span>
                <h2 class="h4 fw-bold"><?php echo htmlspecialchars($claim['title']); ?></h2>
                <p class="text-muted small mb-2">Submitted by <?php echo htmlspecialchars($claim['author_name']); ?> &bull; Status: <strong><?php echo htmlspecialchars($claim['status']); ?></strong></p>
            </div>
        </div>
        <p class="mb-2"><?php echo nl2br(htmlspecialchars($claim['claim_text'])); ?></p>
        <?php if (!empty($claim['source_url'])): ?>
            <a href="<?php echo htmlspecialchars($claim['source_url']); ?>" target="_blank" rel="noopener" class="small">Original Source Link</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h3 class="h5 fw-bold mb-3">Add Evidence</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_evidence">
                    <div class="mb-3">
                        <label class="form-label">Stance</label>
                        <select name="stance" class="form-select">
                            <option value="opposing">Opposing (Refutes claim)</option>
                            <option value="supporting">Supporting (Confirms claim)</option>
                            <option value="context">Context</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Source Title</label>
                        <input type="text" name="source_title" class="form-control" required placeholder="e.g., WHO Fact Sheet">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Source URL</label>
                        <input type="url" name="source_url" class="form-control" required placeholder="https://www.who.int/...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Summary</label>
                        <textarea name="summary" rows="3" class="form-control" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-dark">Save Evidence</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h3 class="h5 fw-bold mb-3">Attached Evidence (<?php echo count($evidence_list); ?>)</h3>
                <?php if (empty($evidence_list)): ?>
                    <p class="text-muted small mb-0">No evidence attached yet.</p>
                <?php else: ?>
                    <?php foreach ($evidence_list as $ev): ?>
                        <div class="border rounded p-3 mb-2 bg-light">
                            <span class="badge bg-info text-dark mb-1"><?php echo htmlspecialchars($ev['stance']); ?></span>
                            <div class="fw-semibold"><?php echo htmlspecialchars($ev['source_title']); ?></div>
                            <p class="small mb-1"><?php echo htmlspecialchars($ev['summary']); ?></p>
                            <a href="<?php echo htmlspecialchars($ev['source_url']); ?>" target="_blank" rel="noopener" class="small">Source Link</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h3 class="h5 fw-bold mb-3">Final Verdict & Publish</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="publish_verdict">
                    <div class="mb-3">
                        <label class="form-label">Verdict</label>
                        <select name="verdict" class="form-select" required>
                            <?php foreach (['False', 'Misleading', 'Verified', 'Unverified'] as $v): ?>
                                <option value="<?php echo $v; ?>" <?php echo (($verification['verdict'] ?? '') === $v) ? 'selected' : ''; ?>>
                                    <?php echo $v; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rationale</label>
                        <textarea name="rationale" rows="5" class="form-control" required placeholder="Explain why this verdict was reached based on the evidence..."><?php echo htmlspecialchars($verification['rationale'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-success">Publish Fact-Check</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>