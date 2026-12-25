<?php
require_once __DIR__ . '/auth.php';
include __DIR__ . '/../includes/header.php';

$stmt = $pdo->query(
    "SELECT c.id, c.title, c.status, c.created_at,
            u.full_name AS author_name,
            cat.name AS category_name,
            v.verdict,
            (SELECT COUNT(*) FROM evidence e WHERE e.claim_id = c.id) AS evidence_count
     FROM claims c
     JOIN users u ON c.user_id = u.id
     LEFT JOIN categories cat ON c.category_id = cat.id
     LEFT JOIN verifications v ON c.id = v.claim_id
     ORDER BY c.created_at DESC"
);
$claims = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="h4 fw-bold mb-0">Review Queue</h2>
        <small class="text-muted">Inspect claims, attach evidence, and publish verdicts</small>
    </div>
    <a href="/verifylens/index.php" class="btn btn-outline-dark btn-sm">View Public Feed</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Claim</th>
                    <th>Submitted By</th>
                    <th>Category</th>
                    <th>Evidence</th>
                    <th>Status</th>
                    <th>Verdict</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($claims as $row): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($row['title']); ?></td>
                        <td class="small"><?php echo htmlspecialchars($row['author_name']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['category_name'] ?? 'General'); ?></span></td>
                        <td><span class="badge bg-info text-dark"><?php echo $row['evidence_count']; ?></span></td>
                        <td>
                            <?php
                            $badge = match($row['status']) {
                                'published' => 'bg-success',
                                'in_review' => 'bg-warning text-dark',
                                default     => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $badge; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($row['verdict'] ?? '—'); ?></td>
                        <td>
                            <a href="review.php?id=<?php echo $row['id']; ?>" class="btn btn-dark btn-sm">Review</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>