<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireRole(['owner', 'admin']);
$pageTitle = "Edit Property Listing";
$pdo = getDBConnection();
$ownerId = getCurrentUserId();
$propertyId = (int)($_GET['id'] ?? 0);

if (!$propertyId) {
    header("Location: " . BASE_URL . "/owner/my-properties.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
$stmt->execute([$propertyId]);
$prop = $stmt->fetch();

if (!$prop || ($prop['owner_id'] != $ownerId && getUserRole() !== 'admin')) {
    setFlash('danger', 'Property not found or unauthorized.');
    header("Location: " . BASE_URL . "/owner/my-properties.php");
    exit;
}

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
    $status = trim($_POST['status'] ?? 'available');
    $featuredImg = trim($_POST['featured_image'] ?? $prop['featured_image']);

    
    $hasWifi = !empty($_POST['has_wifi']) ? 1 : 0;
    $hasParking = !empty($_POST['has_parking']) ? 1 : 0;
    $hasWater = !empty($_POST['has_water_supply']) ? 1 : 0;
    $hasKitchen = !empty($_POST['has_kitchen']) ? 1 : 0;
    $hasAc = !empty($_POST['has_ac']) ? 1 : 0;
    $hasSecurity = !empty($_POST['has_security']) ? 1 : 0;
    $hasBalcony = !empty($_POST['has_balcony']) ? 1 : 0;
    $hasBackup = !empty($_POST['has_power_backup']) ? 1 : 0;
    $hasGym = !empty($_POST['has_gym']) ? 1 : 0;

    if (empty($title) || empty($description) || $rentPrice <= 0 || empty($city) || empty($address)) {
        $error = "Please fill in all mandatory fields.";
    } else {
        try {
            $upd = $pdo->prepare("
                UPDATE properties SET
                    title = ?, description = ?, property_type = ?, rent_price = ?, security_deposit = ?,
                    city = ?, address = ?, bedrooms = ?, bathrooms = ?, size_sqft = ?, furnishing = ?,
                    floor_level = ?, featured_image = ?, has_wifi = ?, has_parking = ?, has_water_supply = ?,
                    has_kitchen = ?, has_ac = ?, has_security = ?, has_balcony = ?, has_power_backup = ?,
                    has_gym = ?, status = ?
                WHERE id = ?
            ");
            $upd->execute([
                $title, $description, $propertyType, $rentPrice, $deposit,
                $city, $address, $bedrooms, $bathrooms, $size, $furnishing,
                $floorLevel, $featuredImg, $hasWifi, $hasParking, $hasWater,
                $hasKitchen, $hasAc, $hasSecurity, $hasBalcony, $hasBackup,
                $hasGym, $status, $propertyId
            ]);

            setFlash('success', 'Property listing updated successfully!');
            header("Location: " . BASE_URL . "/owner/my-properties.php");
            exit;
        } catch (Exception $e) {
            $error = "Failed to update listing: " . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">Edit Property Listing</h2>
            <p class="text-muted small mb-0">Update listing details, pricing, facilities, or availability status.</p>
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
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-primary mb-0"><i class="fa-solid fa-house-chimney me-2"></i> Property Information</h5>
                <div class="d-flex align-items-center gap-2">
                    <label class="small fw-bold text-muted">Availability Status:</label>
                    <select name="status" class="form-select form-select-sm w-auto">
                        <option value="available" <?php echo $prop['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="rented" <?php echo $prop['status'] === 'rented' ? 'selected' : ''; ?>>Rented</option>
                        <option value="inactive" <?php echo $prop['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive / Hidden</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label class="form-label small fw-bold text-muted">Listing Title *</label>
                    <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($prop['title']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted">Property Type *</label>
                    <select name="property_type" class="form-select" required>
                        <option value="Apartment" <?php echo $prop['property_type'] === 'Apartment' ? 'selected' : ''; ?>>Apartment</option>
                        <option value="House" <?php echo $prop['property_type'] === 'House' ? 'selected' : ''; ?>>Independent House</option>
                        <option value="Flat" <?php echo $prop['property_type'] === 'Flat' ? 'selected' : ''; ?>>Flat</option>
                        <option value="Room" <?php echo $prop['property_type'] === 'Room' ? 'selected' : ''; ?>>Single / Double Room</option>
                        <option value="Studio" <?php echo $prop['property_type'] === 'Studio' ? 'selected' : ''; ?>>Studio Apartment</option>
                        <option value="Villa" <?php echo $prop['property_type'] === 'Villa' ? 'selected' : ''; ?>>Villa</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold text-muted">Detailed Description *</label>
                    <textarea name="description" rows="4" class="form-control" required><?php echo htmlspecialchars($prop['description']); ?></textarea>
                </div>
            </div>

            <hr class="my-4">

            <!-- Pricing & Location -->
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-wallet me-2"></i> Rental Pricing & Location</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Monthly Rent (Rs.) *</label>
                    <input type="number" name="rent_price" class="form-control" value="<?php echo (float)$prop['rent_price']; ?>" step="500" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Security Deposit (Rs.)</label>
                    <input type="number" name="security_deposit" class="form-control" value="<?php echo (float)$prop['security_deposit']; ?>" step="500">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">City / District *</label>
                    <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($prop['city']); ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Street Address *</label>
                    <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($prop['address']); ?>" required>
                </div>
            </div>

            <hr class="my-4">

            <!-- Layout Specs -->
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-ruler-combined me-2"></i> Layout Specifications</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Bedrooms</label>
                    <select name="bedrooms" class="form-select">
                        <option value="1" <?php echo $prop['bedrooms'] == 1 ? 'selected' : ''; ?>>1 Bedroom</option>
                        <option value="2" <?php echo $prop['bedrooms'] == 2 ? 'selected' : ''; ?>>2 Bedrooms</option>
                        <option value="3" <?php echo $prop['bedrooms'] == 3 ? 'selected' : ''; ?>>3 Bedrooms</option>
                        <option value="4" <?php echo $prop['bedrooms'] >= 4 ? 'selected' : ''; ?>>4+ Bedrooms</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Bathrooms</label>
                    <select name="bathrooms" class="form-select">
                        <option value="1" <?php echo $prop['bathrooms'] == 1 ? 'selected' : ''; ?>>1 Bathroom</option>
                        <option value="2" <?php echo $prop['bathrooms'] == 2 ? 'selected' : ''; ?>>2 Bathrooms</option>
                        <option value="3" <?php echo $prop['bathrooms'] == 3 ? 'selected' : ''; ?>>3 Bathrooms</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Area Size (Sq. Ft.)</label>
                    <input type="number" name="size_sqft" class="form-control" value="<?php echo (int)$prop['size_sqft']; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Furnishing</label>
                    <select name="furnishing" class="form-select">
                        <option value="Unfurnished" <?php echo $prop['furnishing'] === 'Unfurnished' ? 'selected' : ''; ?>>Unfurnished</option>
                        <option value="Semi-Furnished" <?php echo $prop['furnishing'] === 'Semi-Furnished' ? 'selected' : ''; ?>>Semi-Furnished</option>
                        <option value="Furnished" <?php echo $prop['furnishing'] === 'Furnished' ? 'selected' : ''; ?>>Fully Furnished</option>
                    </select>
                </div>
            </div>

            <hr class="my-4">

            <!-- Facilities Checkboxes -->
            <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-list-check me-2"></i> Facilities & Amenities</h5>
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_wifi" value="1" id="eWifi" <?php echo !empty($prop['has_wifi']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="eWifi"><i class="fa-solid fa-wifi text-primary me-1"></i> Wi-Fi Internet</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_parking" value="1" id="ePark" <?php echo !empty($prop['has_parking']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="ePark"><i class="fa-solid fa-square-parking text-primary me-1"></i> Parking Space</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_water_supply" value="1" id="eWater" <?php echo !empty($prop['has_water_supply']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="eWater"><i class="fa-solid fa-faucet-drip text-primary me-1"></i> 24/7 Water Supply</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_kitchen" value="1" id="eKitch" <?php echo !empty($prop['has_kitchen']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="eKitch"><i class="fa-solid fa-utensils text-primary me-1"></i> Modular Kitchen</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_ac" value="1" id="eAc" <?php echo !empty($prop['has_ac']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="eAc"><i class="fa-solid fa-snowflake text-primary me-1"></i> Air Conditioning</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_security" value="1" id="eSec" <?php echo !empty($prop['has_security']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="eSec"><i class="fa-solid fa-shield-halved text-primary me-1"></i> Security / Guard</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_balcony" value="1" id="eBalc" <?php echo !empty($prop['has_balcony']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="eBalc"><i class="fa-solid fa-sun text-primary me-1"></i> Balcony / Terrace</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_power_backup" value="1" id="eBack" <?php echo !empty($prop['has_power_backup']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="eBack"><i class="fa-solid fa-bolt text-primary me-1"></i> Power Backup</label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input" type="checkbox" name="has_gym" value="1" id="eGym" <?php echo !empty($prop['has_gym']) ? 'checked' : ''; ?>>
                        <label class="form-check-label small fw-bold" for="eGym"><i class="fa-solid fa-dumbbell text-primary me-1"></i> Gym Facility</label>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Photo URL -->
            <div class="mb-4">
                <label class="form-label small fw-bold text-muted">Featured Main Image URL</label>
                <input type="url" name="featured_image" class="form-control" value="<?php echo htmlspecialchars($prop['featured_image']); ?>" required>
            </div>

            <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow-sm">
                <i class="fa-solid fa-floppy-disk me-2"></i> Save Changes
            </button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
