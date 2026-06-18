<?php
// laporan.php — Modul Anggota 4: Laporan & Export PDF
// SiPinjam Lentera — Pojok Baca Lentera

require_once 'koneksi.php';
require_once 'includes/auth.php';
requireLogin();

define('PAGE_TITLE', 'Laporan Peminjaman');

// ============================================================
// UPDATE STATUS TERLAMBAT — on-demand (BR-15)
// ============================================================
$conn->query("
    UPDATE peminjaman
    SET status = 'terlambat'
    WHERE batas_kembali < CURDATE()
      AND status = 'dipinjam'
");

// ============================================================
// FILTER INPUT (dengan validasi)
// ============================================================
$filter_status    = $_GET['status']       ?? '';
$filter_dari      = $_GET['tanggal_dari'] ?? '';
$filter_sampai    = $_GET['tanggal_sampai'] ?? '';

// Validasi format tanggal
$valid_dari   = (bool)DateTime::createFromFormat('Y-m-d', $filter_dari);
$valid_sampai = (bool)DateTime::createFromFormat('Y-m-d', $filter_sampai);
if (!$valid_dari)   $filter_dari   = '';
if (!$valid_sampai) $filter_sampai = '';
// Validasi rentang tanggal
if ($filter_dari && $filter_sampai && $filter_dari > $filter_sampai) {
    $err_filter = 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.';
    $filter_dari = $filter_sampai = '';
}

// ============================================================
// QUERY LAPORAN (JOIN 4 tabel)
// ============================================================
$where_clauses = [];
$params        = [];
$param_types   = '';

if (in_array($filter_status, ['dipinjam','terlambat','dikembalikan'])) {
    $where_clauses[] = 'p.status = ?';
    $params[]        = $filter_status;
    $param_types    .= 's';
}
if ($filter_dari) {
    $where_clauses[] = 'p.tanggal_pinjam >= ?';
    $params[]        = $filter_dari;
    $param_types    .= 's';
}
if ($filter_sampai) {
    $where_clauses[] = 'p.tanggal_pinjam <= ?';
    $params[]        = $filter_sampai;
    $param_types    .= 's';
}

$where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$sql = "
    SELECT
        p.id_peminjaman,
        a.nama_anggota,
        p.tanggal_pinjam,
        p.batas_kembali,
        p.tanggal_kembali      AS tanggal_kembali_aktual,
        p.status,
        GROUP_CONCAT(b.judul ORDER BY b.judul SEPARATOR ' | ') AS judul_buku,
        COUNT(dp.id_buku) AS jumlah_buku
    FROM peminjaman p
    JOIN anggota a        ON a.id_anggota    = p.id_anggota
    JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    JOIN buku b           ON b.id_buku       = dp.id_buku
    $where_sql
    GROUP BY p.id_peminjaman
    ORDER BY p.tanggal_pinjam DESC
";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$hasil = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ============================================================
// RINGKASAN STATISTIK LAPORAN
// ============================================================
$stat_total       = count($hasil);
$stat_dipinjam    = count(array_filter($hasil, fn($r) => $r['status'] === 'dipinjam'));
$stat_terlambat   = count(array_filter($hasil, fn($r) => $r['status'] === 'terlambat'));
$stat_dikembalikan = count(array_filter($hasil, fn($r) => $r['status'] === 'dikembalikan'));

require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="main-content">
<div class="page-body">

    <!-- Page Header -->
    <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h1 class="page-title"><i class="bi bi-file-earmark-bar-graph-fill me-2"></i>Laporan Peminjaman</h1>
            <p class="page-subtitle text-muted">Rekap & riwayat seluruh transaksi perpustakaan</p>
        </div>
        <a href="export_pdf.php?status=<?= urlencode($filter_status) ?>&tanggal_dari=<?= urlencode($filter_dari) ?>&tanggal_sampai=<?= urlencode($filter_sampai) ?>"
           class="btn-primary-custom" target="_blank">
            <i class="bi bi-file-earmark-pdf-fill me-2"></i>Export PDF
        </a>
    </div>

    <?php if (!empty($err_filter)): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($err_filter) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-mini-card">
                <div class="stat-mini-icon" style="background:var(--teal-100);color:var(--teal-700)">
                    <i class="bi bi-journal-text"></i>
                </div>
                <div>
                    <div class="stat-mini-num"><?= $stat_total ?></div>
                    <div class="stat-mini-label">Total Transaksi</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-mini-card">
                <div class="stat-mini-icon" style="background:#dbeafe;color:#1d4ed8">
                    <i class="bi bi-arrow-left-right"></i>
                </div>
                <div>
                    <div class="stat-mini-num"><?= $stat_dipinjam ?></div>
                    <div class="stat-mini-label">Dipinjam</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-mini-card">
                <div class="stat-mini-icon" style="background:var(--red-100);color:var(--red-500)">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <div class="stat-mini-num"><?= $stat_terlambat ?></div>
                    <div class="stat-mini-label">Terlambat</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-mini-card">
                <div class="stat-mini-icon" style="background:var(--green-100);color:var(--green-500)">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div>
                    <div class="stat-mini-num"><?= $stat_dikembalikan ?></div>
                    <div class="stat-mini-label">Dikembalikan</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card-custom mb-4">
        <div class="card-custom-header">
            <i class="bi bi-funnel-fill me-2"></i>Filter Laporan
        </div>
        <div class="card-custom-body">
            <form method="GET" action="laporan.php" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label-custom">Status Peminjaman</label>
                    <select name="status" class="form-select form-select-custom">
                        <option value="">— Semua Status —</option>
                        <option value="dipinjam"    <?= $filter_status==='dipinjam'    ? 'selected':'' ?>>Dipinjam</option>
                        <option value="terlambat"   <?= $filter_status==='terlambat'   ? 'selected':'' ?>>Terlambat</option>
                        <option value="dikembalikan"<?= $filter_status==='dikembalikan'? 'selected':'' ?>>Dikembalikan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Tanggal Mulai</label>
                    <input type="date" name="tanggal_dari" class="form-control form-control-custom"
                           value="<?= e($filter_dari) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Tanggal Akhir</label>
                    <input type="date" name="tanggal_sampai" class="form-control form-control-custom"
                           value="<?= e($filter_sampai) ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn-primary-custom flex-fill">
                        <i class="bi bi-search me-1"></i>Filter
                    </button>
                    <a href="laporan.php" class="btn-outline-custom flex-fill text-center">
                        <i class="bi bi-x-lg me-1"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Laporan -->
    <div class="card-custom">
        <div class="card-custom-header d-flex align-items-center justify-content-between">
            <span><i class="bi bi-table me-2"></i>Data Laporan</span>
            <span class="badge" style="background:var(--teal-100);color:var(--teal-700);font-weight:600;padding:5px 12px;border-radius:20px;">
                <?= $stat_total ?> transaksi
            </span>
        </div>
        <div class="card-custom-body p-0">
            <?php if (empty($hasil)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox" style="font-size:2.5rem;opacity:.3"></i>
                <p class="mt-2 mb-0">Tidak ada data yang sesuai filter.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:48px">#</th>
                            <th>Nama Anggota</th>
                            <th>Judul Buku</th>
                            <th class="text-center">Jml</th>
                            <th>Tgl Pinjam</th>
                            <th>Batas Kembali</th>
                            <th>Tgl Kembali Aktual</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($hasil as $i => $row): ?>
                        <tr>
                            <td class="text-center text-muted"><?= $i + 1 ?></td>
                            <td><strong><?= e($row['nama_anggota']) ?></strong></td>
                            <td>
                                <div class="buku-list-laporan"><?= e($row['judul_buku']) ?></div>
                            </td>
                            <td class="text-center">
                                <span class="badge-count"><?= $row['jumlah_buku'] ?></span>
                            </td>
                            <td><?= date('d M Y', strtotime($row['tanggal_pinjam'])) ?></td>
                            <td><?= date('d M Y', strtotime($row['batas_kembali'])) ?></td>
                            <td>
                                <?php if ($row['tanggal_kembali_aktual']): ?>
                                    <?= date('d M Y', strtotime($row['tanggal_kembali_aktual'])) ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($row['status'] === 'dipinjam'): ?>
                                    <span class="badge-status dipinjam">Dipinjam</span>
                                <?php elseif ($row['status'] === 'terlambat'): ?>
                                    <span class="badge-status terlambat">Terlambat</span>
                                <?php else: ?>
                                    <span class="badge-status dikembalikan">Dikembalikan</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- .page-body -->
</div><!-- .main-content -->

<?php require_once 'includes/footer.php'; ?>
