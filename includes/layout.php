<?php
require_once __DIR__ . '/siswa.php';

// $akar: awalan path menuju folder utama ('' atau '../').
function halaman_awal(string $judul, string $akar = ''): void
{
    $admin = $akar === '../' && sudah_login();
    $menu = $admin
        ? ['admin/index.php' => 'Ringkasan', 'admin/list-siswa.php' => 'Pendaftar', 'admin/pengaturan.php' => 'Pengaturan', 'admin/register.php' => 'Akun admin', 'admin/ganti-password.php' => 'Password']
        : ['index.php' => 'Beranda', 'form-daftar.php' => 'Daftar', 'cek-status.php' => 'Cek status'] + (pengaturan()['daftar_publik'] ? ['list-siswa.php' => 'Pendaftar'] : []);
    $kini = ($admin ? 'admin/' : '') . basename($_SERVER['SCRIPT_NAME']);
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
<a class="lompat" href="#isi">Langsung ke isi</a>
<header class="kepala">
    <a href="<?= $akar ?>index.php" class="merek">
        <img src="<?= $akar ?>logo.png" alt="" width="48" height="48">
        <span><strong>SMK Raden Umar Said</strong><small>Penerimaan siswa baru</small></span>
    </a>
    <nav aria-label="Menu utama">
        <?php foreach ($menu as $url => $label): ?>
            <a href="<?= $akar . $url ?>"<?= $url === $kini ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
        <?php if ($admin): ?>
            <form method="post" action="<?= $akar ?>admin/logout.php"><?= csrf_field() ?><button type="submit">Keluar</button></form>
        <?php elseif (sudah_login()): ?>
            <a href="<?= $akar ?>admin/index.php">Admin</a>
        <?php endif; ?>
    </nav>
</header>
<main id="isi">
    <?php if ($pesan = flash()): ?><p class="notice<?= str_starts_with($pesan, 'Gagal') ? ' salah' : '' ?>" role="status"><?= e($pesan) ?></p><?php endif; ?>
    <?php
}

function halaman_akhir(): void
{
    $akar = str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? '../' : '';
    ?>
</main>
<footer>
    <p>Jalan Sukun Raya 9, Besito, Gebog, Kudus, Jawa Tengah 59333</p>
    <?php if (!sudah_login()): ?><p><a href="<?= $akar ?>admin/login.php">Masuk sebagai admin</a></p><?php endif; ?>
    <p>&copy; 2020, RPL RUS Web Dev</p>
</footer>
<script src="<?= $akar ?>app.js"></script>
</body>
</html>
    <?php
}
