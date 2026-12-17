<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/recommendation-engine.php';

requireAuth();
$pageTitle = "My Profile & Preferences";
$pdo = getDBConnection();
$engine = new RecommendationEngine($pdo);
$userId = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!empty($fullName)) {
        $uStmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
        $uStmt->execute([$fullName, $phone, $userId]);
        $_SESSION['user']['full_name'] = $fullName;
        $_SESSION['user']['phone'] = $phone;
    }

    
    $prefLocation = trim($_POST['preferred_location'] ?? '');
    $minBudget = (float)($_POST['min_budget'] ?? 0);
    $maxBudget = (float)($_POST['max_budget'] ?? 50000);
    $prefType = trim($_POST['preferred_type'] ?? 'Any');
    $prefBeds = (int)($_POST['preferred_bedrooms'] ?? 1);
    $prefBaths = (int)($_POST['preferred_bathrooms'] ?? 1);
    $minSize = (int)($_POST['min_size_sqft'] ?? 0);
    $furnishing = trim($_POST['furnishing'] ?? 'Any');

    
    $wBudget = max(1, min(5, (int)($_POST['weight_budget'] ?? 5)));
    $wLocation = max(1, min(5, (int)($_POST['weight_location'] ?? 5)));
    $wRooms = max(1, min(5, (int)($_POST['weight_rooms'] ?? 4)));
    $wAmenities = max(1, min(5, (int)($_POST['weight_amenities'] ?? 4)));

    
    $reqWifi = !empty($_POST['req_wifi']) ? 1 : 0;
    $reqParking = !empty($_POST['req_parking']) ? 1 : 0;
    $reqWater = !empty($_POST['req_water']) ? 1 : 0;
    $reqKitchen = !empty($_POST['req_kitchen']) ? 1 : 0;
    $reqAc = !empty($_POST['req_ac']) ? 1 : 0;
    $reqSecurity = !empty($_POST['req_security']) ? 1 : 0;
    $reqBalcony = !empty($_POST['req_balcony']) ? 1 : 0;

    
    $chk = $pdo->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
    $chk->execute([$userId]);
    if ($chk->fetch()) {
        $pStmt = $pdo->prepare("
            UPDATE user_preferences SET
                preferred_location = ?, min_budget = ?, max_budget = ?, preferred_type = ?,
                preferred_bedrooms = ?, preferred_bathrooms = ?, min_size_sqft = ?, furnishing = ?,
                weight_budget = ?, weight_location = ?, weight_rooms = ?, weight_amenities = ?,
                req_wifi = ?, req_parking = ?, req_water = ?, req_kitchen = ?, req_ac = ?, req_security = ?, req_balcony = ?
            WHERE user_id = ?
        ");
        $pStmt->execute([
            $prefLocation, $minBudget, $maxBudget, $prefType,
            $prefBeds, $prefBaths, $minSize, $furnishing,
            $wBudget, $wLocation, $wRooms, $wAmenities,
            $reqWifi, $reqParking, $reqWater, $reqKitchen, $reqAc, $reqSecurity, $reqBalcony,
            $userId
        ]);
    } else {
        $pStmt = $pdo->prepare("
            INSERT INTO user_preferences (
                user_id, preferred_location, min_budget, max_budget, preferred_type,
                preferred_bedrooms, preferred_bathrooms, min_size_sqft, furnishing,
                weight_budget, weight_location, weight_rooms, weight_amenities,
                req_wifi, req_parking, req_water, req_kitchen, req_ac, req_security, req_balcony
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $pStmt->execute([
            $userId, $prefLocation, $minBudget, $maxBudget, $prefType,
            $prefBeds, $prefBaths, $minSize, $furnishing,
            $wBudget, $wLocation, $wRooms, $wAmenities,
            $reqWifi, $reqParking, $reqWater, $reqKitchen, $reqAc, $reqSecurity, $reqBalcony
        ]);
    }

    setFlash('success', 'Profile and recommendation preferences updated! Fresh matches calculated.');
    header("Location: " . BASE_URL . "/profile.php");
    exit;
}

$uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$uStmt->execute([$userId]);
$user = $uStmt->fetch();

$prefs = $engine->getUserPreferences($userId);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Sidebar Navigation / User summary -->
        <div class="col-lg-4">
            <div class="card p-4 rounded-4 border shadow-sm bg-white mb-4 text-center">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary mx-auto mb-3 d-flex align-items-center justify-content-center fw-bold fs-2" style="width: 80px; height: 80px;">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                <p class="text-muted small mb-2"><?php echo htmlspecialchars($user['email']); ?></p>
                <span class="badge bg-primary rounded-pill px-3 py-1 text-uppercase" style="font-size: 0.75rem;"><?php echo htmlspecialchars($user['role']); ?></span>

                <hr class="my-3">

                <div class="d-grid gap-2">
                    <a href="<?php echo BASE_URL; ?>/recommendations.php" class="btn btn-outline-primary btn-sm rounded-pill fw-bold">
                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> View My AI Matches
                    </a>
                    <a href="<?php echo BASE_URL; ?>/favorites.php" class="btn btn-outline-danger btn-sm rounded-pill fw-bold">
                        <i class="fa-solid fa-heart me-1"></i> My Saved Wishlist
                    </a>
                    <a href="<?php echo BASE_URL; ?>/my-enquiries.php" class="btn btn-outline-secondary btn-sm rounded-pill fw-bold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Enquiry History
                    </a>
                </div>
            </div>

            <!-- Algorithm Explanation Card -->
            <div class="card p-4 rounded-4 border bg-light">
                <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-circle-question text-info me-1"></i> How Preferences Work</h6>
                <p class="small text-muted mb-0">
                    The values you configure here define your target search profile. Every property in the database is automatically scored against these settings using weighted utility analysis and vector similarity.
                </p>
            </div>
        </div>

        <!-- Main Form Column -->
        <div class="col-lg-8">
            <div class="card p-4 p-md-5 rounded-4 border shadow-sm bg-white">
                <h4 class="fw-extrabold text-dark mb-1">Recommendation Preferences & Profile</h4>
                <p class="text-muted small mb-4">Customize your rental criteria to get accurate compatibility scores (e.g. 95% Match).</p>

                <form method="POST">
                    <!-- Personal Info -->
                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-user me-2"></i> Account Details</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+977 98XXXXXXXX">
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Target Location & Budget -->
                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-location-crosshairs me-2"></i> Target Location & Budget</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Preferred Location / City / Neighborhood</label>
                            <input type="text" name="preferred_location" class="form-control" placeholder="e.g. Kathmandu, Baneshwor, Pulchowk" value="<?php echo htmlspecialchars($prefs['preferred_location'] ?? ''); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted">Min Budget</label>
                            <input type="number" name="min_budget" class="form-control" value="<?php echo (float)($prefs['min_budget'] ?? 5000); ?>" step="500">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted">Max Budget</label>
                            <input type="number" name="max_budget" class="form-control" value="<?php echo (float)($prefs['max_budget'] ?? 35000); ?>" step="500">
                        </div>
                    </div>

                    <!-- Layout & Type Specifications -->
                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-house-chimney me-2"></i> House Layout & Type</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Preferred House Type</label>
                            <select name="preferred_type" class="form-select">
                                <option value="Any" <?php echo ($prefs['preferred_type'] ?? '') === 'Any' ? 'selected' : ''; ?>>Any Type</option>
                                <option value="Apartment" <?php echo ($prefs['preferred_type'] ?? '') === 'Apartment' ? 'selected' : ''; ?>>Apartment</option>
                                <option value="House" <?php echo ($prefs['preferred_type'] ?? '') === 'House' ? 'selected' : ''; ?>>Independent House</option>
                                <option value="Flat" <?php echo ($prefs['preferred_type'] ?? '') === 'Flat' ? 'selected' : ''; ?>>Flat</option>
                                <option value="Room" <?php echo ($prefs['preferred_type'] ?? '') === 'Room' ? 'selected' : ''; ?>>Single / Shared Room</option>
                                <option value="Villa" <?php echo ($prefs['preferred_type'] ?? '') === 'Villa' ? 'selected' : ''; ?>>Villa</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Required Bedrooms</label>
                            <select name="preferred_bedrooms" class="form-select">
                                <option value="1" <?php echo ($prefs['preferred_bedrooms'] ?? 1) == 1 ? 'selected' : ''; ?>>1 Bedroom / Room</option>
                                <option value="2" <?php echo ($prefs['preferred_bedrooms'] ?? 1) == 2 ? 'selected' : ''; ?>>2 Bedrooms (2 BHK)</option>
                                <option value="3" <?php echo ($prefs['preferred_bedrooms'] ?? 1) == 3 ? 'selected' : ''; ?>>3 Bedrooms (3 BHK)</option>
                                <option value="4" <?php echo ($prefs['preferred_bedrooms'] ?? 1) >= 4 ? 'selected' : ''; ?>>4+ Bedrooms</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Preferred Furnishing</label>
                            <select name="furnishing" class="form-select">
                                <option value="Any" <?php echo ($prefs['furnishing'] ?? '') === 'Any' ? 'selected' : ''; ?>>Any Furnishing</option>
                                <option value="Furnished" <?php echo ($prefs['furnishing'] ?? '') === 'Furnished' ? 'selected' : ''; ?>>Fully Furnished</option>
                                <option value="Semi-Furnished" <?php echo ($prefs['furnishing'] ?? '') === 'Semi-Furnished' ? 'selected' : ''; ?>>Semi-Furnished</option>
                                <option value="Unfurnished" <?php echo ($prefs['furnishing'] ?? '') === 'Unfurnished' ? 'selected' : ''; ?>>Unfurnished</option>
                            </select>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Essential Facilities Checklist -->
                    <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-list-check me-2"></i> Essential Facilities Needed</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-md-4">
                            <div class="form-check p-3 border rounded-3 bg-light">
                                <input class="form-check-input" type="checkbox" name="req_wifi" value="1" id="pWifi" <?php echo !empty($prefs['req_wifi']) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold small" for="pWifi"><i class="fa-solid fa-wifi text-primary me-1"></i> Wi-Fi Internet</label>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="form-check p-3 border rounded-3 bg-light">
                                <input class="form-check-input" type="checkbox" name="req_parking" value="1" id="pPark" <?php echo !empty($prefs['req_parking']) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold small" for="pPark"><i class="fa-solid fa-square-parking text-primary me-1"></i> Parking Space</label>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="form-check p-3 border rounded-3 bg-light">
                                <input class="form-check-input" type="checkbox" name="req_water" value="1" id="pWater" <?php echo !empty($prefs['req_water']) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold small" for="pWater"><i class="fa-solid fa-faucet-drip text-primary me-1"></i> 24/7 Water Supply</label>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="form-check p-3 border rounded-3 bg-light">
                                <input class="form-check-input" type="checkbox" name="req_kitchen" value="1" id="pKitch" <?php echo !empty($prefs['req_kitchen']) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold small" for="pKitch"><i class="fa-solid fa-utensils text-primary me-1"></i> Kitchen Space</label>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="form-check p-3 border rounded-3 bg-light">
                                <input class="form-check-input" type="checkbox" name="req_ac" value="1" id="pAc" <?php echo !empty($prefs['req_ac']) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold small" for="pAc"><i class="fa-solid fa-snowflake text-primary me-1"></i> Air Conditioning</label>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="form-check p-3 border rounded-3 bg-light">
                                <input class="form-check-input" type="checkbox" name="req_security" value="1" id="pSec" <?php echo !empty($prefs['req_security']) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold small" for="pSec"><i class="fa-solid fa-shield-halved text-primary me-1"></i> Security / Guard</label>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Multi-Criteria Weights (1 - 5) -->
                    <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-scale-balanced me-2"></i> Algorithm Priority Weights (1 - 5)</h6>
                    <p class="small text-muted mb-3">Adjust how heavily each factor impacts your compatibility scores:</p>
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-bold">Budget Weight: <span class="text-primary fw-bold" id="lblBudget"><?php echo (int)($prefs['weight_budget'] ?? 5); ?></span>/5</label>
                            <input type="range" class="form-range" name="weight_budget" min="1" max="5" value="<?php echo (int)($prefs['weight_budget'] ?? 5); ?>" oninput="document.getElementById('lblBudget').innerText = this.value;">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-bold">Location Weight: <span class="text-primary fw-bold" id="lblLoc"><?php echo (int)($prefs['weight_location'] ?? 5); ?></span>/5</label>
                            <input type="range" class="form-range" name="weight_location" min="1" max="5" value="<?php echo (int)($prefs['weight_location'] ?? 5); ?>" oninput="document.getElementById('lblLoc').innerText = this.value;">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-bold">Rooms Weight: <span class="text-primary fw-bold" id="lblRooms"><?php echo (int)($prefs['weight_rooms'] ?? 4); ?></span>/5</label>
                            <input type="range" class="form-range" name="weight_rooms" min="1" max="5" value="<?php echo (int)($prefs['weight_rooms'] ?? 4); ?>" oninput="document.getElementById('lblRooms').innerText = this.value;">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-bold">Amenities Weight: <span class="text-primary fw-bold" id="lblAmenities"><?php echo (int)($prefs['weight_amenities'] ?? 4); ?></span>/5</label>
                            <input type="range" class="form-range" name="weight_amenities" min="1" max="5" value="<?php echo (int)($prefs['weight_amenities'] ?? 4); ?>" oninput="document.getElementById('lblAmenities').innerText = this.value;">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow-sm">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Save Preferences & Calculate Matches
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
