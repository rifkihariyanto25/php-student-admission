<?php
require_once __DIR__ . '/includes/layout.php';
if (!pengaturan()['daftar_publik']) {
    redirect('index.php');
}

// Halaman publik: hanya nama dan asal sekolah.
$siswa = semua('SELECT nama, sekolah_asal FROM calon_siswa ORDER BY id');

halaman_awal('Daftar pendaftar');
?>
<h1>Siswa yang sudah mendaftar</h1>
<p>Total: <?= count($siswa) ?></p>
<div class="tabel tumpuk">
    <table role="table">
        <thead role="rowgroup"><tr role="row"><th role="columnheader">No</th><th role="columnheader">Nama</th><th role="columnheader">Asal sekolah</th></tr></thead>
        <tbody role="rowgroup">
        <?php foreach ($siswa as $i => $s): ?>
            <tr role="row"><td role="cell" data-label="No"><?= $i + 1 ?></td><td role="cell" class="utama"><?= e($s['nama']) ?></td><td role="cell" data-label="Asal sekolah"><?= e($s['sekolah_asal']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$siswa): ?><tr><td colspan="3">Belum ada pendaftar.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php halaman_akhir(); ?>
