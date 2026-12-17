<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

function isLoggedIn() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function getCurrentUserId() {
    return $_SESSION['user']['id'] ?? null;
}

function getUserRole() {
    return $_SESSION['user']['role'] ?? null;
}

function requireAuth($redirectTo = null) {
    if (!isLoggedIn()) {
        $target = $redirectTo ?? (BASE_URL . '/login.php');
        setFlash('warning', 'Please log in to continue.');
        header("Location: {$target}");
        exit;
    }
}

function requireLogin($redirectTo = null) {
    requireAuth($redirectTo);
}

function requireRole($allowedRoles, $redirectTo = null) {
    requireAuth();
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    $role = getUserRole();
    if (!in_array($role, $allowedRoles)) {
        setFlash('danger', 'Access denied. You do not have permission to view that page.');
        header("Location: " . ($redirectTo ?? BASE_URL . '/index.php'));
        exit;
    }
}
