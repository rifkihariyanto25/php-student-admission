<?php
require_once __DIR__ . '/siswa.php';

// $akar: awalan path menuju folder utama ('' atau '../').
function halaman_awal(string $judul, string $akar = ''): void
{
    $admin = $akar === '../' && sudah_login();
    $guru = $admin && ($_SESSION['peran'] ?? '') === 'guru';
    $menu = $guru ? ['admin/guru.php' => 'Siswa jurusan', 'admin/ganti-password.php' => 'Ganti password'] : ($admin
        ? ['admin/index.php' => 'Ringkasan', 'admin/list-siswa.php' => 'Pendaftar', 'admin/pengaturan.php' => 'Pengaturan', 'admin/ganti-password.php' => 'Ganti password']
            + (superadmin() ? ['admin/persetujuan.php' => 'Persetujuan', 'admin/guru.php' => 'Tes jurusan', 'admin/statistik.php' => 'Statistik', 'admin/register.php' => 'Akun', 'admin/audit.php' => 'Log aktivitas', 'admin/cadangan.php' => 'Cadangan'] : [])
        : ['index.php' => 'Beranda', 'cek-status.php' => 'Cek status'] + (pengaturan()['daftar_publik'] ? ['list-siswa.php' => 'Pendaftar'] : []));
    $kini = ($admin ? 'admin/' : '') . basename($_SERVER['SCRIPT_NAME']);
    // Halaman turunan tetap menandai menu induknya.
    $kini = ['admin/detail.php' => 'admin/list-siswa.php', 'admin/form-edit.php' => 'admin/list-siswa.php', 'admin/form-daftar.php' => 'admin/list-siswa.php', 'admin/nilai.php' => 'admin/guru.php'][$kini] ?? $kini;
    $GLOBALS['tata_admin'] = $admin;
    $tautan = function () use ($menu, $akar, $kini) {
        foreach ($menu as $url => $label) {
            if ($url === 'admin/persetujuan.php') {
                echo '<li class="judul-grup">Superadmin</li>';
            }
            echo '<li class="nav-item"><a class="nav-link" href="' . $akar . $url . '"' . ($url === $kini ? ' aria-current="page"' : '') . '>' . e($label) . '</a></li>';
        }
    };
    $tema = '<button type="button" class="tombol-tema" data-tema hidden></button>';
    $merek = '<a href="' . $akar . 'index.php" class="merek"><img src="' . $akar . 'logo.png" alt="" width="44" height="44"><span><strong>SMK RUS Kudus</strong><small>' . ($guru ? 'Panel guru' : ($admin ? 'Panel panitia' : 'Penerimaan siswa baru')) . '</small></span></a>';
    $pesan = flash();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | SMK RUS</title>
    <script>try { var t = localStorage.getItem('tema') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); document.documentElement.setAttribute('data-bs-theme', t); } catch (e) {}</script>
    <link rel="stylesheet" href="<?= $akar ?>assets/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $akar ?>style.css">
</head>
<body class="<?= $admin ? 'tata-admin' : 'tata-publik' ?>">
<a class="lompat" href="#isi">Langsung ke isi</a>
<?php if ($admin): ?>
<header class="bilah-admin d-lg-none">
    <?= $merek ?>
    <button class="btn btn-garis" type="button" data-bs-toggle="offcanvas" data-bs-target="#samping" aria-controls="samping">Menu</button>
</header>
<aside class="samping offcanvas-lg offcanvas-start" tabindex="-1" id="samping" aria-label="Menu panitia">
    <div class="samping-isi">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <?= $merek ?>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#samping" aria-label="Tutup menu"></button>
        </div>
        <ul class="nav flex-column"><?php $tautan(); ?></ul>
        <div class="samping-bawah">
            <p><strong><?= e($_SESSION['username']) ?></strong><br><small><?= e(PERAN[$_SESSION['peran']] ?? '') ?></small></p>
            <?= $tema ?>
            <form method="post" action="<?= $akar ?>admin/logout.php"><?= csrf_field() ?><button type="submit" class="tombol-keluar">Keluar</button></form>
        </div>
    </div>
</aside>
<?php else: ?>
<header class="navbar navbar-expand-md sticky-top kepala">
    <div class="container">
        <?= $merek ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Buka menu"><span class="navbar-toggler-icon"></span></button>
        <nav class="collapse navbar-collapse" id="menu" aria-label="Menu utama">
            <ul class="navbar-nav ms-auto align-items-md-center gap-md-1">
                <?php $tautan(); ?>
                <?php if (sudah_login()): ?><li class="nav-item"><a class="nav-link" href="<?= $akar ?>admin/index.php">Admin</a></li><?php endif; ?>
                <li class="nav-item"><?= $tema ?></li>
                <li class="nav-item ms-md-2"><a class="btn btn-aksen" href="<?= $akar ?>form-daftar.php">Daftar</a></li>
            </ul>
        </nav>
    </div>
</header>
<?php endif; ?>
<main id="isi" class="<?= $admin ? 'isi-admin' : 'container' ?>">
    <?php if ($pesan): ?><p class="notice<?= str_starts_with($pesan, 'Gagal') ? ' salah' : '' ?>" role="status"><?= e($pesan) ?></p><?php endif; ?>
    <?php
}

function halaman_akhir(): void
{
    $akar = str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? '../' : '';
    ?>
</main>
<?php if (!$GLOBALS['tata_admin']): ?>
<footer>
    <div class="container d-flex flex-wrap justify-content-between gap-3">
        <p><strong>SMK Raden Umar Said Kudus</strong><br>Jalan Sukun Raya 9, Besito, Gebog, Kudus, Jawa Tengah 59333</p>
        <p><?php if (!sudah_login()): ?><a href="<?= $akar ?>admin/login.php">Masuk panitia</a><br><?php endif; ?>&copy; 2020, RPL RUS Web Dev</p>
    </div>
</footer>
<?php endif; ?>
<script src="<?= $akar ?>assets/bootstrap.bundle.min.js"></script>
<script src="<?= $akar ?>app.js"></script>
</body>
</html>
    <?php
}

// Penanda tahap: $kini adalah indeks tahap yang sedang berjalan.
function tahapan(array $tahap, int $kini): void
{
    echo '<ol class="tahapan">';
    foreach ($tahap as $i => $label) {
        $kelas = $i < $kini ? 'selesai' : ($i === $kini ? 'kini' : '');
        echo '<li class="' . $kelas . '"' . ($i === $kini ? ' aria-current="step"' : '') . '><span>' . ($i + 1) . '</span>' . e($label) . ($i < $kini ? '<span class="visually-hidden"> (selesai)</span>' : '') . '</li>';
    }
    echo '</ol>';
}
