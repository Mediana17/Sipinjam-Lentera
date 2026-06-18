<?php
// =============================================
// AUTH HELPER - Session & Keamanan
// =============================================

// Masukkan koneksi secara otomatis agar BASE_URL dan $conn tersedia
// Gunakan __DIR__ agar path selalu tepat meskipun dipanggil dari folder berbeda
require_once __DIR__ . '/../koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek apakah user sudah login.
 * Jika belum, redirect ke halaman login.
 */
function requireLogin() {
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "login.php");
        exit();
    }
}

/**
 * Cek apakah user sudah login (tanpa redirect).
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Simpan data user ke session setelah login berhasil.
 */
function setUserSession($user) {
    $_SESSION['user_id']       = $user['id_user'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['nama_lengkap']  = $user['nama_lengkap'];
    $_SESSION['login_time']    = time();
}

/**
 * Hapus semua session dan logout.
 */
function logout() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Redirect helper.
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Sanitize output untuk XSS prevention.
 */
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
?>
