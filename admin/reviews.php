<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['admin']);
$pageTitle = "Moderate Reviews";
$pdo = getDBConnection();

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $revId = (int)$_GET['id'];

    if ($action === 'approve') {
        $pdo->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?")->execute([$revId]);
        setFlash('success', 'Review approved and published.');
    } elseif ($action === 'hide') {
        $pdo->prepare("UPDATE reviews SET status = 'hidden' WHERE id = ?")->execute([$revId]);
        setFlash('warning', 'Review hidden from public.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$revId]);
        setFlash('success', 'Review deleted permanently.');
    }
    header("Location: " . BASE_URL . "/admin/reviews.php");
    exit;
}

$stmt = $pdo->query("
    SELECT r.*, 
           u.full_name as reviewer_name, u.email as reviewer_email,
           p.title as property_title, p.id as property_id
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    JOIN properties p ON r.property_id = p.id
    ORDER BY r.created_at DESC
");
$reviews = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">Moderate Tenant Reviews</h2>
            <p class="text-muted small mb-0">Total <strong class="text-primary"><?php echo count($reviews); ?></strong> reviews submitted across properties.</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/admin/index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
        </a>
    </div>

    <div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Property</th>
                        <th>Reviewer</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($reviews)): ?>
                        <?php foreach ($reviews as $r): ?>
                            <tr>
                                <td>
                                    <h6 class="fw-bold mb-0 text-dark small text-truncate" style="max-width: 180px;">
                                        <a href="<?php echo BASE_URL; ?>/property-details.php?id=<?php echo $r['property_id']; ?>" target="_blank" class="text-dark text-decoration-none">
                                            <?php echo htmlspecialchars($r['property_title']); ?>
                                        </a>
                                    </h6>
                                </td>

                                <td>
                                    <span class="text-dark fw-bold d-block small"><?php echo htmlspecialchars($r['reviewer_name']); ?></span>
                                    <small class="text-muted"><?php echo htmlspecialchars($r['reviewer_email']); ?></small>
                                </td>

                                <td>
                                    <?php echo renderStars($r['rating'], true); ?>
                                </td>

                                <td>
                                    <p class="small text-secondary mb-0" style="max-width: 250px;">"<?php echo htmlspecialchars($r['comment']); ?>"</p>
                                </td>

                                <td>
                                    <span class="badge <?php echo $r['status'] === 'approved' ? 'bg-success' : ($r['status'] === 'hidden' ? 'bg-secondary' : 'bg-warning text-dark'); ?>">
                                        <?php echo ucfirst($r['status']); ?>
                                    </span>
                                </td>

                                <td class="small text-muted">
                                    <?php echo date('M d, Y', strtotime($r['created_at'])); ?>
                                </td>

                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($r['status'] !== 'approved'): ?>
                                            <a href="?action=approve&id=<?php echo $r['id']; ?>" class="btn btn-outline-success" title="Approve">
                                                <i class="fa-solid fa-check"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=hide&id=<?php echo $r['id']; ?>" class="btn btn-outline-warning" title="Hide">
                                                <i class="fa-solid fa-eye-slash"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="?action=delete&id=<?php echo $r['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Permanently delete review?');" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No reviews submitted yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
