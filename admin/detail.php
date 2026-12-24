<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

$id = (int) ambil('id');
$s = siswa($id);
if (!$s) {
    http_response_code(404);
    die('Data tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses(function () use ($id) {
        if (input('aksi') === 'ulang') {
            tandai_daftar_ulang($id, input('sudah') === '1');
            catat('daftar ulang', siswa($id)['nomor']);
            return 'Data daftar ulang disimpan.';
        }
        ubah_status($id, input('status'), input('catatan'));
        catat('ubah status', siswa($id)['nomor'] . ' ' . input('status'));
        return 'Status disimpan.';
    }, 'detail.php?id=' . $id);
}

$berkas = berkas_siswa($id);
halaman_awal('Detail pendaftar', '../');
?>
<div>
    <h1><?= e($s['nama']) ?></h1>
    <p><?= lencana($s['status']) ?></p>
    <div class="row g-3">
    <div class="col-xl-7">
    <section class="kartu">
        <h2>Data</h2>
        <?php ringkasan_data($s); ?>
        <p class="aksi"><a class="btn btn-garis" href="form-edit.php?id=<?= $id ?>">Edit data</a><a class="btn btn-garis" href="../cetak.php?id=<?= $id ?>">Cetak bukti</a></p>
    </section>
    <section class="kartu">
        <h2>Berkas</h2>
        <ul class="berkas">
            <?php foreach (JENIS_BERKAS as $jenis => $label): ?>
                <li><?= e($label) ?>: <?php if (isset($berkas[$jenis])): ?><a href="../berkas.php?id=<?= (int) $berkas[$jenis]['id'] ?>" target="_blank" rel="noopener">Buka</a><?php else: ?>belum diunggah<?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
    </div>
    <div class="col-xl-5">
    <?php if ($s['tes_jadwal']): ?><section class="kartu">
        <h2>Tes jurusan</h2>
        <p><?= e(waktu($s['tes_jadwal'])) ?>, <?= e($s['tes_tempat']) ?></p>
        <?php if ($s['usulan']): ?><p class="mb-0">Usulan <?= e($s['usulan_oleh']) ?>: <strong><?= e(STATUS[$s['usulan']]) ?></strong>, nilai tes <?= e(nilai_tampil($s['nilai_tes'])) ?>.</p><?php endif; ?>
    </section><?php endif; ?>
    <?php if (in_array($s['status'], STATUS_HASIL, true)): ?><section class="kartu">
        <h2>Keputusan</h2>
        <p class="mb-0"><?= lencana($s['status']) ?> <?= pengaturan()['diumumkan'] ? 'Sudah diumumkan.' : 'Belum diumumkan.' ?></p>
    </section><?php else: ?>
    <form method="post" class="form kartu">
        <h2>Pemeriksaan berkas</h2>
        <?= csrf_field() ?>
        <label for="status">Status</label>
        <select id="status" name="status"><?php foreach (array_intersect_key(STATUS, array_flip(STATUS_BERKAS)) as $k => $v): ?><option value="<?= $k ?>"<?= $k === $s['status'] ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
        <label for="catatan">Catatan untuk siswa (wajib jika perlu diperbaiki)</label>
        <textarea id="catatan" name="catatan" rows="3" maxlength="500"><?= e($s['catatan']) ?></textarea>
        <button type="submit" class="btn btn-utama">Simpan status</button>
    </form>
    <?php endif; ?>
    <?php if ($s['status'] === 'diterima'): ?>
        <form method="post" class="kartu">
            <h2>Daftar ulang</h2>
            <?= csrf_field() ?><input type="hidden" name="aksi" value="ulang"><input type="hidden" name="sudah" value="<?= $s['daftar_ulang'] ? '0' : '1' ?>">
            <p><?= $s['daftar_ulang'] ? 'Selesai pada ' . tanggal($s['daftar_ulang']) . '.' : 'Belum daftar ulang.' ?></p>
            <button type="submit" class="btn btn-garis"><?= $s['daftar_ulang'] ? 'Batalkan tanda daftar ulang' : 'Tandai sudah daftar ulang' ?></button>
        </form>
    <?php endif; ?>
    <?php if (superadmin()): ?><form method="post" action="hapus.php" data-konfirmasi="Hapus data dan berkas pendaftar ini? Tindakan ini tidak dapat dibatalkan.">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="btn btn-bahaya">Hapus pendaftar</button>
    </form><?php endif; ?>
    </div>
    </div>
</div>
<?php halaman_akhir(); ?>
