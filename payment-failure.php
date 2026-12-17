<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDBConnection();
$uuid = trim($_GET['uuid'] ?? '');

if ($uuid) {
    $pdo->prepare("UPDATE payments SET status = 'failed' WHERE transaction_uuid = ? AND status = 'pending'")->execute([$uuid]);
}

$pageTitle = "Payment Cancelled - HouseMatch";
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card p-4 p-md-5 rounded-4 border-0 shadow-lg text-center bg-white">
                <div class="d-inline-flex p-3 rounded-circle bg-danger bg-opacity-10 text-danger mb-3 mx-auto">
                    <i class="fa-solid fa-circle-xmark fs-1"></i>
                </div>
                <h3 class="fw-bold text-dark mb-1">Payment Cancelled</h3>
                <p class="text-muted small mb-4">
                    The eSewa transaction was not completed or was cancelled by the user. No amount was deducted from your account.
                </p>

                <?php if ($uuid): ?>
                    <div class="bg-light p-2 rounded-3 small text-muted font-monospace mb-4 border">
                        Ref UUID: <?php echo htmlspecialchars($uuid); ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column gap-2">
                    <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-primary rounded-pill py-2 fw-bold">
                        <i class="fa-solid fa-arrow-rotate-left me-1"></i> Return to Properties
                    </a>
                    <a href="<?php echo BASE_URL; ?>/index.php" class="btn btn-outline-secondary rounded-pill py-2">
                        Go to Homepage
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
