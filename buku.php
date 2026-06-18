<?php
require_once 'koneksi.php';
require_once 'includes/auth.php';
requireLogin();
define('PAGE_TITLE', 'Data Buku');

$msg = $err = '';
$COVER_DIR    = __DIR__ . '/assets/uploads/covers/';
$COVER_URL    = BASE_URL . 'assets/uploads/covers/';
$DEFAULT_COVER = BASE_URL . 'assets/img/no-cover.png';

// Buat folder cover jika belum ada
if (!is_dir($COVER_DIR)) mkdir($COVER_DIR, 0755, true);

// ─── HELPER: Upload Cover ────────────────────────
function uploadCover($file, $dir) {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['image/jpeg','image/jpg','image/png','image/webp','image/gif'];
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > 3 * 1024 * 1024) return false; // max 3MB
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $name = 'cover_' . uniqid() . '.' . $ext;
    move_uploaded_file($file['tmp_name'], $dir . $name);
    return $name;
}

// ─── TAMBAH ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $judul    = trim($_POST['judul'] ?? '');
    $penulis  = trim($_POST['penulis'] ?? '');
    $id_kat   = (int)($_POST['id_kategori'] ?? 0);
    $penerbit = trim($_POST['penerbit'] ?? '');
    $tahun    = (int)($_POST['tahun_terbit'] ?? 0) ?: null;
    $isbn     = trim($_POST['isbn'] ?? '');
    $hal      = (int)($_POST['jumlah_halaman'] ?? 0) ?: null;
    $stok     = (int)($_POST['stok'] ?? 0);
    $sumber   = trim($_POST['sumber_buku'] ?? '');

    if (empty($judul) || empty($penulis) || $id_kat === 0) {
        $err = 'Judul, penulis, dan kategori wajib diisi.';
    } else {
        $cover = uploadCover($_FILES['cover'] ?? null, $COVER_DIR);
        if ($cover === false) {
            $err = 'Format gambar tidak valid atau ukuran > 3MB.';
        } else {
            $stmt = $conn->prepare("INSERT INTO buku
                (id_kategori,judul,penulis,penerbit,tahun_terbit,isbn,jumlah_halaman,stok,cover,sumber_buku)
                VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("issssissss",
                $id_kat,$judul,$penulis,$penerbit,$tahun,$isbn,$hal,$stok,$cover,$sumber);
            $stmt->execute() ? $msg = "Buku \"$judul\" berhasil ditambahkan." : $err = $stmt->error;
        }
    }
}

// ─── EDIT ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit') {
    $id       = (int)$_POST['id_buku'];
    $judul    = trim($_POST['judul'] ?? '');
    $penulis  = trim($_POST['penulis'] ?? '');
    $id_kat   = (int)($_POST['id_kategori'] ?? 0);
    $penerbit = trim($_POST['penerbit'] ?? '');
    $tahun    = (int)($_POST['tahun_terbit'] ?? 0) ?: null;
    $isbn     = trim($_POST['isbn'] ?? '');
    $hal      = (int)($_POST['jumlah_halaman'] ?? 0) ?: null;
    $stok     = (int)($_POST['stok'] ?? 0);
    $sumber   = trim($_POST['sumber_buku'] ?? '');
    $old_cover= $_POST['old_cover'] ?? '';

    if (empty($judul) || empty($penulis) || $id_kat === 0) {
        $err = 'Judul, penulis, dan kategori wajib diisi.';
    } else {
        $cover = uploadCover($_FILES['cover'] ?? null, $COVER_DIR) ?? $old_cover;
        if ($cover === false) {
            $err = 'Format gambar tidak valid atau ukuran > 3MB.';
        } else {
            // Hapus cover lama jika diganti
            if ($cover !== $old_cover && $old_cover && file_exists($COVER_DIR . $old_cover)) {
                unlink($COVER_DIR . $old_cover);
            }
            $stmt = $conn->prepare("UPDATE buku SET
                id_kategori=?,judul=?,penulis=?,penerbit=?,tahun_terbit=?,
                isbn=?,jumlah_halaman=?,stok=?,cover=?,sumber_buku=?
                WHERE id_buku=?");
            $stmt->bind_param("issssissssi",
                $id_kat,$judul,$penulis,$penerbit,$tahun,$isbn,$hal,$stok,$cover,$sumber,$id);
            $stmt->execute() ? $msg = "Buku berhasil diperbarui." : $err = $stmt->error;
        }
    }
}

