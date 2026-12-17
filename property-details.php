<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/recommendation-engine.php';

$propertyId = (int)($_GET['id'] ?? 0);
if (!$propertyId) {
    header("Location: " . BASE_URL . "/browse.php");
    exit;
}

$pdo = getDBConnection();
$engine = new RecommendationEngine($pdo);
$user = getCurrentUser();

$pdo->prepare("UPDATE properties SET views_count = views_count + 1 WHERE id = ?")->execute([$propertyId]);

$stmt = $pdo->prepare("
    SELECT p.*, 
           u.id as owner_id, u.full_name as owner_name, u.email as owner_email, u.phone as owner_phone, u.avatar as owner_avatar,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM properties p
    JOIN users u ON p.owner_id = u.id
    LEFT JOIN reviews r ON p.id = r.property_id AND r.status = 'approved'
    WHERE p.id = ? AND p.status != 'inactive'
    GROUP BY p.id
");
$stmt->execute([$propertyId]);
$property = $stmt->fetch();

if (!$property) {
    die("Property not found or is currently inactive. <a href='" . BASE_URL . "/browse.php'>Go back</a>");
}

$pageTitle = $property['title'];

$imgStmt = $pdo->prepare("SELECT image_path FROM property_images WHERE property_id = ?");
$imgStmt->execute([$propertyId]);
$galleryImages = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

array_unshift($galleryImages, $property['featured_image']);
$galleryImages = array_unique($galleryImages);

$revStmt = $pdo->prepare("
    SELECT r.*, u.full_name as reviewer_name, u.avatar as reviewer_avatar
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.property_id = ? AND r.status = 'approved'
    ORDER BY r.created_at DESC
");
$revStmt->execute([$propertyId]);
$reviews = $revStmt->fetchAll();

$prefs = $engine->getUserPreferences($user['id'] ?? null);
$matchData = $engine->calculateWeightedMatch($prefs, $property);
$matchScore = round($matchData['score']);
$matchBadge = $engine->getMatchBadge($matchScore);
$isFav = isPropertyFavorited($pdo, $propertyId, $user['id'] ?? null);

$simStmt = $pdo->prepare("
    SELECT p.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count
    FROM properties p
    LEFT JOIN reviews r ON p.id = r.property_id AND r.status = 'approved'
    WHERE p.id != ? AND p.city = ? AND p.status = 'available' AND p.approval_status = 'approved'
    GROUP BY p.id
    LIMIT 3
");
$simStmt->execute([$propertyId, $property['city']]);
$similarProps = $simStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <!-- Top Details Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start mb-3 gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-primary px-3 py-2 rounded-pill"><i class="fa-solid fa-building me-1"></i> <?php echo htmlspecialchars($property['property_type']); ?></span>
                <span class="badge <?php echo $matchBadge['class']; ?> px-3 py-2 rounded-pill shadow-sm">
                    <i class="<?php echo $matchBadge['icon']; ?> me-1"></i> <?php echo $matchScore; ?>% Match with your preferences
                </span>
                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                    <i class="fa-solid fa-eye me-1"></i> <?php echo (int)$property['views_count']; ?> views
                </span>
            </div>
            <h2 class="fw-extrabold text-dark mb-1"><?php echo htmlspecialchars($property['title']); ?></h2>
            <p class="text-muted mb-0"><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($property['address']); ?>, <?php echo htmlspecialchars($property['city']); ?></p>
        </div>

        <div class="text-md-end">
            <h2 class="text-primary fw-extrabold mb-1"><?php echo formatPrice($property['rent_price']); ?><small class="text-muted fs-6 fw-normal">/month</small></h2>
            <?php if ($property['security_deposit'] > 0): ?>
                <span class="text-muted small d-block">Deposit: <?php echo formatPrice($property['security_deposit']); ?></span>
            <?php endif; ?>
            <div class="d-flex gap-2 justify-content-md-end mt-2">
                <button class="btn btn-outline-danger btn-sm rounded-pill px-3 <?php echo $isFav ? 'active' : ''; ?>" onclick="toggleFavorite(<?php echo $propertyId; ?>, this)">
                    <i class="<?php echo $isFav ? 'fa-solid fa-heart' : 'fa-regular fa-heart'; ?> me-1"></i> Save to Favorites
                </button>
            </div>
        </div>
    </div>

    <!-- Image Carousel Gallery -->
    <div class="card border-0 rounded-4 overflow-hidden shadow-sm mb-4">
        <div id="propertyGalleryCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-indicators">
                <?php foreach ($galleryImages as $index => $img): ?>
                    <button type="button" data-bs-target="#propertyGalleryCarousel" data-bs-slide-to="<?php echo $index; ?>" class="<?php echo $index === 0 ? 'active' : ''; ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="carousel-inner" style="max-height: 480px; background: #0f172a;">
                <?php foreach ($galleryImages as $index => $img): ?>
                    <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                        <img src="<?php echo htmlspecialchars($img); ?>" class="d-block w-100 object-fit-cover" style="height: 480px;" alt="Property Image" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=1200&q=80'">
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($galleryImages) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#propertyGalleryCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#propertyGalleryCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Main Content Column -->
        <div class="col-lg-8">
            <!-- Key Property Specs Bar -->
            <div class="card p-3 rounded-4 border shadow-sm mb-4 bg-white">
                <div class="row g-3 text-center">
                    <div class="col-6 col-md-3 border-end">
                        <small class="text-muted d-block">Bedrooms</small>
                        <span class="fw-bold text-dark fs-5"><i class="fa-solid fa-bed text-primary me-1"></i> <?php echo (int)$property['bedrooms']; ?> Beds</span>
                    </div>
                    <div class="col-6 col-md-3 border-end">
                        <small class="text-muted d-block">Bathrooms</small>
                        <span class="fw-bold text-dark fs-5"><i class="fa-solid fa-bath text-primary me-1"></i> <?php echo (int)$property['bathrooms']; ?> Baths</span>
                    </div>
                    <div class="col-6 col-md-3 border-end">
                        <small class="text-muted d-block">House Size</small>
                        <span class="fw-bold text-dark fs-5"><i class="fa-solid fa-vector-square text-primary me-1"></i> <?php echo (int)$property['size_sqft']; ?> sqft</span>
                    </div>
                    <div class="col-6 col-md-3">
                        <small class="text-muted d-block">Furnishing</small>
                        <span class="fw-bold text-dark fs-5"><i class="fa-solid fa-couch text-primary me-1"></i> <?php echo htmlspecialchars($property['furnishing']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="card p-4 rounded-4 border shadow-sm mb-4 bg-white">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-circle-info text-primary me-2"></i> About This Property</h5>
                <p class="text-secondary" style="line-height: 1.8; white-space: pre-line;">
                    <?php echo htmlspecialchars($property['description']); ?>
                </p>

                <div class="row g-2 mt-3 pt-3 border-top small text-muted">
                    <div class="col-sm-6"><strong>Floor Level:</strong> <?php echo htmlspecialchars($property['floor_level'] ?? 'Not specified'); ?></div>
                    <div class="col-sm-6"><strong>Listed On:</strong> <?php echo date('M d, Y', strtotime($property['created_at'])); ?></div>
                    <div class="col-sm-6"><strong>Availability:</strong> <span class="badge bg-success"><?php echo ucfirst($property['status']); ?></span></div>
                </div>
            </div>

            <!-- Available Amenities & Facilities -->
            <div class="card p-4 rounded-4 border shadow-sm mb-4 bg-white">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-list-check text-primary me-2"></i> Available Amenities & Facilities</h5>
                <div class="row g-3">
                    <?php
                    $amenities = [
                        ['key' => 'has_wifi', 'label' => 'High-Speed Wi-Fi', 'icon' => 'fa-wifi'],
                        ['key' => 'has_parking', 'label' => 'Dedicated Parking', 'icon' => 'fa-square-parking'],
                        ['key' => 'has_water_supply', 'label' => '24/7 Water Supply', 'icon' => 'fa-faucet-drip'],
                        ['key' => 'has_kitchen', 'label' => 'Modular Kitchen', 'icon' => 'fa-utensils'],
                        ['key' => 'has_ac', 'label' => 'Air Conditioning (AC)', 'icon' => 'fa-snowflake'],
                        ['key' => 'has_security', 'label' => 'Security / CCTV Guard', 'icon' => 'fa-shield-halved'],
                        ['key' => 'has_balcony', 'label' => 'Balcony / Terrace', 'icon' => 'fa-sun'],
                        ['key' => 'has_power_backup', 'label' => 'Power Backup / Inverter', 'icon' => 'fa-bolt'],
                        ['key' => 'has_gym', 'label' => 'Fitness Gym Access', 'icon' => 'fa-dumbbell']
                    ];

                    foreach ($amenities as $item):
                        $has = !empty($property[$item['key']]);
                    ?>
                        <div class="col-sm-6 col-md-4">
                            <div class="p-2 px-3 rounded-3 border d-flex align-items-center gap-2 <?php echo $has ? 'bg-primary-light text-primary border-primary border-opacity-25' : 'bg-light text-muted opacity-50'; ?>">
                                <i class="fa-solid <?php echo $item['icon']; ?> <?php echo $has ? 'text-primary' : 'text-muted'; ?>"></i>
                                <span class="small fw-semibold"><?php echo $item['label']; ?></span>
                                <?php if ($has): ?>
                                    <i class="fa-solid fa-check text-success ms-auto small"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Matching Compatibility Breakdown Card -->
            <div class="card p-4 rounded-4 border shadow-sm mb-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i> Match Compatibility Details</h5>
                    <span class="badge <?php echo $matchBadge['class']; ?> px-3 py-2 rounded-pill"><?php echo $matchScore; ?>% Score</span>
                </div>
                <p class="text-muted small">Here is how this house aligns with your preferences:</p>
                <div class="row g-3">
                    <?php foreach ($matchData['breakdown'] as $metric): ?>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="d-flex justify-content-between small fw-bold mb-1">
                                    <span><?php echo htmlspecialchars($metric['name']); ?></span>
                                    <span class="text-primary"><?php echo (int)$metric['score']; ?>%</span>
                                </div>
                                <div class="progress match-metric-bar bg-white mb-2">
                                    <div class="progress-bar <?php echo $metric['score'] >= 80 ? 'bg-success' : 'bg-primary'; ?>" style="width: <?php echo $metric['score']; ?>%"></div>
                                </div>
                                <small class="text-muted d-block"><?php echo htmlspecialchars($metric['note']); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Reviews and Ratings Section -->
            <div class="card p-4 rounded-4 border shadow-sm mb-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"><i class="fa-solid fa-comments text-primary me-2"></i> Reviews & Ratings</h5>
                        <div>
                            <?php echo renderStars($property['avg_rating']); ?>
                            <span class="text-muted small ms-2">Based on <?php echo count($reviews); ?> reviews</span>
                        </div>
                    </div>
                </div>

                <!-- Existing Reviews List -->
                <?php if (!empty($reviews)): ?>
                    <div class="mb-4">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="border-bottom pb-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small text-dark"><i class="fa-solid fa-circle-user text-secondary me-1"></i> <?php echo htmlspecialchars($rev['reviewer_name']); ?></span>
                                    <span class="text-muted small"><?php echo date('M d, Y', strtotime($rev['created_at'])); ?></span>
                                </div>
                                <div class="mb-2"><?php echo renderStars($rev['rating'], false); ?></div>
                                <p class="text-secondary small mb-0"><?php echo htmlspecialchars($rev['comment']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-4">No reviews yet for this listing. Be the first to share your experience!</p>
                <?php endif; ?>

                <!-- Submit Review Form (Tenants only) -->
                <?php if ($user && $user['role'] === 'tenant'): ?>
                    <div class="p-3 bg-light rounded-3 border">
                        <h6 class="fw-bold text-dark mb-2">Leave a Rating & Review</h6>
                        <form action="<?php echo BASE_URL; ?>/api/submit-review.php" method="POST">
                            <input type="hidden" name="property_id" value="<?php echo $propertyId; ?>">
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-muted">Your Rating:</label>
                                <select name="rating" class="form-select form-select-sm w-auto d-inline-block ms-2" required>
                                    <option value="5">★★★★★ (5 Stars - Excellent)</option>
                                    <option value="4">★★★★☆ (4 Stars - Very Good)</option>
                                    <option value="3">★★★☆☆ (3 Stars - Average)</option>
                                    <option value="2">★★☆☆☆ (2 Stars - Below Average)</option>
                                    <option value="1">★☆☆☆☆ (1 Star - Poor)</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <textarea name="comment" rows="2" class="form-control form-control-sm" placeholder="Write your feedback regarding the property, facilities, or landlord..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">Submit Review</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="fa-solid fa-lock me-1"></i> <a href="<?php echo BASE_URL; ?>/login.php" class="fw-bold">Sign in as a tenant</a> to write a review.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar Owner Card & Enquiry Form -->
        <div class="col-lg-4">
            <!-- Property Owner Card -->
            <div class="card p-4 rounded-4 border shadow-sm mb-4 bg-white">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-user-tie text-primary me-2"></i> Property Owner</h5>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 56px; height: 56px;">
                        <?php echo strtoupper(substr($property['owner_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($property['owner_name']); ?></h6>
                        <span class="badge bg-success-subtle text-success small"><i class="fa-solid fa-circle-check me-1"></i> Verified Landlord</span>
                    </div>
                </div>

                <ul class="list-unstyled small text-muted mb-3 border-top border-bottom py-2">
                    <li class="mb-2"><i class="fa-solid fa-phone text-primary me-2"></i> <strong>Phone:</strong> <?php echo htmlspecialchars($property['owner_phone'] ?? 'Contact via Enquiry'); ?></li>
                    <li class="mb-0"><i class="fa-solid fa-envelope text-primary me-2"></i> <strong>Email:</strong> <?php echo htmlspecialchars($property['owner_email']); ?></li>
                </ul>

                <!-- Action Buttons: Enquiry and eSewa Instant Booking -->
                <button type="button" class="btn btn-outline-primary w-100 py-2 rounded-pill fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 mb-2" data-bs-toggle="modal" data-bs-target="#enquiryModal">
                    <i class="fa-solid fa-paper-plane"></i> Send Enquiry / Book Visit
                </button>

                <button type="button" class="btn text-white w-100 py-2 rounded-pill fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2" style="background-color: #60bb46; border-color: #60bb46;" data-bs-toggle="modal" data-bs-target="#esewaPaymentModal">
                    <i class="fa-solid fa-wallet"></i> Instant Book with eSewa
                </button>
            </div>

            <!-- Location / Map Preview Placeholder Card -->
            <div class="card p-4 rounded-4 border shadow-sm mb-4 bg-white">
                <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-map-location-dot text-primary me-2"></i> Locality Overview</h6>
                <p class="small text-muted mb-3"><?php echo htmlspecialchars($property['address']); ?>, <?php echo htmlspecialchars($property['city']); ?></p>
                <div class="rounded-3 overflow-hidden border position-relative" style="height: 180px; background: #e2e8f0;">
                    <!-- Embedded OpenStreetMap iframe for interactive location view -->
                    <iframe width="100%" height="100%" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" src="https://maps.google.com/maps?q=<?php echo urlencode($property['address'] . ' ' . $property['city']); ?>&t=&z=14&ie=UTF8&iwloc=&output=embed"></iframe>
                </div>
            </div>
        </div>
    </div>

    <!-- Similar Recommendations Section -->
    <?php if (!empty($similarProps)): ?>
        <div class="mt-5">
            <h4 class="fw-bold text-dark mb-3">Similar Houses & Rooms in <?php echo htmlspecialchars($property['city']); ?></h4>
            <div class="row">
                <?php foreach ($similarProps as $sim): ?>
                    <?php 
                    $isFavSim = isPropertyFavorited($pdo, $sim['id'], $user['id'] ?? null);
                    echo renderPropertyCard($sim, false, $isFavSim); 
                    ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Send Enquiry -->
<div class="modal fade" id="enquiryModal" tabindex="-1" aria-labelledby="enquiryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="enquiryModalLabel">Enquire About This House</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo BASE_URL; ?>/api/submit-enquiry.php" method="POST">
                <div class="modal-body py-3">
                    <input type="hidden" name="property_id" value="<?php echo $propertyId; ?>">
                    <input type="hidden" name="owner_id" value="<?php echo (int)$property['owner_id']; ?>">

                    <div class="alert alert-light border small text-muted mb-3">
                        Enquiring for: <strong><?php echo htmlspecialchars($property['title']); ?></strong> (<?php echo formatPrice($property['rent_price']); ?>/mo)
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Your Full Name</label>
                        <input type="text" name="sender_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-muted">Email Address</label>
                            <input type="email" name="sender_email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-muted">Phone Number</label>
                            <input type="tel" name="sender_phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+977 98..." required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Target Move-in Date</label>
                        <input type="date" name="move_in_date" class="form-control" min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Message to Landlord</label>
                        <textarea name="message" rows="3" class="form-control" placeholder="Hi, I am interested in renting this property. Is it available for inspection?" required>Hello, I am interested in viewing this property. Please let me know when we can arrange a visit.</textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Send Enquiry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: eSewa Booking Advance Payment -->
<div class="modal fade" id="esewaPaymentModal" tabindex="-1" aria-labelledby="esewaPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <!-- Modal Header -->
            <div class="p-3 text-white d-flex align-items-center justify-content-between" style="background-color: #60bb46;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-wallet fs-4"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0 text-white" id="esewaPaymentModalLabel">eSewa Instant Booking</h6>
                        <small class="opacity-90" style="font-size: 0.75rem;">Official eSewa Test Environment</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <?php if (!$user): ?>
                <div class="modal-body p-4 text-center">
                    <div class="p-3 rounded-circle bg-light d-inline-flex mb-3">
                        <i class="fa-solid fa-user-lock fs-1 text-secondary"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Login Required</h5>
                    <p class="text-muted small mb-4">Please log in to your tenant account before initiating an online booking advance payment.</p>
                    <a href="<?php echo BASE_URL; ?>/login.php?portal=tenant" class="btn btn-primary rounded-pill px-4 fw-bold w-100">
                        <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> Sign In to Continue
                    </a>
                </div>
            <?php else: ?>
                <form action="<?php echo BASE_URL; ?>/esewa-initiate.php" method="POST">
                    <input type="hidden" name="property_id" value="<?php echo $propertyId; ?>">

                    <div class="modal-body p-4">
                        <!-- Property Overview -->
                        <div class="p-3 bg-light rounded-3 border mb-3">
                            <span class="text-muted small d-block">Booking for Property:</span>
                            <strong class="text-dark d-block text-truncate"><?php echo htmlspecialchars($property['title']); ?></strong>
                            <div class="d-flex justify-content-between mt-1 small">
                                <span class="text-muted">Monthly Rent: <strong><?php echo formatPrice($property['rent_price']); ?></strong></span>
                                <span class="text-muted">Location: <strong><?php echo htmlspecialchars($property['city']); ?></strong></span>
                            </div>
                        </div>

                        <!-- Amount Selection -->
                        <label class="form-label small fw-bold text-muted mb-2">Select Advance / Booking Amount (NPR):</label>
                        <div class="d-flex flex-column gap-2 mb-3">
                            <label class="border rounded-3 p-2 d-flex align-items-center justify-content-between cursor-pointer">
                                <div>
                                    <input type="radio" name="amount_option" value="1000" class="form-check-input me-2" checked onchange="document.getElementById('customAmountInput').value = this.value">
                                    <span class="fw-bold text-dark">Rs. 1,000</span>
                                </div>
                                <span class="badge bg-success-subtle text-success small">Token Advance</span>
                            </label>

                            <label class="border rounded-3 p-2 d-flex align-items-center justify-content-between cursor-pointer">
                                <div>
                                    <input type="radio" name="amount_option" value="5000" class="form-check-input me-2" onchange="document.getElementById('customAmountInput').value = this.value">
                                    <span class="fw-bold text-dark">Rs. 5,000</span>
                                </div>
                                <span class="badge bg-primary-subtle text-primary small">Booking Deposit</span>
                            </label>

                            <label class="border rounded-3 p-2 d-flex align-items-center justify-content-between cursor-pointer">
                                <div>
                                    <input type="radio" name="amount_option" value="<?php echo (float)$property['rent_price']; ?>" class="form-check-input me-2" onchange="document.getElementById('customAmountInput').value = this.value">
                                    <span class="fw-bold text-dark"><?php echo formatPrice($property['rent_price']); ?></span>
                                </div>
                                <span class="badge bg-info-subtle text-info small">1st Month Full Rent</span>
                            </label>
                        </div>

                        <!-- Custom Amount Input -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Amount to Pay (Rs.):</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">NPR</span>
                                <input type="number" name="amount" id="customAmountInput" class="form-control fw-bold text-success" value="1000" min="100" max="500000" step="50" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Purpose / Remarks</label>
                            <input type="text" name="purpose" class="form-control form-control-sm" value="Online Advance Booking for <?php echo htmlspecialchars(substr($property['title'], 0, 30)); ?>..." required>
                        </div>

                        <!-- eSewa Test Credentials Box for Examiner / Reviewer -->
                        <div class="p-3 bg-success bg-opacity-10 border border-success border-opacity-25 rounded-3 small">
                            <strong class="text-success d-block mb-1"><i class="fa-solid fa-circle-info me-1"></i> eSewa Sandbox Credentials:</strong>
                            <div class="font-monospace text-muted" style="font-size: 0.75rem;">
                                eSewa ID: <strong>9806800001</strong> | Password: <strong>Nepal@123</strong><br>
                                MPIN: <strong>1122</strong> | Token: <strong>123456</strong>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background-color: #60bb46;">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Pay with eSewa
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
