<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/recommendation-engine.php';

$pageTitle = "Browse Rental Properties";
$pdo = getDBConnection();
$engine = new RecommendationEngine($pdo);

$user = getCurrentUser();
$prefs = $engine->getUserPreferences($user['id'] ?? null);

$searchCity = trim($_GET['city'] ?? '');
$propertyType = trim($_GET['type'] ?? '');
$bedrooms = isset($_GET['bedrooms']) && $_GET['bedrooms'] !== '' ? (int)$_GET['bedrooms'] : null;
$bathrooms = isset($_GET['bathrooms']) && $_GET['bathrooms'] !== '' ? (int)$_GET['bathrooms'] : null;
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : 150000;
$furnishing = trim($_GET['furnishing'] ?? '');
$minSize = isset($_GET['min_size']) && $_GET['min_size'] !== '' ? (int)$_GET['min_size'] : 0;
$sortBy = trim($_GET['sort'] ?? 'match');

$filterWifi = !empty($_GET['has_wifi']);
$filterParking = !empty($_GET['has_parking']);
$filterWater = !empty($_GET['has_water']);
$filterKitchen = !empty($_GET['has_kitchen']);
$filterAc = !empty($_GET['has_ac']);
$filterSecurity = !empty($_GET['has_security']);
$filterBalcony = !empty($_GET['has_balcony']);

$sql = "
    SELECT p.*, u.full_name as owner_name, u.phone as owner_phone,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM properties p
    JOIN users u ON p.owner_id = u.id
    LEFT JOIN reviews r ON p.id = r.property_id AND r.status = 'approved'
    WHERE p.status = 'available' AND p.approval_status = 'approved'
";

$params = [];

if (!empty($searchCity)) {
    $sql .= " AND (p.city LIKE :city OR p.address LIKE :addr OR p.title LIKE :title)";
    $params[':city'] = "%{$searchCity}%";
    $params[':addr'] = "%{$searchCity}%";
    $params[':title'] = "%{$searchCity}%";
}

if (!empty($propertyType)) {
    $sql .= " AND p.property_type = :ptype";
    $params[':ptype'] = $propertyType;
}

if ($bedrooms !== null) {
    if ($bedrooms >= 4) {
        $sql .= " AND p.bedrooms >= 4";
    } else {
        $sql .= " AND p.bedrooms = :beds";
        $params[':beds'] = $bedrooms;
    }
}

if ($bathrooms !== null) {
    $sql .= " AND p.bathrooms >= :baths";
    $params[':baths'] = $bathrooms;
}

if ($minPrice > 0) {
    $sql .= " AND p.rent_price >= :minp";
    $params[':minp'] = $minPrice;
}

if ($maxPrice < 150000) {
    $sql .= " AND p.rent_price <= :maxp";
    $params[':maxp'] = $maxPrice;
}

if (!empty($furnishing)) {
    $sql .= " AND p.furnishing = :furn";
    $params[':furn'] = $furnishing;
}

if ($minSize > 0) {
    $sql .= " AND p.size_sqft >= :minsize";
    $params[':minsize'] = $minSize;
}

if ($filterWifi) $sql .= " AND p.has_wifi = 1";
if ($filterParking) $sql .= " AND p.has_parking = 1";
if ($filterWater) $sql .= " AND p.has_water_supply = 1";
if ($filterKitchen) $sql .= " AND p.has_kitchen = 1";
if ($filterAc) $sql .= " AND p.has_ac = 1";
if ($filterSecurity) $sql .= " AND p.has_security = 1";
if ($filterBalcony) $sql .= " AND p.has_balcony = 1";

$sql .= " GROUP BY p.id";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rawProperties = $stmt->fetchAll();

$properties = [];
foreach ($rawProperties as $p) {
    $matchData = $engine->calculateWeightedMatch($prefs, $p);
    $p['match_score'] = round($matchData['score']);
    $p['breakdown'] = $matchData['breakdown'];
    $properties[] = $p;
}

