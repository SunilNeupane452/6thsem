<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['status' => 'unauthorized', 'message' => 'Please log in to save favorites.']);
    exit;
}

$userId = getCurrentUserId();
$propertyId = (int)($_POST['property_id'] ?? 0);

if (!$propertyId) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid property ID.']);
    exit;
}

try {
    $pdo = getDBConnection();

    
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND property_id = ?");
    $stmt->execute([$userId, $propertyId]);
    $existing = $stmt->fetch();

    if ($existing) {
        $del = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
        $del->execute([$existing['id']]);
        echo json_encode(['status' => 'removed', 'message' => 'Removed from favorites.']);
    } else {
        $ins = $pdo->prepare("INSERT INTO favorites (user_id, property_id) VALUES (?, ?)");
        $ins->execute([$userId, $propertyId]);
        echo json_encode(['status' => 'added', 'message' => 'Added to favorites.']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
