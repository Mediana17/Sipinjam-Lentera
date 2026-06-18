<?php
require_once 'koneksi.php';
require_once 'includes/auth.php';
requireLogin();
define('PAGE_TITLE', 'Kategori');

$msg = $err = '';

// ── CREATE ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {

    if ($_POST['aksi'] === 'tambah') {
        $nama = trim($_POST['nama_kategori'] ?? '');
        if (empty($nama)) {
            $err = 'Nama kategori tidak boleh kosong.';
        } else {
            $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
            $stmt->bind_param("s", $nama);
            $stmt->execute() ? $msg = "Kategori \"$nama\" berhasil ditambahkan." : $err = $stmt->error;
        }
    }

    if ($_POST['aksi'] === 'edit') {
        $id   = (int)$_POST['id_kategori'];
        $nama = trim($_POST['nama_kategori'] ?? '');
        if (empty($nama)) {
            $err = 'Nama kategori tidak boleh kosong.';
        } else {
            $stmt = $conn->prepare("UPDATE kategori SET nama_kategori=? WHERE id_kategori=?");
            $stmt->bind_param("si", $nama, $id);
            $stmt->execute() ? $msg = "Kategori berhasil diperbarui." : $err = $stmt->error;
        }
    }
}

// ── DELETE ──────────────────────────────────────
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    // Cek apakah ada buku di kategori ini
    $cek = $conn->query("SELECT COUNT(*) as c FROM buku WHERE id_kategori=$id")->fetch_assoc()['c'];
    if ($cek > 0) {
        $err = "Tidak bisa hapus — masih ada $cek buku di kategori ini.";
    } else {
        $conn->query("DELETE FROM kategori WHERE id_kategori=$id");
        $msg = "Kategori berhasil dihapus.";
    }
}

// ── READ ─────────────────────────────────────────
$kategori_list = $conn->query("
    SELECT k.*, COUNT(b.id_buku) as jumlah_buku
    FROM kategori k
    LEFT JOIN buku b ON b.id_kategori = k.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.id_kategori ASC
");

// Data untuk edit (jika ada ?edit=id)
$edit_data = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $r   = $conn->query("SELECT * FROM kategori WHERE id_kategori=$eid");
    $edit_data = $r->fetch_assoc();
}

include 'includes/header.php';
?>
<?php include 'includes/navbar.php'; ?>

<div class="main-content">
<div class="page-body">

    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
            <h1 class="page-title">Manajemen Kategori</h1>
            <p class="page-subtitle">Kelola kategori koleksi buku perpustakaan</p>
        </div>
        <button class="btn-pm btn-primary-pm" onclick="openModal('modalTambah')">
            <i class="bi bi-plus-lg"></i> Tambah Kategori
        </button>
    </div>

    <?php if ($msg): ?>
    <div class="alert-pm alert-success"><i class="bi bi-check-circle-fill"></i> <?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
    <div class="alert-pm alert-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($err) ?></div>
    <?php endif; ?>

    <!-- Tabel Kategori -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="bi bi-tags-fill"></i> Daftar Kategori
                <span style="background:var(--teal-100);color:var(--teal-700);font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:99px;margin-left:6px;">
                    <?= $kategori_list->num_rows ?> kategori
                </span>
            </div>
        </div>
        <div class="table-wrapper">
            <table class="pm-table">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Nama Kategori</th>
                        <th style="width:140px;text-align:center;">Jumlah Buku</th>
                        <th style="width:140px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($kategori_list->num_rows === 0): ?>
                    <tr><td colspan="4" style="text-align:center;padding:32px;color:var(--gray-400);">Belum ada kategori</td></tr>
                <?php else: ?>
                <?php $no=1; while ($row = $kategori_list->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--gray-400);"><?= $no++ ?></td>
                    <td><strong><?= e($row['nama_kategori']) ?></strong></td>
                    <td style="text-align:center;">
                        <span class="badge-pm" style="background:var(--teal-100);color:var(--teal-700);">
                            <?= $row['jumlah_buku'] ?> buku
                        </span>
                    </td>
                    <td style="text-align:center;">
                        <div style="display:flex;gap:6px;justify-content:center;">
                            <a href="?edit=<?= $row['id_kategori'] ?>"
                               class="btn-pm btn-warning-pm btn-sm-pm" title="Edit">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <?php if ($row['jumlah_buku'] == 0): ?>
                            <a href="?hapus=<?= $row['id_kategori'] ?>"
                               class="btn-pm btn-danger-pm btn-sm-pm"
                               data-confirm="Hapus kategori '<?= e($row['nama_kategori']) ?>'?"
                               title="Hapus">
                                <i class="bi bi-trash-fill"></i>
                            </a>
                            <?php else: ?>
                            <button class="btn-pm btn-sm-pm" disabled title="Tidak bisa hapus — ada buku"
                                style="background:var(--gray-100);color:var(--gray-400);cursor:not-allowed;">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                            <?php endif; ?>
                        </div>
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

<!-- Modal Tambah Kategori -->
<div id="modalTambah" class="pm-modal-overlay" onclick="closeModalOverlay(event,'modalTambah')">
    <div class="pm-modal">
        <div class="pm-modal-header">
            <span><i class="bi bi-plus-circle-fill" style="color:var(--pink-600);"></i> Tambah Kategori</span>
            <button onclick="closeModal('modalTambah')" class="pm-modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah">
            <div class="form-group">
                <label class="form-label-pm">Nama Kategori <span style="color:var(--red-500);">*</span></label>
                <input type="text" name="nama_kategori" class="form-control-pm"
                       placeholder="cth: Fiksi, Non-Fiksi, Buku Anak..." required autofocus>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:4px;">
                <button type="button" onclick="closeModal('modalTambah')"
                    class="btn-pm" style="background:var(--gray-100);color:var(--gray-600);">Batal</button>
                <button type="submit" class="btn-pm btn-primary-pm">
                    <i class="bi bi-check-lg"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kategori -->
<?php if ($edit_data): ?>
<script>document.addEventListener('DOMContentLoaded',()=>openModal('modalEdit'));</script>
<?php endif; ?>
<div id="modalEdit" class="pm-modal-overlay" onclick="closeModalOverlay(event,'modalEdit')">
    <div class="pm-modal">
        <div class="pm-modal-header">
            <span><i class="bi bi-pencil-fill" style="color:var(--amber-500);"></i> Edit Kategori</span>
            <button onclick="closeModal('modalEdit');window.history.pushState({},'','kategori.php')" class="pm-modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id_kategori" value="<?= $edit_data['id_kategori'] ?? '' ?>">
            <div class="form-group">
                <label class="form-label-pm">Nama Kategori <span style="color:var(--red-500);">*</span></label>
                <input type="text" name="nama_kategori" class="form-control-pm"
                       value="<?= e($edit_data['nama_kategori'] ?? '') ?>" required>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:4px;">
                <a href="kategori.php" class="btn-pm" style="background:var(--gray-100);color:var(--gray-600);">Batal</a>
                <button type="submit" class="btn-pm btn-primary-pm">
                    <i class="bi bi-check-lg"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
