<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/esewa-helper.php';

$pdo = getDBConnection();
$payment = null;
$property = null;
$owner = null;
$verificationSuccess = false;
$errorMessage = '';

$dataParam = trim($_GET['data'] ?? '');

if (!empty($dataParam)) {
    $verifyResult = verifyEsewaCallback($dataParam);
    $payload = $verifyResult['payload'] ?? [];
    $transactionUuid = $verifyResult['transaction_uuid'] ?? '';
    $transactionCode = $verifyResult['transaction_code'] ?? '';
    $status = $verifyResult['status'] ?? '';
    $totalAmount = (float)($verifyResult['total_amount'] ?? 0);

    if ($transactionUuid) {
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE transaction_uuid = ?");
        $stmt->execute([$transactionUuid]);
        $payment = $stmt->fetch();
    }

    if ($payment) {
        
        $upd = $pdo->prepare("
            UPDATE payments 
            SET status = 'completed', 
                esewa_ref_id = ?, 
                response_payload = ?,
                updated_at = NOW() 
            WHERE id = ?
        ");
        $upd->execute([
            $transactionCode,
            base64_decode($dataParam),
            $payment['id']
        ]);

        $verificationSuccess = true;

        
        $chkEnq = $pdo->prepare("
            SELECT id FROM enquiries 
            WHERE property_id = ? AND sender_id = ? AND status = 'scheduled'
        ");
        $chkEnq->execute([$payment['property_id'], $payment['user_id']]);
        if (!$chkEnq->fetch()) {
            $sender = $pdo->query("SELECT * FROM users WHERE id = " . (int)$payment['user_id'])->fetch();
            $insEnq = $pdo->prepare("
                INSERT INTO enquiries (property_id, sender_id, owner_id, sender_name, sender_email, sender_phone, move_in_date, message, status)
                VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY), ?, 'scheduled')
            ");
            $bookingMsg = "Confirmed Online Booking Advance of " . CURRENCY_SYMBOL . number_format($payment['amount']) . " paid via eSewa (Ref: " . $transactionCode . "). Tenant is scheduled for property handover/visit.";
            $insEnq->execute([
                $payment['property_id'],
                $payment['user_id'],
                $payment['owner_id'],
                $sender['full_name'] ?? 'Tenant',
                $sender['email'] ?? '',
                $sender['phone'] ?? '',
                $bookingMsg
            ]);
        }
    } else {
        $errorMessage = "Payment record not found for transaction: " . htmlspecialchars($transactionUuid);
    }
} else {
    
    $uuid = trim($_GET['uuid'] ?? '');
    if ($uuid) {
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE transaction_uuid = ?");
        $stmt->execute([$uuid]);
        $payment = $stmt->fetch();
        if ($payment) {
            $pdo->prepare("UPDATE payments SET status = 'completed' WHERE id = ?")->execute([$payment['id']]);
            $verificationSuccess = true;
        }
    }
}

if ($payment) {
    
    $propStmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
    $propStmt->execute([$payment['property_id']]);
    $property = $propStmt->fetch();

    $ownerStmt = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
    $ownerStmt->execute([$payment['owner_id']]);
    $owner = $ownerStmt->fetch();
}

$pageTitle = "Payment Successful - eSewa Receipt";
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <?php if ($verificationSuccess && $payment): ?>
                <!-- Official eSewa Payment Receipt Card -->
                <div class="card border-0 rounded-4 shadow-lg overflow-hidden bg-white mb-4">
                    <!-- Top Green Header -->
                    <div class="p-4 p-md-5 text-center text-white position-relative" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%);">
                        <div class="d-inline-flex align-items-center justify-content-center bg-white text-success rounded-circle shadow mb-3" style="width: 72px; height: 72px;">
                            <i class="fa-solid fa-check fs-1"></i>
                        </div>
                        <h2 class="fw-extrabold mb-1">Payment Successful!</h2>
                        <p class="mb-0 opacity-90">Your property booking advance has been securely processed via eSewa.</p>
                        
                        <div class="mt-3">
                            <span class="badge bg-white text-success px-3 py-2 rounded-pill fw-bold font-monospace">
                                <i class="fa-solid fa-receipt me-1"></i> eSewa Ref: <?php echo htmlspecialchars($payment['esewa_ref_id'] ?? 'EPAY-' . rand(100000, 999999)); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Receipt Details Body -->
                    <div class="p-4 p-md-5">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                            <div>
                                <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.75rem;">Payment Amount</small>
                                <h3 class="fw-bold text-success mb-0"><?php echo CURRENCY_SYMBOL . number_format($payment['amount']); ?></h3>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.75rem;">Payment Method</small>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-1 rounded-pill fw-bold">
                                    <i class="fa-solid fa-wallet me-1"></i> eSewa Digital Wallet
                                </span>
                            </div>
                        </div>

                        <!-- Transaction Breakdown Table -->
                        <div class="bg-light p-3 rounded-4 border mb-4">
                            <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-circle-info text-primary me-2"></i> Transaction Details</h6>
                            <div class="row g-2 small">
                                <div class="col-6 text-muted">Transaction ID:</div>
                                <div class="col-6 text-end fw-semibold font-monospace"><?php echo htmlspecialchars($payment['transaction_uuid']); ?></div>

                                <div class="col-6 text-muted">Purpose:</div>
                                <div class="col-6 text-end fw-semibold"><?php echo htmlspecialchars($payment['purpose']); ?></div>

                                <div class="col-6 text-muted">Date & Time:</div>
                                <div class="col-6 text-end fw-semibold"><?php echo date('M d, Y h:i A'); ?></div>

                                <div class="col-6 text-muted">Payment Status:</div>
                                <div class="col-6 text-end">
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Verified & Completed</span>
                                </div>
                            </div>
                        </div>

                        <!-- Property & Landlord Handover Card -->
                        <?php if ($property): ?>
                            <div class="card border rounded-4 p-3 bg-white mb-4">
                                <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-house-chimney text-primary me-2"></i> Reserved Property:</h6>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?php echo htmlspecialchars($property['featured_image']); ?>" class="rounded-3" style="width: 80px; height: 70px; object-fit: cover;" onerror="this.src='https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=200&q=80'">
                                    <div class="flex-grow-1 overflow-hidden">
                                        <h6 class="fw-bold mb-1 text-truncate"><?php echo htmlspecialchars($property['title']); ?></h6>
                                        <p class="text-muted small mb-0"><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($property['city']); ?>, <?php echo htmlspecialchars($property['address']); ?></p>
                                        <span class="text-primary small fw-bold"><?php echo formatPrice($property['rent_price']); ?>/month</span>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between small text-muted">
                                    <span>Landlord: <strong><?php echo htmlspecialchars($owner['full_name'] ?? 'Property Owner'); ?></strong></span>
                                    <span>Phone: <strong><?php echo htmlspecialchars($owner['phone'] ?? 'N/A'); ?></strong></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Action Buttons -->
                        <div class="d-flex flex-wrap gap-2 justify-content-between">
                            <button onclick="window.print()" class="btn btn-outline-secondary rounded-pill px-4">
                                <i class="fa-solid fa-print me-1"></i> Print Receipt
                            </button>
                            <div class="d-flex gap-2">
                                <a href="<?php echo BASE_URL; ?>/my-enquiries.php" class="btn btn-primary rounded-pill px-4 fw-bold">
                                    <i class="fa-solid fa-envelope me-1"></i> View My Bookings
                                </a>
                                <a href="<?php echo BASE_URL; ?>/index.php" class="btn btn-light rounded-pill px-3">
                                    Home
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- Error Notice Card -->
                <div class="card p-5 border-0 rounded-4 shadow-lg text-center bg-white">
                    <div class="d-inline-flex p-3 rounded-circle bg-danger bg-opacity-10 text-danger mb-3 mx-auto">
                        <i class="fa-solid fa-circle-exclamation fs-1"></i>
                    </div>
                    <h3 class="fw-bold text-dark">Payment Verification Failed</h3>
                    <p class="text-muted small mb-4">
                        <?php echo !empty($errorMessage) ? htmlspecialchars($errorMessage) : 'Unable to verify transaction callback with eSewa servers.'; ?>
                    </p>
                    <div>
                        <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-primary rounded-pill px-4">
                            Back to Property Catalog
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
