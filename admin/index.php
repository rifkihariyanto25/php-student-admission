<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

halaman_awal('Admin', '../');
?>
<h1>Halo, <?= e($_SESSION['username']) ?></h1>
<p class="aksi">
    <a class="btn" href="list-siswa.php">Kelola Pendaftar</a>
    <a class="btn" href="form-daftar.php">Tambah Pendaftar</a>
    <a class="btn btn-garis" href="register.php">Tambah Admin</a>
    <a class="btn btn-garis" href="ganti-password.php">Ganti Password</a>
</p>
<form method="post" action="logout.php">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-bahaya">Keluar</button>
</form>
<?php halaman_akhir(); ?>
