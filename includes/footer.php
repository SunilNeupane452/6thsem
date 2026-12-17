<?php

?>

<!-- Footer -->
<footer class="pt-5 pb-4 mt-auto">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="bg-primary text-white p-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                        <i class="fa-solid fa-house-chimney-user"></i>
                    </div>
                    <span class="fs-4 fw-bold text-white"><?php echo APP_NAME; ?></span>
                </div>
                <p class="text-secondary small">
                    Smart House Rental Recommendation System designed to help tenants find ideal houses and rooms matching their exact budget, space needs, and lifestyle preferences using advanced multi-criteria matching & machine learning.
                </p>
                <div class="d-flex gap-3 text-secondary mt-3">
                    <a href="#" class="fs-5"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" class="fs-5"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" class="fs-5"><i class="fa-brands fa-linkedin"></i></a>
                    <a href="#" class="fs-5"><i class="fa-brands fa-github"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="text-white fw-bold mb-3">Quick Links</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>/index.php">Home</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>/browse.php">Explore Listings</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>/recommendations.php">Recommendation Engine</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>/about.php">About Project</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-bold mb-3">Portals & Accounts</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>/login.php">Tenant / Owner Login</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>/register.php?role=owner">List Your Property (Landlord)</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>/register.php?role=tenant">Find Rentals (Tenant)</a></li>
                    <li class="mb-2"><a href="<?php echo BASE_URL; ?>/admin/index.php">Admin Panel</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-bold mb-3">Project Information</h6>
                <p class="small text-secondary mb-2">
                    <i class="fa-solid fa-graduation-cap text-primary me-2"></i> BCA 6th Semester Project
                </p>
                <p class="small text-secondary mb-2">
                    <i class="fa-solid fa-brain text-info me-2"></i> Cosine Similarity Recommendation Engine
                </p>
            </div>
        </div>

        <hr class="my-4 border-secondary border-opacity-25">

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-secondary">
            <div>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> – All Rights Reserved.</div>
            <div class="mt-2 mt-sm-0">
                <a href="<?php echo BASE_URL; ?>/database/setup.php" class="text-secondary me-3">Database Setup & Seed</a>
                <a href="#" class="text-secondary">Privacy & Terms</a>
            </div>
        </div>
    </div>
</footer>

<!-- Toast notification container -->
<div id="toast-container" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;"></div>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom App JS -->
<script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>

</body>
</html>
