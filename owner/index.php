<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['owner', 'admin']);
$pageTitle = "Landlord Dashboard";
$pdo = getDBConnection();
$ownerId = getCurrentUserId();

$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(id) as total_properties,
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available_count,
        SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) as rented_count,
        COALESCE(SUM(views_count), 0) as total_views
    FROM properties 
    WHERE owner_id = ?
");
$stmtStats->execute([$ownerId]);
$stats = $stmtStats->fetch();

$stmtEnq = $pdo->prepare("
    SELECT 
        COUNT(id) as total_enquiries,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_enquiries
    FROM enquiries 
    WHERE owner_id = ?
");
$stmtEnq->execute([$ownerId]);
$enqStats = $stmtEnq->fetch();

$stmtRecentEnq = $pdo->prepare("
    SELECT e.*, p.title as property_title, p.rent_price
    FROM enquiries e
    JOIN properties p ON e.property_id = p.id
    WHERE e.owner_id = ?
    ORDER BY e.created_at DESC
    LIMIT 5
");
$stmtRecentEnq->execute([$ownerId]);
$recentEnquiries = $stmtRecentEnq->fetchAll();

$stmtMyProps = $pdo->prepare("
    SELECT * FROM properties WHERE owner_id = ? ORDER BY created_at DESC LIMIT 4
");
$stmtMyProps->execute([$ownerId]);
$myProperties = $stmtMyProps->fetchAll();

$stmtPayments = $pdo->prepare("
    SELECT p.*, pr.title as property_title, u.full_name as tenant_name, u.phone as tenant_phone
    FROM payments p
    JOIN properties pr ON p.property_id = pr.id
    JOIN users u ON p.user_id = u.id
    WHERE p.owner_id = ? AND p.status = 'completed'
    ORDER BY p.created_at DESC
");
$stmtPayments->execute([$ownerId]);
$receivedPayments = $stmtPayments->fetchAll();

$totalEarningsStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE owner_id = ? AND status = 'completed'");
$totalEarningsStmt->execute([$ownerId]);
$totalEarnings = (float)$totalEarningsStmt->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Owner Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <span class="badge bg-primary-light text-primary px-3 py-2 rounded-pill fw-bold mb-2">
                <i class="fa-solid fa-key me-1"></i> Landlord Management Portal
            </span>
            <h2 class="fw-extrabold text-dark mb-1">Welcome, <?php echo htmlspecialchars($_SESSION['user']['full_name']); ?></h2>
            <p class="text-muted small mb-0">Manage your rental listings, monitor views, and communicate with interested tenants.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>/owner/add-property.php" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                <i class="fa-solid fa-plus-circle me-1"></i> Add New Listing
            </a>
            <a href="<?php echo BASE_URL; ?>/owner/enquiries.php" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="fa-solid fa-envelope me-1"></i> Enquiries (<?php echo (int)($enqStats['pending_enquiries'] ?? 0); ?>)
            </a>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold">Total Listings</span>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fa-solid fa-building"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-0"><?php echo (int)($stats['total_properties'] ?? 0); ?></h3>
                <small class="text-success"><i class="fa-solid fa-circle-check me-1"></i> <?php echo (int)($stats['available_count'] ?? 0); ?> Active Available</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold">Rented Properties</span>
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="fa-solid fa-handshake"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-0"><?php echo (int)($stats['rented_count'] ?? 0); ?></h3>
                <small class="text-muted">Successfully leased</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold">Tenant Views</span>
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="fa-solid fa-eye"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-0"><?php echo (int)($stats['total_views'] ?? 0); ?></h3>
                <small class="text-muted">Total impressions</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold">Total Enquiries</span>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="fa-solid fa-envelope-open-text"></i>
                    </div>
                </div>
                <h3 class="fw-bold text-dark mb-0"><?php echo (int)($enqStats['total_enquiries'] ?? 0); ?></h3>
                <small class="text-danger fw-bold"><i class="fa-solid fa-bell me-1"></i> <?php echo (int)($enqStats['pending_enquiries'] ?? 0); ?> Pending response</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Recent Enquiries Table -->
        <div class="col-lg-7">
            <div class="card p-4 rounded-4 border shadow-sm bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-paper-plane text-primary me-2"></i> Recent Tenant Enquiries</h5>
                    <a href="<?php echo BASE_URL; ?>/owner/enquiries.php" class="text-primary small text-decoration-none fw-bold">View All</a>
                </div>

                <?php if (!empty($recentEnquiries)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tenant</th>
                                    <th>Property</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentEnquiries as $enq): ?>
                                    <tr>
                                        <td>
                                            <span class="fw-bold text-dark d-block"><?php echo htmlspecialchars($enq['sender_name']); ?></span>
                                            <span class="text-muted"><?php echo htmlspecialchars($enq['sender_phone']); ?></span>
                                        </td>
                                        <td>
                                            <span class="text-dark d-block text-truncate" style="max-width: 180px;" title="<?php echo htmlspecialchars($enq['property_title']); ?>">
                                                <?php echo htmlspecialchars($enq['property_title']); ?>
                                            </span>
                                            <span class="text-primary fw-bold"><?php echo formatPrice($enq['rent_price']); ?>/mo</span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $enq['status'] === 'scheduled' ? 'bg-success' : ($enq['status'] === 'contacted' ? 'bg-info text-dark' : 'bg-warning text-dark'); ?>">
                                                <?php echo ucfirst($enq['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="<?php echo BASE_URL; ?>/owner/enquiries.php#enq-<?php echo $enq['id']; ?>" class="btn btn-outline-primary btn-sm rounded-pill px-2">
                                                Reply
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-envelope-circle-check fs-2 mb-2"></i>
                        <p class="mb-0">No tenant enquiries yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- My Recent Properties -->
        <div class="col-lg-5">
            <div class="card p-4 rounded-4 border shadow-sm bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-building text-primary me-2"></i> My Active Listings</h5>
                    <a href="<?php echo BASE_URL; ?>/owner/my-properties.php" class="text-primary small text-decoration-none fw-bold">Manage All</a>
                </div>

                <?php if (!empty($myProperties)): ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($myProperties as $prop): ?>
                            <div class="d-flex align-items-center gap-3 p-2 rounded-3 border">
                                <img src="<?php echo htmlspecialchars($prop['featured_image']); ?>" class="rounded-3" style="width: 70px; height: 70px; object-fit: cover;" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=150&q=80'">
                                <div class="flex-grow-1 overflow-hidden">
                                    <h6 class="fw-bold mb-0 text-truncate"><?php echo htmlspecialchars($prop['title']); ?></h6>
                                    <span class="text-primary small fw-bold"><?php echo formatPrice($prop['rent_price']); ?>/mo</span> • 
                                    <span class="text-muted small"><?php echo htmlspecialchars($prop['city']); ?></span>
                                    <div class="mt-1">
                                        <span class="badge <?php echo $prop['status'] === 'available' ? 'bg-success' : 'bg-secondary'; ?>" style="font-size: 0.65rem;">
                                            <?php echo ucfirst($prop['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <a href="<?php echo BASE_URL; ?>/owner/edit-property.php?id=<?php echo $prop['id']; ?>" class="btn btn-light btn-sm rounded-circle shadow-sm" title="Edit">
                                    <i class="fa-solid fa-pencil text-secondary"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-house fs-2 mb-2"></i>
                        <p class="mb-2">You haven't listed any properties yet.</p>
                        <a href="<?php echo BASE_URL; ?>/owner/add-property.php" class="btn btn-primary btn-sm rounded-pill">Create First Listing</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- eSewa Online Booking Payments Received -->
    <div class="card p-4 rounded-4 border shadow-sm bg-white mt-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
            <div>
                <h5 class="fw-bold text-dark mb-1">
                    <span class="badge text-white px-2 py-1 rounded-2 me-2" style="background-color: #60bb46;">
                        <i class="fa-solid fa-wallet"></i> eSewa
                    </span>
                    Online Booking Advance Payments Received
                </h5>
                <p class="text-muted small mb-0">Direct advance deposits and token payments paid online by tenants.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill fw-bold fs-6">
                    Total Advance Collected: <?php echo CURRENCY_SYMBOL . number_format($totalEarnings); ?>
                </span>
            </div>
        </div>

        <?php if (!empty($receivedPayments)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tenant</th>
                            <th>Property Reserved</th>
                            <th>Advance Paid</th>
                            <th>eSewa Ref Code</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($receivedPayments as $pay): ?>
                            <tr>
                                <td>
                                    <strong class="text-dark d-block"><?php echo htmlspecialchars($pay['tenant_name']); ?></strong>
                                    <small class="text-muted"><?php echo htmlspecialchars($pay['tenant_phone']); ?></small>
                                </td>
                                <td>
                                    <span class="fw-semibold text-truncate d-block" style="max-width: 250px;">
                                        <?php echo htmlspecialchars($pay['property_title']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold text-success fs-6"><?php echo CURRENCY_SYMBOL . number_format($pay['amount']); ?></span>
                                </td>
                                <td>
                                    <code class="text-dark"><?php echo htmlspecialchars($pay['esewa_ref_id'] ?? $pay['transaction_uuid']); ?></code>
                                </td>
                                <td>
                                    <span class="text-muted"><?php echo date('M d, Y', strtotime($pay['created_at'])); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Completed</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4 text-muted bg-light rounded-3">
                <i class="fa-solid fa-receipt fs-2 mb-2 text-secondary"></i>
                <p class="mb-0">No online booking payments received yet. Tenants can reserve with eSewa directly from property pages.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
