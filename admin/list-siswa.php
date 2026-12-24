<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

$cari = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$siswa = mysqli_fetch_all(mysqli_execute_query($db,
    'SELECT * FROM calon_siswa WHERE nama LIKE ? OR sekolah_asal LIKE ? ORDER BY id', [$pola, $pola]), MYSQLI_ASSOC);

halaman_awal('Kelola Pendaftar', '../');
?>
<h1>Kelola Pendaftar</h1>
<form method="get" class="cari">
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama atau asal sekolah" aria-label="Cari pendaftar">
    <button type="submit" class="btn">Cari</button>
    <a class="btn btn-garis" href="form-daftar.php">Tambah Baru</a>
</form>
<div class="tabel">
    <table>
        <thead><tr><th>No</th><th>Nama</th><th>Alamat</th><th>Jenis Kelamin</th><th>Agama</th><th>Sekolah Asal</th><th>Tindakan</th></tr></thead>
        <tbody>
        <?php foreach ($siswa as $i => $s): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($s['nama']) ?></td>
                <td><?= e($s['alamat']) ?></td>
                <td><?= e($s['jenis_kelamin']) ?></td>
                <td><?= e($s['agama']) ?></td>
                <td><?= e($s['sekolah_asal']) ?></td>
                <td class="aksi">
                    <a href="form-edit.php?id=<?= (int) $s['id'] ?>">Edit</a>
                    <form method="post" action="hapus.php" onsubmit="return confirm('Hapus data ini?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                        <button type="submit" class="tautan-bahaya">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$siswa): ?><tr><td colspan="7">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<p>Total: <?= count($siswa) ?></p>
<?php halaman_akhir(); ?>
