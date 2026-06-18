<?php
// export_pdf.php — Modul Anggota 4: Export Laporan ke PDF
// Menggunakan TCPDF-lite (bundled, tanpa library eksternal)
// SiPinjam Lentera — Pojok Baca Lentera

require_once 'koneksi.php';
require_once 'includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "login.php"); exit();
}

// ============================================================
// FILTER (sama seperti laporan.php)
// ============================================================
$filter_status  = $_GET['status']        ?? '';
$filter_dari    = $_GET['tanggal_dari']  ?? '';
$filter_sampai  = $_GET['tanggal_sampai']?? '';

$valid_dari   = (bool)DateTime::createFromFormat('Y-m-d', $filter_dari);
$valid_sampai = (bool)DateTime::createFromFormat('Y-m-d', $filter_sampai);
if (!$valid_dari)   $filter_dari   = '';
if (!$valid_sampai) $filter_sampai = '';
if ($filter_dari && $filter_sampai && $filter_dari > $filter_sampai) {
    $filter_dari = $filter_sampai = '';
}

// ============================================================
// QUERY DATA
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
        GROUP_CONCAT(b.judul ORDER BY b.judul SEPARATOR ', ') AS judul_buku,
        COUNT(dp.id_buku) AS jumlah_buku
    FROM peminjaman p
    JOIN anggota a            ON a.id_anggota    = p.id_anggota
    JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
    JOIN buku b               ON b.id_buku        = dp.id_buku
    $where_sql
    GROUP BY p.id_peminjaman
    ORDER BY p.tanggal_pinjam DESC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($param_types, ...$params);
$stmt->execute();
$data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ============================================================
// STAT
// ============================================================
$stat_total        = count($data);
$stat_dipinjam     = count(array_filter($data, fn($r) => $r['status'] === 'dipinjam'));
$stat_terlambat    = count(array_filter($data, fn($r) => $r['status'] === 'terlambat'));
$stat_dikembalikan = count(array_filter($data, fn($r) => $r['status'] === 'dikembalikan'));

// ============================================================
// BUILD FILTER DESCRIPTION FOR PDF
// ============================================================
$filter_desc = 'Semua transaksi';
$parts = [];
if ($filter_status) $parts[] = 'Status: ' . ucfirst($filter_status);
if ($filter_dari)   $parts[] = 'Dari: ' . date('d M Y', strtotime($filter_dari));
if ($filter_sampai) $parts[] = 'Sampai: ' . date('d M Y', strtotime($filter_sampai));
if ($parts) $filter_desc = implode('  |  ', $parts);

// ============================================================
// GENERATE HTML → PDF via HTML output with print styles
// ============================================================
// Karena tidak dapat menginstal library eksternal,
// kita generate HTML yang dioptimalkan untuk print/PDF
// dan trigger window.print() otomatis.
// Semua style inline sehingga PDF hasil print/save sempurna.

$filename = 'laporan-peminjaman-' . date('Y-m-d') . '.pdf';

