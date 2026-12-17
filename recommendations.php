<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/recommendation-engine.php';

$pageTitle = "Recommendation & Matching Engine";
$pdo = getDBConnection();
$engine = new RecommendationEngine($pdo);

$user = getCurrentUser();
$prefs = $engine->getUserPreferences($user['id'] ?? null);

$algorithm = trim($_GET['algo'] ?? 'cosine');
if (!in_array($algorithm, ['cosine', 'knn', 'weighted'])) {
    $algorithm = 'cosine';
}

$recommendations = $engine->getRecommendations($prefs, 12, $algorithm);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <!-- Showcase Hero Banner -->
    <div class="card bg-dark text-white border-0 rounded-4 p-4 p-md-5 mb-4 shadow-lg position-relative overflow-hidden" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 60%, #4338ca 100%);">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50 px-3 py-2 rounded-pill fw-bold mb-3">
                    <i class="fa-solid fa-brain me-1"></i> Content-Based Recommendation (Vector Space Model)
                </span>
                <h2 class="display-6 fw-extrabold text-white mb-2">Intelligent Recommendation Engine</h2>
                <p class="text-light opacity-75 mb-4">
                    The recommendation engine analyzes tenant requirements across a multi-dimensional feature space (Budget, Location, BHK Layout, and Amenities) using mathematical <strong>Cosine Similarity</strong> to determine exact property compatibility.
                </p>

                <!-- Algorithm Selector Pills -->
                <div class="d-inline-flex flex-wrap gap-1 bg-dark bg-opacity-50 p-1 rounded-pill border border-secondary border-opacity-50">
                    <a href="?algo=cosine" class="btn btn-sm rounded-pill px-3 fw-bold <?php echo ($algorithm === 'cosine') ? 'btn-primary shadow-sm' : 'text-white'; ?>">
                        <i class="fa-solid fa-compass-drafting me-1"></i> Cosine Similarity (Default)
                    </a>
                    <a href="?algo=knn" class="btn btn-sm rounded-pill px-3 fw-bold <?php echo ($algorithm === 'knn') ? 'btn-info text-dark shadow-sm' : 'text-white'; ?>">
                        <i class="fa-solid fa-network-wired me-1"></i> K-Nearest Neighbors (KNN)
                    </a>
                    <a href="?algo=weighted" class="btn btn-sm rounded-pill px-3 fw-bold <?php echo ($algorithm === 'weighted') ? 'btn-secondary shadow-sm' : 'text-white'; ?>">
                        <i class="fa-solid fa-scale-balanced me-1"></i> Weighted Utility
                    </a>
                </div>
            </div>

            <!-- Active User Preference Summary Card -->
            <div class="col-lg-4 mt-4 mt-lg-0">
                <div class="card bg-white bg-opacity-10 border border-white border-opacity-20 p-3 rounded-4 backdrop-blur text-white">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-uppercase tracking-wider opacity-75"><i class="fa-solid fa-sliders me-1"></i> Current Match Profile</span>
                        <a href="<?php echo BASE_URL; ?>/profile.php" class="text-info small text-decoration-none fw-bold">Edit <i class="fa-solid fa-pen-to-square ms-1"></i></a>
                    </div>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-1"><i class="fa-solid fa-wallet text-warning me-2"></i> Budget: <strong><?php echo formatPrice($prefs['min_budget']); ?> – <?php echo formatPrice($prefs['max_budget']); ?></strong></li>
                        <li class="mb-1"><i class="fa-solid fa-location-dot text-danger me-2"></i> Location: <strong><?php echo !empty($prefs['preferred_location']) ? htmlspecialchars($prefs['preferred_location']) : 'Any (All Cities)'; ?></strong></li>
                        <li class="mb-1"><i class="fa-solid fa-bed text-info me-2"></i> Bedrooms: <strong><?php echo (int)$prefs['preferred_bedrooms']; ?> BHK</strong></li>
                        <li class="mb-1"><i class="fa-solid fa-building text-primary me-2"></i> Type: <strong><?php echo htmlspecialchars($prefs['preferred_type']); ?></strong></li>
                        <li><i class="fa-solid fa-layer-group text-success me-2"></i> Algorithm: <strong class="text-uppercase"><?php echo $algorithm; ?></strong></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Recommendations List with Detailed Breakdown -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                Top Matches Ranked by Algorithm
                <span class="badge bg-primary bg-opacity-10 text-primary ms-2 fs-6"><?php echo count($recommendations); ?> Houses Scored</span>
            </h4>
            <p class="text-muted small mb-0">Showing properties sorted by compatibility percentage.</p>
        </div>
        <div class="d-none d-md-block">
            <span class="badge bg-success me-1"><i class="fa-solid fa-check"></i> 90%+ Top Match</span>
            <span class="badge bg-primary me-1"><i class="fa-solid fa-thumbs-up"></i> 75%-89% Strong</span>
            <span class="badge bg-info text-dark"><i class="fa-solid fa-circle-info"></i> 60%-74% Good</span>
        </div>
    </div>

    <div class="row g-4">
        <?php if (!empty($recommendations)): ?>
            <?php foreach ($recommendations as $prop): ?>
                <?php 
                $id = (int)$prop['id'];
                $matchScore = (int)$prop['match_score'];
                $badge = $prop['match_badge'];
                $breakdown = $prop['breakdown'];
                $isFav = isPropertyFavorited($pdo, $id, $user['id'] ?? null);
                ?>
                <div class="col-lg-6 mb-3">
                    <div class="card h-100 border rounded-4 shadow-sm p-3 bg-white position-relative">
                        <div class="row g-3">
                            <!-- Image Column -->
                            <div class="col-sm-5 position-relative">
                                <div class="rounded-3 overflow-hidden h-100" style="min-height: 180px;">
                                    <img src="<?php echo htmlspecialchars($prop['featured_image']); ?>" class="w-100 h-100 object-fit-cover" alt="<?php echo htmlspecialchars($prop['title']); ?>" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=600&q=80'">
                                </div>
                                <span class="badge <?php echo $badge['class']; ?> position-absolute top-0 start-0 m-2 px-2 py-1 rounded-pill shadow-sm">
                                    <i class="<?php echo $badge['icon']; ?> me-1"></i> <?php echo $badge['text']; ?>
                                </span>
                            </div>

                            <!-- Details Column -->
                            <div class="col-sm-7 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <h5 class="fw-bold text-primary mb-0"><?php echo formatPrice($prop['rent_price']); ?><small class="text-muted fs-6">/mo</small></h5>
                                    <button class="btn btn-sm btn-light rounded-circle shadow-sm <?php echo $isFav ? 'text-danger' : 'text-muted'; ?>" onclick="toggleFavorite(<?php echo $id; ?>, this)">
                                        <i class="<?php echo $isFav ? 'fa-solid fa-heart' : 'fa-regular fa-heart'; ?>"></i>
                                    </button>
                                </div>

                                <h6 class="fw-bold mb-1 text-truncate">
                                    <a href="<?php echo BASE_URL; ?>/property-details.php?id=<?php echo $id; ?>" class="text-dark text-decoration-none">
                                        <?php echo htmlspecialchars($prop['title']); ?>
                                    </a>
                                </h6>
                                <p class="text-muted small mb-2"><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($prop['city']); ?>, <?php echo htmlspecialchars($prop['address']); ?></p>

                                <div class="small text-muted mb-3">
                                    <span><i class="fa-solid fa-bed text-primary me-1"></i> <?php echo (int)$prop['bedrooms']; ?> Bed</span> • 
                                    <span><i class="fa-solid fa-bath text-primary me-1"></i> <?php echo (int)$prop['bathrooms']; ?> Bath</span> • 
                                    <span><i class="fa-solid fa-couch text-primary me-1"></i> <?php echo htmlspecialchars($prop['furnishing']); ?></span>
                                </div>

                                <!-- Compatibility Breakdown Dropdown Trigger -->
                                <div class="mt-auto pt-2 border-top">
                                    <button class="btn btn-light btn-sm w-100 d-flex justify-content-between align-items-center rounded-3 border" type="button" data-bs-toggle="collapse" data-bs-target="#breakdown-<?php echo $id; ?>">
                                        <span class="small fw-bold text-dark"><i class="fa-solid fa-chart-pie text-primary me-1"></i> Match Breakdown</span>
                                        <i class="fa-solid fa-chevron-down small text-muted"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Collapsible Match Details Explanation -->
                        <div class="collapse mt-3" id="breakdown-<?php echo $id; ?>">
                            <div class="card card-body bg-light border-0 rounded-3 p-3">
                                <h6 class="fw-bold small text-dark mb-2">Why this property matches your preferences:</h6>
                                <?php foreach ($breakdown as $key => $metric): ?>
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span class="fw-semibold"><?php echo htmlspecialchars($metric['name']); ?>:</span>
                                            <span class="fw-bold text-primary"><?php echo (int)$metric['score']; ?>%</span>
                                        </div>
                                        <div class="progress match-metric-bar bg-secondary bg-opacity-10 mb-1">
                                            <div class="progress-bar <?php echo $metric['score'] >= 80 ? 'bg-success' : ($metric['score'] >= 50 ? 'bg-primary' : 'bg-warning'); ?>" style="width: <?php echo $metric['score']; ?>%"></div>
                                        </div>
                                        <small class="text-muted d-block" style="font-size: 0.75rem;"><?php echo htmlspecialchars($metric['note']); ?></small>
                                    </div>
                                <?php endforeach; ?>

                                <div class="mt-2 pt-2 border-top">
                                    <a href="<?php echo BASE_URL; ?>/property-details.php?id=<?php echo $id; ?>" class="btn btn-primary btn-sm w-100 rounded-pill fw-semibold">
                                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View Full Listing & Enquire
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <i class="fa-solid fa-magnifying-glass-chart fs-1 text-muted mb-3"></i>
                <h5>No recommendations available yet</h5>
                <p class="text-muted">Please add or adjust your profile preferences to trigger the matching algorithm.</p>
                <a href="<?php echo BASE_URL; ?>/profile.php" class="btn btn-primary rounded-pill px-4">Setup Preferences</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