// ─── HAPUS ───────────────────────────────────────
if (isset($_GET['hapus'])) {
    $id  = (int)$_GET['hapus'];
    $buku = $conn->query("SELECT cover FROM buku WHERE id_buku=$id")->fetch_assoc();

    // Cek sedang dipinjam
    $cek = $conn->query("
        SELECT COUNT(*) as c FROM detail_peminjaman dp
        JOIN peminjaman p ON p.id_peminjaman = dp.id_peminjaman
        WHERE dp.id_buku=$id AND p.status IN ('dipinjam','terlambat')
    ")->fetch_assoc()['c'];

    if ($cek > 0) {
        $err = "Tidak bisa hapus — buku sedang dipinjam.";
    } else {
        $conn->query("DELETE FROM buku WHERE id_buku=$id");
        if ($buku && $buku['cover'] && file_exists($COVER_DIR . $buku['cover'])) {
            unlink($COVER_DIR . $buku['cover']);
        }
        $msg = "Buku berhasil dihapus.";
    }
}

// ─── SEARCH & FILTER ────────────────────────────
$search    = trim($_GET['q'] ?? '');
$filter_kat= (int)($_GET['kategori'] ?? 0);
$where     = "WHERE 1=1";
$params    = [];
$types     = '';
if ($search)     { $where .= " AND (b.judul LIKE ? OR b.penulis LIKE ?)"; $like="%$search%"; $params[]=&$like; $params[]=&$like; $types.='ss'; }
if ($filter_kat) { $where .= " AND b.id_kategori=?"; $params[]=&$filter_kat; $types.='i'; }

$sql = "SELECT b.*, k.nama_kategori FROM buku b
        JOIN kategori k ON k.id_kategori = b.id_kategori
        $where ORDER BY b.id_buku DESC";

if ($types) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $buku_list = $stmt->get_result();
} else {
    $buku_list = $conn->query($sql);
}

// Data edit
$edit_buku = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $edit_buku = $conn->query("SELECT * FROM buku WHERE id_buku=$eid")->fetch_assoc();
}

// Semua kategori untuk dropdown
$all_kat = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");

include 'includes/header.php';
?>

