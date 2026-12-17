<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['admin']);
$pageTitle = "Admin Dashboard";
$pdo = getDBConnection();

$stats = [
    'total_properties' => $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn(),
    'pending_approvals' => $pdo->query("SELECT COUNT(*) FROM properties WHERE approval_status = 'pending'")->fetchColumn(),
    'active_listings' => $pdo->query("SELECT COUNT(*) FROM properties WHERE status = 'available'")->fetchColumn(),
    'total_tenants' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'tenant'")->fetchColumn(),
    'total_owners' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")->fetchColumn(),
    'total_enquiries' => $pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn(),
    'total_reviews' => $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn(),
    'total_payments' => $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'completed'")->fetchColumn(),
    'total_volume' => (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed'")->fetchColumn(),
];

$typeStmt = $pdo->query("SELECT property_type, COUNT(*) as count FROM properties GROUP BY property_type");
$typeData = $typeStmt->fetchAll();
$chartTypes = array_column($typeData, 'property_type');
$chartTypeCounts = array_column($typeData, 'count');

$cityStmt = $pdo->query("SELECT city, COUNT(*) as count FROM properties GROUP BY city");
$cityData = $cityStmt->fetchAll();
$chartCities = array_column($cityData, 'city');
$chartCityCounts = array_column($cityData, 'count');

$pendingProps = $pdo->query("
    SELECT p.*, u.full_name as owner_name, u.email as owner_email
    FROM properties p
    JOIN users u ON p.owner_id = u.id
    WHERE p.approval_status = 'pending'
    ORDER BY p.created_at DESC
    LIMIT 5
")->fetchAll();

$recentUsers = $pdo->query("
    SELECT * FROM users ORDER BY created_at DESC LIMIT 5
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="container py-4">
    <!-- Admin Top Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill fw-bold mb-2">
                <i class="fa-solid fa-shield-halved me-1"></i> Admin Portal
            </span>
            <h2 class="fw-extrabold text-dark mb-1">Admin Dashboard & Statistics</h2>
            <p class="text-muted small mb-0">Platform metrics, listings moderation queue, and user management.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>/admin/properties.php"
                class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                <i class="fa-solid fa-list-check me-1"></i> Moderate Listings
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/users.php"
                class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-users me-1"></i> Manage Users
            </a>
        </div>
    </div>

    <!-- Stat Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold">Total Properties</span>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fa-solid fa-building"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-0"><?php echo number_format($stats['total_properties']); ?></h3>
                <small class="text-muted"><?php echo number_format($stats['active_listings']); ?> available
                    active</small>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold">Pending Approvals</span>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-warning mb-0"><?php echo number_format($stats['pending_approvals']); ?></h3>
                <small class="text-muted">Awaiting admin review</small>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold">Registered Tenants</span>
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-0"><?php echo number_format($stats['total_tenants']); ?></h3>
                <small class="text-muted">+<?php echo number_format($stats['total_owners']); ?> Property Owners</small>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold">eSewa Payments</span>
                    <div class="stat-icon text-white" style="background-color: #60bb46;">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-success mb-0">
                    <?php echo CURRENCY_SYMBOL . number_format($stats['total_volume']); ?></h3>
                <small class="text-muted"><?php echo number_format($stats['total_payments']); ?> online bookings
                    paid</small>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card p-4 rounded-4 border shadow-sm bg-white h-100">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-chart-pie text-primary me-2"></i> Properties by
                    Type</h5>
                <div style="height: 280px; position: relative;">
                    <canvas id="typeChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card p-4 rounded-4 border shadow-sm bg-white h-100">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-chart-bar text-success me-2"></i> Listings
                    Distribution by Location</h5>
                <div style="height: 280px; position: relative;">
                    <canvas id="cityChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row: Pending Approvals & Recent Users -->
    <div class="row g-4">
        <!-- Moderation Queue -->
        <div class="col-lg-7">
            <div class="card p-4 rounded-4 border shadow-sm bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-bell text-warning me-2"></i> Pending
                        Property Moderation</h5>
                    <a href="<?php echo BASE_URL; ?>/admin/properties.php?filter=pending"
                        class="text-primary small text-decoration-none fw-bold">View All</a>
                </div>

                <?php if (!empty($pendingProps)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Property</th>
                                    <th>Owner</th>
                                    <th>Rent</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingProps as $p): ?>
                                    <tr>
                                        <td>
                                            <span class="fw-bold text-dark d-block text-truncate"
                                                style="max-width: 180px;"><?php echo htmlspecialchars($p['title']); ?></span>
                                            <small class="text-muted"><?php echo htmlspecialchars($p['city']); ?> •
                                                <?php echo htmlspecialchars($p['property_type']); ?></small>
                                        </td>
                                        <td>
                                            <span
                                                class="text-dark d-block"><?php echo htmlspecialchars($p['owner_name']); ?></span>
                                            <small class="text-muted"><?php echo htmlspecialchars($p['owner_email']); ?></small>
                                        </td>
                                        <td><span
                                                class="fw-bold text-primary"><?php echo formatPrice($p['rent_price']); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?php echo BASE_URL; ?>/admin/properties.php?action=approve&id=<?php echo $p['id']; ?>"
                                                class="btn btn-success btn-sm rounded-pill px-2">Approve</a>
                                            <a href="<?php echo BASE_URL; ?>/admin/properties.php?action=reject&id=<?php echo $p['id']; ?>"
                                                class="btn btn-danger btn-sm rounded-pill px-2">Reject</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fa-solid fa-circle-check text-success fs-2 mb-2"></i>
                        <p class="mb-0">All submitted properties have been reviewed. Queue is clear!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="col-lg-5">
            <div class="card p-4 rounded-4 border shadow-sm bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user-plus text-primary me-2"></i> New Users
                    </h5>
                    <a href="<?php echo BASE_URL; ?>/admin/users.php"
                        class="text-primary small text-decoration-none fw-bold">View All</a>
                </div>

                <div class="d-flex flex-column gap-3">
                    <?php foreach ($recentUsers as $u): ?>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 border">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-light text-primary d-flex align-items-center justify-content-center fw-bold"
                                    style="width: 38px; height: 38px;">
                                    <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark small">
                                        <?php echo htmlspecialchars($u['full_name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($u['email']); ?></small>
                                </div>
                            </div>
                            <span
                                class="badge <?php echo $u['role'] === 'owner' ? 'bg-success-subtle text-success' : ($u['role'] === 'admin' ? 'bg-dark' : 'bg-primary-subtle text-primary'); ?>"
                                style="font-size: 0.7rem;">
                                <?php echo ucfirst($u['role']); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const typeCtx = document.getElementById('typeChart').getContext('2d');
        new Chart(typeCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($chartTypes); ?>,
                datasets: [{
                    data: <?php echo json_encode($chartTypeCounts); ?>,
                    backgroundColor: ['#4f46e5', '#06b6d4', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6'],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        const cityCtx = document.getElementById('cityChart').getContext('2d');
        new Chart(cityCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chartCities); ?>,
                datasets: [{
                    label: 'Properties Count',
                    data: <?php echo json_encode($chartCityCounts); ?>,
                    backgroundColor: '#06b6d4',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>