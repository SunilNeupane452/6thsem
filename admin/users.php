<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['admin']);
$pageTitle = "Manage Users";
$pdo = getDBConnection();

if (isset($_GET['action']) && isset($_GET['id'])) {
    $userId = (int)$_GET['id'];
    $chk = $pdo->prepare("SELECT id, status, role FROM users WHERE id = ?");
    $chk->execute([$userId]);
    $targetUser = $chk->fetch();

    if ($targetUser && $targetUser['role'] !== 'admin') {
        $newStatus = ($targetUser['status'] === 'active') ? 'banned' : 'active';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $userId]);
        setFlash('success', "User account status changed to '{$newStatus}'.");
    }
    header("Location: " . BASE_URL . "/admin/users.php");
    exit;
}

$roleFilter = trim($_GET['role'] ?? 'all');
$sql = "
    SELECT u.*,
           COUNT(DISTINCT p.id) as properties_count,
           COUNT(DISTINCT e.id) as enquiries_count
    FROM users u
    LEFT JOIN properties p ON u.id = p.owner_id
    LEFT JOIN enquiries e ON u.id = e.sender_id
";

if ($roleFilter !== 'all' && in_array($roleFilter, ['tenant', 'owner', 'admin'])) {
    $sql .= " WHERE u.role = :role";
}

$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
if ($roleFilter !== 'all' && in_array($roleFilter, ['tenant', 'owner', 'admin'])) {
    $stmt->execute([':role' => $roleFilter]);
} else {
    $stmt->execute();
}
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">User Management</h2>
            <p class="text-muted small mb-0">Total <strong class="text-primary"><?php echo count($users); ?></strong> users registered on the platform.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="?role=all" class="btn btn-sm rounded-pill <?php echo $roleFilter === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?>">All</a>
            <a href="?role=tenant" class="btn btn-sm rounded-pill <?php echo $roleFilter === 'tenant' ? 'btn-primary' : 'btn-outline-secondary'; ?>">Tenants</a>
            <a href="?role=owner" class="btn btn-sm rounded-pill <?php echo $roleFilter === 'owner' ? 'btn-primary' : 'btn-outline-secondary'; ?>">Landlords</a>
            <a href="?role=admin" class="btn btn-sm rounded-pill <?php echo $roleFilter === 'admin' ? 'btn-primary' : 'btn-outline-secondary'; ?>">Admins</a>
        </div>
    </div>

    <div class="card border rounded-4 shadow-sm bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>User Name</th>
                        <th>Email & Phone</th>
                        <th>Role</th>
                        <th>Activity</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-light text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                                        <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                                    </div>
                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($u['full_name']); ?></span>
                                </div>
                            </td>

                            <td>
                                <span class="text-dark small d-block"><?php echo htmlspecialchars($u['email']); ?></span>
                                <small class="text-muted"><?php echo htmlspecialchars($u['phone'] ?? 'No phone'); ?></small>
                            </td>

                            <td>
                                <span class="badge <?php echo $u['role'] === 'owner' ? 'bg-success-subtle text-success' : ($u['role'] === 'admin' ? 'bg-dark' : 'bg-primary-subtle text-primary'); ?> text-uppercase" style="font-size: 0.7rem;">
                                    <?php echo htmlspecialchars($u['role']); ?>
                                </span>
                            </td>

                            <td class="small text-muted">
                                <?php if ($u['role'] === 'owner'): ?>
                                    <span><i class="fa-solid fa-building me-1"></i> <?php echo (int)$u['properties_count']; ?> Listings</span>
                                <?php else: ?>
                                    <span><i class="fa-solid fa-paper-plane me-1"></i> <?php echo (int)$u['enquiries_count']; ?> Enquiries</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge <?php echo $u['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo ucfirst($u['status']); ?>
                                </span>
                            </td>

                            <td class="small text-muted">
                                <?php echo date('M d, Y', strtotime($u['created_at'])); ?>
                            </td>

                            <td class="text-end">
                                <?php if ($u['role'] !== 'admin'): ?>
                                    <a href="?action=toggle_status&id=<?php echo $u['id']; ?>" class="btn btn-sm rounded-pill <?php echo $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success'; ?>" onclick="return confirm('Change account status for this user?');">
                                        <?php echo $u['status'] === 'active' ? 'Suspend' : 'Activate'; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Superadmin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
