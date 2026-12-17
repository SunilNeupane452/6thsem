<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['owner', 'admin']);
$pageTitle = "Tenant Enquiries Inbox";
$pdo = getDBConnection();
$ownerId = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enquiry_id'])) {
    $enqId = (int)$_POST['enquiry_id'];
    $status = trim($_POST['status'] ?? 'contacted');
    $reply = trim($_POST['owner_reply'] ?? '');

    
    $chk = $pdo->prepare("SELECT id FROM enquiries WHERE id = ? AND owner_id = ?");
    $chk->execute([$enqId, $ownerId]);
    if ($chk->fetch() || getUserRole() === 'admin') {
        $upd = $pdo->prepare("UPDATE enquiries SET status = ?, owner_reply = ? WHERE id = ?");
        $upd->execute([$status, $reply, $enqId]);
        setFlash('success', 'Enquiry status and reply updated successfully!');
    }
    header("Location: " . BASE_URL . "/owner/enquiries.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT e.*, p.title as property_title, p.rent_price, p.city, p.featured_image
    FROM enquiries e
    JOIN properties p ON e.property_id = p.id
    WHERE e.owner_id = ?
    ORDER BY e.created_at DESC
");
$stmt->execute([$ownerId]);
$enquiries = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">Tenant Enquiries Inbox</h2>
            <p class="text-muted small mb-0">Respond to visit requests and messages from interested tenants.</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="<?php echo BASE_URL; ?>/owner/index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <?php if (!empty($enquiries)): ?>
        <div class="row g-3">
            <?php foreach ($enquiries as $enq): ?>
                <?php
                $statusBadge = 'bg-warning text-dark';
                if ($enq['status'] === 'scheduled') $statusBadge = 'bg-success text-white';
                elseif ($enq['status'] === 'contacted') $statusBadge = 'bg-info text-dark';
                elseif ($enq['status'] === 'rejected') $statusBadge = 'bg-danger text-white';
                ?>
                <div class="col-12" id="enq-<?php echo $enq['id']; ?>">
                    <div class="card p-4 rounded-4 border shadow-sm bg-white">
                        <div class="row g-3">
                            <!-- Tenant info -->
                            <div class="col-md-4 border-end">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge <?php echo $statusBadge; ?> text-uppercase" style="font-size: 0.7rem;">
                                        <?php echo ucfirst($enq['status']); ?>
                                    </span>
                                    <small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($enq['created_at'])); ?></small>
                                </div>
                                <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($enq['sender_name']); ?></h5>
                                <ul class="list-unstyled small text-muted mb-0">
                                    <li class="mb-1"><i class="fa-solid fa-phone text-primary me-2"></i> <a href="tel:<?php echo htmlspecialchars($enq['sender_phone']); ?>" class="text-dark fw-bold text-decoration-none"><?php echo htmlspecialchars($enq['sender_phone']); ?></a></li>
                                    <li class="mb-1"><i class="fa-solid fa-envelope text-primary me-2"></i> <a href="mailto:<?php echo htmlspecialchars($enq['sender_email']); ?>" class="text-dark text-decoration-none"><?php echo htmlspecialchars($enq['sender_email']); ?></a></li>
                                    <?php if (!empty($enq['move_in_date'])): ?>
                                        <li><i class="fa-regular fa-calendar-check text-success me-2"></i> Move-in: <strong><?php echo date('M d, Y', strtotime($enq['move_in_date'])); ?></strong></li>
                                    <?php endif; ?>
                                </ul>
                            </div>

                            <!-- Property & Tenant Message -->
                            <div class="col-md-5">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <img src="<?php echo htmlspecialchars($enq['featured_image']); ?>" class="rounded-2" style="width: 36px; height: 36px; object-fit: cover;" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=100&q=80'">
                                    <div>
                                        <h6 class="fw-bold mb-0 text-truncate" style="max-width: 250px;">
                                            <a href="<?php echo BASE_URL; ?>/property-details.php?id=<?php echo $enq['property_id']; ?>" target="_blank" class="text-dark text-decoration-none">
                                                <?php echo htmlspecialchars($enq['property_title']); ?>
                                            </a>
                                        </h6>
                                        <small class="text-primary fw-bold"><?php echo formatPrice($enq['rent_price']); ?>/mo</small>
                                    </div>
                                </div>

                                <div class="p-3 bg-light rounded-3 small">
                                    <span class="text-muted fw-bold d-block mb-1">Message from Tenant:</span>
                                    <p class="text-dark mb-0">"<?php echo htmlspecialchars($enq['message']); ?>"</p>
                                </div>

                                <?php if (!empty($enq['owner_reply'])): ?>
                                    <div class="p-2 px-3 mt-2 bg-primary-light text-primary rounded-3 small border border-primary border-opacity-25">
                                        <span class="fw-bold d-block">Your Current Reply:</span>
                                        <span><?php echo htmlspecialchars($enq['owner_reply']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Actions / Reply Trigger -->
                            <div class="col-md-3 d-flex flex-column justify-content-center text-md-end border-start">
                                <button class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-bold mb-2 shadow-sm" type="button" data-bs-toggle="collapse" data-bs-target="#replyBox-<?php echo $enq['id']; ?>">
                                    <i class="fa-solid fa-reply me-1"></i> Update & Reply
                                </button>
                                <a href="tel:<?php echo htmlspecialchars($enq['sender_phone']); ?>" class="btn btn-outline-success btn-sm rounded-pill px-3">
                                    <i class="fa-solid fa-phone me-1"></i> Call Tenant
                                </a>
                            </div>
                        </div>

                        <!-- Reply and Status Update Form Accordion -->
                        <div class="collapse mt-3 pt-3 border-top" id="replyBox-<?php echo $enq['id']; ?>">
                            <form method="POST" class="p-3 bg-light rounded-3 border">
                                <input type="hidden" name="enquiry_id" value="<?php echo $enq['id']; ?>">
                                <div class="row g-2 align-items-center mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold text-muted mb-1">Update Status:</label>
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="pending" <?php echo $enq['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="contacted" <?php echo $enq['status'] === 'contacted' ? 'selected' : ''; ?>>Contacted Tenant</option>
                                            <option value="scheduled" <?php echo $enq['status'] === 'scheduled' ? 'selected' : ''; ?>>Visit Scheduled</option>
                                            <option value="rejected" <?php echo $enq['status'] === 'rejected' ? 'selected' : ''; ?>>Declined / Unavailable</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small fw-bold text-muted mb-1">Reply Note to Tenant:</label>
                                        <input type="text" name="owner_reply" class="form-control form-control-sm" placeholder="e.g. Yes! You can visit tomorrow at 3 PM. Call me when outside." value="<?php echo htmlspecialchars($enq['owner_reply'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-bold">
                                        <i class="fa-solid fa-check me-1"></i> Save Status & Send Reply
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card p-5 text-center border-0 shadow-sm rounded-4 bg-white">
            <div class="stat-icon bg-light text-muted mx-auto mb-3" style="width: 70px; height: 70px; font-size: 2rem;">
                <i class="fa-solid fa-inbox"></i>
            </div>
            <h4 class="fw-bold">No Enquiries Received Yet</h4>
            <p class="text-muted">Tenant enquiries will appear here as soon as users express interest in your properties.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
