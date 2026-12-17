<?php

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'housematch_db');
define('DB_PORT', '3306');

function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            
            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, "Unknown database") !== false) {
                die("
                <div style='font-family:sans-serif; max-width:600px; margin:50px auto; padding:24px; border:1px solid #fecaca; background:#fef2f2; border-radius:12px; color:#991b1b;'>
                    <h2 style='margin-top:0;'>Database Not Initialized</h2>
                    <p>Database <code>" . htmlspecialchars(DB_NAME) . "</code> does not exist yet.</p>
                    <p><a href='/6thsem/database/setup.php' style='display:inline-block; padding:10px 18px; background:#dc2626; color:#fff; text-decoration:none; border-radius:8px; font-weight:600;'>Click here to Run 1-Click Database Setup</a></p>
                </div>
                ");
            }
            die("<div style='font-family:sans-serif; padding:30px; text-align:center;'><h3>Database Connection Error:</h3><p>" . htmlspecialchars($errorMessage) . "</p><p>Please make sure MySQL is running in XAMPP or your local server.</div>");
        }
    }
    return $pdo;
}