if ($sortBy === 'price_asc') {
    usort($properties, fn($a, $b) => $a['rent_price'] <=> $b['rent_price']);
} elseif ($sortBy === 'price_desc') {
    usort($properties, fn($a, $b) => $b['rent_price'] <=> $a['rent_price']);
} elseif ($sortBy === 'rating') {
    usort($properties, fn($a, $b) => $b['avg_rating'] <=> $a['avg_rating']);
} elseif ($sortBy === 'recent') {
    usort($properties, fn($a, $b) => strtotime($b['created_at']) <=> strtotime($a['created_at']));
} else {
    
    usort($properties, fn($a, $b) => $b['match_score'] <=> $a['match_score']);
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">Explore Rental Houses & Rooms</h2>
            <p class="text-muted small mb-0">Found <strong class="text-primary"><?php echo count($properties); ?></strong> matching properties available for rent.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex align-items-center gap-2">
            <label class="small text-muted fw-bold text-nowrap">Sort By:</label>
            <select class="form-select form-select-sm rounded-pill border shadow-sm" onchange="location = this.value;" style="min-width: 170px;">
                <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'match'])); ?>" <?php echo $sortBy === 'match' ? 'selected' : ''; ?>>Highest Match %</option>
                <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_asc'])); ?>" <?php echo $sortBy === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_desc'])); ?>" <?php echo $sortBy === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'rating'])); ?>" <?php echo $sortBy === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                <option value="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'recent'])); ?>" <?php echo $sortBy === 'recent' ? 'selected' : ''; ?>>Newest Added</option>
            </select>
        </div>
    </div>

    <div class="row g-4">
        <!-- Filter Sidebar -->
        <div class="col-lg-3">
            <div class="card filter-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-sliders text-primary me-2"></i> Filters</h5>
                    <a href="<?php echo BASE_URL; ?>/browse.php" class="text-danger small text-decoration-none">Reset All</a>
                </div>

                <form method="GET" action="<?php echo BASE_URL; ?>/browse.php">
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sortBy); ?>">

                    <!-- Location / City -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Location / City</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-location-dot text-primary"></i></span>
                            <input type="text" name="city" class="form-control" placeholder="e.g. Kathmandu" value="<?php echo htmlspecialchars($searchCity); ?>">
                        </div>
                    </div>

                    <!-- Property Type -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Property Type</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="">Any Type</option>
                            <option value="Apartment" <?php echo $propertyType === 'Apartment' ? 'selected' : ''; ?>>Apartment</option>
                            <option value="House" <?php echo $propertyType === 'House' ? 'selected' : ''; ?>>House</option>
                            <option value="Flat" <?php echo $propertyType === 'Flat' ? 'selected' : ''; ?>>Flat</option>
                            <option value="Room" <?php echo $propertyType === 'Room' ? 'selected' : ''; ?>>Room</option>
                            <option value="Villa" <?php echo $propertyType === 'Villa' ? 'selected' : ''; ?>>Villa</option>
                        </select>
                    </div>

                    <!-- Price Range -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Price Range (Monthly)</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" name="min_price" class="form-control form-control-sm" placeholder="Min" value="<?php echo $minPrice > 0 ? $minPrice : ''; ?>">
                            </div>
                            <div class="col-6">
                                <input type="number" name="max_price" class="form-control form-control-sm" placeholder="Max" value="<?php echo $maxPrice < 150000 ? $maxPrice : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Bedrooms -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Bedrooms</label>
                        <select name="bedrooms" class="form-select form-select-sm">
                            <option value="">Any Bedrooms</option>
                            <option value="1" <?php echo $bedrooms === 1 ? 'selected' : ''; ?>>1 Bedroom / Room</option>
                            <option value="2" <?php echo $bedrooms === 2 ? 'selected' : ''; ?>>2 Bedrooms</option>
                            <option value="3" <?php echo $bedrooms === 3 ? 'selected' : ''; ?>>3 Bedrooms</option>
                            <option value="4" <?php echo $bedrooms >= 4 ? 'selected' : ''; ?>>4+ Bedrooms</option>
                        </select>
                    </div>

                    <!-- Bathrooms -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Bathrooms</label>
                        <select name="bathrooms" class="form-select form-select-sm">
                            <option value="">Any Bathrooms</option>
                            <option value="1" <?php echo $bathrooms === 1 ? 'selected' : ''; ?>>1+ Bathrooms</option>
                            <option value="2" <?php echo $bathrooms === 2 ? 'selected' : ''; ?>>2+ Bathrooms</option>
                            <option value="3" <?php echo $bathrooms === 3 ? 'selected' : ''; ?>>3+ Bathrooms</option>
                        </select>
                    </div>

                    <!-- Furnishing -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Furnishing</label>
                        <select name="furnishing" class="form-select form-select-sm">
                            <option value="">Any</option>
                            <option value="Furnished" <?php echo $furnishing === 'Furnished' ? 'selected' : ''; ?>>Furnished</option>
                            <option value="Semi-Furnished" <?php echo $furnishing === 'Semi-Furnished' ? 'selected' : ''; ?>>Semi-Furnished</option>
                            <option value="Unfurnished" <?php echo $furnishing === 'Unfurnished' ? 'selected' : ''; ?>>Unfurnished</option>
                        </select>
                    </div>

                    <!-- Minimum Size -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Min Size (Sq. Ft.)</label>
                        <input type="number" name="min_size" class="form-control form-control-sm" placeholder="e.g. 500" value="<?php echo $minSize > 0 ? $minSize : ''; ?>">
                    </div>

                    <hr class="my-3">

                    <!-- Facilities & Amenities Checkboxes -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted mb-2">Required Facilities</label>
                        <div class="form-check form-check-sm mb-1">
                            <input class="form-check-input" type="checkbox" name="has_wifi" value="1" id="fWifi" <?php echo $filterWifi ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="fWifi"><i class="fa-solid fa-wifi text-primary me-1"></i> Wi-Fi Internet</label>
                        </div>
                        <div class="form-check form-check-sm mb-1">
                            <input class="form-check-input" type="checkbox" name="has_parking" value="1" id="fPark" <?php echo $filterParking ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="fPark"><i class="fa-solid fa-square-parking text-primary me-1"></i> Parking Space</label>
                        </div>
                        <div class="form-check form-check-sm mb-1">
                            <input class="form-check-input" type="checkbox" name="has_water" value="1" id="fWater" <?php echo $filterWater ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="fWater"><i class="fa-solid fa-faucet-drip text-primary me-1"></i> 24/7 Water Supply</label>
                        </div>
                        <div class="form-check form-check-sm mb-1">
                            <input class="form-check-input" type="checkbox" name="has_kitchen" value="1" id="fKitch" <?php echo $filterKitchen ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="fKitch"><i class="fa-solid fa-utensils text-primary me-1"></i> Kitchen Space</label>
                        </div>
                        <div class="form-check form-check-sm mb-1">
                            <input class="form-check-input" type="checkbox" name="has_ac" value="1" id="fAc" <?php echo $filterAc ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="fAc"><i class="fa-solid fa-snowflake text-primary me-1"></i> Air Conditioning (AC)</label>
                        </div>
                        <div class="form-check form-check-sm mb-1">
                            <input class="form-check-input" type="checkbox" name="has_security" value="1" id="fSec" <?php echo $filterSecurity ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="fSec"><i class="fa-solid fa-shield-halved text-primary me-1"></i> Security / CCTV</label>
                        </div>
                        <div class="form-check form-check-sm mb-1">
                            <input class="form-check-input" type="checkbox" name="has_balcony" value="1" id="fBalc" <?php echo $filterBalcony ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="fBalc"><i class="fa-solid fa-sun text-primary me-1"></i> Balcony / Terrace</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold rounded-pill shadow-sm py-2">
                        <i class="fa-solid fa-filter me-1"></i> Apply Filters
                    </button>
                </form>
            </div>
        </div>

        <!-- Property Grid -->
        <div class="col-lg-9">
            <?php if (!empty($properties)): ?>
                <div class="row">
                    <?php foreach ($properties as $prop): ?>
                        <?php 
                        $isFav = isPropertyFavorited($pdo, $prop['id'], $user['id'] ?? null);
                        echo renderPropertyCard($prop, true, $isFav); 
                        ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card p-5 text-center border-0 shadow-sm rounded-4">
                    <div class="stat-icon bg-light text-muted mx-auto mb-3" style="width: 70px; height: 70px; font-size: 2rem;">
                        <i class="fa-solid fa-house-chimney-crack"></i>
                    </div>
                    <h4 class="fw-bold">No Properties Found</h4>
                    <p class="text-muted">No rental properties matched your filter criteria. Try expanding your search price range or removing some amenity filters.</p>
                    <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-outline-primary rounded-pill px-4 align-self-center mt-2">
                        Clear Filters
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
