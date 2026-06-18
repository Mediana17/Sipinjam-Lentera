<?php
// dashboard.php — Dashboard Utama Admin

require_once 'includes/auth.php';
requireLogin();

define('PAGE_TITLE', 'Dashboard');

// =============================================
// Ambil Data KPI
// =============================================

// Total buku (jumlah judul)
$total_buku = $conn->query("SELECT COUNT(*) as total FROM buku")->fetch_assoc()['total'];

// Total anggota
$total_anggota = $conn->query("SELECT COUNT(*) as total FROM anggota")->fetch_assoc()['total'];

// Sedang dipinjam
$total_dipinjam = $conn->query("SELECT COUNT(*) as total FROM peminjaman WHERE status = 'dipinjam'")->fetch_assoc()['total'];

// Terlambat
$total_terlambat = $conn->query("SELECT COUNT(*) as total FROM peminjaman WHERE status = 'terlambat' OR (status = 'dipinjam' AND batas_kembali < CURDATE())")->fetch_assoc()['total'];

// =============================================
// Data Chart: Distribusi Kategori
// =============================================
$kategori_data  = [];
$kategori_label = [];
$res_kat = $conn->query("
    SELECT k.nama_kategori, COUNT(b.id_buku) as jumlah
    FROM kategori k
    LEFT JOIN buku b ON b.id_kategori = k.id_kategori
    GROUP BY k.id_kategori
");
while ($row = $res_kat->fetch_assoc()) {
    $kategori_label[] = $row['nama_kategori'];
    $kategori_data[]  = (int)$row['jumlah'];
}

// Data Chart: Status Peminjaman
$status_data = [
    $conn->query("SELECT COUNT(*) as c FROM peminjaman WHERE status='dipinjam'")->fetch_assoc()['c'],
    $conn->query("SELECT COUNT(*) as c FROM peminjaman WHERE status='dikembalikan'")->fetch_assoc()['c'],
    $conn->query("SELECT COUNT(*) as c FROM peminjaman WHERE status='terlambat'")->fetch_assoc()['c'],
];

// =============================================
// 5 Peminjaman Terbaru
// =============================================
$peminjaman_terbaru = $conn->query("
    SELECT p.id_peminjaman, a.nama_anggota, p.tanggal_pinjam, p.batas_kembali, p.status,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
    FROM peminjaman p
    JOIN anggota a ON a.id_anggota = p.id_anggota
    JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    JOIN buku b ON b.id_buku = dp.id_buku
    GROUP BY p.id_peminjaman
    ORDER BY p.tanggal_pinjam DESC
    LIMIT 5
");

// =============================================
// Jatuh Tempo Dalam 7 Hari
// =============================================
$jatuh_tempo = $conn->query("
    SELECT a.nama_anggota, p.batas_kembali,
           DATEDIFF(p.batas_kembali, CURDATE()) as sisa_hari,
           GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
    FROM peminjaman p
    JOIN anggota a ON a.id_anggota = p.id_anggota
    JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    JOIN buku b ON b.id_buku = dp.id_buku
    WHERE p.status = 'dipinjam'
      AND p.batas_kembali <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    GROUP BY p.id_peminjaman
    ORDER BY p.batas_kembali ASC
    LIMIT 5
");

include 'includes/header.php';
?>

<?php include 'includes/navbar.php'; ?>

<div class="main-content">
    <div class="page-body">

        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Selamat datang, <strong><?= e($_SESSION['nama_lengkap']) ?></strong> — <?= date('l, d F Y') ?></p>
        </div>

        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon teal"><i class="bi bi-book-fill"></i></div>
                <div class="kpi-info">
                    <div class="kpi-value"><?= $total_buku ?></div>
                    <div class="kpi-label">Total Koleksi Buku</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon blue"><i class="bi bi-people-fill"></i></div>
                <div class="kpi-info">
                    <div class="kpi-value"><?= $total_anggota ?></div>
                    <div class="kpi-label">Total Anggota</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon amber"><i class="bi bi-arrow-left-right"></i></div>
                <div class="kpi-info">
                    <div class="kpi-value"><?= $total_dipinjam ?></div>
                    <div class="kpi-label">Sedang Dipinjam</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon red"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <div class="kpi-info">
                    <div class="kpi-value"><?= $total_terlambat ?></div>
                    <div class="kpi-label">Terlambat Kembali</div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="chart-grid">
            <!-- Donut: Distribusi Kategori -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="bi bi-pie-chart-fill"></i> Distribusi Kategori Buku</div>
                </div>
                <div class="card-body" style="display:flex;align-items:center;gap:32px;flex-wrap:wrap;">
                    <div style="position:relative;width:200px;height:200px;flex-shrink:0;">
                        <canvas id="chartKategori"></canvas>
                    </div>
                    <div id="legendKategori" style="flex:1;display:flex;flex-direction:column;gap:10px;"></div>
                </div>
            </div>

            <!-- Donut: Status Peminjaman -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="bi bi-circle-half"></i> Status Peminjaman</div>
                </div>
                <div class="card-body" style="display:flex;flex-direction:column;align-items:center;gap:16px;">
                    <div style="width:160px;height:160px;">
                        <canvas id="chartStatus"></canvas>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px;width:100%;">
                        <div style="display:flex;align-items:center;justify-content:space-between;font-size:.82rem;">
                            <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:#2563eb;display:inline-block;"></span> Dipinjam</span>
                            <strong><?= $status_data[0] ?></strong>
                        </div>
                        <div style="display:flex;align-items:center;justify-content:space-between;font-size:.82rem;">
                            <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:#22c55e;display:inline-block;"></span> Dikembalikan</span>
                            <strong><?= $status_data[1] ?></strong>
                        </div>
                        <div style="display:flex;align-items:center;justify-content:space-between;font-size:.82rem;">
                            <span style="display:flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:#ef4444;display:inline-block;"></span> Terlambat</span>
                            <strong><?= $status_data[2] ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Tabel + Jatuh Tempo -->
        <div style="display:grid;grid-template-columns:1fr 380px;gap:20px;">

            <!-- Peminjaman Terbaru -->
            <div class="card table-card">
                <div class="card-header">
                    <div class="card-title"><i class="bi bi-clock-history"></i> Peminjaman Terbaru</div>
                    <a href="<?= BASE_URL ?>peminjaman.php" style="font-size:.8rem;color:var(--pink-600);font-weight:600;">Lihat Semua →</a>
                </div>
                <div class="table-wrapper">
                    <table class="pm-table">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th>Buku</th>
                                <th>Tgl Pinjam</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($peminjaman_terbaru->num_rows === 0): ?>
                            <tr><td colspan="4" style="text-align:center;color:var(--gray-400);padding:28px;">Belum ada transaksi</td></tr>
                        <?php else: ?>
                            <?php while ($row = $peminjaman_terbaru->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= e($row['nama_anggota']) ?></strong></td>
                                <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e($row['judul_buku']) ?>">
                                    <?= e(mb_strimwidth($row['judul_buku'], 0, 40, '...')) ?>
                                </td>
                                <td><?= date('d M Y', strtotime($row['tanggal_pinjam'])) ?></td>
                                <td>
                                    <span class="badge-pm badge-<?= $row['status'] ?>">
                                        <?= ucfirst($row['status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Jatuh Tempo -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="bi bi-alarm-fill" style="color:var(--amber-500);"></i> Jatuh Tempo Segera</div>
                </div>
                <div class="card-body" style="padding:0;">
                    <?php if ($jatuh_tempo->num_rows === 0): ?>
                        <div style="padding:24px;text-align:center;color:var(--gray-400);font-size:.875rem;">
                            <i class="bi bi-check2-circle" style="font-size:2rem;color:var(--green-500);display:block;margin-bottom:8px;"></i>
                            Tidak ada yang jatuh tempo
                        </div>
                    <?php else: ?>
                        <?php while ($row = $jatuh_tempo->fetch_assoc()):
                            $sisa = (int)$row['sisa_hari'];
                            $is_late = $sisa < 0;
                            $color   = $is_late ? 'var(--red-500)' : ($sisa <= 2 ? 'var(--amber-600)' : 'var(--gray-500)');
                        ?>
                        <div style="padding:14px 20px;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;gap:12px;">
                            <div style="width:36px;height:36px;border-radius:10px;background:<?= $is_late ? 'var(--red-100)' : 'var(--amber-100)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.9rem;color:<?= $color ?>;">
                                <i class="bi bi-<?= $is_late ? 'exclamation-triangle-fill' : 'clock-fill' ?>"></i>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-size:.85rem;font-weight:600;color:var(--gray-800);"><?= e($row['nama_anggota']) ?></div>
                                <div style="font-size:.75rem;color:var(--gray-500);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($row['judul_buku']) ?></div>
                            </div>
                            <div style="text-align:right;flex-shrink:0;">
                                <div style="font-size:.8rem;font-weight:700;color:<?= $color ?>;">
                                    <?= $is_late ? abs($sisa) . ' hr terlambat' : ($sisa === 0 ? 'Hari ini' : $sisa . ' hr lagi') ?>
                                </div>
                                <div style="font-size:.72rem;color:var(--gray-400);">
                                    <?= date('d M', strtotime($row['batas_kembali'])) ?>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div><!-- end bottom row -->

    </div><!-- end page-body -->
</div><!-- end main-content -->

<!-- Chart.js Scripts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const tealPalette = ['#14b8a6','#f59e0b','#3b82f6','#a78bfa','#f97316','#22c55e'];

// Chart Kategori (Donut)
const ctxKat = document.getElementById('chartKategori').getContext('2d');
const katLabels = <?= json_encode($kategori_label) ?>;
const katData   = <?= json_encode($kategori_data) ?>;

const chartKat = new Chart(ctxKat, {
    type: 'doughnut',
    data: {
        labels: katLabels,
        datasets: [{
            data: katData,
            backgroundColor: tealPalette,
            borderWidth: 3,
            borderColor: '#fff',
            hoverOffset: 6,
        }]
    },
    options: {
        cutout: '68%',
        plugins: { legend: { display: false }, tooltip: { callbacks: {
            label: ctx => ` ${ctx.label}: ${ctx.raw} buku`
        }}},
        animation: { animateScale: true }
    }
});

// Build custom legend
const legend = document.getElementById('legendKategori');
katLabels.forEach((label, i) => {
    legend.innerHTML += `
        <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;">
            <span style="width:12px;height:12px;border-radius:3px;background:${tealPalette[i]};flex-shrink:0;"></span>
            <span style="color:#374151;flex:1;">${label}</span>
            <strong style="color:#111827;">${katData[i]}</strong>
        </div>`;
});

// Chart Status (Donut)
const ctxSt = document.getElementById('chartStatus').getContext('2d');
new Chart(ctxSt, {
    type: 'doughnut',
    data: {
        labels: ['Dipinjam', 'Dikembalikan', 'Terlambat'],
        datasets: [{
            data: <?= json_encode($status_data) ?>,
            backgroundColor: ['#2563eb','#22c55e','#ef4444'],
            borderWidth: 3,
            borderColor: '#fff',
            hoverOffset: 6,
        }]
    },
    options: {
        cutout: '65%',
        plugins: { legend: { display: false } },
        animation: { animateScale: true }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
