<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === 'admin') header("Location: " . BASE_URL . "/admin/index.php");
    elseif ($role === 'owner') header("Location: " . BASE_URL . "/owner/index.php");
    else header("Location: " . BASE_URL . "/index.php");
    exit;
}

$pageTitle = "Sign In - HouseMatch";
$error = '';
$selectedPortal = trim($_GET['portal'] ?? 'tenant');
if (!in_array($selectedPortal, ['tenant', 'owner', 'admin'])) {
    $selectedPortal = 'tenant';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $submittedPortal = trim($_POST['portal'] ?? 'tenant');

    if (empty($email) || empty($password)) {
        $error = "Please enter both email address and password.";
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'banned') {
                $error = "Your account has been suspended. Please contact the administrator.";
            } elseif ($submittedPortal === 'admin' && $user['role'] !== 'admin') {
                $error = "Access denied. Only authorized administrators can log in through the Admin Portal.";
            } else {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'phone' => $user['phone'],
                    'avatar' => $user['avatar']
                ];

                setFlash('success', "Welcome back, " . htmlspecialchars($user['full_name']) . "!");

                if ($user['role'] === 'admin') {
                    header("Location: " . BASE_URL . "/admin/index.php");
                } elseif ($user['role'] === 'owner') {
                    header("Location: " . BASE_URL . "/owner/index.php");
                } else {
                    header("Location: " . BASE_URL . "/recommendations.php");
                }
                exit;
            }
        } else {
            $error = "Invalid email address or password combination.";
        }
    }
    $selectedPortal = $submittedPortal;
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card p-4 p-md-5 rounded-4 border shadow-lg bg-white">
                
                <!-- Portal Selector Tabs -->
                <ul class="nav nav-pills nav-fill bg-light p-1 rounded-pill mb-4 border" id="loginPortalTabs">
                    <li class="nav-item">
                        <button class="nav-link rounded-pill py-2 small fw-bold <?php echo ($selectedPortal === 'tenant') ? 'active' : 'text-secondary'; ?>" type="button" onclick="switchPortal('tenant')">
                            <i class="fa-solid fa-user me-1"></i> Tenant
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill py-2 small fw-bold <?php echo ($selectedPortal === 'owner') ? 'active' : 'text-secondary'; ?>" type="button" onclick="switchPortal('owner')">
                            <i class="fa-solid fa-key me-1"></i> Landlord
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill py-2 small fw-bold <?php echo ($selectedPortal === 'admin') ? 'active bg-danger text-white' : 'text-secondary'; ?>" type="button" onclick="switchPortal('admin')">
                            <i class="fa-solid fa-shield-halved me-1"></i> Admin
                        </button>
                    </li>
                </ul>

                <!-- Header / Titles dynamically updating -->
                <div class="text-center mb-4">
                    <div id="portalIcon" class="d-inline-flex p-3 rounded-4 mb-2 <?php echo ($selectedPortal === 'admin') ? 'bg-danger text-white' : (($selectedPortal === 'owner') ? 'bg-success text-white' : 'bg-primary text-white'); ?>">
                        <i id="portalIconEl" class="fa-solid <?php echo ($selectedPortal === 'admin') ? 'fa-shield-halved' : (($selectedPortal === 'owner') ? 'fa-key' : 'fa-house-chimney-user'); ?> fs-3"></i>
                    </div>
                    <h3 id="portalTitle" class="fw-bold text-dark">
                        <?php 
                        if ($selectedPortal === 'admin') echo 'Admin Portal';
                        elseif ($selectedPortal === 'owner') echo 'Landlord Login';
                        else echo 'Tenant Login';
                        ?>
                    </h3>
                    <p id="portalSubtitle" class="text-muted small">
                        <?php 
                        if ($selectedPortal === 'admin') echo 'Restricted system access. Authorized administrators only.';
                        elseif ($selectedPortal === 'owner') echo 'Manage your listed properties, monitor views, and tenant inquiries.';
                        else echo 'Sign in to explore houses and find matches with our recommendation engine.';
                        ?>
                    </p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger p-3 rounded-3 small mb-3">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="loginForm">
                    <input type="hidden" name="portal" id="portalInput" value="<?php echo htmlspecialchars($selectedPortal); ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-envelope text-primary"></i></span>
                            <input type="email" name="email" id="emailInput" class="form-control" placeholder="name@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required autocomplete="email">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-primary"></i></span>
                            <input type="password" name="password" id="passwordInput" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                        </div>
                    </div>

                    <button type="submit" id="submitBtn" class="btn w-100 py-2 rounded-pill fw-bold shadow-sm mb-3 <?php echo ($selectedPortal === 'admin') ? 'btn-danger' : (($selectedPortal === 'owner') ? 'btn-success' : 'btn-primary'); ?>">
                        <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> <span id="submitBtnText">Sign In</span>
                    </button>

                    <!-- Registration links (Hidden on Admin Portal) -->
                    <div id="registerLinkSection" class="text-center small text-muted <?php echo ($selectedPortal === 'admin') ? 'd-none' : ''; ?>">
                        Don't have an account? 
                        <a href="<?php echo BASE_URL; ?>/register.php?role=<?php echo ($selectedPortal === 'owner') ? 'owner' : 'tenant'; ?>" id="registerLink" class="fw-bold text-primary text-decoration-none">
                            Create Account
                        </a>
                    </div>

                    <!-- Admin Note (Shown only on Admin Portal) -->
                    <div id="adminNoticeSection" class="p-3 bg-light rounded-3 border text-center small text-muted <?php echo ($selectedPortal === 'admin') ? '' : 'd-none'; ?>">
                        <i class="fa-solid fa-lock text-danger me-1"></i>
                        <strong>Security Notice:</strong> Admin accounts cannot be created on this website. Access is granted solely via pre-configured database credentials.
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function switchPortal(portal) {
    const portalInput = document.getElementById('portalInput');
    const portalTitle = document.getElementById('portalTitle');
    const portalSubtitle = document.getElementById('portalSubtitle');
    const portalIcon = document.getElementById('portalIcon');
    const portalIconEl = document.getElementById('portalIconEl');
    const submitBtn = document.getElementById('submitBtn');
    const submitBtnText = document.getElementById('submitBtnText');
    const registerLinkSection = document.getElementById('registerLinkSection');
    const registerLink = document.getElementById('registerLink');
    const adminNoticeSection = document.getElementById('adminNoticeSection');
    const tabs = document.querySelectorAll('#loginPortalTabs .nav-link');

    portalInput.value = portal;

    tabs.forEach(t => {
        t.classList.remove('active', 'bg-danger', 'text-white');
        t.classList.add('text-secondary');
    });

    if (portal === 'admin') {
        tabs[2].classList.add('active', 'bg-danger', 'text-white');
        tabs[2].classList.remove('text-secondary');
        portalTitle.textContent = 'Admin Portal';
        portalSubtitle.textContent = 'Restricted system access. Authorized administrators only.';
        portalIcon.className = 'd-inline-flex p-3 rounded-4 mb-2 bg-danger text-white';
        portalIconEl.className = 'fa-solid fa-shield-halved fs-3';
        submitBtn.className = 'btn btn-danger w-100 py-2 rounded-pill fw-bold shadow-sm mb-3';
        submitBtnText.textContent = 'Admin Login';
        registerLinkSection.classList.add('d-none');
        adminNoticeSection.classList.remove('d-none');
    } else if (portal === 'owner') {
        tabs[1].classList.add('active');
        tabs[1].classList.remove('text-secondary');
        portalTitle.textContent = 'Landlord Login';
        portalSubtitle.textContent = 'Manage your listed properties, monitor views, and tenant inquiries.';
        portalIcon.className = 'd-inline-flex p-3 rounded-4 mb-2 bg-success text-white';
        portalIconEl.className = 'fa-solid fa-key fs-3';
        submitBtn.className = 'btn btn-success w-100 py-2 rounded-pill fw-bold shadow-sm mb-3';
        submitBtnText.textContent = 'Sign In as Landlord';
        registerLink.href = '<?php echo BASE_URL; ?>/register.php?role=owner';
        registerLinkSection.classList.remove('d-none');
        adminNoticeSection.classList.add('d-none');
    } else {
        tabs[0].classList.add('active');
        tabs[0].classList.remove('text-secondary');
        portalTitle.textContent = 'Tenant Login';
        portalSubtitle.textContent = 'Sign in to explore houses and find matches with our recommendation engine.';
        portalIcon.className = 'd-inline-flex p-3 rounded-4 mb-2 bg-primary text-white';
        portalIconEl.className = 'fa-solid fa-house-chimney-user fs-3';
        submitBtn.className = 'btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mb-3';
        submitBtnText.textContent = 'Sign In as Tenant';
        registerLink.href = '<?php echo BASE_URL; ?>/register.php?role=tenant';
        registerLinkSection.classList.remove('d-none');
        adminNoticeSection.classList.add('d-none');
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
