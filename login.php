<?php
// login.php — Halaman Login Admin PerpusMini

require_once 'koneksi.php';
require_once 'includes/auth.php';

// Sudah login? Langsung ke dashboard
if (isLoggedIn()) {
    redirect(BASE_URL . 'dashboard.php');
}

// Ambil pesan error dari session
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — PerpusMini</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fraunces:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        /* Minimalist Floral Login Design */
        .deco-flower {
            position: absolute;
            opacity: .08;
            font-size: 120px;
            line-height: 1;
        }
        .deco-flower.f1 { top: 10%; left: -30px; }
        .deco-flower.f2 { bottom: 15%; right: -40px; }

        .login-divider {
            display: flex; align-items: center; gap: 12px;
            margin: 24px 0 20px;
            color: #d1d5db; font-size: .75rem;
        }
        .login-divider::before,
        .login-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }

        .login-footer-note {
            text-align: center;
            font-size: .75rem;
            color: #9ca3af;
            margin-top: 28px;
        }

        .show-password-btn {
            position: absolute;
            right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none;
            color: #9ca3af; cursor: pointer; font-size: .95rem;
            transition: color .2s;
        }
        .show-password-btn:hover { color: #ec4899; }

        .feature-list {
            margin-top: 36px;
            display: flex; flex-direction: column; gap: 12px;
        }
        .feature-item {
            display: flex; align-items: flex-start; gap: 10px;
        }
        .feature-icon {
            width: 28px; height: 28px;
            background: linear-gradient(135deg, rgba(236,72,153,.2), rgba(168,85,247,.2));
            border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            font-size: .85rem; color: var(--pink-600);
            flex-shrink: 0;
            margin-top: 1px;
        }
        .feature-text { font-size: .8rem; color: rgba(255,255,255,.7); line-height: 1.4; }

        .login-info-box {
            background: var(--pink-50);
            border: 1px solid var(--pink-100);
            border-radius: var(--radius-md);
            padding: 12px 14px;
            font-size: .75rem;
            color: var(--pink-700);
        }
        .login-info-box code {
            background: var(--white);
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 600;
            margin: 0 3px;
        }
    </style>
</head>
<body>
<div class="login-page">

    <!-- LEFT PANEL -->
    <div class="login-left">
        <div class="deco-flower f1">🌸</div>
        <div class="deco-flower f2">🌷</div>

        <div class="login-left-content">
            <div class="login-logo">
                <i class="bi bi-book-half"></i>
            </div>

            <h1 class="login-headline">
                Pojok Baca<br>
                <em>Mudah & Rapi</em>
            </h1>

            <p class="login-desc">
                Kelola koleksi buku, anggota, dan peminjaman 
                untuk Pojok Baca RT Anda dengan mudah.
            </p>

            <div class="feature-list">
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-check"></i></div>
                    <span class="feature-text">Kelola peminjaman & pengembalian buku</span>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-check"></i></div>
                    <span class="feature-text">Pantau status buku real-time</span>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-check"></i></div>
                    <span class="feature-text">Laporan sirkulasi lengkap & siap cetak</span>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL (Form Login) -->
    <div class="login-right">
        <div class="login-box">

            <h2 class="login-box-title">Selamat Datang 👋</h2>
            <p class="login-box-subtitle">Masuk ke panel manajemen Pojok Baca</p>

            <?php if (!empty($error)): ?>
            <div class="login-error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= e($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>proses_login.php" id="loginForm">

                <!-- Username -->
                <div class="login-field">
                    <label for="username" class="login-label">Username</label>
                    <div class="login-input-wrap">
                        <i class="bi bi-person login-input-icon"></i>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="login-input"
                            placeholder="Username"
                            value="<?= e($_POST['username'] ?? '') ?>"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <!-- Password -->
                <div class="login-field">
                    <label for="password" class="login-label">Password</label>
                    <div class="login-input-wrap">
                        <i class="bi bi-lock login-input-icon"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="login-input"
                            placeholder="Password"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="show-password-btn" id="togglePass" title="Tampilkan/sembunyikan password">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-btn" id="loginBtn">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Masuk
                </button>

            </form>


            <p class="login-footer-note">
                &copy; <?= date('Y') ?> Pojok Baca &mdash; Dikelola Relawan
            </p>
        </div>
    </div>

</div>

<script>
// Toggle password visibility
document.getElementById('togglePass').addEventListener('click', function() {
    const input = document.getElementById('password');
    const icon  = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
});

// Loading state saat submit
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-arrow-repeat" style="animation:spin .8s linear infinite;display:inline-block;"></i> Memverifikasi...';
});
</script>
<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>
</body>
</html>
