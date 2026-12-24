-- phpMyAdmin SQL Dump
-- version 5.0.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2020 at 07:14 AM
-- Server version: 10.4.11-MariaDB
-- PHP Version: 7.4.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `psb`
--

-- --------------------------------------------------------

--
-- Table structure for table `calon_siswa`
--

CREATE TABLE `calon_siswa` (
  `id` int(11) NOT NULL,
  `nama` varchar(64) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `jenis_kelamin` varchar(16) NOT NULL,
  `agama` varchar(16) NOT NULL,
  `sekolah_asal` varchar(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `calon_siswa`
--

INSERT INTO `calon_siswa` (`id`, `nama`, `alamat`, `jenis_kelamin`, `agama`, `sekolah_asal`) VALUES
(1, 'Danish', 'Jl. Manggis No. 3, Rembang', 'perempuan', 'Islam', 'SMPN 3 Rembang'),
(2, 'Anggarani', 'Jl. Mangga No. 23, Jepara', 'perempuan', 'Islam', 'SMPN 2 Jepara');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `calon_siswa`
--
ALTER TABLE `calon_siswa`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `calon_siswa`
--
ALTER TABLE `calon_siswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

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
-- Tombol tutup pendaftaran dari panel panitia.
ALTER TABLE `pengaturan` ADD COLUMN IF NOT EXISTS `ditutup` tinyint(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS `percobaan` (
  `kunci` char(64) NOT NULL,
  `waktu` datetime NOT NULL DEFAULT current_timestamp(),
  KEY (`kunci`, `waktu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- Peran akun dan log aktivitas.
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `peran` varchar(12) NOT NULL DEFAULT 'admin',
  ADD COLUMN IF NOT EXISTS `aktif` tinyint(1) NOT NULL DEFAULT 1;
-- Akun tertua menjadi superadmin jika belum ada superadmin.
UPDATE `users` SET `peran` = 'superadmin'
  WHERE `id` = (SELECT `id` FROM (SELECT MIN(`id`) AS `id` FROM `users`) a)
  AND NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `users` WHERE `peran` = 'superadmin') b);

CREATE TABLE IF NOT EXISTS `audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `waktu` datetime NOT NULL DEFAULT current_timestamp(),
  `username` varchar(50) NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `detail` varchar(200) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tes jurusan, usulan guru, dan akun guru per jurusan.
ALTER TABLE `calon_siswa`
  ADD COLUMN IF NOT EXISTS `tes_jadwal` datetime NULL,
  ADD COLUMN IF NOT EXISTS `tes_tempat` varchar(100) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `nilai_tes` decimal(5,2) NULL,
  ADD COLUMN IF NOT EXISTS `usulan` varchar(8) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `usulan_catatan` varchar(500) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `usulan_oleh` varchar(50) NOT NULL DEFAULT '';
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `jurusan_id` int(11) NULL;

-- Tanggal dan jam hasil terbuka otomatis untuk semua siswa.
ALTER TABLE `pengaturan` ADD COLUMN IF NOT EXISTS `jadwal_umum` datetime NULL;
