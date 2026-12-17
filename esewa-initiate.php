<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/esewa-helper.php';

requireAuth(); 

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "/browse.php");
    exit;
}

$user = getCurrentUser();
$propertyId = (int)($_POST['property_id'] ?? 0);
$amount = (float)($_POST['amount'] ?? 1000);
$purpose = trim($_POST['purpose'] ?? 'Booking Advance Token');

if ($propertyId <= 0 || $amount <= 0) {
    setFlash('danger', 'Invalid booking payment parameters.');
    header("Location: " . BASE_URL . "/browse.php");
    exit;
}

$pdo = getDBConnection();

$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND status = 'available'");
$stmt->execute([$propertyId]);
$property = $stmt->fetch();

if (!$property) {
    setFlash('danger', 'Selected property is not available for online booking.');
    header("Location: " . BASE_URL . "/browse.php");
    exit;
}

$transactionUuid = 'HM-' . time() . '-' . $user['id'] . '-' . rand(100, 999);

$ins = $pdo->prepare("
    INSERT INTO payments (user_id, property_id, owner_id, amount, purpose, transaction_uuid, status, payment_method)
    VALUES (?, ?, ?, ?, ?, ?, 'pending', 'esewa')
");
$ins->execute([
    $user['id'],
    $property['id'],
    $property['owner_id'],
    $amount,
    $purpose,
    $transactionUuid
]);

$formattedAmount = (floor($amount) == $amount) ? number_format($amount, 0, '.', '') : number_format($amount, 2, '.', '');

$successUrl = BASE_URL . '/payment-success.php';
$failureUrl = BASE_URL . '/payment-failure.php?uuid=' . urlencode($transactionUuid);

$signature = generateEsewaSignature($formattedAmount, $transactionUuid, ESEWA_PRODUCT_CODE, ESEWA_SECRET_KEY);
$signedFieldNames = "total_amount,transaction_uuid,product_code";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connecting to eSewa...</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #064e3b 0%, #047857 50%, #10b981 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
            color: #fff;
        }
        .gateway-card {
            background: #ffffff;
            color: #1e293b;
            border-radius: 20px;
            max-width: 480px;
            width: 90%;
            padding: 35px 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.25);
            text-align: center;
        }
        .esewa-badge {
            background: #60bb46;
            color: #fff;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 700;
            display: inline-block;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="gateway-card">
    <div class="esewa-badge">
        <i class="fa-solid fa-wallet me-1"></i> eSewa ePay Gateway (Test Mode)
    </div>

    <div class="mb-4">
        <div class="spinner-border text-success mb-3" style="width: 3.5rem; height: 3.5rem;" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <h4 class="fw-bold mb-1">Redirecting to eSewa...</h4>
        <p class="text-muted small mb-0">Please wait while we establish a secure payment session.</p>
    </div>

    <div class="bg-light p-3 rounded-3 text-start small mb-4 border">
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Property:</span>
            <span class="fw-bold text-truncate ms-2" style="max-width: 220px;"><?php echo htmlspecialchars($property['title']); ?></span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Purpose:</span>
            <span class="fw-semibold"><?php echo htmlspecialchars($purpose); ?></span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Amount Payable:</span>
            <span class="fw-bold text-success fs-6"><?php echo CURRENCY_SYMBOL . number_format($amount); ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Transaction ID:</span>
            <span class="font-monospace text-muted"><?php echo htmlspecialchars($transactionUuid); ?></span>
        </div>
    </div>

    <!-- eSewa Sandbox Credentials Helper for Evaluation / Demo -->
    <div class="p-3 bg-success bg-opacity-10 border border-success border-opacity-25 rounded-3 text-start small mb-3">
        <span class="fw-bold text-success d-block mb-1">
            <i class="fa-solid fa-circle-info me-1"></i> eSewa Test Credentials:
        </span>
        <div class="font-monospace text-dark" style="font-size: 0.8rem;">
            eSewa ID: <strong>9806800001</strong><br>
            Password: <strong>Nepal@123</strong><br>
            MPIN: <strong>1122</strong> | Token: <strong>123456</strong>
        </div>
    </div>

    <!-- Hidden Auto-Submitting Form for eSewa v2 -->
    <form id="esewaForm" method="POST" action="<?php echo ESEWA_ENDPOINT; ?>">
        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($formattedAmount); ?>">
        <input type="hidden" name="tax_amount" value="0">
        <input type="hidden" name="total_amount" value="<?php echo htmlspecialchars($formattedAmount); ?>">
        <input type="hidden" name="transaction_uuid" value="<?php echo htmlspecialchars($transactionUuid); ?>">
        <input type="hidden" name="product_code" value="<?php echo htmlspecialchars(ESEWA_PRODUCT_CODE); ?>">
        <input type="hidden" name="product_service_charge" value="0">
        <input type="hidden" name="product_delivery_charge" value="0">
        <input type="hidden" name="success_url" value="<?php echo htmlspecialchars($successUrl); ?>">
        <input type="hidden" name="failure_url" value="<?php echo htmlspecialchars($failureUrl); ?>">
        <input type="hidden" name="signed_field_names" value="<?php echo htmlspecialchars($signedFieldNames); ?>">
        <input type="hidden" name="signature" value="<?php echo htmlspecialchars($signature); ?>">

        <button type="submit" class="btn btn-success w-100 rounded-pill fw-bold py-2 shadow-sm">
            Proceed Immediately <i class="fa-solid fa-arrow-right ms-1"></i>
        </button>
    </form>
</div>

<script>
    setTimeout(() => {
        document.getElementById('esewaForm').submit();
    }, 1200);
</script>

</body>
</html>
