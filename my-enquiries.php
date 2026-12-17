<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';

requireAuth();
$pageTitle = "My Sent Enquiries";
$pdo = getDBConnection();
$userId = getCurrentUserId();

$stmt = $pdo->prepare("
    SELECT e.*, 
           p.title as property_title, p.rent_price, p.city, p.featured_image,
           u.full_name as owner_name, u.phone as owner_phone, u.email as owner_email
    FROM enquiries e
    JOIN properties p ON e.property_id = p.id
    JOIN users u ON e.owner_id = u.id
    WHERE e.sender_id = ?
    ORDER BY e.created_at DESC
");
$stmt->execute([$userId]);
$enquiries = $stmt->fetchAll();

$payStmt = $pdo->prepare("
    SELECT pay.*, p.title as property_title, p.city, p.featured_image, u.full_name as owner_name
    FROM payments pay
    JOIN properties p ON pay.property_id = p.id
    JOIN users u ON pay.owner_id = u.id
    WHERE pay.user_id = ?
    ORDER BY pay.created_at DESC
");
$payStmt->execute([$userId]);
$myPayments = $payStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">My Property Enquiries</h2>
            <p class="text-muted small mb-0">Track visit requests, responses, and messages sent to property owners.</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-primary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Browse More Houses
            </a>
        </div>
    </div>

    <?php if (!empty($enquiries)): ?>
        <div class="row g-3">
            <?php foreach ($enquiries as $enq): ?>
                <?php
                $statusClass = 'bg-warning text-dark';
                if ($enq['status'] === 'scheduled') $statusClass = 'bg-success';
                elseif ($enq['status'] === 'contacted') $statusClass = 'bg-info text-dark';
                elseif ($enq['status'] === 'rejected') $statusClass = 'bg-danger';
                ?>
                <div class="col-12">
                    <div class="card p-3 rounded-4 border shadow-sm bg-white">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-2">
                                <img src="<?php echo htmlspecialchars($enq['featured_image']); ?>" class="rounded-3 img-fluid" style="height: 100px; width: 100%; object-fit: cover;" alt="House" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=300&q=80'">
                            </div>

                            <div class="col-md-4">
                                <span class="badge <?php echo $statusClass; ?> text-uppercase mb-1" style="font-size: 0.7rem;">
                                    <?php echo ucfirst($enq['status']); ?>
                                </span>
                                <h6 class="fw-bold mb-1">
                                    <a href="<?php echo BASE_URL; ?>/property-details.php?id=<?php echo $enq['property_id']; ?>" class="text-dark text-decoration-none">
                                        <?php echo htmlspecialchars($enq['property_title']); ?>
                                    </a>
                                </h6>
                                <p class="text-muted small mb-1"><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($enq['city']); ?> • <strong class="text-primary"><?php echo formatPrice($enq['rent_price']); ?>/mo</strong></p>
                                <small class="text-muted">Sent on: <?php echo date('M d, Y h:i A', strtotime($enq['created_at'])); ?></small>
                            </div>

                            <div class="col-md-3 border-start">
                                <small class="text-muted d-block fw-bold mb-1">Landlord Contact</small>
                                <p class="mb-1 small fw-semibold text-dark"><i class="fa-solid fa-user-tie text-primary me-1"></i> <?php echo htmlspecialchars($enq['owner_name']); ?></p>
                                <p class="mb-0 small text-muted"><i class="fa-solid fa-phone text-secondary me-1"></i> <?php echo htmlspecialchars($enq['owner_phone']); ?></p>
                            </div>

                            <div class="col-md-3 text-md-end">
                                <button class="btn btn-outline-primary btn-sm rounded-pill px-3" type="button" data-bs-toggle="collapse" data-bs-target="#enqDetails-<?php echo $enq['id']; ?>">
                                    View Messages <i class="fa-solid fa-chevron-down ms-1"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Messages Accordion Collapse -->
                        <div class="collapse mt-3 pt-3 border-top" id="enqDetails-<?php echo $enq['id']; ?>">
                            <div class="p-3 bg-light rounded-3">
                                <div class="mb-2">
                                    <span class="small fw-bold text-dark d-block mb-1">Your Sent Message:</span>
                                    <p class="small text-secondary mb-1 fst-italic">"<?php echo htmlspecialchars($enq['message']); ?>"</p>
                                    <?php if (!empty($enq['move_in_date'])): ?>
                                        <small class="text-muted">Target Move-in Date: <strong><?php echo date('M d, Y', strtotime($enq['move_in_date'])); ?></strong></small>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($enq['owner_reply'])): ?>
                                    <div class="mt-3 p-3 bg-white border border-primary border-opacity-25 rounded-3">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <i class="fa-solid fa-reply text-primary"></i>
                                            <span class="small fw-bold text-primary">Landlord Reply:</span>
                                        </div>
                                        <p class="small text-dark mb-0"><?php echo htmlspecialchars($enq['owner_reply']); ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-2 text-muted small">
                                        <i class="fa-regular fa-clock me-1"></i> Awaiting landlord reply. The landlord will also contact you on your phone or email.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card p-5 text-center border-0 shadow-sm rounded-4 bg-white">
            <div class="stat-icon bg-light text-primary mx-auto mb-3" style="width: 70px; height: 70px; font-size: 2rem;">
                <i class="fa-regular fa-paper-plane"></i>
            </div>
            <h4 class="fw-bold">No Enquiries Sent Yet</h4>
            <p class="text-muted">When you see a property you like, click "Send Enquiry" to contact the landlord or schedule an in-person visit.</p>
            <div class="mt-2">
                <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-primary rounded-pill px-4">Find a House to Rent</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- eSewa Booking Advance Receipts Section -->
    <div class="card p-4 rounded-4 border shadow-sm bg-white mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold text-dark mb-0">
                    <span class="badge text-white px-2 py-1 rounded-2 me-2" style="background-color: #60bb46;">
                        <i class="fa-solid fa-wallet"></i> eSewa
                    </span>
                    My Online Booking Payments & Receipts
                </h5>
                <small class="text-muted">Digital advance deposits and tokens paid via eSewa.</small>
            </div>
        </div>

        <?php if (!empty($myPayments)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Property</th>
                            <th>Landlord</th>
                            <th>Amount Paid</th>
                            <th>Transaction Ref</th>
                            <th>Date</th>
                            <th>Status / Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myPayments as $pay): ?>
                            <tr>
                                <td>
                                    <strong class="text-dark d-block"><?php echo htmlspecialchars($pay['property_title']); ?></strong>
                                    <small class="text-muted"><?php echo htmlspecialchars($pay['city']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($pay['owner_name']); ?></td>
                                <td>
                                    <strong class="text-success fs-6"><?php echo CURRENCY_SYMBOL . number_format($pay['amount']); ?></strong>
                                </td>
                                <td>
                                    <code class="text-dark"><?php echo htmlspecialchars($pay['esewa_ref_id'] ?? $pay['transaction_uuid']); ?></code>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($pay['created_at'])); ?></td>
                                <td>
                                    <?php if ($pay['status'] === 'completed'): ?>
                                        <a href="<?php echo BASE_URL; ?>/payment-success.php?uuid=<?php echo urlencode($pay['transaction_uuid']); ?>" class="btn btn-outline-success btn-sm rounded-pill px-3" target="_blank">
                                            <i class="fa-solid fa-receipt me-1"></i> View Receipt
                                        </a>
                                    <?php elseif ($pay['status'] === 'pending'): ?>
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Failed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4 text-muted bg-light rounded-3">
                <i class="fa-solid fa-receipt fs-2 mb-2 text-secondary"></i>
                <p class="mb-0">No online payments made yet. You can reserve any house or flat using eSewa directly from its details page.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
