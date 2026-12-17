<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'HouseMatch');
define('APP_TAGLINE', 'House Rental Recommendation & Matching System');
define('APP_VERSION', '1.0.0');

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

define('ROOT_DIR', dirname(__DIR__));

$basePath = '';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$requestUri = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? '');
$folderName = basename(ROOT_DIR);

if (!empty($folderName) && (strpos($scriptName, '/' . $folderName) === 0 || strpos($requestUri, '/' . $folderName) === 0)) {
    $basePath = '/' . $folderName;
} elseif (strpos($scriptName, '/6thsem') === 0 || strpos($requestUri, '/6thsem') === 0) {
    $basePath = '/6thsem';
} elseif (strpos($scriptName, '/housematch') === 0 || strpos($requestUri, '/housematch') === 0) {
    $basePath = '/housematch';
} elseif (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']);
    $appRoot = str_replace('\\', '/', realpath(ROOT_DIR) ?: ROOT_DIR);
    if (strpos($appRoot, $docRoot) === 0) {
        $sub = trim(substr($appRoot, strlen($docRoot)), '/');
        if (!empty($sub)) {
            $basePath = '/' . $sub;
        }
    }
}

define('BASE_URL', $protocol . $host . $basePath);

define('CURRENCY_SYMBOL', 'Rs. ');

define('ESEWA_ENV', 'test');
define('ESEWA_ENDPOINT', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
define('ESEWA_STATUS_CHECK_URL', 'https://rc-epay.esewa.com.np/api/epay/transaction/status/');
define('ESEWA_PRODUCT_CODE', 'EPAYTEST');
define('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q');

function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, 
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function renderFlash() {
    $flash = getFlash();
    if ($flash) {
        $alertType = htmlspecialchars($flash['type']);
        $message = htmlspecialchars($flash['message']);
        echo "
        <div class='alert alert-{$alertType} alert-dismissible fade show shadow-sm' role='alert'>
            <span>{$message}</span>
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
        </div>";
    }
}
