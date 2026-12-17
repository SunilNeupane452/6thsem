<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "/browse.php");
    exit;
}

$propertyId = (int)($_POST['property_id'] ?? 0);
$ownerId = (int)($_POST['owner_id'] ?? 0);
$senderId = getCurrentUserId() ?: null;
$name = trim($_POST['sender_name'] ?? '');
$email = trim($_POST['sender_email'] ?? '');
$phone = trim($_POST['sender_phone'] ?? '');
$moveInDate = !empty($_POST['move_in_date']) ? $_POST['move_in_date'] : null;
$message = trim($_POST['message'] ?? '');

$redirectUrl = BASE_URL . "/property-details.php?id={$propertyId}";

if (!$propertyId || !$ownerId || empty($name) || empty($email) || empty($phone) || empty($message)) {
    setFlash('danger', 'Please complete all required fields in the enquiry form.');
    header("Location: {$redirectUrl}");
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        INSERT INTO enquiries (property_id, sender_id, owner_id, sender_name, sender_email, sender_phone, move_in_date, message, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$propertyId, $senderId, $ownerId, $name, $email, $phone, $moveInDate, $message]);

    setFlash('success', 'Your enquiry has been sent to the property owner! You can track responses under My Enquiries.');
    if (isLoggedIn()) {
        header("Location: " . BASE_URL . "/my-enquiries.php");
    } else {
        header("Location: {$redirectUrl}");
    }
    exit;
} catch (Exception $e) {
    setFlash('danger', 'Error submitting enquiry: ' . $e->getMessage());
    header("Location: {$redirectUrl}");
    exit;
}
