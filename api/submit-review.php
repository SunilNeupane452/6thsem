<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "/browse.php");
    exit;
}

$userId = getCurrentUserId();
$propertyId = (int)($_POST['property_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 5);
$comment = trim($_POST['comment'] ?? '');

$redirectUrl = BASE_URL . "/property-details.php?id={$propertyId}";

if (!$propertyId || empty($comment)) {
    setFlash('danger', 'Please provide a valid review comment.');
    header("Location: {$redirectUrl}");
    exit;
}

$rating = max(1, min(5, $rating));

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        INSERT INTO reviews (property_id, user_id, rating, comment, status)
        VALUES (?, ?, ?, ?, 'approved')
    ");
    $stmt->execute([$propertyId, $userId, $rating, $comment]);

    setFlash('success', 'Thank you! Your rating and review have been published.');
    header("Location: {$redirectUrl}");
    exit;
} catch (Exception $e) {
    setFlash('danger', 'Error submitting review: ' . $e->getMessage());
    header("Location: {$redirectUrl}");
    exit;
}
