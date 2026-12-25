<?php
require_once 'config/db.php';
include 'includes/header.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT c.id, c.title, c.status, c.created_at, cat.name AS category_name, v.verdict
     FROM claims c
     LEFT JOIN categories cat ON c.category_id = cat.id
     LEFT JOIN verifications v ON c.id = v.claim_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC"
);
$stmt->execute([$_SESSION['user_id']]);
$claims = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 fw-bold mb-0">My Submitted Claims</h2>
    <a href="submit_claim.php" class="btn btn-dark btn-sm">+ Submit New Claim</a>
</div>

<?php if (empty($claims)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-3">You haven't submitted any claims yet.</p>
            <a href="submit_claim.php" class="btn btn-info text-dark fw-semibold">Submit Your First Claim</a>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Claim Title</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Verdict</th>
                        <th>Submitted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($claims as $row): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td class="fw-semibold"><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></span></td>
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
                            <td>
                                <?php if ($row['verdict']): ?>
                                    <span class="fw-bold"><?php echo htmlspecialchars($row['verdict']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">Awaiting review</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted small"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>