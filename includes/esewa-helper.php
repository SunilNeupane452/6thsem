<?php

require_once __DIR__ . '/../config/config.php';

function generateEsewaSignature($totalAmount, $transactionUuid, $productCode = ESEWA_PRODUCT_CODE, $secretKey = ESEWA_SECRET_KEY) {
    
    $formattedAmount = (float)$totalAmount;
    if (floor($formattedAmount) == $formattedAmount) {
        $formattedAmount = number_format($formattedAmount, 0, '.', '');
    } else {
        $formattedAmount = number_format($formattedAmount, 2, '.', '');
    }

    $dataString = "total_amount={$formattedAmount},transaction_uuid={$transactionUuid},product_code={$productCode}";
    $hash = hash_hmac('sha256', $dataString, $secretKey, true);
    return base64_encode($hash);
}

function verifyEsewaCallback($dataBase64, $secretKey = ESEWA_SECRET_KEY) {
    if (empty($dataBase64)) {
        return ['is_valid' => false, 'error' => 'No data payload provided'];
    }

    $jsonString = base64_decode($dataBase64);
    $payload = json_decode($jsonString, true);

    if (!$payload || !isset($payload['signature'])) {
        return ['is_valid' => false, 'error' => 'Invalid JSON payload'];
    }

    $receivedSig = $payload['signature'];
    $signedFields = explode(',', $payload['signed_field_names'] ?? 'total_amount,transaction_uuid,product_code');

    $dataParts = [];
    foreach ($signedFields as $field) {
        $field = trim($field);
        if (isset($payload[$field])) {
            $dataParts[] = "{$field}={$payload[$field]}";
        }
    }
    $messageString = implode(',', $dataParts);

    $computedHash = hash_hmac('sha256', $messageString, $secretKey, true);
    $expectedSig = base64_encode($computedHash);

    $isValid = ($receivedSig === $expectedSig);

    return [
        'is_valid' => $isValid,
        'payload' => $payload,
        'transaction_code' => $payload['transaction_code'] ?? null,
        'status' => $payload['status'] ?? null,
        'total_amount' => $payload['total_amount'] ?? null,
        'transaction_uuid' => $payload['transaction_uuid'] ?? null,
        'product_code' => $payload['product_code'] ?? null
    ];
}
