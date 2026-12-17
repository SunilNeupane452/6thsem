<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['owner', 'admin']);
$pageTitle = "My Listed Properties";
$pdo = getDBConnection();
$ownerId = getCurrentUserId();

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $propId = (int)$_GET['id'];

    
    $chk = $pdo->prepare("SELECT id, status FROM properties WHERE id = ? AND owner_id = ?");
    $chk->execute([$propId, $ownerId]);
    $prop = $chk->fetch();

    if ($prop) {
        if ($action === 'toggle_status') {
            $newStatus = ($prop['status'] === 'available') ? 'rented' : 'available';
            $pdo->prepare("UPDATE properties SET status = ? WHERE id = ?")->execute([$newStatus, $propId]);
            setFlash('success', "Property status changed to '{$newStatus}'.");
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM properties WHERE id = ?")->execute([$propId]);
            setFlash('success', "Property deleted successfully.");
        }
    }
    header("Location: " . BASE_URL . "/owner/my-properties.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*, COUNT(e.id) as total_enquiries
    FROM properties p
    LEFT JOIN enquiries e ON p.id = e.property_id
    WHERE p.owner_id = ?
    GROUP BY p.id
    ORDER BY p.created_at DESC
");
$stmt->execute([$ownerId]);
$properties = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">My Property Listings</h2>
            <p class="text-muted small mb-0">You have listed <strong class="text-primary"><?php echo count($properties); ?></strong> properties.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>/owner/index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
            </a>
            <a href="<?php echo BASE_URL; ?>/owner/add-property.php" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                <i class="fa-solid fa-plus-circle me-1"></i> Add New Property
            </a>
        </div>
    </div>

    <?php if (!empty($properties)): ?>
        <div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Property</th>
                            <th>Type & Layout</th>
                            <th>Rent / Month</th>
                            <th>Status</th>
                            <th>Approval</th>
                            <th>Views / Enquiries</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($properties as $p): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?php echo htmlspecialchars($p['featured_image']); ?>" class="rounded-3" style="width: 70px; height: 60px; object-fit: cover;" alt="Thumbnail" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=150&q=80'">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark">
                                                <a href="<?php echo BASE_URL; ?>/property-details.php?id=<?php echo $p['id']; ?>" class="text-dark text-decoration-none" target="_blank">
                                                    <?php echo htmlspecialchars($p['title']); ?>
                                                </a>
                                            </h6>
                                            <small class="text-muted"><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($p['city']); ?>, <?php echo htmlspecialchars($p['address']); ?></small>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark border mb-1"><?php echo htmlspecialchars($p['property_type']); ?></span>
                                    <small class="text-muted d-block"><?php echo (int)$p['bedrooms']; ?> Bed • <?php echo (int)$p['bathrooms']; ?> Bath • <?php echo (int)$p['size_sqft']; ?> sqft</small>
                                </td>

                                <td>
                                    <span class="fw-bold text-primary fs-6"><?php echo formatPrice($p['rent_price']); ?></span>
                                </td>

                                <td>
                                    <a href="?action=toggle_status&id=<?php echo $p['id']; ?>" class="badge text-decoration-none <?php echo $p['status'] === 'available' ? 'bg-success' : 'bg-secondary'; ?>" title="Click to toggle availability">
                                        <?php echo ucfirst($p['status']); ?> <i class="fa-solid fa-rotate ms-1"></i>
                                    </a>
                                </td>

                                <td>
                                    <span class="badge <?php echo $p['approval_status'] === 'approved' ? 'bg-success-subtle text-success' : ($p['approval_status'] === 'rejected' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning'); ?>">
                                        <?php echo ucfirst($p['approval_status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <small class="text-muted d-block"><i class="fa-solid fa-eye me-1"></i> <?php echo (int)$p['views_count']; ?> views</small>
                                    <small class="text-primary fw-semibold"><i class="fa-solid fa-envelope me-1"></i> <?php echo (int)$p['total_enquiries']; ?> enquiries</small>
                                </td>

                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>/property-details.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-secondary" title="Preview" target="_blank">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>/owner/edit-property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $p['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to permanently delete this property listing?');" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card p-5 text-center border-0 shadow-sm rounded-4 bg-white">
            <div class="stat-icon bg-light text-muted mx-auto mb-3" style="width: 70px; height: 70px; font-size: 2rem;">
                <i class="fa-solid fa-building-circle-plus"></i>
            </div>
            <h4 class="fw-bold">No Properties Listed Yet</h4>
            <p class="text-muted">Start connecting with verified tenants by adding your first rental house or room listing.</p>
            <div class="mt-2">
                <a href="<?php echo BASE_URL; ?>/owner/add-property.php" class="btn btn-primary rounded-pill px-4">Add New Listing</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
