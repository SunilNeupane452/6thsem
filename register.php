<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$pageTitle = "Register - HouseMatch";
$selectedRole = trim($_GET['role'] ?? 'tenant');
if (!in_array($selectedRole, ['tenant', 'owner'])) {
    $selectedRole = 'tenant';
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = trim($_POST['role'] ?? 'tenant');
    $password = $_POST['password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (!in_array($role, ['tenant', 'owner'])) {
        $role = 'tenant';
    }

    if (empty($fullName) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirmPass) {
        $error = "Passwords do not match.";
    } else {
        $pdo = getDBConnection();

        
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = "An account with this email address already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password, phone, role, status)
                VALUES (?, ?, ?, ?, ?, 'active')
            ");
            $stmt->execute([$fullName, $email, $hash, $phone, $role]);
            $newUserId = $pdo->lastInsertId();

            
            if ($role === 'tenant') {
                $prefStmt = $pdo->prepare("
                    INSERT INTO user_preferences (user_id, min_budget, max_budget, preferred_type, preferred_bedrooms, preferred_bathrooms)
                    VALUES (?, 5000, 35000, 'Apartment', 2, 1)
                ");
                $prefStmt->execute([$newUserId]);
            }

            
            $_SESSION['user'] = [
                'id' => $newUserId,
                'full_name' => $fullName,
                'email' => $email,
                'role' => $role,
                'phone' => $phone,
                'avatar' => 'default-avatar.png'
            ];

            setFlash('success', "Welcome to HouseMatch, {$fullName}! Your account has been created.");

            if ($role === 'owner') {
                header("Location: " . BASE_URL . "/owner/index.php");
            } else {
                header("Location: " . BASE_URL . "/profile.php");
            }
            exit;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card p-4 p-md-5 rounded-4 border shadow-lg bg-white">
                <div class="text-center mb-4">
                    <div class="bg-primary text-white d-inline-flex p-3 rounded-4 mb-2">
                        <i class="fa-solid fa-user-plus fs-3"></i>
                    </div>
                    <h3 class="fw-bold text-dark">Join HouseMatch</h3>
                    <p class="text-muted small">Choose your account type and start finding or listing rental houses.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger p-3 rounded-3 small mb-3">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <!-- Role Switcher -->
                    <label class="form-label small fw-bold text-muted d-block text-center mb-2">I want to join as:</label>
                    <div class="row g-2 mb-4">
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="role" id="roleTenant" value="tenant" <?php echo $selectedRole === 'tenant' ? 'checked' : ''; ?> autocomplete="off">
                            <label class="btn btn-outline-primary w-100 py-2 rounded-3 text-center" for="roleTenant">
                                <i class="fa-solid fa-user me-1 d-block mb-1 fs-5"></i>
                                <span class="fw-bold">Tenant</span>
                                <small class="d-block text-muted" style="font-size: 0.7rem;">Looking for a Rental</small>
                            </label>
                        </div>
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="role" id="roleOwner" value="owner" <?php echo $selectedRole === 'owner' ? 'checked' : ''; ?> autocomplete="off">
                            <label class="btn btn-outline-primary w-100 py-2 rounded-3 text-center" for="roleOwner">
                                <i class="fa-solid fa-key me-1 d-block mb-1 fs-5"></i>
                                <span class="fw-bold">Landlord</span>
                                <small class="d-block text-muted" style="font-size: 0.7rem;">Listing Properties</small>
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Full Name</label>
                        <input type="text" name="full_name" class="form-control" placeholder="e.g. Ramesh Shrestha" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="name@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" placeholder="+977 98..." value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>

                    <div class="row g-2 mb-4">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-muted">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Min. 6 chars" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-muted">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Re-type" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mb-3">
                        <i class="fa-solid fa-user-plus me-1"></i> Register Account
                    </button>

                    <div class="text-center small text-muted">
                        Already have an account? <a href="<?php echo BASE_URL; ?>/login.php" class="fw-bold text-primary text-decoration-none">Sign In</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
