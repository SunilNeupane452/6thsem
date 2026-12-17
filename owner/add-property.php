<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['owner', 'admin']);
$pageTitle = "Add New Property Listing";
$pdo = getDBConnection();
$ownerId = getCurrentUserId();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $propertyType = trim($_POST['property_type'] ?? 'Apartment');
    $rentPrice = (float)($_POST['rent_price'] ?? 0);
    $deposit = (float)($_POST['security_deposit'] ?? 0);
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $bedrooms = (int)($_POST['bedrooms'] ?? 1);
    $bathrooms = (int)($_POST['bathrooms'] ?? 1);
    $size = (int)($_POST['size_sqft'] ?? 400);
    $furnishing = trim($_POST['furnishing'] ?? 'Unfurnished');
    $floorLevel = trim($_POST['floor_level'] ?? '1st Floor');
    $featuredImg = trim($_POST['featured_image'] ?? '');
    $galleryUrls = trim($_POST['gallery_images'] ?? '');

    
    $hasWifi = !empty($_POST['has_wifi']) ? 1 : 0;
    $hasParking = !empty($_POST['has_parking']) ? 1 : 0;
    $hasWater = !empty($_POST['has_water_supply']) ? 1 : 0;
    $hasKitchen = !empty($_POST['has_kitchen']) ? 1 : 0;
    $hasAc = !empty($_POST['has_ac']) ? 1 : 0;
    $hasSecurity = !empty($_POST['has_security']) ? 1 : 0;
    $hasBalcony = !empty($_POST['has_balcony']) ? 1 : 0;
    $hasBackup = !empty($_POST['has_power_backup']) ? 1 : 0;
    $hasGym = !empty($_POST['has_gym']) ? 1 : 0;

    
    if (empty($featuredImg)) {
        $featuredImg = 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=1000&q=80';
    }

    if (empty($title) || empty($description) || $rentPrice <= 0 || empty($city) || empty($address)) {
        $error = "Please fill in all mandatory fields (Title, Description, Rent, City, Address).";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO properties (
                    owner_id, title, description, property_type, rent_price, security_deposit,
                    city, address, bedrooms, bathrooms, size_sqft, furnishing, floor_level,
                    featured_image, has_wifi, has_parking, has_water_supply, has_kitchen,
                    has_ac, has_security, has_balcony, has_power_backup, has_gym,
                    status, approval_status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    'available', 'approved'
                )
            ");
            $stmt->execute([
                $ownerId, $title, $description, $propertyType, $rentPrice, $deposit,
                $city, $address, $bedrooms, $bathrooms, $size, $furnishing, $floorLevel,
                $featuredImg, $hasWifi, $hasParking, $hasWater, $hasKitchen,
                $hasAc, $hasSecurity, $hasBalcony, $hasBackup, $hasGym
            ]);
            $propertyId = $pdo->lastInsertId();

            
            if (!empty($galleryUrls)) {
                $urls = explode(',', $galleryUrls);
                $imgStmt = $pdo->prepare("INSERT INTO property_images (property_id, image_path) VALUES (?, ?)");
                foreach ($urls as $url) {
                    $u = trim($url);
                    if (!empty($u)) {
                        $imgStmt->execute([$propertyId, $u]);
                    }
                }
            }

            setFlash('success', 'Your rental property listing has been added successfully!');
            header("Location: " . BASE_URL . "/owner/my-properties.php");
            exit;
        } catch (Exception $e) {
            $error = "Failed to save listing: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">Add New Rental Property</h2>
            <p class="text-muted small mb-0">Provide complete and accurate details to help our matching engine recommend your property to suitable tenants.</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/owner/my-properties.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Listings
        </a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger p-3 rounded-3 small mb-4">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="card p-4 p-md-5 rounded-4 border shadow-sm bg-white">
        <form method="POST">
            <!-- Basic Overview -->
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-house-chimney me-2"></i> 1. Basic Property Information</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label class="form-label small fw-bold text-muted">Listing Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Modern 2BHK Flat with Balcony in Baneshwor" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted">Property Type *</label>
                    <select name="property_type" class="form-select" required>
                        <option value="Apartment">Apartment</option>
                        <option value="House">Independent House</option>
                        <option value="Flat">Flat</option>
                        <option value="Room">Single / Double Room</option>
                        <option value="Studio">Studio Apartment</option>
                        <option value="Villa">Villa</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold text-muted">Detailed Description *</label>
                    <textarea name="description" rows="4" class="form-control" placeholder="Describe the layout, sunlight, water facility, proximity to schools or public transport..." required></textarea>
                </div>
            </div>

            <hr class="my-4">

            <!-- Pricing & Location -->
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-wallet me-2"></i> 2. Rental Pricing & Location</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Monthly Rent (Rs.) *</label>
                    <input type="number" name="rent_price" class="form-control" placeholder="e.g. 25000" step="500" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Security Deposit (Rs.)</label>
                    <input type="number" name="security_deposit" class="form-control" placeholder="e.g. 25000" step="500">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">City / District *</label>
                    <input type="text" name="city" class="form-control" placeholder="e.g. Kathmandu, Lalitpur" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Street Address *</label>
                    <input type="text" name="address" class="form-control" placeholder="e.g. New Baneshwor, Ward 10" required>
                </div>
            </div>

            <hr class="my-4">

            <!-- Specs & Layout -->
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-ruler-combined me-2"></i> 3. Layout & Specifications</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Bedrooms</label>
                    <select name="bedrooms" class="form-select">
                        <option value="1">1 Bedroom / Room</option>
                        <option value="2">2 Bedrooms</option>
                        <option value="3">3 Bedrooms</option>
                        <option value="4">4+ Bedrooms</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Bathrooms</label>
                    <select name="bathrooms" class="form-select">
                        <option value="1">1 Bathroom</option>
                        <option value="2">2 Bathrooms</option>
                        <option value="3">3 Bathrooms</option>
                        <option value="4">4+ Bathrooms</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Area Size (Sq. Ft.)</label>
                    <input type="number" name="size_sqft" class="form-control" placeholder="e.g. 850" value="650">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Furnishing</label>
                    <select name="furnishing" class="form-select">
                        <option value="Unfurnished">Unfurnished</option>
                        <option value="Semi-Furnished">Semi-Furnished</option>
                        <option value="Furnished">Fully Furnished</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted">Floor Level</label>
                    <input type="text" name="floor_level" class="form-control" placeholder="e.g. 2nd Floor, Ground Floor">
                </div>
            </div>

            <hr class="my-4">

            <!-- Facilities & Amenities Checkboxes -->
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-list-check me-2"></i> 4. Available Facilities & Amenities</h5>
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_wifi" value="1" id="aWifi" checked>
                        <label class="form-check-label small fw-bold" for="aWifi"><i class="fa-solid fa-wifi text-primary me-1"></i> Wi-Fi Internet</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_parking" value="1" id="aPark" checked>
                        <label class="form-check-label small fw-bold" for="aPark"><i class="fa-solid fa-square-parking text-primary me-1"></i> Parking Space</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_water_supply" value="1" id="aWater" checked>
                        <label class="form-check-label small fw-bold" for="aWater"><i class="fa-solid fa-faucet-drip text-primary me-1"></i> 24/7 Water Supply</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_kitchen" value="1" id="aKitch" checked>
                        <label class="form-check-label small fw-bold" for="aKitch"><i class="fa-solid fa-utensils text-primary me-1"></i> Modular Kitchen</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_ac" value="1" id="aAc">
                        <label class="form-check-label small fw-bold" for="aAc"><i class="fa-solid fa-snowflake text-primary me-1"></i> Air Conditioning (AC)</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_security" value="1" id="aSec">
                        <label class="form-check-label small fw-bold" for="aSec"><i class="fa-solid fa-shield-halved text-primary me-1"></i> Security / Guard</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_balcony" value="1" id="aBalc">
                        <label class="form-check-label small fw-bold" for="aBalc"><i class="fa-solid fa-sun text-primary me-1"></i> Balcony / Terrace</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_power_backup" value="1" id="aBack">
                        <label class="form-check-label small fw-bold" for="aBack"><i class="fa-solid fa-bolt text-primary me-1"></i> Power Backup / Inverter</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_gym" value="1" id="aGym">
                        <label class="form-check-label small fw-bold" for="aGym"><i class="fa-solid fa-dumbbell text-primary me-1"></i> Gym Facility</label>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Photos -->
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-images me-2"></i> 5. Property Photos & Gallery</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-bold text-muted">Featured Main Image URL</label>
                    <input type="url" name="featured_image" class="form-control" placeholder="https://images.unsplash.com/..." value="https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80">
                    <small class="text-muted">Direct image URL (e.g. Unsplash or hosted photo)</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold text-muted">Additional Gallery Image URLs (Comma-separated)</label>
                    <input type="text" name="gallery_images" class="form-control" placeholder="https://..., https://...">
                    <small class="text-muted">Separate multiple image links with commas</small>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow-sm">
                <i class="fa-solid fa-cloud-arrow-up me-2"></i> Publish Rental Listing
            </button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
