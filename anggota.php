<?php
// anggota.php — Manajemen Anggota Perpustakaan
require_once 'koneksi.php';
require_once 'includes/auth.php';
requireLogin();

define('PAGE_TITLE', 'Anggota');

$msg = $err = '';

// ── CREATE ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {

    if ($_POST['aksi'] === 'tambah') {
        $nama   = trim($_POST['nama_anggota'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if (empty($nama)) {
            $err = 'Nama anggota tidak boleh kosong.';
        } else {
            $stmt = $conn->prepare("INSERT INTO anggota (nama_anggota, alamat) VALUES (?, ?)");
            $stmt->bind_param("ss", $nama, $alamat);
            $stmt->execute() ? $msg = "Anggota \"$nama\" berhasil ditambahkan." : $err = $stmt->error;
            $stmt->close();
        }
    }

    // ── UPDATE ──────────────────────────────────────────────
    if ($_POST['aksi'] === 'edit') {
        $id     = (int)$_POST['id_anggota'];
        $nama   = trim($_POST['nama_anggota'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if (empty($nama)) {
            $err = 'Nama anggota tidak boleh kosong.';
        } else {
            $stmt = $conn->prepare("UPDATE anggota SET nama_anggota=?, alamat=? WHERE id_anggota=?");
            $stmt->bind_param("ssi", $nama, $alamat, $id);
            $stmt->execute() ? $msg = "Data anggota berhasil diperbarui." : $err = $stmt->error;
            $stmt->close();
        }
    }

    // ── DELETE ──────────────────────────────────────────────
    if ($_POST['aksi'] === 'hapus') {
        $id = (int)$_POST['id_anggota'];

        // Cek apakah anggota punya riwayat peminjaman (BR-18)
        $cek = $conn->prepare("SELECT COUNT(*) as c FROM peminjaman WHERE id_anggota = ?");
        $cek->bind_param("i", $id);
        $cek->execute();
        $jumlah = $cek->get_result()->fetch_assoc()['c'];
        $cek->close();

        if ($jumlah > 0) {
            $err = 'Anggota tidak dapat dihapus karena memiliki riwayat peminjaman.';
        } else {
            $stmt = $conn->prepare("DELETE FROM anggota WHERE id_anggota = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute() ? $msg = "Anggota berhasil dihapus." : $err = $stmt->error;
            $stmt->close();
        }
    }
}

// ── READ ────────────────────────────────────────────────────
$keyword = trim($_GET['q'] ?? '');
$where   = '';
if ($keyword !== '') {
    $kw  = $conn->real_escape_string($keyword);
    $where = "WHERE a.nama_anggota LIKE '%$kw%' OR a.alamat LIKE '%$kw%'";
}

$daftar_anggota = $conn->query("
    SELECT a.*,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota) AS total_pinjam,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota AND p.status IN ('dipinjam','terlambat')) AS pinjam_aktif
    FROM anggota a
    $where
    ORDER BY a.nama_anggota ASC
");

$total_anggota = $conn->query("SELECT COUNT(*) c FROM anggota")->fetch_assoc()['c'];

require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="main-content">
    <div class="page-header mb-4">
        <div>
            <h1 class="page-title"><i class="bi bi-people-fill me-2"></i>Manajemen Anggota</h1>
            <p class="page-subtitle text-muted">Total <?= $total_anggota ?> anggota terdaftar</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-person-plus-fill me-1"></i> Tambah Anggota
        </button>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill me-2"></i><?= e($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($err): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($err) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2">
            <form method="GET" action="anggota.php" class="d-flex gap-2">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama atau alamat..." value="<?= e($keyword) ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
                <?php if ($keyword): ?><a href="anggota.php" class="btn btn-sm btn-outline-secondary">Reset</a><?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tabel -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">No</th>
                            <th>Nama Anggota</th>
                            <th>Alamat</th>
                            <th>Total Pinjam</th>
                            <th>Status</th>
                            <th>Terdaftar</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($daftar_anggota->num_rows === 0): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-person-x fs-3 d-block mb-2"></i>
                                <?= $keyword ? "Tidak ada anggota dengan kata kunci \"" . e($keyword) . "\"." : "Belum ada anggota terdaftar." ?>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php $no = 1; while ($row = $daftar_anggota->fetch_assoc()): ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $no++ ?></td>
                            <td><strong><?= e($row['nama_anggota']) ?></strong></td>
                            <td class="text-muted small"><?= e($row['alamat']) ?: '—' ?></td>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= $row['total_pinjam'] ?> kali</span></td>
                            <td>
                                <?php if ($row['pinjam_aktif'] > 0): ?>
                                <span class="badge bg-warning-subtle text-warning">Sedang Meminjam</span>
                                <?php else: ?>
                                <span class="badge bg-success-subtle text-success">Bebas</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-primary me-1"
                                    onclick="openEdit(<?= $row['id_anggota'] ?>, '<?= addslashes(e($row['nama_anggota'])) ?>', '<?= addslashes(e($row['alamat'])) ?>')"
                                    title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if ($row['total_pinjam'] == 0): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus anggota <?= addslashes(e($row['nama_anggota'])) ?>?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_anggota" value="<?= $row['id_anggota'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-sm btn-outline-danger" disabled title="Tidak bisa dihapus — ada riwayat pinjam">
                                    <i class="bi bi-trash"></i>
                                </button>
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

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Tambah Anggota</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Anggota <span class="text-danger">*</span></label>
                        <input type="text" name="nama_anggota" class="form-control" required placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat anggota (opsional)"></textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Anggota</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="aksi" value="edit">
                    <input type="hidden" name="id_anggota" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Anggota <span class="text-danger">*</span></label>
                        <input type="text" name="nama_anggota" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat</label>
                        <textarea name="alamat" id="edit_alamat" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openEdit(id, nama, alamat) {
    document.getElementById('edit_id').value    = id;
    document.getElementById('edit_nama').value  = nama;
    document.getElementById('edit_alamat').value = alamat;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>
