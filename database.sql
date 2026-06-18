-- =============================================
-- DATABASE: perpusmini
-- Sistem Informasi Peminjaman Buku
-- Pojok Baca Lentera — UAS Pemrograman Web Dasar
-- =============================================

CREATE DATABASE IF NOT EXISTS perpusmini CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpusmini;

-- =============================================
-- STRUKTUR TABEL
-- =============================================

CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS buku (
    id_buku INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    judul VARCHAR(200) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    penerbit VARCHAR(100),
    tahun_terbit YEAR,
    isbn VARCHAR(50),
    jumlah_halaman INT,
    stok INT NOT NULL DEFAULT 0,
    cover VARCHAR(255),
    sumber_buku VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS anggota (
    id_anggota INT AUTO_INCREMENT PRIMARY KEY,
    nama_anggota VARCHAR(100) NOT NULL,
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS peminjaman (
    id_peminjaman INT AUTO_INCREMENT PRIMARY KEY,
    id_anggota INT NOT NULL,
    id_user INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    batas_kembali DATE NOT NULL,
    tanggal_kembali DATE NULL,
    status ENUM('dipinjam','dikembalikan','terlambat') DEFAULT 'dipinjam',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota),
    FOREIGN KEY (id_user) REFERENCES users(id_user)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detail_peminjaman (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjaman INT NOT NULL,
    id_buku INT NOT NULL,
    FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE,
    FOREIGN KEY (id_buku) REFERENCES buku(id_buku)
) ENGINE=InnoDB;

-- =============================================
-- DATA AWAL
-- =============================================

-- Admin: username=admin | password=password
INSERT INTO users (username, password, nama_lengkap) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Perpustakaan');

-- =============================================
-- KATEGORI (10 data)
-- =============================================
INSERT INTO kategori (nama_kategori) VALUES
('Fiksi'),
('Non-Fiksi'),
('Buku Anak'),
('Buku Edukatif'),
('Sains & Teknologi'),
('Sejarah & Budaya'),
('Agama & Spiritual'),
('Kesehatan'),
('Bisnis & Ekonomi'),
('Biografi');

-- =============================================
-- BUKU (15 data)
-- =============================================
INSERT INTO buku (id_kategori, judul, penulis, penerbit, tahun_terbit, isbn, jumlah_halaman, stok, sumber_buku) VALUES
(1,  'Laskar Pelangi',              'Andrea Hirata',          'Bentang Pustaka',   2005, '978-979-1472-14-5', 529, 3, 'Donasi Gramedia'),
(1,  'Bumi Manusia',                'Pramoedya Ananta Toer',  'Lentera Dipantara', 1980, '978-979-9484-00-7', 535, 2, 'Donasi Warga'),
(1,  'Perahu Kertas',               'Dewi Lestari',           'Bentang Pustaka',   2009, '978-979-1058-94-0', 444, 2, 'Donasi Alumni'),
(2,  'Atomic Habits',               'James Clear',            'Gramedia',          2019, '978-602-06-3757-0', 320, 2, 'Donasi Gramedia'),
(2,  'Sapiens',                     'Yuval Noah Harari',      'KPG',               2017, '978-979-91-0953-5', 512, 1, 'Donasi Warga'),
(3,  'Dongeng Anak Indonesia',      'Berbagai Penulis',       'Erlangga',          2020, '978-602-298-901-0', 200, 4, 'Donasi Warga'),
(3,  'Cerita Rakyat Nusantara',     'Tim Redaksi',            'Gramedia',          2018, '978-602-03-7912-3', 180, 3, 'Donasi Sekolah'),
(4,  'Matematika Seru',             'Tim Edukatif',           'Erlangga',          2021, '978-602-298-950-8', 156, 2, 'Donasi Sekolah'),
(5,  'Fisika Dasar',                'Halliday & Resnick',     'Erlangga',          2014, '978-602-298-100-7', 890, 1, 'Donasi Kampus'),
(6,  'Sejarah Indonesia Modern',    'M.C. Ricklefs',          'Serambi',           2016, '978-979-1294-40-2', 648, 2, 'Donasi Warga'),
(7,  'Terjemahan Al-Quran',         'Kemenag RI',             'Kemenag',           2019, NULL,               608, 3, 'Wakaf'),
(8,  'Panduan Hidup Sehat',         'dr. Tirta Mandira',      'Kompas',            2020, '978-979-709-998-0', 244, 2, 'Donasi Warga'),
(9,  'Rich Dad Poor Dad',           'Robert T. Kiyosaki',     'Gramedia',          2015, '978-602-03-1234-0', 280, 2, 'Donasi Alumni'),
(10, 'Biografi Soekarno',           'Lambert Giebels',        'Grasindo',          2018, '978-602-251-952-2', 624, 1, 'Donasi Warga'),
(1,  'Negeri 5 Menara',             'Ahmad Fuadi',            'Gramedia',          2009, '978-979-22-4861-6', 423, 2, 'Donasi Gramedia');

-- =============================================
-- ANGGOTA (12 data)
-- =============================================
INSERT INTO anggota (nama_anggota, alamat) VALUES
('Budi Santoso',      'RT 07 RW 02 Sumurboto, Banyumanik'),
('Siti Aminah',       'RT 07 RW 02 Sumurboto, Banyumanik'),
('Rizky Pratama',     'RT 08 RW 02 Sumurboto, Banyumanik'),
('Dewi Rahayu',       'RT 09 RW 02 Ngesrep, Banyumanik'),
('Ahmad Fauzi',       'RT 03 RW 01 Srondol Wetan'),
('Nurul Hidayah',     'RT 05 RW 03 Pedalangan, Banyumanik'),
('Eko Prasetyo',      'RT 02 RW 04 Padangsari, Banyumanik'),
('Maya Sari',         'RT 06 RW 01 Tinjomoyo, Banyumanik'),
('Doni Kurniawan',    'RT 11 RW 03 Gedawang, Banyumanik'),
('Rina Wulandari',    'RT 04 RW 02 Jabungan, Banyumanik'),
('Hendra Wijaya',     'RT 01 RW 05 Banyumanik'),
('Lestari Putri',     'RT 08 RW 03 Sumurboto, Banyumanik');

-- =============================================
-- PEMINJAMAN & DETAIL (12 transaksi)
-- =============================================

-- Transaksi 1: Budi — dipinjam aktif
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, status) VALUES
(1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'dipinjam');
SET @p1 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p1, 1), (NULL, @p1, 4);
UPDATE buku SET stok = stok - 1 WHERE id_buku IN (1, 4);

