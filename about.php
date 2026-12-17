<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = "About HouseMatch & Recommendation Algorithm";
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <!-- Hero Section -->
    <div class="card bg-dark text-white border-0 rounded-4 p-4 p-md-5 mb-5 shadow-lg position-relative overflow-hidden" style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #312e81 100%);">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-50 px-3 py-2 rounded-pill fw-bold mb-3">
                    <i class="fa-solid fa-graduation-cap me-1"></i> BCA 6th Semester Academic Project
                </span>
                <h1 class="display-5 fw-extrabold text-white mb-3">About HouseMatch</h1>
                <p class="lead text-light opacity-75 mb-4">
                    An intelligent web-based rental property recommendation system designed to eliminate manual house hunting by pairing tenants and landlords using a mathematical <strong>Cosine Similarity (Vector Space Model)</strong> recommendation engine.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?php echo BASE_URL; ?>/recommendations.php" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Test Match Engine
                    </a>
                    <a href="<?php echo BASE_URL; ?>/browse.php" class="btn btn-outline-light rounded-pill px-4">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Explore Listings
                    </a>
                </div>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0 text-center">
                <div class="p-4 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-20 backdrop-blur">
                    <div class="d-inline-flex p-3 rounded-circle bg-primary bg-opacity-25 text-primary mb-3">
                        <i class="fa-solid fa-brain fs-1 text-white"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-1">Algorithm in Use</h5>
                    <p class="text-info fw-bold small mb-2">Cosine Similarity (VSM)</p>
                    <p class="text-light opacity-75 small mb-0">Computes the cosine angle between user preference vectors and property feature vectors to rank listings transparently.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Project Context & Academic Profile -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card h-100 p-4 rounded-4 border shadow-sm bg-white">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-3 rounded-3 bg-primary bg-opacity-10 text-primary">
                        <i class="fa-solid fa-bullseye fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">The Problem</h5>
                        <small class="text-muted">Why HouseMatch was built</small>
                    </div>
                </div>
                <p class="text-secondary small mb-0">
                    Conventional rental portals use rigid boolean SQL queries (e.g. <code>WHERE price &lt;= 20000</code>). If a great flat costs Rs. 20,500, it is discarded. HouseMatch solves this by scoring properties on multi-criteria similarity.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 p-4 rounded-4 border shadow-sm bg-white">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-3 rounded-3 bg-success bg-opacity-10 text-success">
                        <i class="fa-solid fa-microchip fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">The Algorithm</h5>
                        <small class="text-muted">Recommendation Systems</small>
                    </div>
                </div>
                <p class="text-secondary small mb-0">
                    Both tenant preferences and property attributes are converted into high-dimensional normalized vectors. The system computes the cosine of the angle between them to deliver a transparent compatibility percentage (e.g., <strong>96% Match</strong>).
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 p-4 rounded-4 border shadow-sm bg-white">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="p-3 rounded-3 bg-info bg-opacity-10 text-info">
                        <i class="fa-solid fa-users-gear fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Role Isolation</h5>
                        <small class="text-muted">Clear Responsibilities</small>
                    </div>
                </div>
                <p class="text-secondary small mb-0">
                    Each user role is strictly separated: <strong>Tenants</strong> get recommendations and submit enquiries; <strong>Landlords</strong> manage listings and view impression/booking reports; <strong>Admin</strong> moderates properties and users.
                </p>
            </div>
        </div>
    </div>

    <!-- In-Depth Algorithm Explanation (Viva & Defence Ready) -->
    <div class="card border rounded-4 shadow-sm p-4 p-md-5 mb-5 bg-white">
        <div class="row align-items-center mb-4">
            <div class="col-lg-8">
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold mb-2">
                    <i class="fa-solid fa-calculator me-1"></i> Mathematical Model
                </span>
                <h3 class="fw-extrabold text-dark mb-1">Content-Based Cosine Similarity Formulation</h3>
                <p class="text-muted small mb-0">The mathematical foundation implemented in <code>includes/recommendation-engine.php</code>.</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="p-4 rounded-4 bg-light border h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-square-root-variable text-primary me-2"></i> Cosine Similarity Equation</h6>
                    <div class="p-3 bg-white rounded-3 border text-center font-monospace mb-3" style="font-size: 1.1rem; color: #1e1b4b;">
                        cos(&theta;) = ( &Uuml; &middot; P ) / ( ||&Uuml;|| &times; ||P|| ) = &sum;(U<sub>i</sub> &times; P<sub>i</sub>) / [ &radic;&sum;U<sub>i</sub><sup>2</sup> &times; &radic;&sum;P<sub>i</sub><sup>2</sup> ]
                    </div>
                    <ul class="small text-secondary mb-0 ps-3">
                        <li class="mb-2"><strong>&Uuml; (User Vector):</strong> Represents tenant's budget, preferred BHK, location, and desired amenities.</li>
                        <li class="mb-2"><strong>P (Property Vector):</strong> Represents actual rent price, rooms, location fit, and available amenities.</li>
                        <li class="mb-2"><strong>Dot Product (&Uuml; &middot; P):</strong> Measures the directional overlap between tenant needs and property features.</li>
                        <li><strong>Normalized Magnitudes (||&Uuml;||, ||P||):</strong> Prevents higher values from distorting the score.</li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="p-4 rounded-4 bg-light border h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-layer-group text-success me-2"></i> Vector Dimensions (14 Features)</h6>
                    <p class="small text-muted mb-3">Each listing and query is mapped into a 14-dimensional feature space:</p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-tag text-primary me-1"></i> Budget / Rent</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-bed text-info me-1"></i> Bedrooms</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-bath text-info me-1"></i> Bathrooms</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-ruler-combined text-warning me-1"></i> Area (sq. ft.)</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-location-dot text-danger me-1"></i> Location Match</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-building text-primary me-1"></i> Property Type</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-couch text-secondary me-1"></i> Furnishing</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-wifi text-success me-1"></i> Wi-Fi</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-car text-success me-1"></i> Parking</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-droplet text-success me-1"></i> 24/7 Water</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-kitchen-set text-success me-1"></i> Kitchen</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-snowflake text-success me-1"></i> AC</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-shield-halved text-success me-1"></i> Security</span>
                        <span class="badge bg-white text-dark border p-2 small"><i class="fa-solid fa-door-open text-success me-1"></i> Balcony</span>
                    </div>
                    <div class="mt-3 p-3 bg-white rounded-3 border">
                        <small class="text-success fw-bold d-block"><i class="fa-solid fa-check-circle me-1"></i> Compatibility Conversion:</small>
                        <small class="text-muted"><code>Match % = round(cos(&theta;) &times; 100)</code> with visual breakdown for transparency.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Role Architecture Breakdown -->
    <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-sitemap text-primary me-2"></i> Platform User Roles</h4>
    <div class="row g-4 mb-4">
        <!-- Tenant Card -->
        <div class="col-md-4">
            <div class="card h-100 border rounded-4 shadow-sm p-4 bg-white">
                <div class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-3 w-auto d-inline-block mb-3">
                    <i class="fa-solid fa-user-check fs-5"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Tenants (Renters)</h5>
                <p class="text-muted small mb-3">Seekers looking for ideal flats or rooms.</p>
                <ul class="small text-secondary ps-3 mb-0">
                    <li class="mb-1">Customize search criteria & budget range</li>
                    <li class="mb-1">View compatibility % with breakdown</li>
                    <li class="mb-1">Directly enquire with landlords</li>
                    <li class="mb-1">Save favorite properties to Wishlist</li>
                    <li>Submit 1-5 star ratings & reviews</li>
                </ul>
            </div>
        </div>

        <!-- Landlord Card -->
        <div class="col-md-4">
            <div class="card h-100 border rounded-4 shadow-sm p-4 bg-white">
                <div class="badge bg-success bg-opacity-10 text-success p-2 rounded-3 w-auto d-inline-block mb-3">
                    <i class="fa-solid fa-key fs-5"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Landlords (Owners)</h5>
                <p class="text-muted small mb-3">Property owners managing listings.</p>
                <ul class="small text-secondary ps-3 mb-0">
                    <li class="mb-1">Dedicated Landlord Dashboard</li>
                    <li class="mb-1">Add & edit property listings with photos</li>
                    <li class="mb-1">Monitor impression views & enquiries</li>
                    <li class="mb-1">Toggle status: <em>Available</em> or <em>Rented</em></li>
                    <li>Respond to tenant messages & schedule visits</li>
                </ul>
            </div>
        </div>

        <!-- Admin Card -->
        <div class="col-md-4">
            <div class="card h-100 border rounded-4 shadow-sm p-4 bg-white">
                <div class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-3 w-auto d-inline-block mb-3">
                    <i class="fa-solid fa-shield-halved fs-5"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Admin (Moderator)</h5>
                <p class="text-muted small mb-3">System security & listings approval.</p>
                <ul class="small text-secondary ps-3 mb-0">
                    <li class="mb-1">Admin Dashboard with platform analytics</li>
                    <li class="mb-1">Approve, reject, or feature listings</li>
                    <li class="mb-1">Manage tenants & landlord accounts</li>
                    <li class="mb-1">Moderate user reviews & spam prevention</li>
                    <li>Maintain platform integrity</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
