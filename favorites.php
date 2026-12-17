<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/recommendation-engine.php';

requireAuth();
$pageTitle = "My Saved Favorites";
$pdo = getDBConnection();
$engine = new RecommendationEngine($pdo);
$userId = getCurrentUserId();
$prefs = $engine->getUserPreferences($userId);

$stmt = $pdo->prepare("
    SELECT p.*, f.created_at as favorited_at,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM favorites f
    JOIN properties p ON f.property_id = p.id
    LEFT JOIN reviews r ON p.id = r.property_id AND r.status = 'approved'
    WHERE f.user_id = ?
    GROUP BY p.id
    ORDER BY f.created_at DESC
");
$stmt->execute([$userId]);
$favorites = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="fw-extrabold text-dark mb-1">My Saved Favorite Properties</h2>
            <p class="text-muted small mb-0">You have saved <strong class="text-primary"><?php echo count($favorites); ?></strong> properties for later review.</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Discover More
            </a>
        </div>
    </div>

    <?php if (!empty($favorites)): ?>
        <div class="row">
            <?php foreach ($favorites as $prop): ?>
                <?php 
                $m = $engine->calculateWeightedMatch($prefs, $prop);
                $prop['match_score'] = round($m['score']);
                echo renderPropertyCard($prop, true, true); 
                ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card p-5 text-center border-0 shadow-sm rounded-4 bg-white">
            <div class="stat-icon bg-light text-danger mx-auto mb-3" style="width: 70px; height: 70px; font-size: 2rem;">
                <i class="fa-regular fa-heart"></i>
            </div>
            <h4 class="fw-bold">Your Wishlist is Empty</h4>
            <p class="text-muted">You haven't saved any rental properties yet. Browse available homes and click the heart icon on any card to save it here.</p>
            <div class="mt-2">
                <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-primary rounded-pill px-4">Browse Houses Now</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
