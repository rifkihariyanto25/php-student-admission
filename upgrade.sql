-- Untuk database lama. Data pendaftar dipertahankan. Buat cadangan dahulu.
-- Kolom dan tabel tambahan. Aman dijalankan berulang di MariaDB.
ALTER TABLE `calon_siswa`
  ADD COLUMN IF NOT EXISTS `nomor` varchar(20) NULL,
  ADD COLUMN IF NOT EXISTS `nisn` varchar(10) NULL,
  ADD COLUMN IF NOT EXISTS `tempat_lahir` varchar(64) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `tanggal_lahir` date NULL,
  ADD COLUMN IF NOT EXISTS `telepon` varchar(15) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `nama_wali` varchar(64) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `nilai` decimal(5,2) NULL,
  ADD COLUMN IF NOT EXISTS `jurusan_id` int(11) NULL,
  ADD COLUMN IF NOT EXISTS `status` varchar(14) NOT NULL DEFAULT 'baru',
  ADD COLUMN IF NOT EXISTS `catatan` varchar(500) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `daftar_ulang` datetime NULL,
  ADD COLUMN IF NOT EXISTS `dibuat` datetime NOT NULL DEFAULT current_timestamp(),
  ADD UNIQUE KEY IF NOT EXISTS `nomor` (`nomor`),
  ADD UNIQUE KEY IF NOT EXISTS `nisn` (`nisn`);
UPDATE `calon_siswa` SET `nomor` = CONCAT('PSB-', YEAR(`dibuat`), '-', LPAD(`id`, 4, '0')) WHERE `nomor` IS NULL;

CREATE TABLE IF NOT EXISTS `jurusan` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `nama` varchar(64) NOT NULL UNIQUE,
  `kuota` int(11) NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Contoh awal. Sesuaikan nama dan kuota di menu Pengaturan.
INSERT IGNORE INTO `jurusan` (`id`, `nama`, `kuota`) VALUES (1, 'Animasi', 36), (2, 'Desain Komunikasi Visual', 36), (3, 'Rekayasa Perangkat Lunak', 36);

CREATE TABLE IF NOT EXISTS `berkas` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `siswa_id` int(11) NOT NULL,
  `jenis` varchar(10) NOT NULL,
  `file` char(32) NOT NULL,
  `mime` varchar(30) NOT NULL,
  `diunggah` datetime NOT NULL DEFAULT current_timestamp(),
  UNIQUE KEY `siswa_jenis` (`siswa_id`, `jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pengaturan` (
  `id` tinyint(4) NOT NULL PRIMARY KEY,
  `buka` date NULL,
  `tutup` date NULL,
  `diumumkan` tinyint(1) NOT NULL DEFAULT 0,
  `daftar_publik` tinyint(1) NOT NULL DEFAULT 1,
  `info_daftar_ulang` varchar(1000) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO `pengaturan` (`id`) VALUES (1);

CREATE TABLE IF NOT EXISTS `percobaan` (
  `kunci` char(64) NOT NULL,
  `waktu` datetime NOT NULL DEFAULT current_timestamp(),
  KEY (`kunci`, `waktu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
