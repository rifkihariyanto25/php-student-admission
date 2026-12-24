<?php
require_once __DIR__ . '/includes/layout.php';
if (!pengaturan()['daftar_publik']) {
    redirect('index.php');
}

// Halaman publik: hanya nama dan asal sekolah.
$siswa = semua('SELECT nama, sekolah_asal FROM calon_siswa ORDER BY id');

halaman_awal('Daftar Pendaftar');
?>
<h1>Siswa yang sudah mendaftar</h1>
<p>Total: <?= count($siswa) ?></p>
<div class="tabel">
    <table>
        <thead><tr><th>No</th><th>Nama</th><th>Asal sekolah</th></tr></thead>
        <tbody>
        <?php foreach ($siswa as $i => $s): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($s['nama']) ?></td><td><?= e($s['sekolah_asal']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$siswa): ?><tr><td colspan="3">Belum ada pendaftar.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php halaman_akhir(); ?>
