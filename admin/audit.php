<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_superadmin();

$cari = ambil('q');
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$syarat = 'username LIKE ? OR aksi LIKE ? OR detail LIKE ?';
$total = (int) baris("SELECT COUNT(*) AS n FROM audit WHERE $syarat", [$pola, $pola, $pola])['n'];
$akhir = (int) ceil($total / 50) ?: 1;
$hal = max(1, min((int) ambil('hal') ?: 1, $akhir));
$log = semua("SELECT * FROM audit WHERE $syarat ORDER BY id DESC LIMIT 50 OFFSET " . (($hal - 1) * 50), [$pola, $pola, $pola]);

halaman_awal('Log aktivitas', '../');
?>
<h1>Log aktivitas</h1>
<form method="get" class="saring">
    <label>Cari <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Akun, aksi, atau keterangan"></label>
    <button type="submit" class="btn">Cari</button>
</form>
<div class="tabel tumpuk"><table role="table">
    <thead role="rowgroup"><tr role="row"><?php foreach (['Aksi', 'Akun', 'Waktu', 'Keterangan', 'Alamat IP'] as $k): ?><th role="columnheader"><?= $k ?></th><?php endforeach; ?></tr></thead>
    <tbody role="rowgroup">
    <?php foreach ($log as $l): ?><tr role="row">
        <td role="cell" class="utama"><?= e(ucfirst($l['aksi'])) ?></td>
        <td role="cell" data-label="Akun"><?= e($l['username']) ?></td>
        <td role="cell" data-label="Waktu"><?= e(waktu($l['waktu'])) ?></td>
        <td role="cell" data-label="Keterangan"><?= e($l['detail'] !== '' ? $l['detail'] : '-') ?></td>
        <td role="cell" data-label="Alamat IP"><?= e($l['ip']) ?></td>
    </tr><?php endforeach; ?>
    <?php if (!$log): ?><tr role="row"><td role="cell" colspan="5"><?php if ($cari !== ''): ?>Tidak ada catatan yang cocok. <a href="audit.php">Hapus pencarian</a><?php else: ?>Belum ada catatan.<?php endif; ?></td></tr><?php endif; ?>
    </tbody>
</table></div>
<p class="aksi">
    <?php if ($hal > 1): ?><a class="btn btn-garis" href="?<?= e(http_build_query(['q' => $cari, 'hal' => $hal - 1])) ?>">Sebelumnya</a><?php endif; ?>
    <span>Halaman <?= $hal ?> dari <?= $akhir ?></span>
    <?php if ($hal < $akhir): ?><a class="btn btn-garis" href="?<?= e(http_build_query(['q' => $cari, 'hal' => $hal + 1])) ?>">Berikutnya</a><?php endif; ?>
</p>
<?php halaman_akhir(); ?>
