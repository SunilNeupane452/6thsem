<?php

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');
define('DB_NAME', 'housematch_db');

$message = '';
$status = '';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? '';

if ($requestMethod === 'POST' || (php_sapi_name() === 'cli')) {
    try {
        
        $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        
        $sqlFile = __DIR__ . '/schema.sql';
        if (!file_exists($sqlFile)) {
            throw new Exception("schema.sql file not found at " . $sqlFile);
        }

        $sql = file_get_contents($sqlFile);

        
        $freshHash = password_hash('password123', PASSWORD_BCRYPT);
        $adminHash = password_hash('984296', PASSWORD_BCRYPT);
        $sql = str_replace('$2y$10$b5jGgP2gP.Q4q5v5f2W48uV6E0e9N9O5V5b5jGgP2gP.Q4q5v5f2W', $freshHash, $sql);
        $sql = str_replace('$2y$10$984296HASHPLACEHOLDER_REPLACED_IN_SETUP_PHP', $adminHash, $sql);

        
        $pdo->exec($sql);

        $status = 'success';
        $message = "Database 'housematch_db' created and initialized successfully with all sample properties, users, and recommendations!";
    } catch (Exception $e) {
        $status = 'error';
        $message = "Setup failed: " . $e->getMessage();
    }

    if (php_sapi_name() === 'cli') {
        echo ($status === 'success' ? "[SUCCESS] " : "[ERROR] ") . $message . "\n";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HouseMatch - Database Setup & Seeder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background: #f8fafc; font-family: system-ui, -apple-system, sans-serif; }
        .setup-card { max-width: 650px; margin: 60px auto; border-radius: 16px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>

<div class="container">
    <div class="card setup-card shadow-lg p-4 p-md-5 bg-white">
        <div class="text-center mb-4">
            <div class="bg-primary text-white d-inline-flex p-3 rounded-4 mb-3">
                <i class="fa-solid fa-database fs-2"></i>
            </div>
            <h3 class="fw-bold text-dark">HouseMatch Database Setup</h3>
            <p class="text-muted">Initialize the MySQL database, create all required tables, and seed realistic demo listings and user accounts.</p>
        </div>

        <?php if ($status === 'success'): ?>
            <div class="alert alert-success border-0 shadow-sm p-4 rounded-3 text-center mb-4">
                <i class="fa-solid fa-circle-check fs-1 text-success mb-2"></i>
                <h5 class="fw-bold mb-1">Database Initialized Successfully!</h5>
                <p class="small text-muted mb-3"><?php echo htmlspecialchars($message); ?></p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="../index.php" class="btn btn-primary px-4 fw-semibold">Go to Homepage</a>
                    <a href="../login.php" class="btn btn-outline-secondary px-4 fw-semibold">Login Portal</a>
                </div>
            </div>

            <div class="card bg-light border-0 p-3 mb-3">
                <h6 class="fw-bold text-dark mb-2">Default Demo Credentials:</h6>
                <ul class="list-unstyled small mb-0 font-monospace">
                    <li><strong>Admin:</strong> sunilneupane112@gmail.com | <em>984296</em></li>
                    <li><strong>Landlord:</strong> rajesh.owner@gmail.com | <em>password123</em></li>
                    <li><strong>Tenant:</strong> aarav.tenant@gmail.com | <em>password123</em></li>
                </ul>
            </div>
        <?php elseif ($status === 'error'): ?>
            <div class="alert alert-danger border-0 shadow-sm p-4 rounded-3 mb-4">
                <i class="fa-solid fa-circle-xmark fs-2 text-danger mb-2"></i>
                <h5 class="fw-bold mb-1">Database Initialization Failed</h5>
                <p class="small mb-0"><?php echo htmlspecialchars($message); ?></p>
                <hr>
                <p class="small text-muted mb-0">Please verify that MySQL is started in XAMPP on port 3306 with username 'root' and empty password.</p>
            </div>
        <?php endif; ?>

        <?php if ($status !== 'success'): ?>
            <form method="POST">
                <div class="card bg-light border-0 p-3 mb-4">
                    <h6 class="fw-bold text-dark mb-2">Database Configuration:</h6>
                    <div class="row g-2 small text-muted">
                        <div class="col-6">Host: <code>localhost:3306</code></div>
                        <div class="col-6">User: <code>root</code></div>
                        <div class="col-6">Password: <code>(empty)</code></div>
                        <div class="col-6">Database Name: <code>housematch_db</code></div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                    <i class="fa-solid fa-play"></i> Run 1-Click Database Setup & Seed
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
