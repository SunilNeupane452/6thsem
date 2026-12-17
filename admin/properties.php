<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['admin']);
$pageTitle = "Moderate Property Listings";
$pdo = getDBConnection();

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $propId = (int)$_GET['id'];

    if ($action === 'approve') {
        $pdo->prepare("UPDATE properties SET approval_status = 'approved' WHERE id = ?")->execute([$propId]);
        setFlash('success', 'Property listing approved successfully.');
    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE properties SET approval_status = 'rejected' WHERE id = ?")->execute([$propId]);
        setFlash('warning', 'Property listing rejected.');
    } elseif ($action === 'toggle_featured') {
        $pdo->prepare("UPDATE properties SET is_featured = IF(is_featured=1, 0, 1) WHERE id = ?")->execute([$propId]);
        setFlash('info', 'Property featured status updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM properties WHERE id = ?")->execute([$propId]);
        setFlash('success', 'Property listing removed permanently.');
    }
    header("Location: " . BASE_URL . "/admin/properties.php");
    exit;
}

$filter = trim($_GET['filter'] ?? 'all');
$sql = "
    SELECT p.*, u.full_name as owner_name, u.email as owner_email, u.phone as owner_phone
    FROM properties p
    JOIN users u ON p.owner_id = u.id
";

if ($filter === 'pending') {
    $sql .= " WHERE p.approval_status = 'pending'";
} elseif ($filter === 'approved') {
    $sql .= " WHERE p.approval_status = 'approved'";
} elseif ($filter === 'rejected') {
    $sql .= " WHERE p.approval_status = 'rejected'";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$properties = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">Moderate Property Listings</h2>
            <p class="text-muted small mb-0">Approve, reject, feature, or remove rental listings submitted by landlords.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="?filter=all" class="btn btn-sm rounded-pill <?php echo $filter === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?>">All</a>
            <a href="?filter=pending" class="btn btn-sm rounded-pill <?php echo $filter === 'pending' ? 'btn-warning text-dark' : 'btn-outline-warning'; ?>">Pending</a>
            <a href="?filter=approved" class="btn btn-sm rounded-pill <?php echo $filter === 'approved' ? 'btn-success' : 'btn-outline-success'; ?>">Approved</a>
            <a href="?filter=rejected" class="btn btn-sm rounded-pill <?php echo $filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger'; ?>">Rejected</a>
        </div>
    </div>

    <div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Property</th>
                        <th>Owner</th>
                        <th>Rent</th>
                        <th>Approval</th>
                        <th>Featured</th>
                        <th>Availability</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($properties)): ?>
                        <?php foreach ($properties as $p): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?php echo htmlspecialchars($p['featured_image']); ?>" class="rounded-3" style="width: 70px; height: 60px; object-fit: cover;" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=150&q=80'">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark">
                                                <a href="<?php echo BASE_URL; ?>/property-details.php?id=<?php echo $p['id']; ?>" class="text-dark text-decoration-none" target="_blank">
                                                    <?php echo htmlspecialchars($p['title']); ?>
                                                </a>
                                            </h6>
                                            <small class="text-muted"><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($p['city']); ?> • <?php echo htmlspecialchars($p['property_type']); ?></small>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="text-dark fw-bold d-block small"><?php echo htmlspecialchars($p['owner_name']); ?></span>
                                    <small class="text-muted"><?php echo htmlspecialchars($p['owner_email']); ?></small>
                                </td>

                                <td>
                                    <span class="fw-bold text-primary"><?php echo formatPrice($p['rent_price']); ?></span>
                                </td>

                                <td>
                                    <?php if ($p['approval_status'] === 'approved'): ?>
                                        <span class="badge bg-success-subtle text-success">Approved</span>
                                    <?php elseif ($p['approval_status'] === 'rejected'): ?>
                                        <span class="badge bg-danger-subtle text-danger">Rejected</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning">Pending Review</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="?action=toggle_featured&id=<?php echo $p['id']; ?>" class="badge text-decoration-none <?php echo $p['is_featured'] ? 'bg-warning text-dark' : 'bg-light text-muted border'; ?>">
                                        <i class="fa-solid fa-star me-1"></i> <?php echo $p['is_featured'] ? 'Featured' : 'Standard'; ?>
                                    </a>
                                </td>

                                <td>
                                    <span class="badge <?php echo $p['status'] === 'available' ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo ucfirst($p['status']); ?>
                                    </span>
                                </td>

                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($p['approval_status'] !== 'approved'): ?>
                                            <a href="?action=approve&id=<?php echo $p['id']; ?>" class="btn btn-outline-success" title="Approve Listing">
                                                <i class="fa-solid fa-check"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($p['approval_status'] !== 'rejected'): ?>
                                            <a href="?action=reject&id=<?php echo $p['id']; ?>" class="btn btn-outline-warning" title="Reject Listing">
                                                <i class="fa-solid fa-ban"></i>
                                            </a>
                                        <?php endif; ?>

                                        <a href="<?php echo BASE_URL; ?>/owner/edit-property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary" title="Edit Property">
                                            <i class="fa-solid fa-pencil"></i>
                                        </a>

                                        <a href="?action=delete&id=<?php echo $p['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Permanently delete this property?');" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No properties found matching this filter.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
