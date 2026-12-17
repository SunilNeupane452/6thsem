<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

function sanitize($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatPrice($amount) {
    return CURRENCY_SYMBOL . number_format((float)$amount, 0);
}

function renderStars($rating, $showNumber = true) {
    $rating = round((float)$rating, 1);
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars >= 0.5) ? 1 : 0;
    $emptyStars = 5 - ($fullStars + $halfStar);

    $html = '<span class="text-warning rating-stars">';
    for ($i = 0; $i < $fullStars; $i++) {
        $html .= '<i class="fa-solid fa-star"></i>';
    }
    if ($halfStar) {
        $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
    }
    for ($i = 0; $i < $emptyStars; $i++) {
        $html .= '<i class="fa-regular fa-star text-muted"></i>';
    }
    $html .= '</span>';

    if ($showNumber) {
        $html .= ' <small class="text-muted fw-bold">(' . number_format($rating, 1) . ')</small>';
    }

    return $html;
}

function isPropertyFavorited($pdo, $propertyId, $userId) {
    if (!$userId) return false;
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND property_id = ?");
    $stmt->execute([$userId, $propertyId]);
    return $stmt->fetch() !== false;
}

function renderPropertyCard($property, $showMatch = true, $isFav = false) {
    $id = (int)$property['id'];
    $title = sanitize($property['title']);
    $type = sanitize($property['property_type']);
    $price = formatPrice($property['rent_price']);
    $city = sanitize($property['city']);
    $address = sanitize($property['address']);
    $bedrooms = (int)$property['bedrooms'];
    $bathrooms = (int)$property['bathrooms'];
    $size = (int)$property['size_sqft'];
    $furnishing = sanitize($property['furnishing']);
    $img = sanitize($property['featured_image']);
    $rating = (float)($property['avg_rating'] ?? 0);
    $reviewCount = (int)($property['review_count'] ?? 0);
    $detailsUrl = BASE_URL . "/property-details.php?id={$id}";

    $matchScore = isset($property['match_score']) ? (int)$property['match_score'] : null;
    $badgeClass = 'bg-primary';
    if ($matchScore !== null) {
        if ($matchScore >= 90) $badgeClass = 'bg-success';
        elseif ($matchScore >= 75) $badgeClass = 'bg-primary';
        elseif ($matchScore >= 60) $badgeClass = 'bg-info text-dark';
        else $badgeClass = 'bg-secondary';
    }

    $favActive = $isFav ? 'active text-danger' : 'text-muted';
    $favIcon = $isFav ? 'fa-solid fa-heart' : 'fa-regular fa-heart';

    ob_start();
    ?>
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card property-card h-100 shadow-sm border-0 position-relative">
            <!-- Property Image & Badges -->
            <div class="property-image-wrapper position-relative overflow-hidden">
                <a href="<?php echo $detailsUrl; ?>">
                    <img src="<?php echo $img; ?>" class="card-img-top property-thumb" alt="<?php echo $title; ?>" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=800&q=80'">
                </a>
                
                <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-3 px-3 py-2 rounded-pill">
                    <i class="fa-solid fa-building me-1"></i> <?php echo $type; ?>
                </span>

                <?php if ($showMatch && $matchScore !== null): ?>
                    <span class="badge <?php echo $badgeClass; ?> position-absolute top-0 end-0 m-3 px-3 py-2 rounded-pill shadow-sm match-score-badge" data-bs-toggle="tooltip" title="Compatibility based on your preferences">
                        <i class="fa-solid fa-bolt me-1"></i> <?php echo $matchScore; ?>% Match
                    </span>
                <?php endif; ?>

                <button class="btn btn-light btn-sm rounded-circle position-absolute bottom-0 end-0 m-3 shadow btn-fav <?php echo $favActive; ?>" 
                        data-property-id="<?php echo $id; ?>" 
                        onclick="toggleFavorite(<?php echo $id; ?>, this)" 
                        title="Add to wishlist">
                    <i class="<?php echo $favIcon; ?>"></i>
                </button>
            </div>

            <!-- Card Body -->
            <div class="card-body d-flex flex-column p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="text-primary fw-bold mb-0"><?php echo $price; ?><small class="text-muted fs-6 fw-normal">/month</small></h5>
                    <div class="small">
                        <?php echo renderStars($rating, false); ?>
                        <span class="text-muted ms-1">(<?php echo $reviewCount; ?>)</span>
                    </div>
                </div>

                <h6 class="card-title fw-bold text-truncate mb-2">
                    <a href="<?php echo $detailsUrl; ?>" class="text-dark text-decoration-none hover-primary">
                        <?php echo $title; ?>
                    </a>
                </h6>

                <p class="text-muted small mb-3">
                    <i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo $city; ?>, <?php echo $address; ?>
                </p>

                <!-- Amenities/Features Grid -->
                <div class="property-features d-flex justify-content-between border-top border-bottom py-2 my-2 text-muted small">
                    <span title="Bedrooms"><i class="fa-solid fa-bed text-primary me-1"></i> <?php echo $bedrooms; ?> Bed</span>
                    <span title="Bathrooms"><i class="fa-solid fa-bath text-primary me-1"></i> <?php echo $bathrooms; ?> Bath</span>
                    <span title="Area"><i class="fa-solid fa-vector-square text-primary me-1"></i> <?php echo $size; ?> sqft</span>
                    <span title="Furnishing"><i class="fa-solid fa-couch text-primary me-1"></i> <?php echo $furnishing; ?></span>
                </div>

                <!-- Footer buttons -->
                <div class="mt-auto pt-3">
                    <a href="<?php echo $detailsUrl; ?>" class="btn btn-primary btn-sm w-100 rounded-pill fw-semibold">
                        <i class="fa-solid fa-circle-info me-1"></i> View Details
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