// Helper
function safe($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }
function fmtDate($d) { return $d ? date('d/m/Y', strtotime($d)) : '—'; }
function statusLabel($s) {
    return match($s) {
        'dipinjam'     => 'Dipinjam',
        'terlambat'    => 'Terlambat',
        'dikembalikan' => 'Kembali',
        default        => $s
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Peminjaman — Pojok Baca Lentera</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Segoe UI', Arial, sans-serif;
    font-size: 11pt;
    color: #1a1a2e;
    background: #fff;
    padding: 0;
  }

  /* ---- PAGE SETUP ---- */
  @page {
    size: A4 landscape;
    margin: 15mm 12mm 15mm 12mm;
  }
  @media print {
    body { margin: 0; padding: 0; }
    .no-print { display: none !important; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
  }
  @media screen {
    body { max-width: 1050px; margin: 0 auto; padding: 20px; background: #f5f5f5; }
    .pdf-paper {
      background: #fff;
      padding: 24px 28px;
      box-shadow: 0 4px 24px rgba(0,0,0,.12);
      border-radius: 4px;
    }
  }

  /* ---- HEADER ---- */
  .pdf-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding-bottom: 12px;
    border-bottom: 3px solid #0d3b38;
    margin-bottom: 14px;
  }
  .pdf-logo-area { display: flex; align-items: center; gap: 12px; }
  .pdf-logo-icon {
    width: 44px; height: 44px;
    background: linear-gradient(135deg, #14b8a6, #f59e0b);
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; color: #fff;
  }
  .pdf-org-name { font-size: 15pt; font-weight: 700; color: #0d3b38; }
  .pdf-org-sub  { font-size: 8.5pt; color: #6b7280; margin-top: 1px; }
  .pdf-doc-info { text-align: right; }
  .pdf-doc-title { font-size: 13pt; font-weight: 700; color: #0d3b38; }
  .pdf-doc-date  { font-size: 8.5pt; color: #6b7280; margin-top: 3px; }

  /* ---- INFO BOX ---- */
  .pdf-infobox {
    background: #f0fdfa;
    border: 1px solid #ccfbf1;
    border-radius: 6px;
    padding: 8px 14px;
    margin-bottom: 14px;
    display: flex;
    gap: 24px;
    flex-wrap: wrap;
    align-items: center;
    font-size: 9.5pt;
    color: #374151;
  }
  .pdf-infobox strong { color: #0d3b38; }

  /* ---- STAT BOXES ---- */
  .stat-row {
    display: flex;
    gap: 10px;
    margin-bottom: 14px;
  }
  .stat-box {
    flex: 1;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    padding: 8px 12px;
    text-align: center;
  }
  .stat-box .s-num { font-size: 18pt; font-weight: 800; color: #0d3b38; line-height: 1; }
  .stat-box .s-lbl { font-size: 8pt; color: #6b7280; margin-top: 2px; }
  .stat-box.dipinjam  { border-color: #bfdbfe; background: #eff6ff; }
  .stat-box.dipinjam .s-num { color: #1d4ed8; }
  .stat-box.terlambat { border-color: #fecaca; background: #fef2f2; }
  .stat-box.terlambat .s-num { color: #dc2626; }
  .stat-box.kembali   { border-color: #bbf7d0; background: #f0fdf4; }
  .stat-box.kembali   .s-num { color: #16a34a; }

  /* ---- TABLE ---- */
  table {
    width: 100%;
    border-collapse: collapse;
    font-size: 9pt;
  }
  thead tr {
    background: #0d3b38;
    color: #fff;
  }
  thead th {
    padding: 8px 8px;
    text-align: left;
    font-weight: 600;
    font-size: 8.5pt;
    letter-spacing: .3px;
    white-space: nowrap;
  }
  tbody tr:nth-child(even) { background: #f9fafb; }
  tbody tr:hover { background: #f0fdfa; }
  tbody td {
    padding: 7px 8px;
    border-bottom: 1px solid #f3f4f6;
    vertical-align: top;
  }
  .td-center { text-align: center; }
  .td-no { color: #9ca3af; font-size: 8pt; text-align: center; }
  .td-judul { color: #374151; font-style: italic; max-width: 210px; }
  .td-nama { font-weight: 600; }

  /* ---- STATUS BADGES ---- */
  .badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 7.5pt;
    font-weight: 700;
    white-space: nowrap;
  }
  .badge-dipinjam     { background: #dbeafe; color: #1d4ed8; }
  .badge-terlambat    { background: #fee2e2; color: #dc2626; }
  .badge-dikembalikan { background: #dcfce7; color: #16a34a; }

  /* ---- FOOTER ---- */
  .pdf-footer {
    margin-top: 16px;
    padding-top: 10px;
    border-top: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    font-size: 8pt;
    color: #9ca3af;
  }
  .signature-box { text-align: center; }
  .sig-line { width: 140px; border-top: 1px solid #374151; margin: 40px auto 4px; }
  .sig-label { font-size: 8pt; color: #374151; font-weight: 600; }

  /* ---- PRINT BUTTON ---- */
  .print-bar {
    background: #0d3b38;
    color: #fff;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
    border-radius: 8px;
    font-size: 10pt;
  }
  .print-bar .btn-print {
    background: #f59e0b;
    color: #1a1a2e;
    border: none;
    padding: 8px 20px;
    border-radius: 6px;
    font-weight: 700;
    cursor: pointer;
    font-size: 10pt;
  }
  .btn-back {
    color: #a7f3d0;
    text-decoration: underline;
    cursor: pointer;
    background: none;
    border: none;
    font-size: 10pt;
  }
</style>
</head>
<body>

<!-- Print Bar (tidak muncul saat print) -->
<div class="no-print print-bar">
  <div>
    📄 <strong>Laporan Peminjaman — Pojok Baca Lentera</strong>
    &nbsp;&nbsp;|&nbsp;&nbsp; <?= $stat_total ?> transaksi
  </div>
  <div style="display:flex;gap:12px;align-items:center">
    <button class="btn-back" onclick="window.close()">← Kembali</button>
    <button class="btn-print" onclick="window.print()">🖨️ Cetak / Save PDF</button>
  </div>
</div>

<div class="pdf-paper">

  <!-- HEADER -->
  <div class="pdf-header">
    <div class="pdf-logo-area">
      <div class="pdf-logo-icon">📚</div>
      <div>
        <div class="pdf-org-name">Pojok Baca Lentera</div>
        <div class="pdf-org-sub">Perpustakaan Mini Komunitas &nbsp;·&nbsp; Sistem Informasi Peminjaman Buku</div>
      </div>
    </div>
    <div class="pdf-doc-info">
      <div class="pdf-doc-title">LAPORAN PEMINJAMAN BUKU</div>
      <div class="pdf-doc-date">
        Dicetak: <?= date('d F Y, H:i') ?> WIB<br>
        Oleh: <?= safe($_SESSION['nama_lengkap'] ?? 'Admin') ?>
      </div>
    </div>
  </div>

  <!-- INFO BOX -->
  <div class="pdf-infobox">
    <div>🔍 <strong>Filter:</strong> <?= safe($filter_desc) ?></div>
    <div>📅 <strong>Periode cetak:</strong> <?= date('d F Y') ?></div>
    <div>📊 <strong>Total data:</strong> <?= $stat_total ?> transaksi</div>
  </div>

  <!-- STAT BOXES -->
  <div class="stat-row">
    <div class="stat-box">
      <div class="s-num"><?= $stat_total ?></div>
      <div class="s-lbl">Total Transaksi</div>
    </div>
    <div class="stat-box dipinjam">
      <div class="s-num"><?= $stat_dipinjam ?></div>
      <div class="s-lbl">Sedang Dipinjam</div>
    </div>
    <div class="stat-box terlambat">
      <div class="s-num"><?= $stat_terlambat ?></div>
      <div class="s-lbl">Terlambat</div>
    </div>
    <div class="stat-box kembali">
      <div class="s-num"><?= $stat_dikembalikan ?></div>
      <div class="s-lbl">Dikembalikan</div>
    </div>
  </div>

  <!-- TABLE -->
  <?php if (empty($data)): ?>
  <div style="text-align:center;padding:32px;color:#9ca3af;">
    Tidak ada data yang sesuai dengan filter yang dipilih.
  </div>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th class="td-center" style="width:32px">No</th>
        <th style="width:130px">Nama Anggota</th>
        <th>Judul Buku</th>
        <th class="td-center" style="width:34px">Jml</th>
        <th style="width:72px">Tgl Pinjam</th>
        <th style="width:72px">Batas Kembali</th>
        <th style="width:72px">Tgl Kembali</th>
        <th class="td-center" style="width:72px">Status</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($data as $i => $row): ?>
      <tr>
        <td class="td-no"><?= $i + 1 ?></td>
        <td class="td-nama"><?= safe($row['nama_anggota']) ?></td>
        <td class="td-judul"><?= safe($row['judul_buku']) ?></td>
        <td class="td-center"><?= $row['jumlah_buku'] ?></td>
        <td><?= fmtDate($row['tanggal_pinjam']) ?></td>
        <td><?= fmtDate($row['batas_kembali']) ?></td>
        <td><?= fmtDate($row['tanggal_kembali_aktual']) ?></td>
        <td class="td-center">
          <?php
          $s = $row['status'];
          $cls = 'badge-' . $s;
          echo "<span class=\"badge $cls\">" . safe(statusLabel($s)) . "</span>";
          ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <!-- FOOTER -->
  <div class="pdf-footer">
    <div>
      <div><strong>SiPinjam Lentera</strong> — Sistem Informasi Peminjaman Buku</div>
      <div>Dokumen ini digenerate otomatis oleh sistem pada <?= date('d F Y H:i') ?> WIB</div>
    </div>
    <div class="signature-box">
      <div class="sig-line"></div>
      <div class="sig-label">Admin / Pengelola</div>
      <div style="font-size:8pt;color:#9ca3af"><?= safe($_SESSION['nama_lengkap'] ?? 'Administrator') ?></div>
    </div>
  </div>

</div><!-- .pdf-paper -->

<script>
// Auto-trigger print dialog saat halaman sudah load penuh
window.addEventListener('load', function() {
    // Tunggu sebentar agar font dan style render sempurna
    setTimeout(function() {
        window.print();
    }, 600);
});
</script>
</body>
</html>
