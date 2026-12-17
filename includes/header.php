<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/helpers.php';

$currentUser = getCurrentUser();
$currentRole = getUserRole();
$activePage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' . APP_NAME : APP_NAME . ' – ' . APP_TAGLINE; ?></title>
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    
    <script>
        const BASE_URL = "<?php echo BASE_URL; ?>";
    </script>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container">
        <!-- Logo -->
        <?php
        $logoHref = BASE_URL . '/index.php';
        $roleBadge = '';
        if ($currentRole === 'admin') {
            $logoHref = BASE_URL . '/admin/index.php';
            $roleBadge = '<span class="badge bg-danger ms-2 fw-semibold px-2 py-1" style="font-size: 0.7rem;">Admin</span>';
        } elseif ($currentRole === 'owner') {
            $logoHref = BASE_URL . '/owner/index.php';
            $roleBadge = '<span class="badge bg-success ms-2 fw-semibold px-2 py-1" style="font-size: 0.7rem;">Landlord</span>';
        }
        ?>
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo $logoHref; ?>">
            <div class="bg-primary text-white p-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                <i class="fa-solid fa-house-chimney-user"></i>
            </div>
            <span class="brand-gradient"><?php echo APP_NAME; ?></span>
            <?php echo $roleBadge; ?>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <i class="fa-solid fa-bars text-dark fs-4"></i>
        </button>

        <!-- Nav Links -->
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <?php if ($currentRole === 'admin'): ?>
                    <!-- Admin Only Navigation (No Browse/Match Engine) -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'index') ? 'active fw-bold' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/index.php">
                            <i class="fa-solid fa-gauge-high me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'properties') ? 'active fw-bold' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/properties.php">
                            <i class="fa-solid fa-building-circle-check me-1"></i> Listings Moderation
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'users') ? 'active fw-bold' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/users.php">
                            <i class="fa-solid fa-users me-1"></i> Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'reviews') ? 'active fw-bold' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/reviews.php">
                            <i class="fa-solid fa-comments me-1"></i> Reviews
                        </a>
                    </li>

                <?php elseif ($currentRole === 'owner'): ?>
                    <!-- Landlord / Owner Navigation (No Tenant Browse/Match Engine) -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'index') ? 'active fw-bold' : ''; ?>" href="<?php echo BASE_URL; ?>/owner/index.php">
                            <i class="fa-solid fa-gauge-high me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'my-properties') ? 'active fw-bold' : ''; ?>" href="<?php echo BASE_URL; ?>/owner/my-properties.php">
                            <i class="fa-solid fa-city me-1"></i> My Properties
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'add-property') ? 'active fw-bold' : ''; ?>" href="<?php echo BASE_URL; ?>/owner/add-property.php">
                            <i class="fa-solid fa-plus-circle text-success me-1"></i> Add Listing
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'enquiries') ? 'active fw-bold' : ''; ?>" href="<?php echo BASE_URL; ?>/owner/enquiries.php">
                            <i class="fa-solid fa-envelope me-1"></i> Enquiries
                        </a>
                    </li>

                <?php else: ?>
                    <!-- Public / Tenant Navigation -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'index') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/index.php">
                            <i class="fa-solid fa-home me-1"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'browse') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/browse.php">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Browse Houses
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'recommendations') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/recommendations.php">
                            <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i> Match Engine
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'about') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/about.php">
                            <i class="fa-solid fa-circle-info me-1"></i> About
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Right Side Auth / User Options -->
            <div class="d-flex align-items-center gap-2">
                <?php if ($currentUser): ?>
                    <!-- Quick Wishlist Shortcut for Tenants -->
                    <?php if ($currentRole === 'tenant'): ?>
                        <a href="<?php echo BASE_URL; ?>/favorites.php" class="btn btn-light rounded-circle shadow-sm position-relative me-2" title="Saved Favorites" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="fa-solid fa-heart text-danger"></i>
                        </a>
                    <?php endif; ?>

                    <!-- User Dropdown Menu -->
                    <div class="dropdown">
                        <button class="btn btn-light border rounded-pill px-3 py-1 dropdown-toggle d-flex align-items-center gap-2 shadow-sm" type="button" id="userMenuBtn" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="badge bg-primary rounded-circle p-2">
                                <i class="fa-solid fa-user text-white"></i>
                            </span>
                            <span class="fw-semibold small d-none d-md-inline"><?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2" aria-labelledby="userMenuBtn">
                            <li class="px-3 py-2 border-bottom">
                                <p class="mb-0 fw-bold small text-dark"><?php echo htmlspecialchars($currentUser['full_name']); ?></p>
                                <span class="badge <?php echo ($currentRole === 'admin') ? 'bg-danger' : (($currentRole === 'owner') ? 'bg-success' : 'bg-primary'); ?> text-uppercase" style="font-size: 0.65rem;">
                                    <?php echo ($currentRole === 'admin') ? 'ADMIN' : (($currentRole === 'owner') ? 'LANDLORD' : 'TENANT'); ?>
                                </span>
                            </li>

                            <?php if ($currentRole === 'admin'): ?>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/admin/index.php"><i class="fa-solid fa-gauge-high text-danger me-2"></i> Admin Dashboard</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/admin/properties.php"><i class="fa-solid fa-building-circle-check text-primary me-2"></i> Moderate Listings</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/admin/users.php"><i class="fa-solid fa-users text-primary me-2"></i> Manage Users</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/admin/reviews.php"><i class="fa-solid fa-comments text-primary me-2"></i> Moderate Reviews</a></li>
                            <?php elseif ($currentRole === 'owner'): ?>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/owner/index.php"><i class="fa-solid fa-gauge-high text-success me-2"></i> Landlord Dashboard</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/owner/my-properties.php"><i class="fa-solid fa-city text-primary me-2"></i> My Properties</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/owner/add-property.php"><i class="fa-solid fa-plus-circle text-success me-2"></i> Add Listing</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/owner/enquiries.php"><i class="fa-solid fa-envelope text-info me-2"></i> Tenant Enquiries</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/profile.php"><i class="fa-solid fa-sliders text-primary me-2"></i> Matching Preferences</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/favorites.php"><i class="fa-solid fa-heart text-danger me-2"></i> My Wishlist</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>/my-enquiries.php"><i class="fa-solid fa-paper-plane text-info me-2"></i> My Enquiries</a></li>
                            <?php endif; ?>

                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger py-2" href="<?php echo BASE_URL; ?>/logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Sign Out</a></li>
                        </ul>
                    </div>

                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-outline-primary rounded-pill px-3">
                        <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> Sign In
                    </a>
                    <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-primary rounded-pill px-3">
                        <i class="fa-solid fa-user-plus me-1"></i> Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Flash Alerts Container -->
<div class="container mt-3">
    <?php renderFlash(); ?>
</div>
