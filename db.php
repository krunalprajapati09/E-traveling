<?php

$host = getenv('DB_HOST') ?: "127.0.0.1";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : "";
$db   = getenv('DB_NAME') ?: "user_system";
$port = (int)(getenv('DB_PORT') ?: 3306);

try {
    $conn = mysqli_connect($host, $user, $pass, $db, $port);
    mysqli_set_charset($conn, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("<div style='font-family: sans-serif; text-align: center; margin-top: 100px;'>
            <h2 style='color: #ff4b4b;'>Database Connection Failed!</h2>
            <p>Please check your database configuration in <b>db.php</b> or start <b>MySQL</b> in XAMPP.</p>
         </div>");
}

function fix_image_path($path) {
    $path = trim((string)$path);
    if (empty($path)) return 'img/default.jpg';
    if (strpos($path, 'http') === 0) return $path;

    $resolved = (strpos($path, '/') !== false || strpos($path, '\\') !== false)
        ? str_replace('\\', '/', $path)
        : 'uploads/packages/imges/' . $path;

    // Check relative to project root (__DIR__) so it works from both root and admin/
    if (file_exists(__DIR__ . '/' . ltrim($resolved, '/'))) {
        return $resolved;
    }
    return 'img/default.jpg';
}

// --- AUTO-CREATE SETTINGS TABLE FOR API KEYS ---
$conn->query("CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT
)");

$check_set = $conn->query("SELECT * FROM settings");
if ($check_set->num_rows == 0) {
    $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES 
        ('admin_upi_id', 'merchant@upi'), 
        ('skip_payment', '1')"); // Default skip is ON
}

$conn->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('admin_upi_id', 'merchant@upi')");

?>