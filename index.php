<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/recommendation-engine.php';

$pageTitle = "Find Your Dream Rental Home";
$pdo = getDBConnection();
$engine = new RecommendationEngine($pdo);

$user = getCurrentUser();
$prefs = $engine->getUserPreferences($user['id'] ?? null);

$recommendedProps = $engine->getRecommendations($prefs, 6, 'cosine');

$stmt = $pdo->prepare("
    SELECT p.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count
    FROM properties p
    LEFT JOIN reviews r ON p.id = r.property_id AND r.status = 'approved'
    WHERE p.status = 'available' AND p.approval_status = 'approved' AND p.is_featured = 1
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 6
");
$stmt->execute();
$featuredProps = $stmt->fetchAll();

$stats = [
    'properties' => $pdo->query("SELECT COUNT(*) FROM properties WHERE status = 'available' AND approval_status = 'approved'")->fetchColumn(),
    'tenants'    => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'tenant'")->fetchColumn(),
    'owners'     => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")->fetchColumn()
];

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container position-relative" style="z-index: 2;">
        <div class="row align-items-center mb-5">
            <div class="col-lg-7 text-center text-lg-start">
                <span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-25 px-3 py-2 rounded-pill mb-3">
                    <i class="fa-solid fa-sparkles me-1"></i> AI-Powered Rental Matching Platform
                </span>
                <h1 class="display-4 fw-extrabold text-white mb-3" style="letter-spacing: -1px; line-height: 1.15;">
                    Find a Rental Home That <span class="brand-gradient">Matches You</span> Perfectly.
                </h1>
                <p class="lead text-light opacity-75 mb-4 pe-lg-5">
                    No more endless scrolling. HouseMatch calculates compatibility scores based on your budget, ideal location, room requirements, and preferred amenities.
                </p>
                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                    <a href="#searchBox" class="btn btn-primary btn-lg rounded-pill px-4 shadow">
                        <i class="fa-solid fa-magnifying-glass me-2"></i> Start Searching
                    </a>
                    <a href="<?php echo BASE_URL; ?>/recommendations.php" class="btn btn-outline-light btn-lg rounded-pill px-4">
                        <i class="fa-solid fa-wand-magic-sparkles text-info me-2"></i> View AI Matches
                    </a>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-center">
                <!-- Floating Matching Graphic Card -->
                <div class="card bg-white text-dark p-4 shadow-2xl rounded-4 text-start border-0 position-relative" style="transform: rotate(2deg);">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 rounded-pill">
                            <i class="fa-solid fa-bolt me-1"></i> 96% Match Calculated
                        </span>
                        <span class="text-muted small">Updated Just Now</span>
                    </div>
                    <img src="https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=600&q=80" class="rounded-3 img-fluid mb-3" style="height: 180px; width: 100%; object-fit: cover;">
                    <h5 class="fw-bold mb-1">Luxury 2BHK Modern Apartment</h5>
                    <p class="text-muted small mb-3"><i class="fa-solid fa-location-dot text-danger me-1"></i> New Baneshwor, Kathmandu</p>
                    <div class="p-2 rounded-3 bg-light border small text-muted mb-2">
                        <i class="fa-solid fa-circle-check text-success me-1"></i> Within Budget • 2 BHK Match • WiFi & Parking available
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="fs-5 fw-bold text-primary">Rs. 28,000<small class="text-muted fs-6">/mo</small></span>
                        <a href="<?php echo BASE_URL; ?>/property-details.php?id=1" class="btn btn-sm btn-primary rounded-pill px-3">View Match</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Search Bar Card -->
        <div id="searchBox" class="hero-search-box">
            <form action="<?php echo BASE_URL; ?>/browse.php" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label text-dark fw-bold small mb-1"><i class="fa-solid fa-location-dot text-primary me-1"></i> Location / City</label>
                    <input type="text" name="city" class="form-control form-control-lg border" placeholder="e.g. Kathmandu, Lalitpur" value="<?php echo htmlspecialchars($prefs['preferred_location'] ?? ''); ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label text-dark fw-bold small mb-1"><i class="fa-solid fa-building text-primary me-1"></i> Property Type</label>
                    <select name="type" class="form-select form-control-lg border">
                        <option value="">All Property Types</option>
                        <option value="Apartment">Apartment</option>
                        <option value="House">Independent House</option>
                        <option value="Flat">Flat</option>
                        <option value="Room">Single/Double Room</option>
                        <option value="Villa">Villa</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label text-dark fw-bold small mb-1"><i class="fa-solid fa-bed text-primary me-1"></i> Bedrooms</label>
                    <select name="bedrooms" class="form-select form-control-lg border">
                        <option value="">Any</option>
                        <option value="1">1 BHK / Room</option>
                        <option value="2">2 BHK</option>
                        <option value="3">3 BHK</option>
                        <option value="4">4+ BHK</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label text-dark fw-bold small mb-1"><i class="fa-solid fa-wallet text-primary me-1"></i> Max Rent</label>
                    <select name="max_price" class="form-select form-control-lg border">
                        <option value="">Any Budget</option>
                        <option value="15000">Up to Rs. 15,000</option>
                        <option value="25000">Up to Rs. 25,000</option>
                        <option value="35000">Up to Rs. 35,000</option>
                        <option value="50000">Up to Rs. 50,000</option>
                        <option value="100000">Up to Rs. 100,000</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold d-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Quick Stats Bar -->
<section class="py-4 bg-white border-bottom shadow-sm">
    <div class="container">
        <div class="row g-3 text-center">
            <div class="col-md-4 border-end">
                <div class="d-flex align-items-center justify-content-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fa-solid fa-city"></i>
                    </div>
                    <div class="text-start">
                        <h4 class="fw-bold mb-0"><?php echo number_format($stats['properties']); ?>+</h4>
                        <small class="text-muted">Verified Rental Properties</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4 border-end">
                <div class="d-flex align-items-center justify-content-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="text-start">
                        <h4 class="fw-bold mb-0"><?php echo number_format($stats['tenants']); ?>+</h4>
                        <small class="text-muted">Active Happy Tenants</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex align-items-center justify-content-center gap-3">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="fa-solid fa-key"></i>
                    </div>
                    <div class="text-start">
                        <h4 class="fw-bold mb-0"><?php echo number_format($stats['owners']); ?>+</h4>
                        <small class="text-muted">Verified Property Owners</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Top Personalized Recommendations Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <span class="badge bg-primary-light text-primary px-3 py-2 rounded-pill fw-bold mb-2">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Personalized Recommendations
                </span>
                <h2 class="fw-extrabold text-dark mb-1">Recommended For You</h2>
                <p class="text-muted small mb-0">
                    Calculated by matching algorithm based on your budget, room preferences, and required amenities.
                </p>
            </div>
            <div class="mt-3 mt-md-0 d-flex gap-2">
                <a href="<?php echo BASE_URL; ?>/profile.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-sliders me-1"></i> Tune Preferences
                </a>
                <a href="<?php echo BASE_URL; ?>/recommendations.php" class="btn btn-primary btn-sm rounded-pill px-3">
                    View All Matches <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <div class="row">
            <?php if (!empty($recommendedProps)): ?>
                <?php foreach ($recommendedProps as $prop): ?>
                    <?php 
                    $isFav = isPropertyFavorited($pdo, $prop['id'], $user['id'] ?? null);
                    echo renderPropertyCard($prop, true, $isFav); 
                    ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <i class="fa-solid fa-house-circle-exclamation fs-1 text-muted mb-3"></i>
                    <h5>No recommendations matching current filters yet.</h5>
                    <p class="text-muted">Try adjusting your preference budget or location in your profile.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- How Matching Works Section -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center max-w-700 mx-auto mb-5">
            <span class="badge bg-info bg-opacity-10 text-info px-3 py-2 rounded-pill fw-bold mb-2">
                <i class="fa-solid fa-microchip me-1"></i> Recommendation Algorithm
            </span>
            <h2 class="fw-extrabold text-dark mb-2">How HouseMatch Finds Your Ideal Home</h2>
            <p class="text-muted">Our multi-criteria algorithm evaluates multiple dimensions simultaneously to calculate an exact match percentage for each rental property.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-3">
                <div class="card h-100 p-4 border rounded-4 text-center">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                    <h5 class="fw-bold">1. Budget Scoring</h5>
                    <p class="text-muted small">Evaluates rent prices against your range. Seamlessly accepts exact budget fits while penalizing over-budget options with controlled decay.</p>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card h-100 p-4 border rounded-4 text-center">
                    <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fa-solid fa-location-crosshairs"></i>
                    </div>
                    <h5 class="fw-bold">2. Location Fit</h5>
                    <p class="text-muted small">Performs textual and geographical similarity mapping to match your preferred city, locality, or nearby neighborhood.</p>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card h-100 p-4 border rounded-4 text-center">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fa-solid fa-bed"></i>
                    </div>
                    <h5 class="fw-bold">3. Capacity & Layout</h5>
                    <p class="text-muted small">Checks bedrooms, bathrooms, and square footage requirements to ensure your household fits comfortably.</p>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card h-100 p-4 border rounded-4 text-center">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fa-solid fa-wifi"></i>
                    </div>
                    <h5 class="fw-bold">4. Amenities Overlap</h5>
                    <p class="text-muted small">Computes binary feature vector overlap (WiFi, Parking, 24/7 Water, Kitchen, AC, Security) to ensure essential amenities are fulfilled.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Properties Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="badge bg-warning bg-opacity-10 text-warning px-3 py-2 rounded-pill fw-bold mb-2">
                    <i class="fa-solid fa-star me-1"></i> Curated Selections
                </span>
                <h2 class="fw-extrabold text-dark mb-1">Featured Rental Properties</h2>
                <p class="text-muted small mb-0">Handpicked properties verified for quality and convenience.</p>
            </div>
            <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-outline-primary rounded-pill px-4">
                Explore All <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row">
            <?php if (!empty($featuredProps)): ?>
                <?php foreach ($featuredProps as $prop): ?>
                    <?php 
                    $isFav = isPropertyFavorited($pdo, $prop['id'], $user['id'] ?? null);
                    echo renderPropertyCard($prop, false, $isFav); 
                    ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Call to Action Banner for Landlords -->
<section class="py-5 bg-primary text-white position-relative overflow-hidden">
    <div class="container text-center py-4">
        <h2 class="display-6 fw-bold mb-3">Are You a Property Owner or Landlord?</h2>
        <p class="lead opacity-90 max-w-600 mx-auto mb-4">
            List your house, flat, or room on HouseMatch. Connect directly with verified tenants whose requirements match your property specifications.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <a href="<?php echo BASE_URL; ?>/register.php?role=owner" class="btn btn-light btn-lg rounded-pill px-4 text-primary fw-bold shadow">
                <i class="fa-solid fa-plus-circle me-1"></i> Register as Landlord
            </a>
            <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-outline-light btn-lg rounded-pill px-4 fw-bold">
                Owner Login
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
