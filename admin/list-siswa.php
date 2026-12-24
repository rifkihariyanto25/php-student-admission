<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

$cari = ambil('q');
$status = isset(STATUS[ambil('status')]) ? ambil('status') : '';
$jurusan = (int) ambil('jurusan');
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$syarat = "(s.nama LIKE ? OR s.sekolah_asal LIKE ? OR s.nomor LIKE ? OR COALESCE(s.nisn, '') LIKE ?) AND (? = '' OR s.status = ?) AND (? = 0 OR s.jurusan_id = ?)";
$nilai = [$pola, $pola, $pola, $pola, $status, $status, $jurusan, $jurusan];

$total = (int) baris("SELECT COUNT(*) AS n FROM calon_siswa s WHERE $syarat", $nilai)['n'];
$halaman = max(1, min((int) ambil('hal') ?: 1, (int) ceil($total / 20) ?: 1));
$siswa = semua("SELECT s.*, j.nama AS jurusan FROM calon_siswa s LEFT JOIN jurusan j ON j.id = s.jurusan_id WHERE $syarat ORDER BY s.id DESC LIMIT 20 OFFSET " . (($halaman - 1) * 20), $nilai);
$tautan = fn (int $h) => '?' . e(http_build_query(['q' => $cari, 'status' => $status, 'jurusan' => $jurusan ?: '', 'hal' => $h]));

halaman_awal('Kelola Pendaftar', '../');
?>
<h1>Kelola pendaftar</h1>
<form method="get" class="saring">
    <label>Cari <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Nama, nomor, NISN, sekolah"></label>
    <label>Status <select name="status"><option value="">Semua</option><?php foreach (STATUS as $k => $v): ?><option value="<?= $k ?>"<?= $k === $status ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Jurusan <select name="jurusan"><option value="">Semua</option><?php foreach (daftar_jurusan(false) as $j): ?><option value="<?= (int) $j['id'] ?>"<?= (int) $j['id'] === $jurusan ? ' selected' : '' ?>><?= e($j['nama']) ?></option><?php endforeach; ?></select></label>
    <button type="submit" class="btn">Cari</button>
    <a class="btn btn-garis" href="form-daftar.php">Tambah baru</a>
</form>
<div class="tabel">
    <table>
        <thead><tr><th>Nomor</th><th>Nama</th><th>Asal sekolah</th><th>Jurusan</th><th>Nilai</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($siswa as $s): ?>
            <tr>
                <td><?= e($s['nomor']) ?></td>
                <td><a href="detail.php?id=<?= (int) $s['id'] ?>"><?= e($s['nama']) ?></a></td>
                <td><?= e($s['sekolah_asal']) ?></td>
                <td><?= e($s['jurusan'] ?? '-') ?></td>
                <td><?= e($s['nilai'] ?? '-') ?></td>
                <td><?= lencana($s['status']) ?><?= $s['daftar_ulang'] ? '<br><small>Sudah daftar ulang</small>' : '' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$siswa): ?><tr><td colspan="6">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<p class="aksi">
    <?php if ($halaman > 1): ?><a class="btn btn-garis" href="<?= $tautan($halaman - 1) ?>">Sebelumnya</a><?php endif; ?>
    <span>Halaman <?= $halaman ?> dari <?= (int) ceil($total / 20) ?: 1 ?>. Total <?= $total ?> pendaftar.</span>
    <?php if ($halaman * 20 < $total): ?><a class="btn btn-garis" href="<?= $tautan($halaman + 1) ?>">Berikutnya</a><?php endif; ?>
</p>
<?php halaman_akhir(); ?>
