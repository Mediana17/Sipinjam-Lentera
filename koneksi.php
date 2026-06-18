<?php
// =============================================
// KONFIGURASI DATABASE
// PerpusMini - Pojok Baca Lentera
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'perpusmini');

if (!defined('BASE_URL')) {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];
    $path = str_replace(basename($_SERVER['PHP_SELF']), '', $_SERVER['PHP_SELF']);
    define('BASE_URL', $protocol . $host . $path);
}

@$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if (mysqli_connect_errno()) {
    die("
    <div style='font-family:sans-serif;padding:40px;text-align:center;'>
        <h2 style='color:#e74c3c;'>⚠️ Koneksi Database Gagal</h2>
        <p>" . $conn->connect_error . "</p>
        <p>Pastikan XAMPP/MySQL sudah berjalan dan database <strong>" . DB_NAME . "</strong> sudah dibuat.</p>
    </div>
    ");
}

// Set charset UTF-8
$conn->set_charset("utf8mb4");
?>
