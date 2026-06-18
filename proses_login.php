<?php
// proses_login.php — Memproses form login

require_once 'koneksi.php';
require_once 'includes/auth.php';

// Jika sudah login, langsung ke dashboard
if (isLoggedIn()) {
    redirect(BASE_URL . 'dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validasi input kosong
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        // Cari user berdasarkan username
        $stmt = $conn->prepare("SELECT id_user, username, password, nama_lengkap FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            // Login berhasil
            setUserSession($user);
            redirect(BASE_URL . 'dashboard.php');
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

// Simpan error ke session agar bisa ditampilkan di login.php
$_SESSION['login_error'] = $error;
redirect(BASE_URL . 'login.php');