<style>
.cover-thumb {
    width:44px;height:56px;object-fit:cover;border-radius:6px;
    border:1px solid var(--gray-200);background:var(--gray-100);
}
.stok-badge {
    display:inline-flex;align-items:center;
    padding:3px 10px;border-radius:99px;font-size:.75rem;font-weight:700;
}
.stok-0    { background:#fee2e2;color:#b91c1c; }
.stok-low  { background:#fef3c7;color:#92400e; }
.stok-ok   { background:#dcfce7;color:#15803d; }
</style>

<?php include 'includes/navbar.php'; ?>

<div class="main-content">
<div class="page-body">

    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
            <h1 class="page-title">Data Buku</h1>
            <p class="page-subtitle">Kelola koleksi buku perpustakaan</p>
        </div>
        <button class="btn-pm btn-primary-pm" onclick="openModal('modalTambah')">
            <i class="bi bi-plus-lg"></i> Tambah Buku
        </button>
    </div>

    <?php if ($msg): ?><div class="alert-pm alert-success"><i class="bi bi-check-circle-fill"></i> <?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert-pm alert-error"><i class="bi bi-exclamation-circle-fill"></i> <?= e($err) ?></div><?php endif; ?>

    <!-- Search & Filter -->
    <form method="GET" class="search-bar-wrap" style="flex-wrap:wrap;">
        <div class="search-input-wrap">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="search-input"
                   placeholder="Cari judul atau penulis..."
                   value="<?= e($search) ?>">
        </div>
        <select name="kategori" class="form-control-pm" style="width:180px;"
                onchange="this.form.submit()">
            <option value="">Semua Kategori</option>
            <?php
            $all_kat->data_seek(0);
            while ($k = $all_kat->fetch_assoc()):
            ?>
            <option value="<?= $k['id_kategori'] ?>"
                <?= $filter_kat == $k['id_kategori'] ? 'selected' : '' ?>>
                <?= e($k['nama_kategori']) ?>
            </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn-pm btn-primary-pm">Cari</button>
        <?php if ($search || $filter_kat): ?>
        <a href="buku.php" class="btn-pm" style="background:var(--gray-100);color:var(--gray-600);">Reset</a>
        <?php endif; ?>
    </form>

    <!-- Tabel Buku -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="bi bi-book-fill"></i> Daftar Buku
                <span style="background:var(--teal-100);color:var(--teal-700);font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:99px;margin-left:6px;">
                    <?= $buku_list->num_rows ?> buku
                </span>
            </div>
        </div>
        <div class="table-wrapper">
            <table class="pm-table">
                <thead>
                    <tr>
                        <th style="width:56px;">Cover</th>
                        <th>Judul & Penulis</th>
                        <th>Kategori</th>
                        <th style="width:80px;text-align:center;">Stok</th>
                        <th>Sumber</th>
                        <th style="width:110px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($buku_list->num_rows === 0): ?>
                    <tr><td colspan="6" style="text-align:center;padding:36px;color:var(--gray-400);">
                        <i class="bi bi-search" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>
                        Tidak ada buku ditemukan
                    </td></tr>
                <?php else: ?>
                <?php while ($row = $buku_list->fetch_assoc()):
                    $stok_class = $row['stok']==0 ? 'stok-0' : ($row['stok']<=2 ? 'stok-low' : 'stok-ok');
                    $cover_src  = $row['cover'] && file_exists($COVER_DIR.$row['cover'])
                                  ? $COVER_URL . e($row['cover'])
                                  : $DEFAULT_COVER;
                ?>
                <tr>
                    <td>
                        <img src="<?= $cover_src ?>" alt="cover"
                             class="cover-thumb"
                             onerror="this.src='data:image/svg+xml,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'44\' height=\'56\'><rect width=\'44\' height=\'56\' fill=\'%23e5e7eb\'/><text x=\'22\' y=\'32\' text-anchor=\'middle\' fill=\'%239ca3af\' font-size=\'20\'>📖</text></svg>'">
                    </td>
                    <td>
                        <div style="font-weight:600;color:var(--gray-800);"><?= e($row['judul']) ?></div>
                        <div style="font-size:.78rem;color:var(--gray-500);"><?= e($row['penulis']) ?>
                            <?php if ($row['tahun_terbit']): ?> · <?= $row['tahun_terbit'] ?><?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <span class="badge-pm" style="background:var(--teal-100);color:var(--teal-700);">
                            <?= e($row['nama_kategori']) ?>
                        </span>
                    </td>
                    <td style="text-align:center;">
                        <span class="stok-badge <?= $stok_class ?>"><?= $row['stok'] ?></span>
                    </td>
                    <td style="font-size:.82rem;color:var(--gray-500);"><?= e($row['sumber_buku'] ?: '—') ?></td>
                    <td style="text-align:center;">
                        <div style="display:flex;gap:6px;justify-content:center;">
                            <a href="?edit=<?= $row['id_buku'] ?><?= $search?"&q=$search":'' ?><?= $filter_kat?"&kategori=$filter_kat":'' ?>"
                               class="btn-pm btn-warning-pm btn-sm-pm" title="Edit">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <a href="?hapus=<?= $row['id_buku'] ?>"
                               class="btn-pm btn-danger-pm btn-sm-pm"
                               data-confirm="Hapus buku '<?= e($row['judul']) ?>'?"
                               title="Hapus">
                                <i class="bi bi-trash-fill"></i>
                            </a>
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

<!-- ═══ MODAL TAMBAH ═══════════════════════════════════ -->
<div id="modalTambah" class="pm-modal-overlay" onclick="closeModalOverlay(event,'modalTambah')">
<div class="pm-modal pm-modal-lg">
    <div class="pm-modal-header">
        <span><i class="bi bi-plus-circle-fill" style="color:var(--pink-600);"></i> Tambah Buku Baru</span>
        <button onclick="closeModal('modalTambah')" class="pm-modal-close">&times;</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="aksi" value="tambah">
    <div class="form-row">
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label-pm">Judul Buku <span style="color:var(--red-500);">*</span></label>
            <input type="text" name="judul" class="form-control-pm" placeholder="Judul buku" required>
        </div>
        <div class="form-group">
            <label class="form-label-pm">Penulis <span style="color:var(--red-500);">*</span></label>
            <input type="text" name="penulis" class="form-control-pm" placeholder="Nama penulis" required>
        </div>
        <div class="form-group">
            <label class="form-label-pm">Penerbit</label>
            <input type="text" name="penerbit" class="form-control-pm" placeholder="Nama penerbit">
        </div>
        <div class="form-group">
            <label class="form-label-pm">Kategori <span style="color:var(--red-500);">*</span></label>
            <select name="id_kategori" class="form-control-pm" required>
                <option value="">Pilih Kategori</option>
                <?php $all_kat->data_seek(0); while ($k = $all_kat->fetch_assoc()): ?>
                <option value="<?= $k['id_kategori'] ?>"><?= e($k['nama_kategori']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label-pm">Tahun Terbit</label>
            <input type="number" name="tahun_terbit" class="form-control-pm"
                   placeholder="<?= date('Y') ?>" min="1900" max="<?= date('Y') ?>">
        </div>
        <div class="form-group">
            <label class="form-label-pm">ISBN</label>
            <input type="text" name="isbn" class="form-control-pm" placeholder="978-xxx-xxx">
        </div>
        <div class="form-group">
            <label class="form-label-pm">Jumlah Halaman</label>
            <input type="number" name="jumlah_halaman" class="form-control-pm" placeholder="200" min="1">
        </div>
        <div class="form-group">
            <label class="form-label-pm">Stok <span style="color:var(--red-500);">*</span></label>
            <input type="number" name="stok" class="form-control-pm" placeholder="1" min="0" value="1" required>
        </div>
        <div class="form-group">
            <label class="form-label-pm">Sumber Buku</label>
            <select name="sumber_buku" class="form-control-pm">
                <option value="">Pilih sumber</option>
                <option>Donasi Gramedia</option>
                <option>Donasi Warga</option>
                <option>Donasi Sekolah</option>
                <option>Pembelian</option>
                <option>Lainnya</option>
            </select>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label-pm">Cover Buku <span style="font-size:.75rem;color:var(--gray-400);">(opsional, max 3MB)</span></label>
            <input type="file" name="cover" class="form-control-pm" accept="image/*" onchange="previewImg(this,'prevTambah')">
            <img id="prevTambah" src="#" alt="preview" style="display:none;margin-top:8px;height:80px;border-radius:8px;object-fit:cover;">
        </div>
    </div>
    <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button type="button" onclick="closeModal('modalTambah')"
            class="btn-pm" style="background:var(--gray-100);color:var(--gray-600);">Batal</button>
        <button type="submit" class="btn-pm btn-primary-pm">
            <i class="bi bi-floppy-fill"></i> Simpan Buku
        </button>
    </div>
    </form>
</div>
</div>

<!-- ═══ MODAL EDIT ═════════════════════════════════════ -->
<?php if ($edit_buku): ?>
<script>document.addEventListener('DOMContentLoaded',()=>openModal('modalEdit'));</script>
<?php endif; ?>
<div id="modalEdit" class="pm-modal-overlay" onclick="closeModalOverlay(event,'modalEdit')">
<div class="pm-modal pm-modal-lg">
    <div class="pm-modal-header">
        <span><i class="bi bi-pencil-fill" style="color:var(--amber-500);"></i> Edit Buku</span>
        <button onclick="closeModal('modalEdit');window.history.pushState({},'','buku.php')" class="pm-modal-close">&times;</button>
    </div>
    <?php if ($edit_buku): ?>
    <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="aksi" value="edit">
    <input type="hidden" name="id_buku" value="<?= $edit_buku['id_buku'] ?>">
    <input type="hidden" name="old_cover" value="<?= e($edit_buku['cover'] ?? '') ?>">
    <div class="form-row">
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label-pm">Judul Buku *</label>
            <input type="text" name="judul" class="form-control-pm" value="<?= e($edit_buku['judul']) ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label-pm">Penulis *</label>
            <input type="text" name="penulis" class="form-control-pm" value="<?= e($edit_buku['penulis']) ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label-pm">Penerbit</label>
            <input type="text" name="penerbit" class="form-control-pm" value="<?= e($edit_buku['penerbit'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label-pm">Kategori *</label>
            <select name="id_kategori" class="form-control-pm" required>
                <?php $all_kat->data_seek(0); while ($k = $all_kat->fetch_assoc()): ?>
                <option value="<?= $k['id_kategori'] ?>"
                    <?= $edit_buku['id_kategori'] == $k['id_kategori'] ? 'selected' : '' ?>>
                    <?= e($k['nama_kategori']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label-pm">Tahun Terbit</label>
            <input type="number" name="tahun_terbit" class="form-control-pm" value="<?= $edit_buku['tahun_terbit'] ?>">
        </div>
        <div class="form-group">
            <label class="form-label-pm">ISBN</label>
            <input type="text" name="isbn" class="form-control-pm" value="<?= e($edit_buku['isbn'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label-pm">Jumlah Halaman</label>
            <input type="number" name="jumlah_halaman" class="form-control-pm" value="<?= $edit_buku['jumlah_halaman'] ?>">
        </div>
        <div class="form-group">
            <label class="form-label-pm">Stok *</label>
            <input type="number" name="stok" class="form-control-pm" value="<?= $edit_buku['stok'] ?>" min="0" required>
        </div>
        <div class="form-group">
            <label class="form-label-pm">Sumber Buku</label>
            <select name="sumber_buku" class="form-control-pm">
                <?php foreach (['','Donasi Gramedia','Donasi Warga','Donasi Sekolah','Pembelian','Lainnya'] as $s): ?>
                <option value="<?= $s ?>" <?= ($edit_buku['sumber_buku'] ?? '') === $s ? 'selected' : '' ?>>
                    <?= $s ?: 'Pilih sumber' ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label-pm">Ganti Cover <span style="font-size:.75rem;color:var(--gray-400);">(kosongkan jika tidak diubah)</span></label>
            <?php if ($edit_buku['cover'] && file_exists($COVER_DIR.$edit_buku['cover'])): ?>
            <div style="margin-bottom:8px;">
                <img src="<?= $COVER_URL . e($edit_buku['cover']) ?>" style="height:80px;border-radius:8px;object-fit:cover;border:1px solid var(--gray-200);">
            </div>
            <?php endif; ?>
            <input type="file" name="cover" class="form-control-pm" accept="image/*" onchange="previewImg(this,'prevEdit')">
            <img id="prevEdit" src="#" alt="preview" style="display:none;margin-top:8px;height:80px;border-radius:8px;object-fit:cover;">
        </div>
    </div>
    <div style="display:flex;gap:10px;justify-content:flex-end;">
        <a href="buku.php" class="btn-pm" style="background:var(--gray-100);color:var(--gray-600);">Batal</a>
        <button type="submit" class="btn-pm btn-primary-pm">
            <i class="bi bi-floppy-fill"></i> Simpan Perubahan
        </button>
    </div>
    </form>
    <?php endif; ?>
</div>
</div>

<script>
function previewImg(input, previewId) {
    const prev = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { prev.src = e.target.result; prev.style.display = 'block'; };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'includes/footer.php'; ?>