-- Transaksi 2: Siti — terlambat
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, status) VALUES
(2, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'terlambat');
SET @p2 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p2, 2);
UPDATE buku SET stok = stok - 1 WHERE id_buku = 2;

-- Transaksi 3: Rizky — sudah dikembalikan
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, tanggal_kembali, status) VALUES
(3, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'dikembalikan');
SET @p3 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p3, 6);

-- Transaksi 4: Dewi — dipinjam aktif
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, status) VALUES
(4, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), 'dipinjam');
SET @p4 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p4, 5);
UPDATE buku SET stok = stok - 1 WHERE id_buku = 5;

-- Transaksi 5: Ahmad — sudah dikembalikan
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, tanggal_kembali, status) VALUES
(5, 1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 17 DAY), 'dikembalikan');
SET @p5 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p5, 3), (NULL, @p5, 9);

-- Transaksi 6: Nurul — terlambat
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, status) VALUES
(6, 1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'terlambat');
SET @p6 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p6, 7), (NULL, @p6, 8);
UPDATE buku SET stok = stok - 1 WHERE id_buku IN (7, 8);

-- Transaksi 7: Eko — sudah dikembalikan
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, tanggal_kembali, status) VALUES
(7, 1, DATE_SUB(CURDATE(), INTERVAL 14 DAY), DATE_SUB(CURDATE(), INTERVAL 0 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'dikembalikan');
SET @p7 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p7, 10);

-- Transaksi 8: Maya — dipinjam aktif
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, status) VALUES
(8, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), 'dipinjam');
SET @p8 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p8, 11), (NULL, @p8, 12);
UPDATE buku SET stok = stok - 1 WHERE id_buku IN (11, 12);

-- Transaksi 9: Doni — sudah dikembalikan
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, tanggal_kembali, status) VALUES
(9, 1, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 31 DAY), DATE_SUB(CURDATE(), INTERVAL 32 DAY), 'dikembalikan');
SET @p9 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p9, 13);

-- Transaksi 10: Rina — dipinjam aktif
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, status) VALUES
(10, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 13 DAY), 'dipinjam');
SET @p10 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p10, 14);
UPDATE buku SET stok = stok - 1 WHERE id_buku = 14;

-- Transaksi 11: Hendra — sudah dikembalikan
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, tanggal_kembali, status) VALUES
(11, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'dikembalikan');
SET @p11 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p11, 15), (NULL, @p11, 1);

-- Transaksi 12: Lestari — dipinjam aktif
INSERT INTO peminjaman (id_anggota, id_user, tanggal_pinjam, batas_kembali, status) VALUES
(12, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'dipinjam');
SET @p12 = LAST_INSERT_ID();
INSERT INTO detail_peminjaman VALUES (NULL, @p12, 3);
UPDATE buku SET stok = stok - 1 WHERE id_buku = 3;

