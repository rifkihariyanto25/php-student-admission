<?php
require_once __DIR__ . '/functions.php';

// $akar: awalan path menuju folder utama ('' atau '../').
function halaman_awal(string $judul, string $akar = ''): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | SMK RUS</title>
    <link rel="stylesheet" href="<?= $akar ?>style.css">
</head>
<body>
<header class="kepala">
    <a href="<?= $akar ?>index.php" class="merek">
        <img src="<?= $akar ?>logo.png" alt="Logo SMK Raden Umar Said">
        <span><strong>SMK Raden Umar Said</strong><small>Jalan Sukun Raya 9, Besito, Gebog, Kudus</small></span>
    </a>
    <nav>
        <a href="<?= $akar ?>form-daftar.php">Daftar Baru</a>
        <a href="<?= $akar ?>list-siswa.php">Pendaftar</a>
        <?php if (sudah_login()): ?>
            <a href="<?= $akar ?>admin/index.php">Admin</a>
        <?php else: ?>
            <a href="<?= $akar ?>admin/login.php">Masuk</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <?php if ($pesan = flash()): ?><p class="notice" role="status"><?= e($pesan) ?></p><?php endif; ?>
    <?php
}

function halaman_akhir(): void
{
    ?>
</main>
<footer>
    <p>Jalan Sukun Raya 9, Besito, Gebog, Kudus, Jawa Tengah 59333</p>
    <p>Copyright &copy; 2020, RPL RUS Web Dev</p>
</footer>
</body>
</html>
    <?php
}
