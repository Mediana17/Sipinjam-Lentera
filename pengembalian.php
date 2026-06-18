<?php
// pengembalian.php — Modul Anggota 3: Proses Pengembalian Buku
// Nyambung ke: koneksi.php & auth.php (Anggota 1), tabel buku & anggota (Anggota 2)

require_once 'koneksi.php';
require_once 'includes/auth.php';
requireLogin();

define('PAGE_TITLE', 'Pengembalian');

// ============================================================
// UPDATE STATUS TERLAMBAT — on-demand (BR-15)
// ============================================================
$conn->query("
    UPDATE peminjaman
    SET status = 'terlambat'
    WHERE batas_kembali < CURDATE()
      AND status = 'dipinjam'
");

$error   = '';
$success = '';

// ============================================================
// PROSES KONFIRMASI PENGEMBALIAN (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'kembalikan') {

    $id_peminjaman = (int)($_POST['id_peminjaman'] ?? 0);

    if ($id_peminjaman <= 0) {
        $error = 'ID peminjaman tidak valid.';
    } else {
        // Ambil data transaksi & pastikan statusnya bisa dikembalikan
        $stmt = $conn->prepare("
            SELECT p.*, a.nama_anggota
            FROM peminjaman p
            JOIN anggota a ON a.id_anggota = p.id_anggota
            WHERE p.id_peminjaman = ?
        ");
        $stmt->bind_param("i", $id_peminjaman);
        $stmt->execute();
        $transaksi = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$transaksi) {
            $error = 'Transaksi tidak ditemukan.';
        } elseif ($transaksi['status'] === 'dikembalikan') {
            $error = 'Buku pada transaksi ini sudah dikembalikan sebelumnya.';
        } else {
            // Ambil semua buku dalam transaksi ini
            $stmt = $conn->prepare("
                SELECT dp.id_buku, b.judul
                FROM detail_peminjaman dp
                JOIN buku b ON b.id_buku = dp.id_buku
                WHERE dp.id_peminjaman = ?
            ");
            $stmt->bind_param("i", $id_peminjaman);
            $stmt->execute();
            $detail_buku = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            // Jalankan transaksi database atomik (BR-04 konfirmasi)
            $conn->begin_transaction();
            try {
                $tanggal_kembali_aktual = date('Y-m-d');

                // UPDATE status peminjaman → dikembalikan
                $stmt = $conn->prepare("
                    UPDATE peminjaman
                    SET status = 'dikembalikan',
                        tanggal_kembali = ?
                    WHERE id_peminjaman = ?
                ");
                $stmt->bind_param("si", $tanggal_kembali_aktual, $id_peminjaman);
                $stmt->execute();
                $stmt->close();

                // UPDATE stok: +1 untuk setiap buku yang dikembalikan (BR-10)
                $stmt_stok = $conn->prepare("
                    UPDATE buku SET stok = stok + 1 WHERE id_buku = ?
                ");
                foreach ($detail_buku as $buku) {
                    $stmt_stok->bind_param("i", $buku['id_buku']);
                    $stmt_stok->execute();
                }
                $stmt_stok->close();

                $conn->commit();
                $success = 'Pengembalian buku berhasil diproses! Stok buku telah diperbarui.';

            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Gagal memproses pengembalian: ' . $e->getMessage();
            }
        }
    }
}

// ============================================================
// TAMPILAN DETAIL TRANSAKSI (dari parameter GET ?id=...)
// ============================================================
$id_from_get   = (int)($_GET['id'] ?? 0);
$transaksi_view = null;
$detail_view    = [];

if ($id_from_get > 0) {
    $stmt = $conn->prepare("
        SELECT p.id_peminjaman, p.tanggal_pinjam, p.batas_kembali, p.tanggal_kembali,
               p.status, a.nama_anggota, a.alamat
        FROM peminjaman p
        JOIN anggota a ON a.id_anggota = p.id_anggota
        WHERE p.id_peminjaman = ?
    ");
    $stmt->bind_param("i", $id_from_get);
    $stmt->execute();
    $transaksi_view = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($transaksi_view) {
        $stmt = $conn->prepare("
            SELECT b.judul, b.penulis, b.id_buku
            FROM detail_peminjaman dp
            JOIN buku b ON b.id_buku = dp.id_buku
            WHERE dp.id_peminjaman = ?
        ");
        $stmt->bind_param("i", $id_from_get);
        $stmt->execute();
        $detail_view = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

// ============================================================
// DAFTAR SEMUA TRANSAKSI YANG BISA DIKEMBALIKAN
// ============================================================
$daftar_aktif = $conn->query("
    SELECT p.id_peminjaman, p.tanggal_pinjam, p.batas_kembali, p.status,
           a.nama_anggota,
           GROUP_CONCAT(b.judul ORDER BY b.judul SEPARATOR ', ') AS judul_buku,
           DATEDIFF(CURDATE(), p.batas_kembali) AS hari_terlambat
    FROM peminjaman p
    JOIN anggota a ON a.id_anggota = p.id_anggota
    JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    JOIN buku b ON b.id_buku = dp.id_buku
    WHERE p.status IN ('dipinjam', 'terlambat')
    GROUP BY p.id_peminjaman
    ORDER BY p.status DESC, p.batas_kembali ASC
");

require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="main-content">
    <div class="page-header mb-4">
        <div>
            <h1 class="page-title"><i class="bi bi-arrow-return-left me-2"></i>Pengembalian Buku</h1>
            <p class="page-subtitle text-muted">Proses pengembalian buku yang sedang dipinjam</p>
        </div>
        <a href="peminjaman.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Ke Halaman Peminjaman
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= e($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Kolom Kiri: Detail transaksi yang dipilih -->
        <?php if ($transaksi_view && in_array($transaksi_view['status'], ['dipinjam', 'terlambat'])): ?>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold border-bottom">
                    <i class="bi bi-receipt me-2 text-primary"></i>
                    Detail Transaksi #<?= $transaksi_view['id_peminjaman'] ?>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5 text-muted">Anggota</dt>
                        <dd class="col-sm-7 fw-semibold"><?= e($transaksi_view['nama_anggota']) ?></dd>

                        <dt class="col-sm-5 text-muted">Tgl Pinjam</dt>
                        <dd class="col-sm-7"><?= date('d M Y', strtotime($transaksi_view['tanggal_pinjam'])) ?></dd>

                        <dt class="col-sm-5 text-muted">Batas Kembali</dt>
                        <dd class="col-sm-7">
                            <?= date('d M Y', strtotime($transaksi_view['batas_kembali'])) ?>
                            <?php if ($transaksi_view['status'] === 'terlambat'): ?>
                            <br><span class="badge bg-danger">
                                Terlambat <?= (int)((strtotime('today') - strtotime($transaksi_view['batas_kembali'])) / 86400) ?> hari
                            </span>
                            <?php endif; ?>
                        </dd>

                        <dt class="col-sm-5 text-muted">Status</dt>
                        <dd class="col-sm-7">
                            <span class="badge <?= $transaksi_view['status'] === 'terlambat' ? 'bg-danger' : 'bg-primary' ?>">
                                <?= ucfirst($transaksi_view['status']) ?>
                            </span>
                        </dd>
                    </dl>

                    <hr>
                    <p class="fw-semibold mb-2"><i class="bi bi-book me-1"></i>Buku yang Dipinjam:</p>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($detail_view as $buku): ?>
                        <li class="list-group-item px-0 py-1">
                            <i class="bi bi-check2 text-success me-1"></i>
                            <?= e($buku['judul']) ?>
                            <span class="text-muted small d-block ms-3">— <?= e($buku['penulis']) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="alert alert-warning py-2 small mt-3">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Semua buku di atas akan dikembalikan sekaligus dalam satu proses.
                    </div>

                    <form method="POST" action="pengembalian.php"
                          onsubmit="return confirm('Konfirmasi pengembalian semua buku dalam transaksi ini?')">
                        <input type="hidden" name="action" value="kembalikan">
                        <input type="hidden" name="id_peminjaman" value="<?= $transaksi_view['id_peminjaman'] ?>">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-arrow-return-left me-1"></i>
                            Proses Pengembalian Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Kolom Kanan: Daftar semua yang aktif -->
        <div class="col-lg-<?= ($transaksi_view && in_array($transaksi_view['status'], ['dipinjam', 'terlambat'])) ? '7' : '12' ?>">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold border-bottom">
                    <i class="bi bi-list-check me-2 text-warning"></i>
                    Daftar Buku Sedang Dipinjam / Terlambat
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#ID</th>
                                    <th>Anggota</th>
                                    <th>Buku</th>
                                    <th>Batas Kembali</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($daftar_aktif->num_rows === 0): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="bi bi-check-circle fs-3 d-block mb-2 text-success"></i>
                                        Tidak ada buku yang sedang dipinjam. Semua sudah dikembalikan!
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php while ($row = $daftar_aktif->fetch_assoc()): ?>
                                <tr class="<?= $row['status'] === 'terlambat' ? 'table-danger' : '' ?>">
                                    <td class="ps-3 text-muted">#<?= $row['id_peminjaman'] ?></td>
                                    <td><strong><?= e($row['nama_anggota']) ?></strong></td>
                                    <td class="small"><?= e($row['judul_buku']) ?></td>
                                    <td class="small">
                                        <?= date('d M Y', strtotime($row['batas_kembali'])) ?>
                                        <?php if ($row['hari_terlambat'] > 0): ?>
                                        <br><span class="text-danger small fw-semibold">
                                            +<?= $row['hari_terlambat'] ?> hari
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $row['status'] === 'terlambat' ? 'bg-danger' : 'bg-primary' ?>">
                                            <?= $row['status'] === 'terlambat' ? '⏰ Terlambat' : '📖 Dipinjam' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="pengembalian.php?id=<?= $row['id_peminjaman'] ?>"
                                           class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-arrow-return-left"></i> Pilih
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /row -->
</div>

<?php require_once 'includes/footer.php'; ?>
