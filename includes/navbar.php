<?php
// includes/navbar.php
// Sidebar navigasi utama untuk halaman dashboard
$current_page = basename($_SERVER['PHP_SELF']);

$menu_items = [
    ['file' => 'dashboard.php',  'icon' => 'bi-grid-1x2-fill',    'label' => 'Dashboard'],
    ['file' => 'buku.php',       'icon' => 'bi-book-fill',         'label' => 'Data Buku'],
    ['file' => 'kategori.php',   'icon' => 'bi-tags-fill',         'label' => 'Kategori'],
    ['file' => 'anggota.php',    'icon' => 'bi-people-fill',       'label' => 'Anggota'],
    ['file' => 'peminjaman.php', 'icon' => 'bi-arrow-left-right',  'label' => 'Peminjaman'],
    ['file' => 'pengembalian.php','icon'=> 'bi-arrow-return-left', 'label' => 'Pengembalian'],
    ['file' => 'laporan.php',    'icon' => 'bi-file-earmark-bar-graph-fill', 'label' => 'Laporan'],
];
?>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-book-half"></i>
        </div>
        <div class="brand-text">
            <span class="brand-name">Pojok Baca</span>
            <span class="brand-tagline">Manajemen Buku</span>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <ul class="nav-list">
            <?php foreach ($menu_items as $item): ?>
            <li class="nav-item <?= $current_page === $item['file'] ? 'active' : '' ?>">
                <a href="<?= BASE_URL . $item['file'] ?>" class="nav-link-item">
                    <i class="<?= $item['icon'] ?> nav-icon"></i>
                    <span class="nav-label"><?= $item['label'] ?></span>
                    <?php if ($current_page === $item['file']): ?>
                    <span class="nav-indicator"></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <!-- User Info at Bottom -->
    <div class="sidebar-footer">
        <div class="user-avatar">
            <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'A', 0, 1)) ?>
        </div>
        <div class="user-info">
            <span class="user-name"><?= e($_SESSION['nama_lengkap'] ?? 'Admin') ?></span>
            <span class="user-role">Administrator</span>
        </div>
        <a href="<?= BASE_URL ?>logout.php" class="logout-btn" title="Logout">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</aside>

<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Top Navbar (Mobile + Breadcrumb) -->
<div class="topbar">
    <button class="topbar-toggle" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>
    <div class="topbar-breadcrumb">
        <span class="breadcrumb-home">
            <i class="bi bi-house-fill"></i>
        </span>
        <span class="breadcrumb-sep">/</span>
        <span class="breadcrumb-current"><?= defined('PAGE_TITLE') ? e(PAGE_TITLE) : 'Dashboard' ?></span>
    </div>
    <div class="topbar-right">
        <span class="topbar-date">
            <i class="bi bi-calendar3"></i>
            <?= date('d M Y') ?>
        </span>
    </div>
</div>
