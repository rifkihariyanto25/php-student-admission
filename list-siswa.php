<?php
require_once __DIR__ . '/includes/layout.php';

// Halaman publik: alamat, agama, dan jenis kelamin hanya tampil di halaman admin.
$siswa = mysqli_fetch_all(mysqli_query($db, 'SELECT nama, sekolah_asal FROM calon_siswa ORDER BY id'), MYSQLI_ASSOC);

halaman_awal('Daftar Pendaftar');
?>
<h1>Siswa yang sudah mendaftar</h1>
<div class="tabel">
    <table>
        <thead><tr><th>No</th><th>Nama</th><th>Sekolah Asal</th></tr></thead>
        <tbody>
        <?php foreach ($siswa as $i => $s): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($s['nama']) ?></td><td><?= e($s['sekolah_asal']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$siswa): ?><tr><td colspan="3">Belum ada pendaftar.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<p>Total: <?= count($siswa) ?></p>
<?php halaman_akhir(); ?>
