<?php
// peminjaman.php — Modul Anggota 3: Transaksi Peminjaman
// Nyambung ke: koneksi.php & auth.php (Anggota 1), tabel buku & anggota (Anggota 2)

require_once 'koneksi.php';
require_once 'includes/auth.php';
requireLogin();

define('PAGE_TITLE', 'Peminjaman');

// ============================================================
// UPDATE STATUS TERLAMBAT — on-demand (BR-15)
// Dijalankan setiap kali halaman ini dimuat
// ============================================================
$conn->query("
    UPDATE peminjaman
    SET status = 'terlambat'
    WHERE batas_kembali < CURDATE()
      AND status = 'dipinjam'
");

// ============================================================
// PROSES TAMBAH PEMINJAMAN (POST)
// ============================================================
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah') {

    $id_anggota = (int)($_POST['id_anggota'] ?? 0);
    $buku_ids   = $_POST['buku_ids'] ?? [];   // array id_buku yang dipilih

    // --- Validasi: anggota dipilih ---
    if ($id_anggota <= 0) {
        $error = 'Pilih anggota terlebih dahulu.';
    }

    // --- Validasi: jumlah buku 1–3 & tidak duplikat (BR-03, BR-17) ---
    if (!$error) {
        $buku_ids = array_map('intval', $buku_ids);
        $buku_ids = array_values(array_unique($buku_ids));   // hapus duplikat
        $buku_ids = array_filter($buku_ids, fn($v) => $v > 0);
        $buku_ids = array_values($buku_ids);

        if (count($buku_ids) < 1 || count($buku_ids) > 3) {
            $error = 'Pilih 1 hingga 3 judul buku yang berbeda.';
        }
    }

    // --- Validasi: anggota tidak punya pinjaman aktif/terlambat (BR-07) ---
    if (!$error) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as c FROM peminjaman
            WHERE id_anggota = ? AND status IN ('dipinjam','terlambat')
        ");
        $stmt->bind_param("i", $id_anggota);
        $stmt->execute();
        $aktif = $stmt->get_result()->fetch_assoc()['c'];
        $stmt->close();

        if ($aktif > 0) {
            $error = 'Anggota ini masih memiliki pinjaman aktif atau terlambat. Selesaikan dulu sebelum meminjam lagi.';
        }
    }

    // --- Validasi: stok setiap buku > 0 (BR-08) ---
    if (!$error) {
        $placeholders = implode(',', array_fill(0, count($buku_ids), '?'));
        $types        = str_repeat('i', count($buku_ids));

        $stmt = $conn->prepare("SELECT id_buku, judul, stok FROM buku WHERE id_buku IN ($placeholders)");
        $stmt->bind_param($types, ...$buku_ids);
        $stmt->execute();
        $res = $stmt->get_result();

        $buku_dipilih = [];
        while ($row = $res->fetch_assoc()) {
            $buku_dipilih[] = $row;
            if ($row['stok'] < 1) {
                $error = 'Stok buku "' . e($row['judul']) . '" tidak tersedia (stok = 0).';
                break;
            }
        }
        $stmt->close();

        if (!$error && count($buku_dipilih) !== count($buku_ids)) {
            $error = 'Salah satu buku yang dipilih tidak ditemukan di database.';
        }
    }

    // --- Simpan ke database dengan transaksi atomik ---
    if (!$error) {
        $conn->begin_transaction();
        try {
            $tanggal_pinjam    = date('Y-m-d');
            $batas_pengembalian = date('Y-m-d', strtotime('+14 days'));
            $id_user            = $_SESSION['user_id'];

            // INSERT ke tabel peminjaman
            $stmt = $conn->prepare("
                INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, status)
                VALUES (?, ?, ?, ?, 'dipinjam')
            ");
            $stmt->bind_param("iiss", $id_anggota, $id_user, $tanggal_pinjam, $batas_pengembalian);
            $stmt->execute();
            $id_peminjaman = $conn->insert_id;
            $stmt->close();

            // INSERT detail_peminjaman + UPDATE stok per buku
            $stmt_detail = $conn->prepare("
                INSERT INTO detail_peminjaman (id_peminjaman, id_buku) VALUES (?, ?)
            ");
            $stmt_stok = $conn->prepare("
                UPDATE buku SET stok = stok - 1 WHERE id_buku = ? AND stok > 0
            ");

            foreach ($buku_ids as $id_buku) {
                $stmt_detail->bind_param("ii", $id_peminjaman, $id_buku);
                $stmt_detail->execute();

                $stmt_stok->bind_param("i", $id_buku);
                $stmt_stok->execute();

                if ($stmt_stok->affected_rows < 1) {
                    throw new Exception('Stok buku berubah saat proses berlangsung. Silakan coba lagi.');
                }
            }
            $stmt_detail->close();
            $stmt_stok->close();

            $conn->commit();
            $success = 'Peminjaman berhasil dicatat! ID Transaksi: #' . $id_peminjaman;

        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}

// ============================================================
// DATA UNTUK TAMPILAN
// ============================================================

// Daftar peminjaman (dengan JOIN)
$filter_status = $_GET['status'] ?? '';
$where = '';
if (in_array($filter_status, ['dipinjam', 'terlambat', 'dikembalikan'])) {
    $where = "WHERE p.status = '" . $conn->real_escape_string($filter_status) . "'";
}

$daftar_peminjaman = $conn->query("
    SELECT p.id_peminjaman, p.tanggal_pinjam, p.batas_kembali, p.tanggal_kembali,
           p.status, a.nama_anggota, a.id_anggota,
           GROUP_CONCAT(b.judul ORDER BY b.judul SEPARATOR '<br>') AS judul_buku
    FROM peminjaman p
    JOIN anggota a ON a.id_anggota = p.id_anggota
    JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    JOIN buku b ON b.id_buku = dp.id_buku
    $where
    GROUP BY p.id_peminjaman
    ORDER BY p.tanggal_pinjam DESC, p.id_peminjaman DESC
");

// Daftar anggota untuk dropdown (hanya yang TIDAK punya pinjaman aktif)
$daftar_anggota = $conn->query("
    SELECT a.id_anggota, a.nama_anggota,
           (SELECT COUNT(*) FROM peminjaman p2
            WHERE p2.id_anggota = a.id_anggota
              AND p2.status IN ('dipinjam','terlambat')) AS pinjaman_aktif
    FROM anggota a
    ORDER BY a.nama_anggota ASC
");

// Daftar buku yang stoknya > 0 untuk dipilih
$daftar_buku = $conn->query("
    SELECT b.id_buku, b.judul, b.penulis, b.stok, k.nama_kategori
    FROM buku b
    JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE b.stok > 0
    ORDER BY k.nama_kategori, b.judul ASC
");

// Ringkasan statistik
$stat_dipinjam    = $conn->query("SELECT COUNT(*) c FROM peminjaman WHERE status='dipinjam'")->fetch_assoc()['c'];
$stat_terlambat   = $conn->query("SELECT COUNT(*) c FROM peminjaman WHERE status='terlambat'")->fetch_assoc()['c'];
$stat_kembali     = $conn->query("SELECT COUNT(*) c FROM peminjaman WHERE status='dikembalikan'")->fetch_assoc()['c'];

require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="main-content">
    <div class="page-header mb-4">
        <div>
            <h1 class="page-title"><i class="bi bi-arrow-left-right me-2"></i>Peminjaman Buku</h1>
            <p class="page-subtitle text-muted">Catat dan kelola transaksi peminjaman buku perpustakaan</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-lg me-1"></i> Catat Peminjaman Baru
        </button>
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

    <!-- Statistik Cepat -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="fs-2 fw-bold text-primary"><?= $stat_dipinjam ?></div>
                <div class="text-muted small"><i class="bi bi-book me-1"></i>Sedang Dipinjam</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="fs-2 fw-bold text-danger"><?= $stat_terlambat ?></div>
                <div class="text-muted small"><i class="bi bi-clock-history me-1"></i>Terlambat</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center py-3">
                <div class="fs-2 fw-bold text-success"><?= $stat_kembali ?></div>
                <div class="text-muted small"><i class="bi bi-check-circle me-1"></i>Sudah Dikembalikan</div>
            </div>
        </div>
    </div>

    <!-- Filter Status -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2">
            <div class="d-flex gap-2 flex-wrap align-items-center">
                <span class="text-muted small me-2"><i class="bi bi-funnel me-1"></i>Filter:</span>
                <a href="peminjaman.php" class="btn btn-sm <?= $filter_status === '' ? 'btn-dark' : 'btn-outline-secondary' ?>">Semua</a>
                <a href="peminjaman.php?status=dipinjam" class="btn btn-sm <?= $filter_status === 'dipinjam' ? 'btn-primary' : 'btn-outline-primary' ?>">Dipinjam</a>
                <a href="peminjaman.php?status=terlambat" class="btn btn-sm <?= $filter_status === 'terlambat' ? 'btn-danger' : 'btn-outline-danger' ?>">Terlambat</a>
                <a href="peminjaman.php?status=dikembalikan" class="btn btn-sm <?= $filter_status === 'dikembalikan' ? 'btn-success' : 'btn-outline-success' ?>">Dikembalikan</a>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Peminjaman -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#ID</th>
                            <th>Anggota</th>
                            <th>Judul Buku</th>
                            <th>Tgl Pinjam</th>
                            <th>Batas Kembali</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($daftar_peminjaman->num_rows === 0): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada data peminjaman.
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php while ($row = $daftar_peminjaman->fetch_assoc()): ?>
                        <tr>
                            <td class="ps-3 text-muted">#<?= $row['id_peminjaman'] ?></td>
                            <td><strong><?= e($row['nama_anggota']) ?></strong></td>
                            <td class="small"><?= $row['judul_buku'] ?></td>
                            <td class="small"><?= date('d M Y', strtotime($row['tanggal_pinjam'])) ?></td>
                            <td class="small">
                                <?= date('d M Y', strtotime($row['batas_kembali'])) ?>
                                <?php if ($row['status'] === 'terlambat'): ?>
                                <br><span class="badge bg-danger-subtle text-danger">
                                    <?= (int)((strtotime('today') - strtotime($row['batas_kembali'])) / 86400) ?> hari terlambat
                                </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $badge = match($row['status']) {
                                    'dipinjam'    => 'bg-primary-subtle text-primary',
                                    'terlambat'   => 'bg-danger-subtle text-danger',
                                    'dikembalikan'=> 'bg-success-subtle text-success',
                                    default       => 'bg-secondary-subtle text-secondary'
                                };
                                $label = match($row['status']) {
                                    'dipinjam'    => '📖 Dipinjam',
                                    'terlambat'   => '⏰ Terlambat',
                                    'dikembalikan'=> '✅ Dikembalikan',
                                    default       => $row['status']
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= $label ?></span>
                            </td>
                            <td class="text-center">
                                <?php if (in_array($row['status'], ['dipinjam', 'terlambat'])): ?>
                                <a href="pengembalian.php?id=<?= $row['id_peminjaman'] ?>"
                                   class="btn btn-sm btn-outline-success"
                                   title="Proses Pengembalian">
                                    <i class="bi bi-arrow-return-left"></i> Kembalikan
                                </a>
                                <?php else: ?>
                                <span class="text-muted small">—</span>
                                <?php endif; ?>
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

<!-- ============================================================ -->
<!-- MODAL: TAMBAH PEMINJAMAN -->
<!-- ============================================================ -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTambahLabel">
                    <i class="bi bi-plus-circle me-2"></i>Catat Peminjaman Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="peminjaman.php" id="formPeminjaman">
                    <input type="hidden" name="action" value="tambah">

                    <!-- Pilih Anggota -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            <i class="bi bi-person me-1"></i>Pilih Anggota
                            <span class="text-danger">*</span>
                        </label>
                        <select name="id_anggota" class="form-select" required>
                            <option value="">-- Pilih Anggota --</option>
                            <?php while ($ang = $daftar_anggota->fetch_assoc()): ?>
                            <option value="<?= $ang['id_anggota'] ?>"
                                <?= $ang['pinjaman_aktif'] > 0 ? 'disabled class="text-muted"' : '' ?>>
                                <?= e($ang['nama_anggota']) ?>
                                <?= $ang['pinjaman_aktif'] > 0 ? ' — (masih ada pinjaman aktif)' : '' ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="form-text">Anggota yang masih memiliki pinjaman aktif tidak dapat dipilih.</div>
                    </div>

                    <!-- Pilih Buku -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="bi bi-book me-1"></i>Pilih Buku
                            <span class="text-danger">*</span>
                            <span class="text-muted fw-normal">(pilih 1–3 judul berbeda)</span>
                        </label>

                        <div class="border rounded p-3" style="max-height: 280px; overflow-y: auto;">
                            <?php
                            $kategori_sekarang = '';
                            while ($buku = $daftar_buku->fetch_assoc()):
                                if ($buku['nama_kategori'] !== $kategori_sekarang):
                                    $kategori_sekarang = $buku['nama_kategori'];
                            ?>
                            <div class="text-muted small fw-semibold mt-2 mb-1 text-uppercase">
                                <?= e($kategori_sekarang) ?>
                            </div>
                            <?php endif; ?>
                            <div class="form-check mb-1">
                                <input class="form-check-input buku-checkbox" type="checkbox"
                                       name="buku_ids[]"
                                       value="<?= $buku['id_buku'] ?>"
                                       id="buku_<?= $buku['id_buku'] ?>">
                                <label class="form-check-label" for="buku_<?= $buku['id_buku'] ?>">
                                    <?= e($buku['judul']) ?>
                                    <span class="text-muted small">— <?= e($buku['penulis']) ?></span>
                                    <span class="badge bg-light text-dark ms-1">Stok: <?= $buku['stok'] ?></span>
                                </label>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        <div class="form-text mt-1">
                            <span id="jumlah_dipilih" class="fw-semibold text-primary">0</span> buku dipilih
                            <span class="text-muted">(maks. 3)</span>
                        </div>
                    </div>

                    <!-- Info otomatis -->
                    <div class="alert alert-info py-2 small">
                        <i class="bi bi-info-circle me-1"></i>
                        Tanggal pinjam: <strong><?= date('d M Y') ?></strong> &nbsp;|&nbsp;
                        Batas pengembalian: <strong><?= date('d M Y', strtotime('+14 days')) ?></strong>
                        (14 hari dari hari ini)
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="btnSimpan">
                            <i class="bi bi-save me-1"></i>Simpan Peminjaman
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Hitung & batasi checkbox buku maks 3
document.querySelectorAll('.buku-checkbox').forEach(cb => {
    cb.addEventListener('change', function() {
        const checked = document.querySelectorAll('.buku-checkbox:checked');
        document.getElementById('jumlah_dipilih').textContent = checked.length;

        if (checked.length >= 3) {
            document.querySelectorAll('.buku-checkbox:not(:checked)').forEach(x => x.disabled = true);
        } else {
            document.querySelectorAll('.buku-checkbox').forEach(x => x.disabled = false);
        }
    });
});

// Buka modal lagi jika ada error POST
<?php if ($error && $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
window.addEventListener('DOMContentLoaded', () => {
    new bootstrap.Modal(document.getElementById('modalTambah')).show();
});
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>
